<?php

namespace Tests\Unit;

use App\Studio\Events\ArticleManuscriptUrlRecorded;
use App\Studio\Events\MaterialAttachedToArticle;
use App\Studio\Events\PublicationInfoRecorded;
use App\Studio\Events\RecordingWaitCleared;
use App\Studio\Events\RecordingWaitMarked;
use App\Studio\Events\ResourceDetailsUpdated;
use App\Studio\Events\ResourceFileAttached;
use App\Studio\Events\ResourceProgressRecorded;
use App\Studio\Events\ResourceRegistered;
use App\Studio\Events\ResourceRenamed;
use App\Studio\Events\ResourceRetired;
use App\Studio\Events\StageAssigneesRecorded;
use App\Studio\Exceptions\ResourceRuleViolation;
use App\Studio\ProductionStage;
use App\Studio\PublicationMedium;
use App\Studio\ResourceFileType;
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
            ->when(fn ($r) => $r->register(ResourceKind::Article, '冬の特集記事', null, null, ResourceProgress::InReview))
            ->assertRecorded([
                new ResourceRegistered('article', null, null, '冬の特集記事'),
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
            ->when(fn ($r) => $r->recordPublication('2026-12-24', null, PublicationMedium::YouTube, 'https://www.youtube.com/watch?v=a'))
            ->assertRecorded([new PublicationInfoRecorded('2026-12-24', null, [
                ['medium' => 'youtube', 'url' => 'https://www.youtube.com/watch?v=a'],
            ])])
            ->assertNotRecorded(ResourceProgressRecorded::class);

        $this->assertViolation('publication', fn () => StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('photo', null, null)])
            ->when(fn ($r) => $r->recordPublication('2026-12-24', null, null, null)));

        // URL だけは記録できない。公開先を複数記録していた頃のイベントは先頭の 1 件とみなし、同じ内容なら記録しない。
        $this->assertViolation('publication_url', fn () => StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('article', null, null)])
            ->when(fn ($r) => $r->recordPublication(null, null, null, 'https://example.org/posts/1')));
        StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('article', null, null), new PublicationInfoRecorded(null, null, [
                ['medium' => 'blog', 'url' => null], ['medium' => 'youtube', 'url' => null],
            ])])
            ->when(fn ($r) => $r->recordPublication(null, null, PublicationMedium::Blog, null))
            ->assertNothingRecorded();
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

    public function test_files_are_attached_only_to_the_matching_kind_and_all_or_nothing(): void
    {
        $photo = fn (string $id) => [
            'fileId' => $id, 'type' => ResourceFileType::Photo, 'disk' => 'local',
            'path' => "studio/resources/shoot/$id.jpg", 'originalName' => "$id.jpg", 'mimeType' => 'image/jpeg', 'size' => 10,
        ];

        StudioResourceAggregate::fake()
            ->given([
                new ResourceRegistered('photo', 'https://example.org/photos/shoot', null),
                new ResourceFileAttached('p0', 'photo', 'local', 'studio/resources/shoot/p0.jpg', 'p0.jpg', 'image/jpeg', 10),
            ])
            ->when(fn ($r) => $r->attachFiles([$photo('p1'), $photo('p2')]))
            ->assertRecorded([
                new ResourceFileAttached('p1', 'photo', 'local', 'studio/resources/shoot/p1.jpg', 'p1.jpg', 'image/jpeg', 10),
                new ResourceFileAttached('p2', 'photo', 'local', 'studio/resources/shoot/p2.jpg', 'p2.jpg', 'image/jpeg', 10),
            ]);

        foreach (['audio', 'video', 'article', 'draft'] as $kind) {
            $this->assertViolation('files', fn () => StudioResourceAggregate::fake()
                ->given([new ResourceRegistered($kind, null, null)])
                ->when(fn ($r) => $r->attachFiles([$photo('p1')])));
        }

        $audio = ['type' => ResourceFileType::Audio] + $photo('a1');
        $this->assertViolation('files', fn () => StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('photo', null, null)])
            ->when(fn ($r) => $r->attachFiles([$photo('p1'), $audio])));

        $this->assertViolation('files', fn () => StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('audio', null, null)])
            ->when(fn ($r) => $r->attachFiles([])));
    }

    public function test_a_name_is_required_trimmed_and_only_recorded_when_it_changes(): void
    {
        $this->assertViolation('name', fn () => StudioResourceAggregate::fake()
            ->when(fn ($r) => $r->register(ResourceKind::Audio, '  ', null, null)));

        StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('audio', null, null, '第1回')])
            ->when(fn ($r) => $r->rename(' 第1回 '))
            ->assertNothingRecorded();

        StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('audio', null, null)])
            ->when(fn ($r) => $r->rename(' 過去の収録 '))
            ->assertRecorded([new ResourceRenamed('過去の収録')]);

        $this->assertViolation('name', fn () => StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('audio', null, null, '第1回')])
            ->when(fn ($r) => $r->rename(str_repeat('あ', 256))));
    }

    public function test_drafts_cannot_be_registered_or_attached_and_only_drafts_can_be_retired(): void
    {
        $this->assertViolation('kind', fn () => StudioResourceAggregate::fake()
            ->when(fn ($r) => $r->register(ResourceKind::Draft, '原稿', null, null)));

        $article = fn () => StudioResourceAggregate::fake()->given([new ResourceRegistered('article', null, null, '記事')]);
        $this->assertViolation('material_id', fn () => $article()->when(fn ($r) => $r->attachMaterial('draft-uuid', ResourceKind::Draft)));
        $article()->when(fn ($r) => $r->attachMaterial('draft-uuid', ResourceKind::Draft, legacy: true))
            ->assertRecorded([new MaterialAttachedToArticle('draft-uuid')]);
        $this->assertViolation('resource', fn () => $article()->when(fn ($r) => $r->retire()));

        StudioResourceAggregate::fake()->given([new ResourceRegistered('draft', null, null)])
            ->when(fn ($r) => $r->retire())->assertRecorded([new ResourceRetired]);
        StudioResourceAggregate::fake()->given([new ResourceRegistered('draft', null, null), new ResourceRetired])
            ->when(fn ($r) => $r->retire())->assertNothingRecorded();
        $this->assertViolation('resource', fn () => StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('draft', null, null), new ResourceRetired])
            ->when(fn ($r) => $r->recordStageAssignees(ProductionStage::Review, ['山田'])));
    }

    public function test_only_articles_record_a_manuscript_url_and_unchanged_values_are_not_recorded(): void
    {
        $url = 'https://example.org/manuscripts/1';

        StudioResourceAggregate::fake()
            ->when(fn ($r) => $r->register(ResourceKind::Article, '記事', null, '概要', null, $url))
            ->assertRecorded([new ResourceRegistered('article', null, '概要', '記事'), new ArticleManuscriptUrlRecorded($url)]);
        StudioResourceAggregate::fake()->given([new ResourceRegistered('article', null, null, '記事'), new ArticleManuscriptUrlRecorded($url)])
            ->when(fn ($r) => $r->recordManuscriptUrl($url))->assertNothingRecorded();
        StudioResourceAggregate::fake()->given([new ResourceRegistered('article', null, null, '記事'), new ArticleManuscriptUrlRecorded($url)])
            ->when(fn ($r) => $r->recordManuscriptUrl(null))->assertRecorded([new ArticleManuscriptUrlRecorded(null)]);

        $this->assertViolation('manuscript_url', fn () => StudioResourceAggregate::fake()
            ->when(fn ($r) => $r->register(ResourceKind::Video, '動画', null, null, null, $url)));
        $this->assertViolation('manuscript_url', fn () => StudioResourceAggregate::fake()
            ->given([new ResourceRegistered('photo', null, null, '写真')])->when(fn ($r) => $r->recordManuscriptUrl($url)));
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
