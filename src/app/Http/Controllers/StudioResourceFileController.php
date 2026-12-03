<?php

namespace App\Http\Controllers;

use App\Models\StudioResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudioResourceFileController extends Controller
{
    /** 保存済みのファイル本体をブラウザで開く。Range 要求に応じるので音声の途中から再生できる。 */
    public function show(StudioResource $resource, string $file): BinaryFileResponse
    {
        $saved = $resource->files()->where('file_id', $file)->firstOrFail();
        $storage = Storage::disk($saved->disk);

        abort_unless($storage->exists($saved->path), 404);

        $response = response()->file($storage->path($saved->path), [
            'Content-Type' => $saved->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
        $response->setContentDisposition(
            'inline',
            $saved->original_name,
            Str::ascii(pathinfo($saved->path, PATHINFO_BASENAME)),
        );

        return $response;
    }
}
