<?php

namespace App\Studio;

use App\Studio\Events\ProjectCommentDeleted;
use App\Studio\Events\ProjectCommentEdited;
use App\Studio\Events\ProjectCommentPosted;
use App\Studio\Events\ProjectCreated;
use App\Studio\Events\ProjectDetailsUpdated;
use App\Studio\Exceptions\ResourceRuleViolation;
use Spatie\EventSourcing\AggregateRoots\AggregateRoot;

/**
 * Studio のプロジェクト一件の書き込みモデル。名前・概要と、プロジェクトへのコメントの経緯を持つ。
 * Resource の所属は Resource 側の Aggregate に記録し、ここでは扱わない。
 * 状態が変わらない操作はイベントを記録しない。プロジェクトの削除はしない。
 */
final class StudioProjectAggregate extends AggregateRoot
{
    public const NAME_MAX_LENGTH = 255;

    public const COMMENT_MAX_LENGTH = 5000;

    private bool $created = false;

    private string $name = '';

    private ?string $summary = null;

    /** @var array<string, array{body: string, deleted: bool}> コメント id => 本文と削除済みか */
    private array $comments = [];

    public function create(string $name, ?string $summary): static
    {
        if ($this->created) {
            throw ResourceRuleViolation::on('project', 'このプロジェクトは作成済みです。');
        }

        return $this->recordThat(new ProjectCreated($this->guardName($name), $this->normalizeSummary($summary)));
    }

    public function updateDetails(string $name, ?string $summary): static
    {
        $this->guardCreated();
        $name = $this->guardName($name);
        $summary = $this->normalizeSummary($summary);

        if ($name === $this->name && $summary === $this->summary) {
            return $this;
        }

        return $this->recordThat(new ProjectDetailsUpdated($name, $summary));
    }

    public function postComment(string $commentId, int $authorId, string $body): static
    {
        $this->guardCreated();

        if (isset($this->comments[$commentId])) {
            throw ResourceRuleViolation::on('comment', 'このコメントは投稿済みです。');
        }

        return $this->recordThat(new ProjectCommentPosted($commentId, $authorId, $this->guardBody($body)));
    }

    /** 進捗管理者なら誰でも編集できる。本文が変わらなければ記録しない。 */
    public function editComment(string $commentId, int $editorId, string $body): static
    {
        $comment = $this->visibleComment($commentId);
        $body = $this->guardBody($body);

        if ($body === $comment['body']) {
            return $this;
        }

        return $this->recordThat(new ProjectCommentEdited($commentId, $body, $editorId));
    }

    /** 論理削除。削除したコメントは編集も再削除もできない。 */
    public function deleteComment(string $commentId, int $actorId): static
    {
        $this->visibleComment($commentId);

        return $this->recordThat(new ProjectCommentDeleted($commentId, $actorId));
    }

    protected function applyProjectCreated(ProjectCreated $event): void
    {
        $this->created = true;
        $this->name = $event->name;
        $this->summary = $event->summary;
    }

    protected function applyProjectDetailsUpdated(ProjectDetailsUpdated $event): void
    {
        $this->name = $event->name;
        $this->summary = $event->summary;
    }

    protected function applyProjectCommentPosted(ProjectCommentPosted $event): void
    {
        $this->comments[$event->commentId] = ['body' => $event->body, 'deleted' => false];
    }

    protected function applyProjectCommentEdited(ProjectCommentEdited $event): void
    {
        $this->comments[$event->commentId]['body'] = $event->body;
    }

    protected function applyProjectCommentDeleted(ProjectCommentDeleted $event): void
    {
        $this->comments[$event->commentId]['deleted'] = true;
    }

    private function guardCreated(): void
    {
        if (! $this->created) {
            throw ResourceRuleViolation::on('project', 'プロジェクトが作成されていません。');
        }
    }

    /** @return array{body: string, deleted: bool} */
    private function visibleComment(string $commentId): array
    {
        $this->guardCreated();
        $comment = $this->comments[$commentId] ?? null;

        if ($comment === null || $comment['deleted']) {
            throw ResourceRuleViolation::on('comment', 'このコメントは見つかりません。削除済みの可能性があります。');
        }

        return $comment;
    }

    private function guardName(string $name): string
    {
        $name = trim($name);

        if ($name === '') {
            throw ResourceRuleViolation::on('name', '名前を入力してください。');
        }

        if (mb_strlen($name) > self::NAME_MAX_LENGTH) {
            throw ResourceRuleViolation::on('name', '名前は'.self::NAME_MAX_LENGTH.'文字以内で入力してください。');
        }

        return $name;
    }

    private function normalizeSummary(?string $summary): ?string
    {
        return $summary === null || trim($summary) === '' ? null : $summary;
    }

    private function guardBody(string $body): string
    {
        $body = trim($body);

        if ($body === '') {
            throw ResourceRuleViolation::on('body', 'コメントを入力してください。');
        }

        if (mb_strlen($body) > self::COMMENT_MAX_LENGTH) {
            throw ResourceRuleViolation::on('body', 'コメントは'.self::COMMENT_MAX_LENGTH.'文字以内で入力してください。');
        }

        return $body;
    }
}
