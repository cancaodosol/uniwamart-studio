<?php

namespace App\Studio\Events;

use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

/**
 * Resource 単位の公開予定日・公開実績日と公開先（媒体と任意の URL）を丸ごと置き換える。
 * 日付は Y-m-d。公開先には日付や予約状況を持たせない。
 */
final class PublicationInfoRecorded extends ShouldBeStored
{
    /** @param list<array{medium: string, url: ?string}> $destinations */
    public function __construct(
        public ?string $plannedOn,
        public ?string $publishedOn,
        public array $destinations,
    ) {}
}
