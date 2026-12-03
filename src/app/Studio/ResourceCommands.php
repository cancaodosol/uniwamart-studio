<?php

namespace App\Studio;

use App\Models\StudioProject;
use App\Models\StudioResource;
use App\Models\StudioResourceComment;
use App\Studio\Exceptions\ResourceRuleViolation;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Studio Resource の書き込み側の入口。判断は StudioResourceAggregate に任せる。
 * イベントの追記と同期 Projector による Read Model の更新は同じトランザクションで行い、
 * Aggregate が拒否した操作は入力項目ごとの ValidationException として返す。
 */
class ResourceCommands
{
    /** @param array{kind: string, name: string, project_id?: ?int, url?: ?string, manuscript_url?: ?string, summary?: ?string, progress?: ?string} $input */
    public function register(array $input): StudioResource
    {
        $uuid = (string) Str::uuid();
        $progress = isset($input['progress']) ? ResourceProgress::from($input['progress']) : null;
        $projectUuid = $this->projectUuid($input['project_id'] ?? null);

        $this->handle($uuid, fn (StudioResourceAggregate $resource) => $resource->register(
            ResourceKind::from($input['kind']),
            $input['name'],
            $input['url'] ?? null,
            $input['summary'] ?? null,
            $progress,
            $input['manuscript_url'] ?? null,
            $projectUuid,
        ));

        return StudioResource::query()->where('uuid', $uuid)->firstOrFail();
    }

    /**
     * 名前・URL・原稿 URL・概要文の変更を一度に保存する。どれかが拒否されれば何も保存しない。
     *
     * @param  array{kind?: string, name?: string, project_id?: ?int, url?: ?string, manuscript_url?: ?string, summary?: ?string}  $input
     */
    public function update(StudioResource $resource, array $input): void
    {
        $projectUuid = array_key_exists('project_id', $input) ? $this->projectUuid($input['project_id']) : null;

        $this->handle($resource->uuid, function (StudioResourceAggregate $aggregate) use ($input, $projectUuid) {
            if (array_key_exists('project_id', $input)) {
                $aggregate->changeProject($projectUuid);
            }

            if (array_key_exists('name', $input)) {
                $aggregate->rename($input['name']);
            }

            if (array_key_exists('manuscript_url', $input)) {
                $aggregate->recordManuscriptUrl($input['manuscript_url']);
            }

            return $aggregate->updateDetails(
                isset($input['kind']) ? ResourceKind::from($input['kind']) : null,
                Arr::only($input, ['url', 'summary']),
            );
        });
    }

    public function attach(string $articleId, int $materialId): void
    {
        $article = StudioResource::query()
            ->where('kind', ResourceKind::Article->value)
            ->findOrFail($articleId);
        $material = StudioResource::query()->find($materialId);

        if ($material === null) {
            throw ValidationException::withMessages(['material_id' => '登録済みの音声・動画・写真を選んでください。']);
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

    public function recordPublication(StudioResource $resource, ?string $plannedOn, ?string $publishedOn, ?PublicationMedium $medium, ?string $url): void
    {
        $this->handle($resource->uuid, fn (StudioResourceAggregate $aggregate) => $aggregate->recordPublication(
            $plannedOn,
            $publishedOn,
            $medium,
            $url,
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

    /**
     * ファイル本体を非公開ディスクに置いてから、Aggregate に追加を記録させる。
     * 1 件でも置けない、または記録できなければ、今回置いた本体をすべて消して何も保存しない。
     *
     * @param  list<UploadedFile>  $uploads
     */
    public function attachFiles(StudioResource $resource, array $uploads): int
    {
        $type = $resource->kind->fileType();
        $disk = config('studio.files_disk');
        $storage = null;
        $stored = [];

        try {
            $storage = Storage::disk($disk);

            foreach ($uploads as $upload) {
                $fileId = (string) Str::uuid();
                $path = $storage->putFileAs(
                    'studio/resources/'.$resource->uuid,
                    $upload,
                    $fileId.'.'.strtolower($upload->getClientOriginalExtension()),
                );

                if ($path === false) {
                    throw new RuntimeException($upload->getClientOriginalName().' を保存先に書き込めませんでした。');
                }

                $stored[] = [
                    'fileId' => $fileId,
                    'type' => $type,
                    'disk' => $disk,
                    'path' => $path,
                    'originalName' => $upload->getClientOriginalName(),
                    'mimeType' => $upload->getMimeType() ?? 'application/octet-stream',
                    'size' => $upload->getSize(),
                ];
            }

            $this->handle($resource->uuid, fn (StudioResourceAggregate $aggregate) => $aggregate->attachFiles($stored));
        } catch (Throwable $exception) {
            $storage?->delete(array_column($stored, 'path'));

            if ($exception instanceof ValidationException) {
                throw $exception;
            }

            // 保存先や記録の障害は原因を記録したうえで、利用者には保存されなかったことだけを伝える。
            report($exception);

            throw ValidationException::withMessages([
                'files' => 'ファイルを保存できませんでした。今回選んだファイルは保存していません。時間をおいてもう一度お試しください。',
            ]);
        }

        return count($stored);
    }

    public function postComment(StudioResource $resource, int $authorId, string $body): void
    {
        $commentId = (string) Str::uuid();
        $this->handle($resource->uuid, fn (StudioResourceAggregate $aggregate) => $aggregate->postComment($commentId, $authorId, $body));
    }

    public function editComment(StudioResource $resource, StudioResourceComment $comment, int $editorId, string $body): void
    {
        $this->handle($resource->uuid, fn (StudioResourceAggregate $aggregate) => $aggregate->editComment($comment->comment_id, $editorId, $body));
    }

    public function deleteComment(StudioResource $resource, StudioResourceComment $comment, int $actorId): void
    {
        $this->handle($resource->uuid, fn (StudioResourceAggregate $aggregate) => $aggregate->deleteComment($comment->comment_id, $actorId));
    }

    /** 選ばれたプロジェクトの uuid。null は所属なし。存在しないプロジェクトは入力エラーにする。 */
    private function projectUuid(int|string|null $projectId): ?string
    {
        if ($projectId === null || $projectId === '') {
            return null;
        }

        return StudioProject::query()->whereKey((int) $projectId)->value('uuid')
            ?? throw ValidationException::withMessages(['project_id' => '選択できるプロジェクトを指定してください。']);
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
