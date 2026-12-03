<?php

namespace App\Models;

use App\Models\Projections\IntegerKeyProjection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Resource へのコメント。deleted_at があるものは論理削除済みで、画面には出さない。 */
class StudioResourceComment extends IntegerKeyProjection
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'resource_id', 'comment_id', 'author_id', 'body', 'created_at',
        'edited_at', 'edited_by', 'deleted_at', 'deleted_by',
    ];

    protected function casts(): array
    {
        return ['edited_at' => 'datetime', 'deleted_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by');
    }
}
