<?php

namespace App\Studio\Events;

use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

/** 保存に成功したファイルを Resource に追加する。ファイル本体は disk の path にある。 */
final class ResourceFileAttached extends ShouldBeStored
{
    public function __construct(
        public string $fileId,
        public string $type,
        public string $disk,
        public string $path,
        public string $originalName,
        public string $mimeType,
        public int $size,
    ) {}
}
