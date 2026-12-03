<?php

namespace App\Studio\Events;

use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

/** 記事の原稿（Google ドキュメントなど）の URL。null は原稿 URL を消したことを表す。 */
final class ArticleManuscriptUrlRecorded extends ShouldBeStored
{
    public function __construct(
        public ?string $url,
    ) {}
}
