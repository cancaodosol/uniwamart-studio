<?php

namespace Tests\Unit;

use App\Studio\Events\MaterialAttachedToArticle;
use App\Studio\Events\PublicationInfoRecorded;
use App\Studio\Events\RecordingWaitCleared;
use App\Studio\Events\RecordingWaitMarked;
use App\Studio\Events\ResourceDetailsUpdated;
use App\Studio\Events\ResourceProgressRecorded;
use App\Studio\Events\ResourceRegistered;
use App\Studio\Events\StageAssigneesRecorded;
use App\Studio\Exceptions\ResourceRuleViolation;
use App\Studio\ProductionStage;
use App\Studio\ResourceKind;
use App\Studio\ResourceProgress;
use App\Studio\StudioResourceAggregate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StudioResourceAggregateTest extends TestCase
{
    #[DataProvider('progressByKind')]
    public function test_each_kind_accepts_only_its_own_progress_values(ResourceKind $kind, array $allowed): void
    {
        foreach (ResourceProgress::cases() as $progress) {
            $resource = StudioResourceAggregate::fake()->given([new ResourceRegistered($kind->value, null, null)]);

            if (in_array($progress, $allowed, true)) {
                $resource->when(fn ($r) => $r->recordProgress($progress))
                    ->assertRecorded([new ResourceProgressRecorded($progress->value)]);
            } else {
                $this->assertViolation('progress', fn () => $resource->when(fn ($r) => $r->recordProgress($progress)));
            }
        }
    }

    public static function progressByKind(): array
    {
        $media = [
            ResourceProgress::RecordingPlanned, ResourceProgress::Recorded, ResourceProgress::Editing,
            ResourceProgress::MaterialComplete, ResourceProgress::Scheduled, ResourceProgress::Published,
        ];

        return [
            '音声' => [ResourceKind::Audio, $media],
            '動画' => [ResourceKind::Video, $media],
            '記事' => [ResourceKind::Article, [
                ResourceProgress::Draft, ResourceProgress::Editing, ResourceProgress::InReview,
                ResourceProgress::ReviewOk, ResourceProgress::Scheduled, ResourceProgress::Published,
            ]],
            '写真' => [ResourceKind::Photo, []],
            '原稿' => [ResourceKind::Draft, []],
        ];
    }

    public function test_registration_can_start_from_a_middle_stage_and_progress_can_move_back(): void
    {
        StudioResourceAggregate::fake()
            ->when(fn ($r) => $r->register(ResourceKind::Article, null, null, ResourceProgress::InReview))
            ->assertRecorded([
                new ResourceRegistered('article', null, null),
                new ResourceProgressRecorded('in_review'),
            ])
            ->when(fn ($r) => $r->recordProgress(ResourceProgress::Editing))
            ->assertEventRecorded(new ResourceProgressRecorded('editing'));
    }

    public function test_published_can_be_recorded_without_passing_through_scheduled(): void
    {
        StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('video', null, null), new ResourceProgressRecorded('editing')])
            ->when(fn ($r) => $r->recordProgress(ResourceProgress::Published))
            ->assertRecorded([new ResourceProgressRecorded('published')]);
    }

    public function test_recording_wait_is_independent_of_progress_and_only_for_articles(): void
    {
        StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('article', null, null), new ResourceProgressRecorded('draft')])
            ->when(fn ($r) => $r->setWaitingForRecording(true)->recordProgress(ResourceProgress::Editing)->setWaitingForRecording(false))
            ->assertRecorded([new RecordingWaitMarked, new ResourceProgressRecorded('editing'), new RecordingWaitCleared]);

        StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('article', null, null), new RecordingWaitMarked])
            ->when(fn ($r) => $r->setWaitingForRecording(true))
            ->assertNothingRecorded();

        $this->assertViolation('waiting', fn () => StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('audio', null, null)])
            ->when(fn ($r) => $r->setWaitingForRecording(true)));
    }

    public function test_publication_info_does_not_change_progress_and_is_rejected_for_untracked_kinds(): void
    {
        StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('audio', null, null), new ResourceProgressRecorded('editing')])
            ->when(fn ($r) => $r->recordPublication('2026-12-24', null, ['youtube' => null, 'blog' => null]))
            ->assertRecorded([new PublicationInfoRecorded('2026-12-24', null, [
                ['medium' => 'blog', 'url' => null],
                ['medium' => 'youtube', 'url' => null],
            ])])
            ->assertNotRecorded(ResourceProgressRecorded::class);

        $this->assertViolation('publication', fn () => StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('photo', null, null)])
            ->when(fn ($r) => $r->recordPublication('2026-12-24', null, [])));

        $this->assertViolation('destinations', fn () => StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('article', null, null)])
            ->when(fn ($r) => $r->recordPublication(null, null, ['newspaper' => null])));
    }

    public function test_stage_assignees_replace_only_the_given_stage_for_any_kind(): void
    {
        StudioResourceAggregate::fake()
            ->given([
                new ResourceRegistered('draft', null, null),
                new StageAssigneesRecorded('writing', ['外部ライターA']),
                new StageAssigneesRecorded('review', ['外部レビュアーB']),
            ])
            ->when(fn ($r) => $r->recordStageAssignees(ProductionStage::Writing, [' 編集部 ', '', '編集部']))
            ->assertRecorded([new StageAssigneesRecorded('writing', ['編集部'])]);

        StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('draft', null, null), new StageAssigneesRecorded('review', ['外部レビュアーB'])])
            ->when(fn ($r) => $r->recordStageAssignees(ProductionStage::Review, ['外部レビュアーB']))
            ->assertNothingRecorded();
    }

    public function test_existing_details_rules_are_enforced_by_the_aggregate(): void
    {
        StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('draft', 'https://docs.google.com/document/d/a/edit', '概要')])
            ->when(fn ($r) => $r->updateDetails(null, ['summary' => '新しい概要']))
            ->assertRecorded([new ResourceDetailsUpdated('https://docs.google.com/document/d/a/edit', '新しい概要')]);

        $this->assertViolation('kind', fn () => StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('photo', null, null)])
            ->when(fn ($r) => $r->updateDetails(ResourceKind::Draft, [])));

        $this->assertViolation('material_id', fn () => StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('article', null, null)])
            ->when(fn ($r) => $r->attachMaterial('other-article', ResourceKind::Article)));

        StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('article', null, null), new MaterialAttachedToArticle('audio-uuid')])
            ->when(fn ($r) => $r->attachMaterial('audio-uuid', ResourceKind::Audio))
            ->assertNothingRecorded();
    }

    private function assertViolation(string $field, callable $operation): void
    {
        try {
            $operation();
        } catch (ResourceRuleViolation $violation) {
            $this->assertArrayHasKey($field, $violation->errors);

            return;
        }

        $this->fail("{$field} の業務ルール違反が発生しませんでした。");
    }
}
