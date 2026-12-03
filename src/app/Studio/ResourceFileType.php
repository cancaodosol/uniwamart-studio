<?php

namespace App\Studio;

/**
 * Studio に保存できるファイルの種類と、その対応形式・容量上限。
 * PHP の upload_max_filesize（64M）と post_max_size（128M）、nginx の client_max_body_size を超えない値にする。
 */
enum ResourceFileType: string
{
    case Audio = 'audio';
    case Photo = 'photo';

    public function label(): string
    {
        return match ($this) {
            self::Audio => '音声ファイル',
            self::Photo => '写真',
        };
    }

    /** @return list<string> */
    public function extensions(): array
    {
        return match ($this) {
            self::Audio => ['mp3', 'm4a', 'aac', 'wav', 'ogg'],
            self::Photo => ['jpg', 'jpeg', 'png', 'webp'],
        };
    }

    /**
     * ファイルの中身から判定した MIME タイプとして受け付ける値。
     * m4a は環境により audio/mp4・audio/x-m4a・video/mp4 と判定される。
     *
     * @return list<string>
     */
    public function mimeTypes(): array
    {
        return match ($this) {
            self::Audio => [
                'audio/mpeg', 'audio/mp3', 'audio/mp4', 'audio/x-m4a', 'audio/m4a', 'video/mp4',
                'audio/aac', 'audio/x-aac', 'audio/x-hx-aac-adts',
                'audio/wav', 'audio/x-wav', 'audio/wave', 'audio/vnd.wave', 'audio/ogg', 'application/ogg',
            ],
            self::Photo => ['image/jpeg', 'image/png', 'image/webp'],
        };
    }

    public function maxKilobytes(): int
    {
        return match ($this) {
            self::Audio => 150 * 1024,
            self::Photo => 20 * 1024,
        };
    }

    public function accept(): string
    {
        return implode(',', array_map(fn (string $extension) => '.'.$extension, $this->extensions()));
    }

    public function description(): string
    {
        return implode(' / ', $this->extensions()).'、1 ファイル '.intdiv($this->maxKilobytes(), 1024).'MB まで';
    }
}
