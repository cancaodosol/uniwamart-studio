<?php

namespace App\Studio\Events;

use Spatie\EventSourcing\Attributes\EventVersion;
use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

/**
 * v2 で name を追加した。v1（名前導入前）のイベントは name を持たず null として読む。
 */
#[EventVersion(2)]
final class ResourceRegistered extends ShouldBeStored
{
    public function __construct(
        public string $kind,
        public ?string $url,
        public ?string $summary,
        public ?string $name = null,
    ) {}
}
