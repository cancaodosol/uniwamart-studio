<?php

namespace App\Models;

use App\Studio\ResourceKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class StudioResource extends Model
{
    protected $fillable = ['kind', 'url', 'summary'];

    protected function casts(): array
    {
        return ['kind' => ResourceKind::class];
    }

    public function materials(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'studio_article_materials', 'article_id', 'material_id');
    }
}
