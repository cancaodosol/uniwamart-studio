<?php

namespace App\Studio\Events;

use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

/** プロジェクトを作成した。名前は前後の空白を除いた値、概要は空なら null。 */
final class ProjectCreated extends ShouldBeStored
{
    public function __construct(
        public string $name,
        public ?string $summary,
    ) {}
}
