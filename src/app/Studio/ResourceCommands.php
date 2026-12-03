<?php

namespace App\Studio;

use App\Models\StudioResource;
use App\Studio\Exceptions\ResourceRuleViolation;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Studio Resource の書き込み側の入口。判断は StudioResourceAggregate に任せる。
 * イベントの追記と同期 Projector による Read Model の更新は同じトランザクションで行い、
 * Aggregate が拒否した操作は入力項目ごとの ValidationException として返す。
 */
class ResourceCommands
{
    /** @param array{kind: string, url?: ?string, summary?: ?string, progress?: ?string} $input */
    public function register(array $input): StudioResource
    {
        $uuid = (string) Str::uuid();
        $progress = isset($input['progress']) ? ResourceProgress::from($input['progress']) : null;

        $this->handle($uuid, fn (StudioResourceAggregate $resource) => $resource->register(
            ResourceKind::from($input['kind']),
            $input['url'] ?? null,
            $input['summary'] ?? null,
            $progress,
        ));

        return StudioResource::query()->where('uuid', $uuid)->firstOrFail();
    }

    /** @param array{kind?: string, url?: ?string, summary?: ?string} $input */
    public function update(StudioResource $resource, array $input): void
    {
        $this->handle($resource->uuid, fn (StudioResourceAggregate $aggregate) => $aggregate->updateDetails(
            isset($input['kind']) ? ResourceKind::from($input['kind']) : null,
            Arr::only($input, ['url', 'summary']),
        ));
    }

    public function attach(string $articleId, int $materialId): void
    {
        $article = StudioResource::query()
            ->where('kind', ResourceKind::Article->value)
            ->findOrFail($articleId);
        $material = StudioResource::query()->find($materialId);

        if ($material === null) {
            throw ValidationException::withMessages(['material_id' => '登録済みの音声・動画・写真・原稿を選んでください。']);
        }

        $this->handle($article->uuid, fn (StudioResourceAggregate $aggregate) => $aggregate->attachMaterial(
            $material->uuid,
            $material->kind,
        ));
    }

    public function recordProgress(StudioResource $resource, ResourceProgress $progress): void
    {
        $this->handle($resource->uuid, fn (StudioResourceAggregate $aggregate) => $aggregate->recordProgress($progress));
    }

    public function setWaitingForRecording(StudioResource $resource, bool $waiting): void
    {
        $this->handle($resource->uuid, fn (StudioResourceAggregate $aggregate) => $aggregate->setWaitingForRecording($waiting));
    }

    /** @param array<string, ?string> $destinations 媒体の値 => 公開先 URL（省略可） */
    public function recordPublication(StudioResource $resource, ?string $plannedOn, ?string $publishedOn, array $destinations): void
    {
        $this->handle($resource->uuid, fn (StudioResourceAggregate $aggregate) => $aggregate->recordPublication(
            $plannedOn,
            $publishedOn,
            $destinations,
        ));
    }

    /** @param list<string> $assignees */
    public function recordStageAssignees(StudioResource $resource, ProductionStage $stage, array $assignees): void
    {
        $this->handle($resource->uuid, fn (StudioResourceAggregate $aggregate) => $aggregate->recordStageAssignees(
            $stage,
            $assignees,
        ));
    }

    /** @param Closure(StudioResourceAggregate): StudioResourceAggregate $decide */
    private function handle(string $uuid, Closure $decide): void
    {
        try {
            DB::transaction(fn () => $decide(StudioResourceAggregate::retrieve($uuid))->persist());
        } catch (ResourceRuleViolation $violation) {
            throw ValidationException::withMessages($violation->errors);
        }
    }
}
