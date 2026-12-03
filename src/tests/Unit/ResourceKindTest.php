<?php

namespace Tests\Unit;

use App\Studio\ResourceKind;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ResourceKindTest extends TestCase
{
    #[DataProvider('fieldCombinations')]
    public function test_only_fields_for_the_resource_kind_are_accepted(
        ResourceKind $kind, ?string $url, ?string $summary, array $errorFields,
    ): void {
        $this->assertSame($errorFields, array_keys($kind->fieldErrors($url, $summary)));
    }

    public static function fieldCombinations(): array
    {
        return [
            'audio without fields' => [ResourceKind::Audio, null, null, []],
            'video without fields' => [ResourceKind::Video, null, null, []],
            'photo folder' => [ResourceKind::Photo, 'https://example.org/folder', null, []],
            'drive folder' => [ResourceKind::Photo, 'https://drive.google.com/drive/folders/abc', null, []],
            'drive folder with an account selector in a blog editor field' => [
                ResourceKind::Article, 'https://DRIVE.GOOGLE.COM./drive/u/0/folders/abc?usp=sharing', null, ['url'],
            ],
            'drive folder path on another host' => [
                ResourceKind::Article, 'https://example.org/drive/folders/abc', null, [],
            ],
            'article editor' => [ResourceKind::Article, 'https://example.org/editor', null, []],
            'WordPress post editor under a site subdirectory with a dot segment' => [
                ResourceKind::Photo, 'https://example.org/site/wp-admin/./post.php?action=edit&post=123', null, ['url'],
            ],
            'photo folder with unrelated query parameters' => [
                ResourceKind::Photo, 'https://example.org/photos/folder?post=123&action=edit', null, [],
            ],
            'post path without the edit action' => [
                ResourceKind::Photo, 'https://example.org/wp-admin/post.php?post=123&view=edit', null, [],
            ],
            'WordPress post editor with encoded query names and values' => [
                ResourceKind::Photo, 'https://example.org/wp-admin/post.php?%70ost=0%3123&%61ction=%65dit', null, ['url'],
            ],
            'encoded separator inside an unrelated query value' => [
                ResourceKind::Photo, 'https://example.org/wp-admin/post.php?next=%26post%3D123%26action%3Dedit', null, [],
            ],
            'similar path on a different host' => [ResourceKind::Article, 'https://example.org/spreadsheets/d/abc/edit', null, []],
            'draft fields' => [ResourceKind::Draft, 'https://docs.google.com/document/d/abc/edit', '概要', []],
            'workspace document' => [ResourceKind::Draft, 'https://docs.google.com/a/example.org/document/u/0/d/abc/edit', null, []],
            'blank draft fields' => [ResourceKind::Draft, null, null, []],
            'video URL and summary' => [ResourceKind::Video, 'https://example.org/video', '概要', ['url']],
            'photo summary' => [ResourceKind::Photo, null, '概要', []],
            'audio summary' => [ResourceKind::Audio, null, '概要', []],
            'different Google file type' => [ResourceKind::Draft, 'https://docs.google.com/spreadsheets/d/abc/edit', null, ['url']],
            'spreadsheet in photo folder field' => [ResourceKind::Photo, 'https://docs.google.com/spreadsheets/d/abc/edit', null, ['url']],
            'spreadsheet in blog editor field' => [ResourceKind::Article, 'https://docs.google.com/spreadsheets/d/abc/edit', null, ['url']],
            'workspace document in photo folder field' => [ResourceKind::Photo, 'https://docs.google.com/a/example.org/document/u/0/d/abc/edit', null, ['url']],
            'presentation in blog editor field' => [ResourceKind::Article, 'https://DOCS.GOOGLE.COM./presentation/d/abc/edit', null, ['url']],
            'different host' => [ResourceKind::Draft, 'https://example.org/document/d/abc/edit', null, ['url']],
            'parent segment in a blog editor URL' => [
                ResourceKind::Photo, 'https://example.org/blog/old/../edit/1', null, ['url'],
            ],
            'encoded dot segment in a Drive folder URL' => [
                ResourceKind::Article, 'https://drive.google.com/drive/%2E/folders/abc', null, ['url'],
            ],
            'encoded parent segment in a document URL' => [
                ResourceKind::Draft, 'https://docs.google.com/document/old/.%2e/d/abc/edit', null, [],
            ],
            'parent segment above the root and trailing dot segment in an editor URL' => [
                ResourceKind::Photo, 'https://example.org/../editor/.', null, ['url'],
            ],
            'encoded slash within a path segment' => [
                ResourceKind::Photo, 'https://example.org/blog%2Fedit/1', null, [],
            ],
            'dot segment in a WordPress post editor URL' => [
                ResourceKind::Photo, 'https://example.org/wp-admin/./post.php?post=123&action=edit', null, ['url'],
            ],
        ];
    }
}
