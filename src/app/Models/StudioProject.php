<?php

namespace App\Models;

use App\Models\Projections\IntegerKeyProjection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** StudioProjectProjector が作る読み取り専用のプロジェクト。書き込みは StudioProjectAggregate を通す。 */
class StudioProject extends IntegerKeyProjection
{
    protected $fillable = ['uuid', 'name', 'summary', 'created_at', 'updated_at'];

    public function resources(): HasMany
    {
        return $this->hasMany(StudioResource::class, 'project_id');
    }

    /**
     * 論理削除していないコメント。コメントのルート（/projects/{project}/comments/{comment}）もこれで引くため、
     * 削除済みのコメントや他のプロジェクトのコメントは 404 になる。
     */
    public function comments(): HasMany
    {
        return $this->hasMany(StudioProjectComment::class, 'project_id')->whereNull('deleted_at');
    }

    /** 画面に出すコメント。古い順に並べ、経緯を上から読めるようにする。 */
    public function visibleComments(): HasMany
    {
        return $this->comments()->orderBy('id');
    }
}
