<?php

namespace App\Models;

use App\Models\Projections\IntegerKeyProjection;
use App\Studio\PublicationMedium;

/** Resource の公開先（媒体と任意の URL）。日付や予約状況は Resource 側に一つだけ持つ。 */
class StudioResourceDestination extends IntegerKeyProjection
{
    public $timestamps = false;

    protected $fillable = ['resource_id', 'medium', 'url', 'position'];

    protected function casts(): array
    {
        return ['medium' => PublicationMedium::class];
    }
}
