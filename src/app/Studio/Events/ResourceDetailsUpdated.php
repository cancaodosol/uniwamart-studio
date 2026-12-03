<?php

namespace App\Studio\Events;

use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

/** 更新後の URL と概要文を、変更しなかった項目も含めて保持する。 */
final class ResourceDetailsUpdated extends ShouldBeStored
{
    public function __construct(
        public ?string $url,
        public ?string $summary,
    ) {}
}
