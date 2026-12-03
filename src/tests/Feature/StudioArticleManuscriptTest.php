<?php

namespace Tests\Feature;

use App\Models\StudioResource;
use App\Studio\Exceptions\ResourceRuleViolation;
use App\Studio\ResourceCommands;
use App\Studio\ResourceKind;
use App\Studio\StudioResourceAggregate;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StudioArticleManuscriptTest extends TestCase
{
    use RefreshDatabase;

    private const DOCUMENT = 'https://docs.google.com/document/d/draft-a/edit';

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsStudioManager();
    }

    public function test_an_article_keeps_a_manuscript_url_of_any_service_separately_from_the_blog_editor(): void
    {
        $this->get(route('studio.resources.create', 'article'))->assertOk()
            ->assertSee('name="manuscript_url"', false)->assertSee('name="summary"', false);
        $this->get(route('studio.resources.create', 'audio'))->assertOk()->assertDontSee('name="manuscript_url"', false);

        $notion = 'https://www.notion.so/example/winter-feature-123';
        $article = $this->register('article', ['url' => 'https://example.org/blog/edit/1', 'manuscript_url' => $notion]);

        $this->assertSame([$notion], $this->nodeValues($this->get($article), '//a[@id="manuscript-url"]/@href'));
        $this->assertDatabaseHas('studio_resources', [
            'id' => basename($article), 'url' => 'https://example.org/blog/edit/1', 'manuscript_url' => $notion,
        ]);
        $this->assertSame(1, DB::table('stored_events')->where('event_class', 'studio_article_manuscript_url_recorded')->count());

        $this->patch($article, ['manuscript_url' => self::DOCUMENT])->assertRedirect($article)->assertSessionHasNoErrors();
        $this->assertSame([self::DOCUMENT], $this->nodeValues($this->get($article), '//a[@id="manuscript-url"]/@href'));

        // 同じ値の保存ではイベントを記録しない。
        $this->patch($article, ['manuscript_url' => self::DOCUMENT])->assertSessionHasNoErrors();
        $this->assertSame(2, DB::table('stored_events')->where('event_class', 'studio_article_manuscript_url_recorded')->count());

        $this->patch($article, ['manuscript_url' => ''])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('studio_resources', ['id' => basename($article), 'manuscript_url' => null]);
    }

    public function test_a_manuscript_url_must_be_a_web_url_on_an_article(): void
    {
        $store = route('studio.resources.store');

        $this->postJson($store, ['name' => '記事', 'kind' => 'article', 'manuscript_url' => 'javascript:alert(1)'])
            ->assertUnprocessable()->assertJsonValidationErrors('manuscript_url');
        $this->postJson($store, ['name' => '写真', 'kind' => 'photo', 'manuscript_url' => self::DOCUMENT])
            ->assertUnprocessable()->assertJsonValidationErrors('manuscript_url');
        $this->assertDatabaseCount('studio_resources', 0);

        $audio = $this->register('audio');
        $this->patchJson($audio, ['name' => '新しい名前', 'manuscript_url' => self::DOCUMENT])
            ->assertUnprocessable()->assertJsonValidationErrors('manuscript_url');
        $this->assertDatabaseHas('studio_resources', ['id' => basename($audio), 'name' => '取材メモ', 'manuscript_url' => null]);
    }

    public function test_drafts_are_no_longer_offered_as_materials(): void
    {
        $draft = $this->legacyDraft('旧原稿', self::DOCUMENT, '概要');
        $audio = $this->register('audio');
        $article = $this->register('article');

        $this->assertSame(['', basename($audio)], $this->nodeValues($this->get($article), '//select[@name="material_id"]/option/@value'));
        $this->post($article.'/materials', ['material_id' => $draft->id])->assertSessionHasErrors('material_id');
        $this->assertDatabaseCount('studio_article_materials', 0);
    }

    public function test_a_draft_linked_to_one_article_is_folded_into_it_and_retired(): void
    {
        $article = StudioResource::query()->find(basename($this->register('article', ['url' => 'https://example.org/blog/edit/1'])));
        $draft = $this->legacyDraft('冬の特集 原稿', self::DOCUMENT, "取材の概要\n2 行目");
        $this->link($article, $draft);
        $draftUrl = route('studio.resources.show', $draft);

        $this->artisan('studio:fold-drafts-into-articles')
            ->expectsOutput('1 件の原稿を記事へ移しました。')->assertSuccessful();

        $this->assertDatabaseHas('studio_resources', [
            'id' => $article->id, 'url' => 'https://example.org/blog/edit/1', 'manuscript_url' => self::DOCUMENT, 'summary' => "取材の概要\n2 行目",
        ]);
        $this->assertDatabaseMissing('studio_resources', ['id' => $draft->id]);
        $this->assertDatabaseCount('studio_article_materials', 0);
        $this->get($draftUrl)->assertNotFound();
        $this->assertSame(1, DB::table('stored_events')->where('event_class', 'studio_resource_retired')->count());

        // 廃止した原稿は以降の変更を受け付けない。
        $this->expectsRuleViolation(fn () => StudioResourceAggregate::retrieve($draft->uuid)->rename('復活')->persist());

        // 何度実行しても同じ結果になり、再生しても Read Model は変わらない。
        $this->artisan('studio:fold-drafts-into-articles')->expectsOutput('移す原稿はありません。')->assertSuccessful();
        $before = DB::table('studio_resources')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
        Artisan::call('event-sourcing:replay', ['--no-interaction' => true]);
        $this->assertSame($before, DB::table('studio_resources')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all());
        $this->assertDatabaseCount('studio_article_materials', 0);
    }

    public function test_unclear_drafts_are_reported_and_can_be_folded_or_retired_one_by_one(): void
    {
        $articleA = $this->article('記事 A');
        $articleB = $this->article('記事 B', manuscriptUrl: 'https://example.org/other-manuscript');
        $articleC = $this->article('記事 C');

        $unlinked = $this->legacyDraft('紐付けなし', self::DOCUMENT, null);
        $shared = $this->legacyDraft('2 記事で共有', self::DOCUMENT, null);
        $this->link($articleA, $shared);
        $this->link($articleC, $shared);
        $conflicting = $this->legacyDraft('記事側に別の URL', self::DOCUMENT, null);
        $this->link($articleB, $conflicting);

        $this->artisan('studio:fold-drafts-into-articles')
            ->expectsOutput('0 件の原稿を記事へ移しました。')
            ->expectsTable(['原稿', '名前', '理由'], [
                ['#'.$unlinked->id, $unlinked->displayName(), 'どの記事にも紐付いていません'],
                ['#'.$shared->id, $shared->displayName(), '複数の記事（#'.$articleA->id.'、#'.$articleC->id.'）に紐付いています'],
                ['#'.$conflicting->id, $conflicting->displayName(), '記事 #'.$articleB->id.' に別の原稿 URL が登録されています'],
            ])
            ->assertSuccessful();
        $this->assertDatabaseCount('studio_resources', 6);

        $this->artisan('studio:fold-drafts-into-articles', ['--draft' => $conflicting->id, '--article' => $articleB->id])
            ->expectsOutput('記事 #'.$articleB->id.' に別の原稿 URL が登録されています。記事を編集してから、もう一度実行してください。')
            ->assertFailed();
        $this->artisan('studio:fold-drafts-into-articles', ['--draft' => $shared->id])->assertExitCode(2);
        $this->artisan('studio:fold-drafts-into-articles', ['--draft' => $articleA->id, '--retire-only' => true])->assertFailed();

        $this->artisan('studio:fold-drafts-into-articles', ['--draft' => $shared->id, '--article' => $articleC->id])->assertSuccessful();
        $this->artisan('studio:fold-drafts-into-articles', ['--draft' => $unlinked->id, '--retire-only' => true])->assertSuccessful();

        $this->assertDatabaseHas('studio_resources', ['id' => $articleC->id, 'manuscript_url' => self::DOCUMENT]);
        $this->assertDatabaseHas('studio_resources', ['id' => $articleA->id, 'manuscript_url' => null]);
        $this->assertDatabaseMissing('studio_resources', ['id' => $shared->id]);
        $this->assertDatabaseMissing('studio_resources', ['id' => $unlinked->id]);
        $this->assertDatabaseHas('studio_resources', ['id' => $conflicting->id, 'kind' => 'draft']);
    }

    public function test_an_article_with_several_drafts_is_left_for_a_manual_choice(): void
    {
        $article = $this->article('記事');
        $first = $this->legacyDraft('原稿 1', self::DOCUMENT, null);
        $second = $this->legacyDraft('原稿 2', 'https://docs.google.com/document/d/draft-b/edit', null);
        $this->link($article, $first);
        $this->link($article, $second);

        $this->artisan('studio:fold-drafts-into-articles')->expectsOutput('0 件の原稿を記事へ移しました。')->assertSuccessful();
        $this->assertDatabaseHas('studio_resources', ['id' => $article->id, 'manuscript_url' => null]);

        $this->artisan('studio:fold-drafts-into-articles', ['--draft' => $second->id, '--article' => $article->id])->assertSuccessful();
        $this->artisan('studio:fold-drafts-into-articles', ['--draft' => $first->id, '--retire-only' => true])->assertSuccessful();

        $this->assertDatabaseHas('studio_resources', ['id' => $article->id, 'manuscript_url' => 'https://docs.google.com/document/d/draft-b/edit']);
        $this->assertSame(0, StudioResource::query()->where('kind', 'draft')->count());
    }

    private function register(string $kind, array $fields = []): string
    {
        return $this->post(route('studio.resources.store'), ['name' => '取材メモ', 'kind' => $kind, ...$fields])
            ->assertRedirect()->assertSessionHasNoErrors()->headers->get('Location');
    }

    private function article(string $name, ?string $manuscriptUrl = null): StudioResource
    {
        return app(ResourceCommands::class)->register(['kind' => 'article', 'name' => $name, 'manuscript_url' => $manuscriptUrl]);
    }

    /** 原稿は新しく登録できないため、廃止前に登録された原稿をイベントで用意する。 */
    private function legacyDraft(string $name, ?string $url, ?string $summary): StudioResource
    {
        $uuid = (string) Str::uuid();
        StudioResourceAggregate::retrieve($uuid)->importLegacy(ResourceKind::Draft, $url, $summary)->rename($name)->persist();

        return StudioResource::query()->where('uuid', $uuid)->firstOrFail();
    }

    private function link(StudioResource $article, StudioResource $draft): void
    {
        StudioResourceAggregate::retrieve($article->uuid)->attachMaterial($draft->uuid, ResourceKind::Draft, legacy: true)->persist();
    }

    private function expectsRuleViolation(callable $action): void
    {
        try {
            $action();
            $this->fail('廃止した Resource への変更が受け付けられました。');
        } catch (ResourceRuleViolation $violation) {
            $this->assertSame(['resource' => 'この Resource は廃止済みです。'], $violation->errors);
        }
    }

    private function nodeValues(TestResponse $response, string $expression): array
    {
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $nodes = (new DOMXPath($document))->query($expression);

        return array_map(fn ($node) => trim($node->nodeValue), iterator_to_array($nodes));
    }
}
