<?php

namespace App\Studio\Projectors;

use App\Models\StudioProject;
use App\Models\StudioResource;
use App\Models\StudioResourceAssignment;
use App\Models\StudioResourceComment;
use App\Models\StudioResourceFile;
use App\Studio\Events\ArticleManuscriptUrlRecorded;
use App\Studio\Events\MaterialAttachedToArticle;
use App\Studio\Events\PublicationInfoRecorded;
use App\Studio\Events\RecordingWaitCleared;
use App\Studio\Events\RecordingWaitMarked;
use App\Studio\Events\ResourceCommentDeleted;
use App\Studio\Events\ResourceCommentEdited;
use App\Studio\Events\ResourceCommentPosted;
use App\Studio\Events\ResourceDetailsUpdated;
use App\Studio\Events\ResourceFileAttached;
use App\Studio\Events\ResourceProgressRecorded;
use App\Studio\Events\ResourceProjectChanged;
use App\Studio\Events\ResourceRegistered;
use App\Studio\Events\ResourceRenamed;
use App\Studio\Events\ResourceRetired;
use App\Studio\Events\StageAssigneesRecorded;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\EventSourcing\EventHandlers\Projectors\Projector;
use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

/** Studio Resource のイベントから一覧・詳細画面用の Read Model を作る。同期で実行する。 */
class StudioResourceProjector extends Projector
{
    public function onResourceRegistered(ResourceRegistered $event): void
    {
        // 移行前の行（studio:import-legacy-resources で uuid を採番済み）は id を保ったまま上書きする。
        $resource = StudioResource::query()->firstWhere('uuid', $event->aggregateRootUuid())
            ?? StudioResource::new()->forceFill(['created_at' => $event->createdAt()]);

        $resource->writeable()->fill([
            'uuid' => $event->aggregateRootUuid(),
            'kind' => $event->kind,
            'name' => $event->name,
            'url' => $event->url,
            'summary' => $event->summary,
            'updated_at' => $event->createdAt(),
        ])->save();
    }

    public function onResourceRenamed(ResourceRenamed $event): void
    {
        $this->update($event, ['name' => $event->name]);
    }

    public function onResourceDetailsUpdated(ResourceDetailsUpdated $event): void
    {
        $this->update($event, ['url' => $event->url, 'summary' => $event->summary]);
    }

    public function onResourceProjectChanged(ResourceProjectChanged $event): void
    {
        $this->update($event, [
            'project_id' => $event->projectUuid === null
                ? null
                : StudioProject::query()->where('uuid', $event->projectUuid)->value('id'),
        ]);
    }

    public function onArticleManuscriptUrlRecorded(ArticleManuscriptUrlRecorded $event): void
    {
        $this->update($event, ['manuscript_url' => $event->url]);
    }

    /** 廃止した Resource は Read Model から消し、記事との紐付けも外す。イベントは履歴として残る。 */
    public function onResourceRetired(ResourceRetired $event): void
    {
        $resource = $this->resource($event);

        StudioResourceFile::query()->where('resource_id', $resource->id)->delete();
        StudioResourceAssignment::query()->where('resource_id', $resource->id)->delete();
        StudioResourceComment::query()->where('resource_id', $resource->id)->delete();
        DB::table('studio_article_materials')
            ->where('material_id', $resource->id)->orWhere('article_id', $resource->id)->delete();
        $resource->writeable()->delete();
    }

    public function onMaterialAttachedToArticle(MaterialAttachedToArticle $event): void
    {
        DB::table('studio_article_materials')->insertOrIgnore([
            'article_id' => $this->resource($event)->id,
            'material_id' => StudioResource::query()->where('uuid', $event->materialUuid)->value('id'),
        ]);
    }

    public function onResourceProgressRecorded(ResourceProgressRecorded $event): void
    {
        $this->update($event, ['progress' => $event->progress]);
    }

    public function onRecordingWaitMarked(RecordingWaitMarked $event): void
    {
        $this->update($event, ['waiting_for_recording' => true]);
    }

    public function onRecordingWaitCleared(RecordingWaitCleared $event): void
    {
        $this->update($event, ['waiting_for_recording' => false]);
    }

    public function onPublicationInfoRecorded(PublicationInfoRecorded $event): void
    {
        // 公開先は 1 つ。公開先を複数記録していた頃のイベントは、先頭の 1 件を採用する。
        $destination = $event->destinations[0] ?? null;

        $this->update($event, [
            'planned_on' => $event->plannedOn,
            'published_on' => $event->publishedOn,
            'publication_medium' => $destination['medium'] ?? null,
            'publication_url' => $destination['url'] ?? null,
        ]);
    }

    public function onResourceCommentPosted(ResourceCommentPosted $event): void
    {
        $resource = $this->update($event, []);

        StudioResourceComment::new()->writeable()->create([
            'resource_id' => $resource->id,
            'comment_id' => $event->commentId,
            'author_id' => $event->authorId,
            'body' => $event->body,
            'created_at' => $event->createdAt(),
        ]);
    }

    public function onResourceCommentEdited(ResourceCommentEdited $event): void
    {
        $this->update($event, []);
        $this->comment($event->commentId)->fill([
            'body' => $event->body,
            'edited_at' => $event->createdAt(),
            'edited_by' => $event->editorId,
        ])->save();
    }

    public function onResourceCommentDeleted(ResourceCommentDeleted $event): void
    {
        $this->update($event, []);
        $this->comment($event->commentId)->fill([
            'deleted_at' => $event->createdAt(),
            'deleted_by' => $event->deletedBy,
        ])->save();
    }

    public function onStageAssigneesRecorded(StageAssigneesRecorded $event): void
    {
        $resource = $this->update($event, []);

        StudioResourceAssignment::query()
            ->where('resource_id', $resource->id)->where('stage', $event->stage)->delete();

        foreach ($event->assignees as $position => $assignee) {
            StudioResourceAssignment::new()->writeable()->create([
                'resource_id' => $resource->id,
                'stage' => $event->stage,
                'assignee' => $assignee,
                'position' => $position,
            ]);
        }
    }

    public function onResourceFileAttached(ResourceFileAttached $event): void
    {
        StudioResourceFile::new()->writeable()->create([
            'resource_id' => $this->resource($event)->id,
            'file_id' => $event->fileId,
            'type' => $event->type,
            'disk' => $event->disk,
            'path' => $event->path,
            'original_name' => $event->originalName,
            'mime_type' => $event->mimeType,
            'size' => $event->size,
            'created_at' => $event->createdAt(),
        ]);
    }

    /**
     * event-sourcing:replay の前に呼ばれる。特定の Aggregate の再生では、その子レコードだけを消す。
     * 消すのは Read Model だけで、ディスク上のファイル本体には触れない。
     */
    public function resetState(?string $aggregateUuid = null): void
    {
        if ($aggregateUuid !== null) {
            $id = StudioResource::query()->where('uuid', $aggregateUuid)->value('id');
            StudioResourceFile::query()->where('resource_id', $id)->delete();
            StudioResourceAssignment::query()->where('resource_id', $id)->delete();
            StudioResourceComment::query()->where('resource_id', $id)->delete();
            DB::table('studio_article_materials')->where('article_id', $id)->delete();

            return;
        }

        // truncate で自動採番も戻し、登録イベント順に元と同じ id を振り直す。
        Schema::withoutForeignKeyConstraints(function () {
            StudioResourceFile::query()->truncate();
            StudioResourceAssignment::query()->truncate();
            StudioResourceComment::query()->truncate();
            DB::table('studio_article_materials')->truncate();
            StudioResource::query()->truncate();
        });
    }

    /** @param array<string, mixed> $attributes */
    private function update(ShouldBeStored $event, array $attributes): StudioResource
    {
        $resource = $this->resource($event)->writeable();
        $resource->fill([...$attributes, 'updated_at' => $event->createdAt()])->save();

        return $resource;
    }

    private function comment(string $commentId): StudioResourceComment
    {
        return StudioResourceComment::query()->where('comment_id', $commentId)->firstOrFail()->writeable();
    }

    private function resource(ShouldBeStored $event): StudioResource
    {
        return StudioResource::query()->where('uuid', $event->aggregateRootUuid())->firstOrFail();
    }
}
