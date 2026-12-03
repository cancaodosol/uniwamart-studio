<?php

namespace Tests\Feature;

use App\Models\StudioResource;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StudioResourceNameTest extends TestCase
{
    use RefreshDatabase;

    private const ROWS = '//table[@id="resource-list"]/tbody/tr';

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsStudioManager();
    }

    public function test_a_resource_is_registered_with_a_name_shown_on_the_list_and_detail(): void
    {
        $this->get(route('studio.resources.create', 'audio'))->assertOk()->assertSee('name="name"', false);

        $audio = $this->register('audio', '  第1回 収録  ');
        $id = basename($audio);

        $detail = $this->get($audio)->assertOk();
        $this->assertSame(['第1回 収録'], $this->nodeValues($detail, '//h1'));
        $this->assertSame(['音声 #'.$id], $this->nodeValues($detail, '//p[@id="resource-reference"]'));
        $this->assertSame(['第1回 収録（音声 #'.$id.'） | Studio'], $this->nodeValues($detail, '//title'));
        $index = $this->get(route('studio.resources.index'));
        $this->assertSame(['第1回 収録'], $this->nodeValues($index, self::ROWS.'/td[1]/a'));
        $this->assertSame(['音声'], $this->nodeValues($index, self::ROWS.'/td[2]'));
    }

    public function test_a_name_is_required_and_limited_when_registering(): void
    {
        $form = route('studio.resources.create', 'photo');

        $this->from($form)->post(route('studio.resources.store'), ['kind' => 'photo', 'name' => '   '])
            ->assertRedirect($form)->assertSessionHasErrors('name');
        $this->postJson(route('studio.resources.store'), ['kind' => 'photo'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson(route('studio.resources.store'), ['kind' => 'photo', 'name' => str_repeat('あ', 256)])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertDatabaseCount('studio_resources', 0);

        $this->register('photo', str_repeat('あ', 255));
        $this->assertDatabaseCount('studio_resources', 1);
    }

    public function test_every_kind_can_be_renamed_without_changing_its_other_fields(): void
    {
        $audio = $this->register('audio', '仮の名前');
        $edit = route('studio.resources.edit', basename($audio));
        $this->get($audio)->assertOk()->assertSee('href="'.$edit.'"', false);
        $this->get($edit)->assertOk()->assertSee('value="仮の名前"', false);

        $this->patch($audio, ['name' => '第2回 収録'])->assertRedirect($audio)->assertSessionHasNoErrors();
        $this->assertSame(['第2回 収録'], $this->nodeValues($this->get($audio), '//h1'));

        $editor = 'https://example.org/blog/edit/1';
        $manuscript = 'https://docs.google.com/document/d/draft-a/edit';
        $article = $this->register('article', '記事', ['url' => $editor, 'manuscript_url' => $manuscript, 'summary' => '概要']);
        $this->patch($article, ['name' => '記事 改訂版'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('studio_resources', [
            'id' => basename($article), 'name' => '記事 改訂版', 'url' => $editor, 'manuscript_url' => $manuscript, 'summary' => '概要',
        ]);
    }

    public function test_a_name_cannot_be_cleared_and_an_invalid_edit_saves_nothing(): void
    {
        $article = $this->register('article', '冬の特集', ['url' => 'https://example.org/blog/edit/1']);
        $edit = route('studio.resources.edit', basename($article));

        $this->from($edit)->patch($article, ['name' => ''])->assertRedirect($edit)->assertSessionHasErrors('name');
        $this->from($edit)->patch($article, ['name' => '新しい名前', 'url' => 'https://docs.google.com/spreadsheets/d/a/edit'])
            ->assertRedirect($edit)->assertSessionHasErrors('url');

        $this->assertDatabaseHas('studio_resources', [
            'id' => basename($article), 'name' => '冬の特集', 'url' => 'https://example.org/blog/edit/1',
        ]);
    }

    public function test_the_same_name_can_be_used_by_several_resources(): void
    {
        $audio = $this->register('audio', '第1回');
        $article = $this->register('article', '第1回');

        $index = $this->get(route('studio.resources.index'));
        $this->assertSame(['第1回', '第1回'], $this->nodeValues($index, self::ROWS.'/td[1]/a'));
        $this->assertEqualsCanonicalizing([$audio, $article], $this->nodeValues($index, self::ROWS.'/td[1]/a/@href'));
    }

    public function test_articles_show_material_names_in_the_linked_list_and_choices(): void
    {
        $audio = $this->register('audio', 'インタビュー音声');
        $article = $this->register('article', '特集記事');
        $label = 'インタビュー音声（音声 #'.basename($audio).'）';

        $this->assertSame([$label], $this->nodeValues($this->get($article), '//select[@name="material_id"]/option[@value != ""]'));

        $this->post($article.'/materials', ['material_id' => basename($audio)])->assertSessionHasNoErrors();
        $this->assertSame(['音声 インタビュー音声 #'.basename($audio)], $this->nodeValues($this->get($article), '//ul[@id="linked-materials"]/li/a'));
    }

    public function test_resources_registered_before_names_existed_can_be_named_later(): void
    {
        DB::table('studio_resources')->insert(['id' => 7, 'kind' => 'video', 'url' => null, 'summary' => null]);
        $this->artisan('studio:import-legacy-resources')->assertSuccessful();

        $video = route('studio.resources.show', 7);
        $this->assertSame(['名前未設定'], $this->nodeValues($this->get($video), '//h1'));
        $this->assertSame(['名前未設定'], $this->nodeValues($this->get(route('studio.resources.index')), self::ROWS.'/td[1]/a'));

        $this->patch($video, ['name' => '過去の動画'])->assertRedirect($video)->assertSessionHasNoErrors();
        $this->assertSame(['過去の動画'], $this->nodeValues($this->get($video), '//h1'));
    }

    public function test_version_1_registration_events_without_a_name_are_replayed(): void
    {
        $uuid = (string) Str::uuid();
        DB::table('stored_events')->insert([
            'aggregate_uuid' => $uuid,
            'aggregate_version' => 1,
            'event_version' => 1,
            'event_class' => 'studio_resource_registered',
            'event_properties' => json_encode(['kind' => 'audio', 'url' => null, 'summary' => null]),
            'meta_data' => json_encode(['aggregate-root-uuid' => $uuid, 'created-at' => now()->toIso8601String()]),
            'created_at' => now(),
        ]);

        Artisan::call('event-sourcing:replay', ['--no-interaction' => true]);

        $resource = StudioResource::query()->where('uuid', $uuid)->firstOrFail();
        $this->assertNull($resource->name);

        $url = route('studio.resources.show', $resource);
        $this->patch($url, ['name' => '名前を付けた音声'])->assertSessionHasNoErrors();
        $this->assertSame(['名前を付けた音声'], $this->nodeValues($this->get($url), '//h1'));
    }

    private function register(string $kind, string $name, array $fields = []): string
    {
        return $this->post(route('studio.resources.store'), ['kind' => $kind, 'name' => $name, ...$fields])
            ->assertRedirect()->assertSessionHasNoErrors()->headers->get('Location');
    }

    private function nodeValues(TestResponse $response, string $expression): array
    {
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $nodes = (new DOMXPath($document))->query($expression);

        return array_map(fn ($node) => trim(preg_replace('/\s+/u', ' ', $node->nodeValue)), iterator_to_array($nodes));
    }
}
