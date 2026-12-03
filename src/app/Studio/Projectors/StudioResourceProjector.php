<?php

namespace App\Studio\Projectors;

use App\Models\StudioResource;
use App\Models\StudioResourceAssignment;
use App\Models\StudioResourceDestination;
use App\Studio\Events\MaterialAttachedToArticle;
use App\Studio\Events\PublicationInfoRecorded;
use App\Studio\Events\RecordingWaitCleared;
use App\Studio\Events\RecordingWaitMarked;
use App\Studio\Events\ResourceDetailsUpdated;
use App\Studio\Events\ResourceProgressRecorded;
use App\Studio\Events\ResourceRegistered;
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
            'url' => $event->url,
            'summary' => $event->summary,
            'updated_at' => $event->createdAt(),
        ])->save();
    }

    public function onResourceDetailsUpdated(ResourceDetailsUpdated $event): void
    {
        $this->update($event, ['url' => $event->url, 'summary' => $event->summary]);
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
        $resource = $this->update($event, [
            'planned_on' => $event->plannedOn,
            'published_on' => $event->publishedOn,
        ]);

        StudioResourceDestination::query()->where('resource_id', $resource->id)->delete();

        foreach ($event->destinations as $position => $destination) {
            StudioResourceDestination::new()->writeable()->create([
                'resource_id' => $resource->id,
                'medium' => $destination['medium'],
                'url' => $destination['url'],
                'position' => $position,
            ]);
        }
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

    /** event-sourcing:replay の前に呼ばれる。特定の Aggregate の再生では、その子レコードだけを消す。 */
    public function resetState(?string $aggregateUuid = null): void
    {
        if ($aggregateUuid !== null) {
            $id = StudioResource::query()->where('uuid', $aggregateUuid)->value('id');
            StudioResourceAssignment::query()->where('resource_id', $id)->delete();
            StudioResourceDestination::query()->where('resource_id', $id)->delete();
            DB::table('studio_article_materials')->where('article_id', $id)->delete();

            return;
        }

        // truncate で自動採番も戻し、登録イベント順に元と同じ id を振り直す。
        Schema::withoutForeignKeyConstraints(function () {
            StudioResourceAssignment::query()->truncate();
            StudioResourceDestination::query()->truncate();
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

    private function resource(ShouldBeStored $event): StudioResource
    {
        return StudioResource::query()->where('uuid', $event->aggregateRootUuid())->firstOrFail();
    }
}
