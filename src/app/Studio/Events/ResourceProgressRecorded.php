<?php

namespace App\Studio\Events;

use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

final class ResourceProgressRecorded extends ShouldBeStored
{
    public function __construct(
        public string $progress,
    ) {}
}
