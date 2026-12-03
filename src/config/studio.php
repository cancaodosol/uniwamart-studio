<?php

return [
    // Studio に保存した音声・写真を置くディスク。公開 URL を持たない非公開のディスクにする。
    'files_disk' => env('STUDIO_FILES_DISK', 'local'),
];
