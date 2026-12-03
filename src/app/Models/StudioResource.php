<?php

namespace App\Models;

use App\Models\Projections\IntegerKeyProjection;
use App\Studio\PublicationMedium;
use App\Studio\ResourceKind;
use App\Studio\ResourceProgress;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** StudioResourceProjector が作る読み取り専用の Resource。書き込みは StudioResourceAggregate を通す。 */
class StudioResource extends IntegerKeyProjection
{
    protected $fillable = [
        'uuid', 'kind', 'project_id', 'name', 'url', 'manuscript_url', 'summary', 'progress', 'waiting_for_recording',
        'planned_on', 'published_on', 'publication_medium', 'publication_url', 'created_at', 'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'kind' => ResourceKind::class,
            'progress' => ResourceProgress::class,
            'waiting_for_recording' => 'boolean',
            'planned_on' => 'date',
            'published_on' => 'date',
            'publication_medium' => PublicationMedium::class,
        ];
    }

    /** 画面に出す呼び名。名前があれば種類と番号を添え、なければ種類と番号で呼ぶ。 */
    public function displayName(): string
    {
        $reference = $this->kind->label().' #'.$this->id;

        return $this->name === null ? $reference : $this->name.'（'.$reference.'）';
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(StudioProject::class, 'project_id');
    }

    public function materials(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'studio_article_materials', 'article_id', 'material_id');
    }

    /** 論理削除していないコメント。コメントのルートもこれで引くため、削除済みや他の Resource のコメントは 404 になる。 */
    public function comments(): HasMany
    {
        return $this->hasMany(StudioResourceComment::class, 'resource_id')->whereNull('deleted_at');
    }

    /** 画面に出すコメント。古い順に並べる。 */
    public function visibleComments(): HasMany
    {
        return $this->comments()->orderBy('id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(StudioResourceFile::class, 'resource_id')->orderBy('id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(StudioResourceAssignment::class, 'resource_id')->orderBy('position');
    }
}
