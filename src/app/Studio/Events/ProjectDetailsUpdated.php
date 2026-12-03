<?php

namespace App\Studio\Events;

use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

/** 更新後の名前と概要を、変更しなかった項目も含めて保持する。 */
final class ProjectDetailsUpdated extends ShouldBeStored
{
    public function __construct(
        public string $name,
        public ?string $summary,
    ) {}
}
