<?php

namespace App\Studio\Events;

use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

final class ResourceRenamed extends ShouldBeStored
{
    public function __construct(
        public string $name,
    ) {}
}
