<?php

namespace App\Studio;

enum ResourceKind: string
{
    case Audio = 'audio';
    case Video = 'video';
    case Photo = 'photo';
    case Draft = 'draft';
    case Article = 'article';

    public function label(): string
    {
        return match ($this) {
            self::Audio => '音声',
            self::Video => '動画',
            self::Photo => '写真',
            self::Draft => '原稿',
            self::Article => '記事',
        };
    }

    public function urlLabel(): ?string
    {
        return match ($this) {
            self::Photo => '撮影フォルダ URL',
            self::Draft => 'Google ドキュメントのリンク',
            self::Article => 'ブログ編集画面 URL',
            self::Audio, self::Video => null,
        };
    }

    public function hasSummary(): bool
    {
        return $this === self::Draft || $this === self::Article;
    }

    /**
     * 新しく登録できる種類か。原稿は廃止し、記事の「原稿 URL」で扱う。
     * 過去のイベントを再生できるよう、原稿の値そのものは残している。
     */
    public function isRegistrable(): bool
    {
        return $this !== self::Draft;
    }

    /** @return list<self> */
    public static function registrable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $kind) => $kind->isRegistrable()));
    }

    /** 制作進捗と公開情報を記録する種類か。写真・原稿は依頼先だけを記録する。 */
    public function tracksProduction(): bool
    {
        return $this->progressOptions() !== [];
    }

    /** @return list<ResourceProgress> */
    public function progressOptions(): array
    {
        return match ($this) {
            self::Audio, self::Video => [
                ResourceProgress::RecordingPlanned, ResourceProgress::Recorded, ResourceProgress::Editing,
                ResourceProgress::MaterialComplete, ResourceProgress::Scheduled, ResourceProgress::Published,
            ],
            self::Article => [
                ResourceProgress::Draft, ResourceProgress::Editing, ResourceProgress::InReview,
                ResourceProgress::ReviewOk, ResourceProgress::Scheduled, ResourceProgress::Published,
            ],
            self::Photo, self::Draft => [],
        };
    }

    public function allowsProgress(ResourceProgress $progress): bool
    {
        return in_array($progress, $this->progressOptions(), true);
    }

    /** Studio にファイルを保存できる種類なら、その種類のファイル。写真は撮影単位で複数の写真を持つ。 */
    public function fileType(): ?ResourceFileType
    {
        return match ($this) {
            self::Audio => ResourceFileType::Audio,
            self::Photo => ResourceFileType::Photo,
            self::Video, self::Draft, self::Article => null,
        };
    }

    /** 記事の担当者が手動で付け外しする「収録待ち」を持つ種類か。 */
    public function canWaitForRecording(): bool
    {
        return $this === self::Article;
    }

    /** @return array<string, string> */
    public function fieldErrors(?string $url, ?string $summary): array
    {
        $errors = [];

        if ($url !== null && ($urlError = $this->urlError($url)) !== null) {
            $errors['url'] = $urlError;
        }

        if ($summary !== null && ! $this->hasSummary()) {
            $errors['summary'] = '概要文を登録できるのは記事のみです。';
        }

        return $errors;
    }

    private function urlError(string $url): ?string
    {
        $label = $this->urlLabel();
        if ($label === null) {
            return 'この種類には URL を登録できません。';
        }

        $parts = parse_url($url);
        $host = strtolower(rtrim($parts['host'] ?? '', '.'));
        $path = self::normalizePath($parts['path'] ?? '');
        $googleEditor = self::googleEditorType($host, $path);

        if ($this === self::Draft) {
            return $googleEditor === 'document' ? null : 'Google ドキュメントのリンクを入力してください。';
        }

        // Photo folders and blog editors can be hosted by any service.
        $hasDifferentPurpose = $googleEditor !== null || match ($this) {
            self::Photo => preg_match('~^/(?:editor/?$|blog/edit/[^/]+(?:/|$))~', $path)
                || self::isWordPressPostEditUrl($path, $parts['query'] ?? ''),
            self::Article => ($host === 'drive.google.com' && preg_match('~^/drive/(?:u/[0-9]+/)?folders/[^/]+(?:/|$)~', $path))
                || preg_match('~^/(?:photos/)?folders?(?:[-/][^/]+)?/?$~', $path),
        };

        return $hasDifferentPurpose ? $label.' を入力してください。' : null;
    }

    private static function normalizePath(string $path): string
    {
        $segments = explode('/', $path);
        $lastIndex = array_key_last($segments);
        $normalized = [];

        foreach ($segments as $index => $segment) {
            // Browsers treat percent-encoded dots as dot segments in HTTP(S) paths.
            $decoded = rawurldecode($segment);
            if ($decoded !== '.' && $decoded !== '..') {
                $normalized[] = $segment;

                continue;
            }

            // The first empty segment represents the root of the absolute path.
            if ($decoded === '..' && count($normalized) > 1) {
                array_pop($normalized);
            }

            if ($index === $lastIndex) {
                $normalized[] = '';
            }
        }

        return implode('/', $normalized);
    }

    private static function isWordPressPostEditUrl(string $path, string $query): bool
    {
        if (! str_ends_with($path, '/wp-admin/post.php')) {
            return false;
        }

        $parameters = [];
        foreach (explode('&', $query) as $pair) {
            [$name, $value] = array_pad(explode('=', $pair, 2), 2, '');
            $name = urldecode($name);

            if ($name === 'post' || $name === 'action') {
                $parameters[$name] = urldecode($value);
            }
        }

        return ($parameters['action'] ?? null) === 'edit'
            && preg_match('~\A0*[1-9][0-9]*\z~', $parameters['post'] ?? '') === 1;
    }

    private static function googleEditorType(string $host, string $path): ?string
    {
        if ($host !== 'docs.google.com'
            || ! preg_match('~^/(?:a/[^/]+/)?(document|spreadsheets|presentation|forms|drawings)/(?:u/[0-9]+/)?d/[^/]+~', $path, $matches)) {
            return null;
        }

        return $matches[1];
    }
}
