<?php

namespace App\Models;

use App\Models\Projections\IntegerKeyProjection;
use App\Studio\ProductionStage;

/** 工程ごとの依頼先。名前の記録であり、User や Studio の権限とは結び付かない。 */
class StudioResourceAssignment extends IntegerKeyProjection
{
    public $timestamps = false;

    protected $fillable = ['resource_id', 'stage', 'assignee', 'position'];

    protected function casts(): array
    {
        return ['stage' => ProductionStage::class];
    }
}
