<?php

namespace App\Studio;

/** 公開先の媒体。予約・公開の実行は各媒体で行い、Studio は結果だけを記録する。 */
enum PublicationMedium: string
{
    case Blog = 'blog';
    case YouTube = 'youtube';
    case Podcast = 'podcast';
    case Instagram = 'instagram';

    public function label(): string
    {
        return match ($this) {
            self::Blog => 'ブログ',
            self::YouTube => 'YouTube',
            self::Podcast => 'Podcast',
            self::Instagram => 'Instagram',
        };
    }
}
