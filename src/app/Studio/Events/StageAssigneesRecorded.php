<?php

namespace App\Studio\Events;

use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

/** 一つの工程の依頼先を置き換える。他の工程の依頼先には作用しない。 */
final class StageAssigneesRecorded extends ShouldBeStored
{
    /** @param list<string> $assignees */
    public function __construct(
        public string $stage,
        public array $assignees,
    ) {}
}
