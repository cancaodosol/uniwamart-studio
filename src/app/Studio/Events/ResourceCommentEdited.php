<?php

namespace App\Studio\Events;

use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

/** コメントの本文を変えた。進捗管理者なら誰でも編集できるため、編集したユーザーも残す。 */
final class ResourceCommentEdited extends ShouldBeStored
{
    public function __construct(
        public string $commentId,
        public string $body,
        public int $editorId,
    ) {}
}
