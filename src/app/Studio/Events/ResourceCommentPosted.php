<?php

namespace App\Studio\Events;

use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

/** Resource にコメントを投稿した。authorId は投稿したユーザーの id。 */
final class ResourceCommentPosted extends ShouldBeStored
{
    public function __construct(
        public string $commentId,
        public int $authorId,
        public string $body,
    ) {}
}
