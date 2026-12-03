<?php

namespace Tests\Feature;

use App\Models\StudioResourceComment;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StudioResourceCommentTest extends TestCase
{
    use RefreshDatabase;

    private const BODIES = '//ol[@id="comment-list"]/li/p[contains(@class, "comment-body")]';

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = $this->actingAsStudioManager();
    }

    #[DataProvider('kinds')]
    public function test_every_kind_has_a_summary(string $kind): void
    {
        $this->get(route('studio.resources.create', $kind))->assertOk()->assertSee('name="summary"', false);

        $resource = $this->register($kind, ['summary' => "1 行目\n2 行目"]);
        $this->assertSame(["1 行目\n2 行目"], $this->nodeValues($this->get($resource), '//p[@id="resource-summary"]', collapse: false));

        $this->get(route('studio.resources.edit', basename($resource)))->assertOk()->assertSee('1 行目');
        $this->patch($resource, ['summary' => ''])->assertRedirect($resource)->assertSessionHasNoErrors();
        $this->assertSame(['未登録'], $this->nodeValues($this->get($resource), '//p[@id="resource-summary"]'));
    }

    public static function kinds(): array
    {
        return ['音声' => ['audio'], '動画' => ['video'], '写真' => ['photo'], '記事' => ['article']];
    }

    #[DataProvider('kinds')]
    public function test_comments_can_be_posted_on_every_kind_and_are_shown_oldest_first(string $kind): void
    {
        $resource = $this->register($kind);
        $this->get($resource)->assertOk()->assertSee('コメントはまだありません。');

        $this->post($resource.'/comments', ['body' => "  1 件目\n2 行目 "])->assertRedirect($resource.'#comments')->assertSessionHasNoErrors();
        $this->post($resource.'/comments', ['body' => '2 件目'])->assertSessionHasNoErrors();

        $detail = $this->get($resource);
        $this->assertSame(["1 件目\n2 行目", '2 件目'], $this->nodeValues($detail, self::BODIES, collapse: false));
        $this->assertSame([$this->manager->name, $this->manager->name], $this->nodeValues($detail, '//span[contains(@class, "comment-author")]'));
    }

    public function test_a_comment_must_have_a_body_within_the_limit(): void
    {
        $audio = $this->register('audio');

        $this->from($audio)->post($audio.'/comments', ['body' => ' '])->assertRedirect($audio)->assertSessionHasErrors('body');
        $this->postJson($audio.'/comments', ['body' => str_repeat('あ', 5001)])->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->assertDatabaseCount('studio_resource_comments', 0);
    }

    public function test_any_studio_manager_can_edit_and_soft_delete_a_comment(): void
    {
        $article = $this->register('article');
        $this->post($article.'/comments', ['body' => '最初の本文']);
        $this->post($article.'/comments', ['body' => '消すコメント']);
        [$edited, $deleted] = StudioResourceComment::query()->orderBy('id')->get()->all();

        $this->patch($article.'/comments/'.$edited->id, ['body' => '最初の本文'])->assertSessionHasNoErrors();
        $this->assertSame(0, DB::table('stored_events')->where('event_class', 'studio_resource_comment_edited')->count());

        $other = $this->actingAsStudioManager();
        $this->travelTo('2026-12-04 09:15:00');
        $this->patch($article.'/comments/'.$edited->id, ['body' => '新しい本文'])->assertRedirect($article.'#comment-'.$edited->id);
        $this->delete($article.'/comments/'.$deleted->id)->assertRedirect($article.'#comments');

        $detail = $this->get($article);
        $this->assertSame(['新しい本文'], $this->nodeValues($detail, self::BODIES));
        $this->assertSame(['（編集済み 2026-12-04 09:15）'], $this->nodeValues($detail, '//span[contains(@class, "comment-edited")]'));
        $detail->assertDontSee('消すコメント');
        $this->assertDatabaseHas('studio_resource_comments', ['id' => $edited->id, 'body' => '新しい本文', 'edited_by' => $other->id]);
        $this->assertDatabaseHas('studio_resource_comments', ['id' => $deleted->id, 'body' => '消すコメント', 'deleted_by' => $other->id]);

        // 削除済みのコメントや、他の Resource 経由のコメントは操作できない。
        $this->patch($article.'/comments/'.$deleted->id, ['body' => '復活'])->assertNotFound();
        $this->delete($article.'/comments/'.$deleted->id)->assertNotFound();
        $audio = $this->register('audio');
        $this->patch($audio.'/comments/'.$edited->id, ['body' => '書き換え'])->assertNotFound();
        $this->assertDatabaseHas('studio_resource_comments', ['id' => $edited->id, 'body' => '新しい本文']);
    }

    public function test_only_studio_managers_can_comment(): void
    {
        $audio = $this->register('audio');
        $this->post($audio.'/comments', ['body' => 'コメント']);
        $comment = StudioResourceComment::query()->firstOrFail();

        $this->actingAs(User::factory()->create());
        $this->post($audio.'/comments', ['body' => '書き込み'])->assertForbidden();
        $this->patch($audio.'/comments/'.$comment->id, ['body' => '書き換え'])->assertForbidden();
        $this->delete($audio.'/comments/'.$comment->id)->assertForbidden();

        $this->assertDatabaseCount('studio_resource_comments', 1);
        $this->assertDatabaseHas('studio_resource_comments', ['id' => $comment->id, 'body' => 'コメント', 'deleted_at' => null]);
    }

    public function test_replaying_events_rebuilds_comments(): void
    {
        $audio = $this->register('audio');
        $this->post($audio.'/comments', ['body' => '1']);
        $this->post($audio.'/comments', ['body' => '2']);
        $comments = StudioResourceComment::query()->orderBy('id')->get();
        $this->patch($audio.'/comments/'.$comments[0]->id, ['body' => '1 改']);
        $this->delete($audio.'/comments/'.$comments[1]->id);

        $snapshot = fn () => DB::table('studio_resource_comments')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
        $before = $snapshot();
        Artisan::call('event-sourcing:replay', ['--no-interaction' => true]);

        $this->assertSame($before, $snapshot());
    }

    private function register(string $kind, array $fields = []): string
    {
        return $this->post(route('studio.resources.store'), ['name' => '取材メモ', 'kind' => $kind, ...$fields])
            ->assertRedirect()->assertSessionHasNoErrors()->headers->get('Location');
    }

    private function nodeValues(TestResponse $response, string $expression, bool $collapse = true): array
    {
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $nodes = (new DOMXPath($document))->query($expression);

        return array_map(
            fn ($node) => $collapse ? trim(preg_replace('/\s+/u', ' ', $node->nodeValue)) : trim($node->nodeValue),
            iterator_to_array($nodes),
        );
    }
}
