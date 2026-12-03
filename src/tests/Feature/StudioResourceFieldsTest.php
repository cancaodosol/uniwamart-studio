<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StudioResourceFieldsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsStudioManager();
    }

    public function test_list_displays_the_full_saved_summary(): void
    {
        $summary = str_repeat('a', 160).'z';

        $this->post(route('studio.resources.store'), ['name' => '取材メモ', 'kind' => 'draft', 'summary' => $summary])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->get(route('studio.resources.index'))->assertOk()->assertSee($summary);
    }

    public function test_long_draft_summaries_can_be_saved_and_updated_without_changing_the_link(): void
    {
        $url = 'https://docs.google.com/document/d/draft-a/edit';
        $summary = str_repeat('概要文', 8000);
        $updated = $summary.'の追記';

        $detail = $this->post(route('studio.resources.store'), [
            'name' => '取材メモ', 'kind' => 'draft', 'url' => $url, 'summary' => $summary,
        ])->assertRedirect()->assertSessionHasNoErrors()->headers->get('Location');

        $this->get($detail)->assertOk()->assertSee($summary);
        $this->patch($detail, ['summary' => $updated])->assertRedirect($detail)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('studio_resources', [
            'id' => basename($detail), 'kind' => 'draft', 'url' => $url, 'summary' => $updated,
        ]);
        $this->get($detail)->assertOk()->assertSee('href="'.$url.'"', false)->assertSee($updated);
        $this->get(route('studio.resources.index'))->assertOk()->assertSee($updated);
    }

    #[DataProvider('resourceUrls')]
    public function test_long_urls_can_be_saved_and_updated(string $kind, string $baseUrl): void
    {
        $url = $baseUrl.'#'.str_repeat('a', 2048 - strlen($baseUrl));
        $updated = $url.'b';

        $detail = $this->post(route('studio.resources.store'), ['name' => '取材メモ', 'kind' => $kind, 'url' => $url])
            ->assertRedirect()->assertSessionHasNoErrors()->headers->get('Location');

        $this->get($detail)->assertOk()->assertSee('href="'.$url.'"', false);
        $this->patch($detail, ['url' => $updated])->assertRedirect($detail)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('studio_resources', ['id' => basename($detail), 'kind' => $kind, 'url' => $updated]);
        $this->get($detail)->assertOk()->assertSee('href="'.$updated.'"', false);
        $this->get(route('studio.resources.index'))->assertOk()->assertSee('href="'.$updated.'"', false);
    }

    public static function resourceUrls(): array
    {
        return [
            'photo folder' => ['photo', 'https://example.org/photos/folder-a'],
            'Google document' => ['draft', 'https://docs.google.com/document/d/draft-a/edit'],
            'blog editor' => ['article', 'https://example.org/blog/edit/1'],
        ];
    }

    #[DataProvider('urlsWithDotSegments')]
    public function test_a_url_with_dot_segments_is_saved_and_displayed_as_entered(string $kind, string $url): void
    {
        $detail = $this->post(route('studio.resources.store'), ['name' => '取材メモ', 'kind' => $kind, 'url' => $url])
            ->assertRedirect()->assertSessionHasNoErrors()->headers->get('Location');
        $this->get($detail)->assertOk()->assertSee('href="'.$url.'"', false);

        $updated = $url.'?source=studio';
        $this->patch($detail, ['url' => $updated])->assertRedirect($detail)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('studio_resources', ['id' => basename($detail), 'url' => $updated]);
        $this->get($detail)->assertOk()->assertSee('href="'.$updated.'"', false);
        $this->get(route('studio.resources.index'))->assertOk()->assertSee('href="'.$updated.'"', false);
    }

    public static function urlsWithDotSegments(): array
    {
        return [
            'photo folder' => ['photo', 'https://drive.google.com/drive/./folders/abc'],
            'Google document' => ['draft', 'https://docs.google.com/document/./d/draft-a/edit'],
            'blog editor' => ['article', 'https://example.org/blog/./edit/1'],
        ];
    }

    public function test_a_google_drive_folder_can_be_saved_for_a_photo_but_not_an_article(): void
    {
        $folder = 'https://drive.google.com/drive/folders/abc';
        $editor = 'https://example.org/blog/edit/1';
        $store = route('studio.resources.store');

        $this->postJson($store, ['name' => '取材メモ', 'kind' => 'article', 'url' => $folder])
            ->assertUnprocessable()->assertJsonValidationErrors('url');
        $this->assertDatabaseCount('studio_resources', 0);

        $photo = $this->post($store, ['name' => '取材メモ', 'kind' => 'photo', 'url' => $folder])
            ->assertRedirect()->assertSessionHasNoErrors()->headers->get('Location');
        $this->get($photo)->assertOk()->assertSee('href="'.$folder.'"', false);

        $article = $this->post($store, ['name' => '取材メモ', 'kind' => 'article', 'url' => $editor])
            ->assertRedirect()->assertSessionHasNoErrors()->headers->get('Location');
        $this->patchJson($article, ['url' => $folder])
            ->assertUnprocessable()->assertJsonValidationErrors('url');
        $this->assertDatabaseHas('studio_resources', ['id' => basename($article), 'url' => $editor]);
        $this->get($article)->assertOk()->assertSee('href="'.$editor.'"', false);
    }

    #[DataProvider('wordPressPostEditUrls')]
    public function test_a_wordpress_post_edit_url_can_be_saved_for_an_article(string $url): void
    {
        $detail = $this->post(route('studio.resources.store'), [
            'name' => '取材メモ', 'kind' => 'article', 'url' => $url,
        ])->assertRedirect()->assertSessionHasNoErrors()->headers->get('Location');

        $this->assertDatabaseHas('studio_resources', ['id' => basename($detail), 'url' => $url]);
        $this->get($detail)->assertOk()->assertSee('href="'.e($url).'"', false);
    }

    public static function wordPressPostEditUrls(): iterable
    {
        yield 'standard' => ['https://example.org/wp-admin/post.php?post=123&action=edit'];
        yield 'encoded post ID' => ['https://example.org/wp-admin/post.php?post=%3123&action=edit'];
    }

    #[DataProvider('wrongPurposeUrls')]
    public function test_a_wrong_purpose_url_is_rejected_without_changing_saved_data(string $kind, string $validUrl, string $wrongUrl): void
    {
        $store = route('studio.resources.store');

        $this->postJson($store, ['name' => '取材メモ', 'kind' => $kind, 'url' => $wrongUrl])
            ->assertUnprocessable()->assertJsonValidationErrors('url');
        $this->assertDatabaseCount('studio_resources', 0);

        $detail = $this->post($store, ['name' => '取材メモ', 'kind' => $kind, 'url' => $validUrl])
            ->assertRedirect()->assertSessionHasNoErrors()->headers->get('Location');
        $this->patchJson($detail, ['url' => $wrongUrl])
            ->assertUnprocessable()->assertJsonValidationErrors('url');
        $this->assertDatabaseHas('studio_resources', ['id' => basename($detail), 'url' => $validUrl]);
        $this->get($detail)->assertOk()->assertSee('href="'.$validUrl.'"', false);

        $this->patch($detail, ['url' => ''])->assertRedirect($detail)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('studio_resources', ['id' => basename($detail), 'url' => null]);
    }

    public static function wrongPurposeUrls(): iterable
    {
        $urls = self::resourceUrls();

        foreach ($urls as $purpose => [$kind, $validUrl]) {
            yield 'spreadsheet in '.$purpose => [$kind, $validUrl, 'https://docs.google.com/spreadsheets/d/abc/edit'];
        }

        yield 'blog editor in photo folder field' => [...$urls['photo folder'], $urls['blog editor'][1]];
        foreach (self::wordPressPostEditUrls() as $form => [$url]) {
            yield 'WordPress post editor in photo folder field ('.$form.')' => [...$urls['photo folder'], $url];
        }
        yield 'photo folder in blog editor field' => [...$urls['blog editor'], $urls['photo folder'][1]];

        $dotSegmentUrls = self::urlsWithDotSegments();
        yield 'blog editor with a dot segment in photo folder field' => [...$urls['photo folder'], $dotSegmentUrls['blog editor'][1]];
        yield 'Drive folder with a dot segment in blog editor field' => [...$urls['blog editor'], $dotSegmentUrls['photo folder'][1]];
        yield 'document with a dot segment in photo folder field' => [...$urls['photo folder'], $dotSegmentUrls['Google document'][1]];
        yield 'document with a dot segment in blog editor field' => [...$urls['blog editor'], $dotSegmentUrls['Google document'][1]];
    }
}
