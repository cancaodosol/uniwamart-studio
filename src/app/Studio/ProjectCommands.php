<?php

namespace App\Studio;

use App\Models\StudioProject;
use App\Models\StudioProjectComment;
use App\Studio\Exceptions\ResourceRuleViolation;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Studio プロジェクトの書き込み側の入口。判断は StudioProjectAggregate に任せる。
 * イベントの追記と同期 Projector による Read Model の更新は同じトランザクションで行い、
 * Aggregate が拒否した操作は入力項目ごとの ValidationException として返す。
 */
class ProjectCommands
{
    public function create(string $name, ?string $summary): StudioProject
    {
        $uuid = (string) Str::uuid();
        $this->handle($uuid, fn (StudioProjectAggregate $project) => $project->create($name, $summary));

        return StudioProject::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function update(StudioProject $project, string $name, ?string $summary): void
    {
        $this->handle($project->uuid, fn (StudioProjectAggregate $aggregate) => $aggregate->updateDetails($name, $summary));
    }

    public function postComment(StudioProject $project, int $authorId, string $body): void
    {
        $commentId = (string) Str::uuid();
        $this->handle($project->uuid, fn (StudioProjectAggregate $aggregate) => $aggregate->postComment($commentId, $authorId, $body));
    }

    public function editComment(StudioProject $project, StudioProjectComment $comment, int $editorId, string $body): void
    {
        $this->handle($project->uuid, fn (StudioProjectAggregate $aggregate) => $aggregate->editComment($comment->comment_id, $editorId, $body));
    }

    public function deleteComment(StudioProject $project, StudioProjectComment $comment, int $actorId): void
    {
        $this->handle($project->uuid, fn (StudioProjectAggregate $aggregate) => $aggregate->deleteComment($comment->comment_id, $actorId));
    }

    /** @param Closure(StudioProjectAggregate): StudioProjectAggregate $decide */
    private function handle(string $uuid, Closure $decide): void
    {
        try {
            DB::transaction(fn () => $decide(StudioProjectAggregate::retrieve($uuid))->persist());
        } catch (ResourceRuleViolation $violation) {
            throw ValidationException::withMessages($violation->errors);
        }
    }
}
