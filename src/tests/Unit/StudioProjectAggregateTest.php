<?php

namespace Tests\Unit;

use App\Studio\Events\ProjectCommentDeleted;
use App\Studio\Events\ProjectCommentEdited;
use App\Studio\Events\ProjectCommentPosted;
use App\Studio\Events\ProjectCreated;
use App\Studio\Events\ProjectDetailsUpdated;
use App\Studio\Events\ResourceProjectChanged;
use App\Studio\Events\ResourceRegistered;
use App\Studio\Exceptions\ResourceRuleViolation;
use App\Studio\ResourceKind;
use App\Studio\StudioProjectAggregate;
use App\Studio\StudioResourceAggregate;
use Tests\TestCase;

class StudioProjectAggregateTest extends TestCase
{
    public function test_a_project_needs_a_trimmed_name_and_keeps_an_optional_summary(): void
    {
        StudioProjectAggregate::fake()->when(fn ($p) => $p->create('  冬の特集  ', " \n "))
            ->assertRecorded([new ProjectCreated('冬の特集', null)]);
        StudioProjectAggregate::fake()->when(fn ($p) => $p->create('冬の特集', "1 行目\n2 行目"))
            ->assertRecorded([new ProjectCreated('冬の特集', "1 行目\n2 行目")]);

        $this->assertViolation('name', fn () => StudioProjectAggregate::fake()->when(fn ($p) => $p->create(" \t ", null)));
        $this->assertViolation('name', fn () => StudioProjectAggregate::fake()->when(fn ($p) => $p->create(str_repeat('あ', 256), null)));
        $this->assertViolation('project', fn () => StudioProjectAggregate::fake()->when(fn ($p) => $p->updateDetails('名前', null)));
    }

    public function test_details_are_recorded_only_when_they_change(): void
    {
        $project = fn () => StudioProjectAggregate::fake()->given([new ProjectCreated('A', '概要')]);

        $project()->when(fn ($p) => $p->updateDetails(' A ', '概要'))->assertNothingRecorded();
        $project()->when(fn ($p) => $p->updateDetails('B', ''))->assertRecorded([new ProjectDetailsUpdated('B', null)]);
        $this->assertViolation('name', fn () => $project()->when(fn ($p) => $p->updateDetails('', '概要')));
    }

    public function test_comments_can_be_posted_edited_and_soft_deleted(): void
    {
        $created = new ProjectCreated('A', null);
        $posted = new ProjectCommentPosted('c1', 1, '本文');

        StudioProjectAggregate::fake()->given([$created])->when(fn ($p) => $p->postComment('c1', 1, "  本文\n続き  "))
            ->assertRecorded([new ProjectCommentPosted('c1', 1, "本文\n続き")]);
        $this->assertViolation('body', fn () => StudioProjectAggregate::fake()->given([$created])->when(fn ($p) => $p->postComment('c1', 1, ' ')));
        $this->assertViolation('body', fn () => StudioProjectAggregate::fake()->given([$created])
            ->when(fn ($p) => $p->postComment('c1', 1, str_repeat('あ', 5001))));
        $this->assertViolation('comment', fn () => StudioProjectAggregate::fake()->given([$created, $posted])->when(fn ($p) => $p->postComment('c1', 1, '重複')));

        // 投稿者以外も編集・削除でき、誰が行ったかを残す。本文が同じ編集は記録しない。
        StudioProjectAggregate::fake()->given([$created, $posted])->when(fn ($p) => $p->editComment('c1', 2, ' 本文 '))->assertNothingRecorded();
        StudioProjectAggregate::fake()->given([$created, $posted])->when(fn ($p) => $p->editComment('c1', 2, '新しい本文'))
            ->assertRecorded([new ProjectCommentEdited('c1', '新しい本文', 2)]);
        StudioProjectAggregate::fake()->given([$created, $posted])->when(fn ($p) => $p->deleteComment('c1', 2))
            ->assertRecorded([new ProjectCommentDeleted('c1', 2)]);

        $deleted = [$created, $posted, new ProjectCommentDeleted('c1', 2)];
        $this->assertViolation('comment', fn () => StudioProjectAggregate::fake()->given($deleted)->when(fn ($p) => $p->editComment('c1', 1, '復活')));
        $this->assertViolation('comment', fn () => StudioProjectAggregate::fake()->given($deleted)->when(fn ($p) => $p->deleteComment('c1', 1)));
        $this->assertViolation('comment', fn () => StudioProjectAggregate::fake()->given([$created])->when(fn ($p) => $p->editComment('missing', 1, '本文')));
    }

    public function test_a_resource_records_project_changes_only_when_the_project_differs(): void
    {
        StudioResourceAggregate::fake()->when(fn ($r) => $r->register(ResourceKind::Audio, '音声', null, null, null, null, 'project-a'))
            ->assertRecorded([new ResourceRegistered('audio', null, null, '音声'), new ResourceProjectChanged('project-a')]);
        StudioResourceAggregate::fake()->when(fn ($r) => $r->register(ResourceKind::Audio, '音声', null, null))
            ->assertRecorded([new ResourceRegistered('audio', null, null, '音声')]);

        $inA = fn () => StudioResourceAggregate::fake()->given([new ResourceRegistered('audio', null, null, '音声'), new ResourceProjectChanged('project-a')]);
        $inA()->when(fn ($r) => $r->changeProject('project-a'))->assertNothingRecorded();
        $inA()->when(fn ($r) => $r->changeProject('project-b'))->assertRecorded([new ResourceProjectChanged('project-b')]);
        $inA()->when(fn ($r) => $r->changeProject(null))->assertRecorded([new ResourceProjectChanged(null)]);
        StudioResourceAggregate::fake()->given([new ResourceRegistered('audio', null, null, '音声')])
            ->when(fn ($r) => $r->changeProject(null))->assertNothingRecorded();
    }

    private function assertViolation(string $field, callable $operation): void
    {
        try {
            $operation();
            $this->fail($field.' の違反が検出されませんでした。');
        } catch (ResourceRuleViolation $violation) {
            $this->assertArrayHasKey($field, $violation->errors);
        }
    }
}
