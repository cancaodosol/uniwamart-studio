<?php

namespace App\Studio\Projectors;

use App\Models\StudioProject;
use App\Models\StudioProjectComment;
use App\Studio\Events\ProjectCommentDeleted;
use App\Studio\Events\ProjectCommentEdited;
use App\Studio\Events\ProjectCommentPosted;
use App\Studio\Events\ProjectCreated;
use App\Studio\Events\ProjectDetailsUpdated;
use Illuminate\Support\Facades\Schema;
use Spatie\EventSourcing\EventHandlers\Projectors\Projector;
use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

/**
 * プロジェクトのイベントから一覧・詳細画面用の Read Model を作る。同期で実行する。
 * プロジェクトの更新日時は、名前・概要の変更とコメントの投稿・編集・削除で進める。
 */
class StudioProjectProjector extends Projector
{
    public function onProjectCreated(ProjectCreated $event): void
    {
        StudioProject::new()->writeable()->create([
            'uuid' => $event->aggregateRootUuid(),
            'name' => $event->name,
            'summary' => $event->summary,
            'created_at' => $event->createdAt(),
            'updated_at' => $event->createdAt(),
        ]);
    }

    public function onProjectDetailsUpdated(ProjectDetailsUpdated $event): void
    {
        $this->touch($event, ['name' => $event->name, 'summary' => $event->summary]);
    }

    public function onProjectCommentPosted(ProjectCommentPosted $event): void
    {
        $project = $this->touch($event);

        StudioProjectComment::new()->writeable()->create([
            'project_id' => $project->id,
            'comment_id' => $event->commentId,
            'author_id' => $event->authorId,
            'body' => $event->body,
            'created_at' => $event->createdAt(),
        ]);
    }

    public function onProjectCommentEdited(ProjectCommentEdited $event): void
    {
        $this->touch($event);
        $this->comment($event->commentId)->fill([
            'body' => $event->body,
            'edited_at' => $event->createdAt(),
            'edited_by' => $event->editorId,
        ])->save();
    }

    public function onProjectCommentDeleted(ProjectCommentDeleted $event): void
    {
        $this->touch($event);
        $this->comment($event->commentId)->fill([
            'deleted_at' => $event->createdAt(),
            'deleted_by' => $event->deletedBy,
        ])->save();
    }

    /** event-sourcing:replay の前に呼ばれる。特定のプロジェクトの再生では、そのコメントだけを消す。 */
    public function resetState(?string $aggregateUuid = null): void
    {
        if ($aggregateUuid !== null) {
            $id = StudioProject::query()->where('uuid', $aggregateUuid)->value('id');
            StudioProjectComment::query()->where('project_id', $id)->delete();

            return;
        }

        // 作成イベント順に元と同じ id を振り直すため、自動採番も戻す。Resource の所属（project_id）はその id を指す。
        Schema::withoutForeignKeyConstraints(function () {
            StudioProjectComment::query()->truncate();
            StudioProject::query()->truncate();
        });
    }

    /** @param array<string, mixed> $attributes */
    private function touch(ShouldBeStored $event, array $attributes = []): StudioProject
    {
        $project = StudioProject::query()->where('uuid', $event->aggregateRootUuid())->firstOrFail()->writeable();
        $project->fill([...$attributes, 'updated_at' => $event->createdAt()])->save();

        return $project;
    }

    private function comment(string $commentId): StudioProjectComment
    {
        return StudioProjectComment::query()->where('comment_id', $commentId)->firstOrFail()->writeable();
    }
}
