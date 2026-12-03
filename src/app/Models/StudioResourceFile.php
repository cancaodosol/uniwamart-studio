<?php

namespace App\Models;

use App\Models\Projections\IntegerKeyProjection;
use App\Studio\ResourceFileType;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Studio に保存した音声・写真。本体は非公開ディスクにあり、権限を確認するルート経由でだけ開ける。 */
class StudioResourceFile extends IntegerKeyProjection
{
    public const UPDATED_AT = null;

    protected $fillable = ['resource_id', 'file_id', 'type', 'disk', 'path', 'original_name', 'mime_type', 'size', 'created_at'];

    protected function casts(): array
    {
        return ['type' => ResourceFileType::class, 'size' => 'integer'];
    }

    public function resource(): BelongsTo
    {
        return $this->belongsTo(StudioResource::class, 'resource_id');
    }

    public function humanSize(): string
    {
        return $this->size >= 1024 * 1024
            ? number_format($this->size / 1024 / 1024, 1).' MB'
            : number_format(max(1, intdiv($this->size, 1024))).' KB';
    }
}
