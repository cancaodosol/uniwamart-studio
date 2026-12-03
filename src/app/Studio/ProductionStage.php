<?php

namespace App\Studio;

/** 依頼先を記録する制作工程。 */
enum ProductionStage: string
{
    case Recording = 'recording';
    case Photography = 'photography';
    case Writing = 'writing';
    case Editing = 'editing';
    case Review = 'review';

    public function label(): string
    {
        return match ($this) {
            self::Recording => '収録',
            self::Photography => '撮影',
            self::Writing => '執筆',
            self::Editing => '編集',
            self::Review => 'レビュー',
        };
    }
}
