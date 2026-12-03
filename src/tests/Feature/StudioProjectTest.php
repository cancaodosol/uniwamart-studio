<?php

namespace Tests\Feature;

use App\Models\StudioProject;
use App\Models\StudioProjectComment;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StudioProjectTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = $this->actingAsStudioManager();
    }

    // Rule: プロジェクトの名前は必須である

    public function test_a_project_cannot_be_created_with_a_blank_name(): void
    {
        $form = route('studio.projects.create');

        $this->from($form)->post(route('studio.projects.store'), ['name' => '   ', 'summary' => '概要'])
            ->assertRedirect($form)->assertSessionHasErrors('name');
        $this->postJson(route('studio.projects.store'), ['name' => str_repeat('あ', 256)])
            ->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('studio_projects', 0);
        $this->assertSame(0, DB::table('stored_events')->count());
    }

    public function test_a_project_is_created_and_edited_with_a_trimmed_name_and_an_optional_summary(): void
    {
        $this->get(route('studio.projects.index'))->assertOk()->assertSee('プロジェクトはまだありません。');
        $this->get(route('studio.projects.create'))->assertOk()->assertSee('name="name"', false)->assertSee('name="summary"', false);

        $project = $this->createProject('  冬の特集  ');
        $this->assertSame(['冬の特集'], $this->nodeValues($this->get($project), '//h1'));
        $this->assertSame(['未登録'], $this->nodeValues($this->get($project), '//p[@id="project-summary"]'));

        $summary = "土鍋で炊くごはんの特集。\n1 月公開予定。";
        $edit = route('studio.projects.edit', basename($project));
        $this->get($edit)->assertOk()->assertSee('value="冬の特集"', false);
        $this->patch($project, ['name' => '冬の特集 2027', 'summary' => $summary])->assertRedirect($project)->assertSessionHasNoErrors();

        $this->assertSame(['冬の特集 2027'], $this->nodeValues($this->get($project), '//h1'));
        $this->assertDatabaseHas('studio_projects', ['id' => basename($project), 'name' => '冬の特集 2027', 'summary' => $summary]);

        // 変更のない保存はイベントを記録しない。空白だけの名前には変えられない。
        $this->patch($project, ['name' => '冬の特集 2027', 'summary' => $summary])->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('stored_events')->where('event_class', 'studio_project_details_updated')->count());
        $this->from($edit)->patch($project, ['name' => ' ', 'summary' => ''])->assertRedirect($edit)->assertSessionHasErrors('name');

        // 概要は空に戻せる。同じ名前のプロジェクトも作れる。
        $this->patch($project, ['name' => '冬の特集 2027', 'summary' => ''])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('studio_projects', ['id' => basename($project), 'summary' => null]);
        $this->createProject('冬の特集 2027');
        $this->assertSame(2, StudioProject::query()->where('name', '冬の特集 2027')->count());
    }

    public function test_the_project_list_shows_name_resource_count_and_update_time(): void
    {
        $this->travelTo('2026-12-03 10:00:00');
        $a = $this->createProject('A');
        $this->registerResource('audio', ['project_id' => basename($a)]);
        $this->registerResource('article', ['project_id' => basename($a)]);
        $this->travelTo('2026-12-03 11:30:00');
        $this->createProject('B');

        $list = $this->get(route('studio.projects.index'))->assertOk();
        $this->assertSame(['B', 'A'], $this->nodeValues($list, '//table[@id="project-list"]/tbody/tr/td[1]/a'));
        $this->assertSame(['0 件', '2 件'], $this->nodeValues($list, '//table[@id="project-list"]/tbody/tr/td[2]'));
        $this->assertSame(['2026-12-03 11:30', '2026-12-03 10:00'], $this->nodeValues($list, '//table[@id="project-list"]/tbody/tr/td[3]'));
        $this->assertSame([$a], $this->nodeValues($list, '//table[@id="project-list"]/tbody/tr[2]/td[1]/a/@href'));
    }

    // Rule: Resource は0個または1個のプロジェクトに所属する

    public function test_a_resource_can_be_registered_without_a_project(): void
    {
        $this->createProject('A');
        $this->get(route('studio.resources.create', 'audio'))->assertOk()->assertSee('<option value="">なし</option>', false);

        $audio = $this->registerResource('audio', ['project_id' => '']);

        $this->assertDatabaseHas('studio_resources', ['id' => basename($audio), 'project_id' => null]);
        $this->assertSame(0, DB::table('stored_events')->where('event_class', 'studio_resource_project_changed')->count());
        $this->assertSame(['なし'], $this->nodeValues($this->get($audio), '//dd[@id="resource-project"]'));
    }

    public function test_a_resource_can_be_moved_between_projects_and_unassigned(): void
    {
        $a = $this->createProject('プロジェクト A');
        $b = $this->createProject('プロジェクト B');
        $video = $this->registerResource('video', ['project_id' => basename($a)]);
        $edit = route('studio.resources.edit', basename($video));

        $this->assertSame(['プロジェクト A'], $this->nodeValues($this->get($video), '//dd[@id="resource-project"]/a'));
        $this->assertSame([$a], $this->nodeValues($this->get($video), '//dd[@id="resource-project"]/a/@href'));
        $this->assertSame([basename($a)], $this->nodeValues($this->get($edit), '//select[@name="project_id"]/option[@selected]/@value'));

        $this->patch($video, ['project_id' => basename($b)])->assertRedirect($video)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('studio_resources', ['id' => basename($video), 'project_id' => basename($b)]);
        $this->assertSame(['プロジェクト B'], $this->nodeValues($this->get($video), '//dd[@id="resource-project"]/a'));

        // 同じプロジェクトを選び直しても何も記録しない。
        $this->patch($video, ['project_id' => basename($b)])->assertSessionHasNoErrors();
        $this->assertSame(2, DB::table('stored_events')->where('event_class', 'studio_resource_project_changed')->count());

        $this->patch($video, ['project_id' => ''])->assertRedirect($video)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('studio_resources', ['id' => basename($video), 'project_id' => null]);
        $this->assertSame(['なし'], $this->nodeValues($this->get($video), '//dd[@id="resource-project"]'));

        // 存在しないプロジェクトは選べない。所属を送らない編集では所属を変えない。
        $this->from($edit)->patch($video, ['project_id' => '999999'])->assertRedirect($edit)->assertSessionHasErrors('project_id');
        $this->patch($video, ['project_id' => basename($a)]);
        $this->patch($video, ['name' => '工房見学'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('studio_resources', ['id' => basename($video), 'name' => '工房見学', 'project_id' => basename($a)]);
    }

    public function test_an_article_and_a_material_in_different_projects_can_be_linked(): void
    {
        $a = basename($this->createProject('A'));
        $b = basename($this->createProject('B'));
        $article = $this->registerResource('article', ['project_id' => $a]);
        $audio = $this->registerResource('audio', ['project_id' => $b]);

        $this->post($article.'/materials', ['material_id' => basename($audio)])->assertRedirect($article)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('studio_article_materials', ['article_id' => basename($article), 'material_id' => basename($audio)]);
        $this->assertDatabaseHas('studio_resources', ['id' => basename($article), 'project_id' => $a]);
        $this->assertDatabaseHas('studio_resources', ['id' => basename($audio), 'project_id' => $b]);
    }

    public function test_the_resource_list_shows_and_filters_by_project(): void
    {
        $a = $this->createProject('プロジェクト A');
        $this->createProject('プロジェクト B');
        $inA = $this->registerResource('article', ['name' => 'A の記事', 'project_id' => basename($a), 'progress' => 'editing']);
        $this->registerResource('audio', ['name' => 'A の音声', 'project_id' => basename($a)]);
        $this->registerResource('audio', ['name' => '所属なしの音声']);
        $this->put($inA.'/recording-wait', ['waiting' => '1']);

        $index = $this->get(route('studio.resources.index'))->assertOk();
        $this->assertSame(['すべて', 'プロジェクトなし', 'プロジェクト A', 'プロジェクト B'], $this->nodeValues($index, '//select[@name="project"]/option'));
        $this->assertContains($a, $this->nodeValues($index, '//table[@id="resource-list"]//td[3]/a/@href'));

        $this->assertEqualsCanonicalizing(['A の記事', 'A の音声'], $this->names(['project' => basename($a)]));
        $this->assertSame(['所属なしの音声'], $this->names(['project' => 'none']));
        // サイドバーの絞り込み・検索と組み合わせられる。存在しないプロジェクトは絞り込まない。
        $this->assertSame(['A の記事'], $this->names(['project' => basename($a), 'filter' => 'waiting']));
        $this->assertSame(['A の音声'], $this->names(['project' => basename($a), 'q' => '音声']));
        $this->assertCount(3, $this->names(['project' => '999999']));

        $filtered = $this->get(route('studio.resources.index', ['project' => 'none']));
        $this->assertSame(['none'], $this->nodeValues($filtered, '//select[@name="project"]/option[@selected]/@value'));
        $this->assertSame(['／ プロジェクトなし'], $this->nodeValues($filtered, '//*[@id="project-filter-label"]'));
        $filtered->assertSee('name="project" value="none"', false);
    }

    public function test_the_project_detail_lists_its_resources_with_links(): void
    {
        $project = $this->createProject('A');
        $audio = $this->registerResource('audio', ['name' => '収録 1', 'project_id' => basename($project)]);
        $this->registerResource('audio', ['name' => '別の収録']);

        $detail = $this->get($project)->assertOk();
        $this->assertSame([$audio], $this->nodeValues($detail, '//ul[@id="project-resources"]/li/a/@href'));
        $detail->assertSee(route('studio.resources.index', ['project' => basename($project)]), false)
            ->assertSee(route('studio.resources.create', ['project' => basename($project)]), false);
        $this->get(route('studio.resources.create', ['kind' => 'audio', 'project' => basename($project)]))
            ->assertOk()->assertSee('<option value="'.basename($project).'" selected>', false);
    }

    // Rule: コメントは複数投稿でき、編集と論理削除ができる

    public function test_several_comments_can_be_posted_and_are_shown_oldest_first(): void
    {
        $project = $this->createProject('A');
        $this->get($project)->assertOk()->assertSee('コメントはまだありません。');

        $this->post($project.'/comments', ['body' => "  1 件目\n2 行目  "])->assertRedirect($project.'#comments')->assertSessionHasNoErrors();
        $this->post($project.'/comments', ['body' => '2 件目'])->assertSessionHasNoErrors();

        $detail = $this->get($project);
        $this->assertSame(["1 件目\n2 行目", '2 件目'], $this->nodeValues($detail, '//ol[@id="project-comments"]/li/p[contains(@class, "comment-body")]', collapse: false));
        $this->assertSame([$this->manager->name, $this->manager->name], $this->nodeValues($detail, '//span[contains(@class, "comment-author")]'));
        $this->assertDatabaseHas('studio_project_comments', ['body' => '2 件目', 'author_id' => $this->manager->id]);
    }

    public function test_a_comment_must_have_a_body_within_the_limit(): void
    {
        $project = $this->createProject('A');

        $this->from($project)->post($project.'/comments', ['body' => " \n "])->assertRedirect($project)->assertSessionHasErrors('body');
        $this->postJson($project.'/comments', ['body' => str_repeat('あ', 5001)])->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->post($project.'/comments', ['body' => str_repeat('あ', 5000)])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('studio_project_comments', 1);
    }

    public function test_a_comment_can_be_edited_by_any_studio_manager(): void
    {
        $project = $this->createProject('A');
        $this->post($project.'/comments', ['body' => '最初の本文']);
        $comment = StudioProjectComment::query()->firstOrFail();
        $url = $project.'/comments/'.$comment->id;

        $this->patch($url, ['body' => '最初の本文'])->assertSessionHasNoErrors();
        $this->assertSame(0, DB::table('stored_events')->where('event_class', 'studio_project_comment_edited')->count());
        $this->assertSame([], $this->nodeValues($this->get($project), '//span[contains(@class, "comment-edited")]'));

        // 投稿者以外の進捗管理者も編集できる。編集した人と日時が残る。
        $other = $this->actingAsStudioManager();
        $this->travelTo('2026-12-04 09:15:00');
        $this->patch($url, ['body' => '新しい本文'])->assertRedirect($project.'#comment-'.$comment->id)->assertSessionHasNoErrors();

        $detail = $this->get($project);
        $this->assertSame(['新しい本文'], $this->nodeValues($detail, '//ol[@id="project-comments"]/li/p[contains(@class, "comment-body")]'));
        $this->assertSame(['（編集済み 2026-12-04 09:15）'], $this->nodeValues($detail, '//span[contains(@class, "comment-edited")]'));
        $this->assertSame([$this->manager->name], $this->nodeValues($detail, '//span[contains(@class, "comment-author")]'));
        $this->assertDatabaseHas('studio_project_comments', ['id' => $comment->id, 'body' => '新しい本文', 'edited_by' => $other->id]);

        $this->from($project)->patch($url, ['body' => '', 'editing' => $comment->id])->assertSessionHasErrors('body');
        $this->assertDatabaseHas('studio_project_comments', ['id' => $comment->id, 'body' => '新しい本文']);
    }

    public function test_a_deleted_comment_disappears_from_the_screen_but_its_data_remains(): void
    {
        $project = $this->createProject('A');
        $this->post($project.'/comments', ['body' => '残すコメント']);
        $this->post($project.'/comments', ['body' => '消すコメント']);
        $deleted = StudioProjectComment::query()->where('body', '消すコメント')->firstOrFail();
        $url = $project.'/comments/'.$deleted->id;

        $other = $this->actingAsStudioManager();
        $this->delete($url)->assertRedirect($project.'#comments');

        $detail = $this->get($project);
        $this->assertSame(['残すコメント'], $this->nodeValues($detail, '//ol[@id="project-comments"]/li/p[contains(@class, "comment-body")]'));
        $detail->assertDontSee('消すコメント');
        $this->assertDatabaseHas('studio_project_comments', ['id' => $deleted->id, 'body' => '消すコメント', 'deleted_by' => $other->id]);
        $this->assertNotNull(StudioProjectComment::query()->find($deleted->id)->deleted_at);

        // 削除済みのコメントは編集も再削除もできない。
        $this->patch($url, ['body' => '復活'])->assertNotFound();
        $this->delete($url)->assertNotFound();
        $this->assertSame(1, DB::table('stored_events')->where('event_class', 'studio_project_comment_deleted')->count());
    }

    public function test_a_comment_cannot_be_reached_through_another_project(): void
    {
        $a = $this->createProject('A');
        $b = $this->createProject('B');
        $this->post($a.'/comments', ['body' => 'A のコメント']);
        $comment = StudioProjectComment::query()->firstOrFail();

        $this->patch($b.'/comments/'.$comment->id, ['body' => '書き換え'])->assertNotFound();
        $this->delete($b.'/comments/'.$comment->id)->assertNotFound();
        $this->assertDatabaseHas('studio_project_comments', ['id' => $comment->id, 'body' => 'A のコメント', 'deleted_at' => null]);
    }

    // 共通

    public function test_only_studio_managers_can_use_projects(): void
    {
        $project = $this->createProject('A');
        $this->post($project.'/comments', ['body' => 'コメント']);
        $comment = StudioProjectComment::query()->firstOrFail();

        $this->actingAs(User::factory()->create());
        $this->get(route('studio.projects.index'))->assertForbidden();
        $this->get($project)->assertForbidden();
        $this->post(route('studio.projects.store'), ['name' => 'B'])->assertForbidden();
        $this->patch($project, ['name' => 'B'])->assertForbidden();
        $this->post($project.'/comments', ['body' => '書き込み'])->assertForbidden();
        $this->delete($project.'/comments/'.$comment->id)->assertForbidden();

        auth()->logout();
        $this->get(route('studio.projects.index'))->assertRedirect(route('login'));

        $this->assertDatabaseCount('studio_projects', 1);
        $this->assertDatabaseHas('studio_project_comments', ['id' => $comment->id, 'deleted_at' => null]);
    }

    public function test_replaying_events_rebuilds_projects_comments_and_memberships(): void
    {
        $a = $this->createProject('A', '概要');
        $b = $this->createProject('B');
        $this->post($a.'/comments', ['body' => '1']);
        $this->post($a.'/comments', ['body' => '2']);
        $comments = StudioProjectComment::query()->orderBy('id')->get();
        $this->patch($a.'/comments/'.$comments[0]->id, ['body' => '1 改']);
        $this->delete($a.'/comments/'.$comments[1]->id);
        $audio = $this->registerResource('audio', ['project_id' => basename($a)]);
        $this->patch($audio, ['project_id' => basename($b)]);

        $snapshot = fn () => collect(['studio_projects', 'studio_project_comments', 'studio_resources'])
            ->mapWithKeys(fn ($table) => [$table => DB::table($table)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all()])
            ->all();
        $before = $snapshot();

        Artisan::call('event-sourcing:replay', ['--no-interaction' => true]);

        $this->assertSame($before, $snapshot());
    }

    private function createProject(string $name, ?string $summary = null): string
    {
        return $this->post(route('studio.projects.store'), ['name' => $name, 'summary' => $summary])
            ->assertRedirect()->assertSessionHasNoErrors()->headers->get('Location');
    }

    private function registerResource(string $kind, array $fields = []): string
    {
        return $this->post(route('studio.resources.store'), ['name' => '取材メモ', 'kind' => $kind, ...$fields])
            ->assertRedirect()->assertSessionHasNoErrors()->headers->get('Location');
    }

    private function names(array $query): array
    {
        return $this->nodeValues($this->get(route('studio.resources.index', $query))->assertOk(), '//table[@id="resource-list"]/tbody/tr/td[1]/a');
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
