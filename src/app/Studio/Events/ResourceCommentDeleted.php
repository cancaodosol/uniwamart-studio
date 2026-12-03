<?php

namespace App\Studio\Events;

use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

/** コメントを論理削除した。本文は履歴と Read Model に残し、画面には出さない。 */
final class ResourceCommentDeleted extends ShouldBeStored
{
    public function __construct(
        public string $commentId,
        public int $deletedBy,
    ) {}
}
