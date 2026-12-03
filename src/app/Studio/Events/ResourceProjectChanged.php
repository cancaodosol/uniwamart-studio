<?php

namespace App\Studio\Events;

use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

/** Resource の所属プロジェクトを変えた。projectUuid が null なら所属なし。 */
final class ResourceProjectChanged extends ShouldBeStored
{
    public function __construct(
        public ?string $projectUuid,
    ) {}
}
