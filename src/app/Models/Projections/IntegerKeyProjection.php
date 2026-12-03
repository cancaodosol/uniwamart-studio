<?php

namespace App\Models\Projections;

use Spatie\EventSourcing\Projections\Projection;

/**
 * Projector 以外からの書き込みを拒む Read Model。
 * Studio の URL は自動採番の id を使うため、Projection の既定（uuid 主キー）を id に戻す。
 */
abstract class IntegerKeyProjection extends Projection
{
    public function getKeyName()
    {
        return 'id';
    }

    public function getKeyType()
    {
        return 'int';
    }

    public function getIncrementing()
    {
        return true;
    }

    public function getRouteKeyName()
    {
        return 'id';
    }
}
