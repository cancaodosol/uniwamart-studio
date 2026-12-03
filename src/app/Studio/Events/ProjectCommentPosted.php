<?php

namespace App\Studio\Events;

use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

/** プロジェクトにコメントを投稿した。authorId は投稿したユーザーの id。 */
final class ProjectCommentPosted extends ShouldBeStored
{
    public function __construct(
        public string $commentId,
        public int $authorId,
        public string $body,
    ) {}
}
