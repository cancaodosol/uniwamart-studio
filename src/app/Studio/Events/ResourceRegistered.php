<?php

namespace App\Studio\Events;

use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

final class ResourceRegistered extends ShouldBeStored
{
    public function __construct(
        public string $kind,
        public ?string $url,
        public ?string $summary,
    ) {}
}
