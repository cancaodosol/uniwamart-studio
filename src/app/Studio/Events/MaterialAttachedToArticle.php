<?php

namespace App\Studio\Events;

use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

/** 記事の Aggregate に記録する。素材は別の Resource で、その UUID を参照する。 */
final class MaterialAttachedToArticle extends ShouldBeStored
{
    public function __construct(
        public string $materialUuid,
    ) {}
}
