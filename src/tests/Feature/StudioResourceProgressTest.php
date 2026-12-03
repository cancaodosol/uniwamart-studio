<?php

namespace Tests\Feature;

use App\Models\StudioResource;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\EventSourcing\Projections\Exceptions\ReadonlyProjection;
use Tests\TestCase;

/** Issue #3「Studio Resource の進捗・公開情報・依頼先の管理」の受け入れ条件。 */
class StudioResourceProgressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsStudioManager();
    }

    // Rule: 進捗管理者が制作の実態に合わせて進捗を記録できる

    #[DataProvider('progressOptions')]
    public function test_progress_options_follow_the_resource_kind_and_saved_progress_is_shown(string $kind, array $labels): void
    {
        $form = $this->get(route('studio.resources.create', $kind))->assertOk();
        $this->assertSame(['未設定', ...$labels], $this->nodeValues($form, '//select[@name="progress"]/option'));

        $last = array_key_last($labels);
        $values = $this->nodeValues($form, '//select[@name="progress"]/option/@value');
        $resource = $this->register($kind, ['progress' => $values[1]]);
        $this->assertSame($labels[0], $this->currentProgress($resource));

        $detail = $this->get($resource)->assertOk();
        $this->assertSame(['進捗を選択', ...$labels], $this->nodeValues($detail, '//form//select[@name="progress"]/option'));

        $this->put($resource.'/progress', ['progress' => $values[$last + 1]])->assertRedirect($resource)->assertSessionHasNoErrors();
        $this->assertSame($labels[$last], $this->currentProgress($resource));
    }

    public static function progressOptions(): array
    {
        $media = ['収録予定', '収録済み', '編集中', '素材として完了', '公開予約済み', '公開済み'];

        return [
            '音声' => ['audio', $media],
            '動画' => ['video', $media],
            '記事' => ['article', ['下書き', '編集中', 'レビュー中', 'レビューOK', '公開予約済み', '公開済み']],
        ];
    }

    public function test_progress_from_another_kind_and_progress_for_photos_are_rejected(): void
    {
        $audio = $this->register('audio', ['progress' => 'recorded']);
        $this->from($audio)->put($audio.'/progress', ['progress' => 'in_review'])
            ->assertRedirect($audio)->assertSessionHasErrors('progress');
        $this->assertSame('収録済み', $this->currentProgress($audio));

        $this->postJson(route('studio.resources.store'), ['name' => '取材メモ', 'kind' => 'article', 'progress' => 'recorded'])
            ->assertUnprocessable()->assertJsonValidationErrors('progress');
        $this->putJson($this->register('photo').'/progress', ['progress' => 'editing'])
            ->assertUnprocessable()->assertJsonValidationErrors('progress');
        $this->assertDatabaseCount('studio_resources', 2);
    }

    public function test_an_article_registered_in_review_can_be_moved_back_to_editing(): void
    {
        $article = $this->register('article', ['progress' => 'in_review']);
        $this->assertSame('レビュー中', $this->currentProgress($article));

        $this->put($article.'/progress', ['progress' => 'editing'])->assertSessionHasNoErrors();
        $this->assertSame('編集中', $this->currentProgress($article));
    }

    public function test_recording_wait_is_shown_alongside_progress_and_clearing_it_keeps_the_progress(): void
    {
        $article = $this->register('article', ['progress' => 'draft']);

        $this->put($article.'/recording-wait', ['waiting' => '1'])->assertRedirect($article);
        $this->assertSame('下書き 収録待ち', $this->currentProgress($article));
        $this->assertStringContainsString('収録待ち', implode(' ', $this->nodeValues($this->get(route('studio.resources.index')), '//table[@id="resource-list"]/tbody/tr')));

        $this->put($article.'/progress', ['progress' => 'editing']);
        $this->assertSame('編集中 収録待ち', $this->currentProgress($article));

        $this->put($article.'/recording-wait', ['waiting' => '0'])->assertRedirect($article);
        $this->assertSame('編集中', $this->currentProgress($article));

        $this->putJson($this->register('audio').'/recording-wait', ['waiting' => '1'])
            ->assertUnprocessable()->assertJsonValidationErrors('waiting');
    }

    public function test_audio_and_video_can_be_completed_as_material_without_publication_info(): void
    {
        foreach (['audio', 'video'] as $kind) {
            $resource = $this->register($kind, ['progress' => 'recorded']);
            $this->put($resource.'/progress', ['progress' => 'material_complete'])->assertSessionHasNoErrors();

            $detail = $this->get($resource)->assertOk();
            $this->assertSame('素材として完了', $this->currentProgress($resource));
            $this->assertSame(['未登録'], $this->nodeValues($detail, '//dd[@id="planned-on"]'));
            $this->assertDatabaseHas('studio_resources', ['id' => basename($resource), 'publication_medium' => null]);
        }
    }

    // Rule: 公開予定日・予約状況・公開実績日は Resource 単位で扱う

    #[DataProvider('publishableKinds')]
    public function test_saving_a_plan_does_not_mark_the_resource_scheduled_until_the_reservation_is_recorded(string $kind, string $progress): void
    {
        $resource = $this->register($kind, ['progress' => $progress]);

        $this->put($resource.'/publication', [
            'planned_on' => '2026-12-24',
            'publication_medium' => 'blog',
            'publication_url' => '',
        ])->assertRedirect($resource)->assertSessionHasNoErrors();

        $detail = $this->get($resource)->assertOk();
        $this->assertSame(['2026-12-24'], $this->nodeValues($detail, '//dd[@id="planned-on"]'));
        $this->assertSame(['ブログ'], $this->nodeValues($detail, '//dd[@id="publication-destination"]'));
        $this->assertNotSame('公開予約済み', $this->currentProgress($resource));

        $this->put($resource.'/progress', ['progress' => 'scheduled'])->assertSessionHasNoErrors();
        $this->assertSame('公開予約済み', $this->currentProgress($resource));
        $this->assertSame(['2026-12-24'], $this->nodeValues($this->get($resource), '//dd[@id="planned-on"]'));
    }

    public static function publishableKinds(): array
    {
        return ['記事' => ['article', 'review_ok'], '音声' => ['audio', 'editing'], '動画' => ['video', 'editing']];
    }

    public function test_publishing_without_a_reservation_keeps_both_dates_and_the_destination(): void
    {
        $article = $this->register('article', ['progress' => 'review_ok']);
        $this->put($article.'/publication', ['planned_on' => '2026-12-24', 'publication_medium' => 'blog']);

        $this->put($article.'/progress', ['progress' => 'published'])->assertSessionHasNoErrors();
        $this->put($article.'/publication', [
            'planned_on' => '2026-12-24',
            'published_on' => '2026-12-26',
            'publication_medium' => 'youtube',
            'publication_url' => 'https://www.youtube.com/watch?v=abc',
        ])->assertSessionHasNoErrors();

        $detail = $this->get($article)->assertOk();
        $this->assertSame('公開済み', $this->currentProgress($article));
        $this->assertSame(['2026-12-24'], $this->nodeValues($detail, '//dd[@id="planned-on"]'));
        $this->assertSame(['2026-12-26'], $this->nodeValues($detail, '//dd[@id="published-on"]'));
        // 公開先は 1 つで、保存し直すと置き換わる。
        $this->assertSame(['YouTube'], $this->nodeValues($detail, '//span[@id="publication-medium"]'));
        $this->assertSame(['https://www.youtube.com/watch?v=abc'], $this->nodeValues($detail, '//a[@id="publication-url"]/@href'));
        $this->assertSame(['YouTube', 'Podcast'], array_slice($this->nodeValues($detail, '//select[@name="publication_medium"]/option'), 2, 2));
        $this->assertSame(['youtube'], $this->nodeValues($detail, '//select[@name="publication_medium"]/option[@selected]/@value'));

        // 公開先を外すと URL も消える。
        $this->put($article.'/publication', ['planned_on' => '2026-12-24', 'published_on' => '2026-12-26', 'publication_medium' => ''])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('studio_resources', ['id' => basename($article), 'publication_medium' => null, 'publication_url' => null]);
        $this->assertSame(['未登録'], $this->nodeValues($this->get($article), '//dd[@id="publication-destination"]'));
    }

    public function test_invalid_publication_input_keeps_the_saved_values(): void
    {
        $article = $this->register('article');
        $this->put($article.'/publication', ['planned_on' => '2026-12-24', 'publication_medium' => 'blog']);

        foreach ([
            [['planned_on' => '12/24'], 'planned_on'],
            [['publication_medium' => 'newspaper'], 'publication_medium'],
            [['publication_medium' => 'blog', 'publication_url' => 'javascript:alert(1)'], 'publication_url'],
            [['publication_url' => 'https://www.youtube.com/watch?v=abc'], 'publication_url'],
        ] as [$input, $field]) {
            $this->putJson($article.'/publication', $input)->assertUnprocessable()->assertJsonValidationErrors($field);
        }

        $this->putJson($this->register('photo').'/publication', ['planned_on' => '2026-12-24'])
            ->assertUnprocessable()->assertJsonValidationErrors('publication');

        $detail = $this->get($article);
        $this->assertSame(['2026-12-24'], $this->nodeValues($detail, '//dd[@id="planned-on"]'));
        $this->assertSame(['ブログ'], $this->nodeValues($detail, '//dd[@id="publication-destination"]'));
    }

    // Rule: 依頼先を工程ごとに記録できる

    public function test_writing_and_review_assignees_are_kept_separately_and_grant_no_access(): void
    {
        $article = $this->register('article', ['progress' => 'in_review']);

        $this->put($article.'/assignments/writing', ['assignees' => '外部ライター 山田'])->assertRedirect($article);
        $this->put($article.'/assignments/review', ['assignees' => "編集長\n外部レビュアー 佐藤"])->assertRedirect($article);

        $detail = $this->get($article);
        $this->assertSame(['外部ライター 山田'], $this->nodeValues($detail, '//*[@id="assignees-writing"]'));
        $this->assertSame(['編集長、外部レビュアー 佐藤'], $this->nodeValues($detail, '//*[@id="assignees-review"]'));

        $this->put($article.'/assignments/writing', ['assignees' => '社内ライター 鈴木'])->assertSessionHasNoErrors();
        $detail = $this->get($article);
        $this->assertSame(['社内ライター 鈴木'], $this->nodeValues($detail, '//*[@id="assignees-writing"]'));
        $this->assertSame(['編集長、外部レビュアー 佐藤'], $this->nodeValues($detail, '//*[@id="assignees-review"]'));

        // 依頼先は名前の記録であり、ログインできるユーザーは増えない。
        $this->assertSame(1, User::query()->count());

        $this->put(route('studio.resources.assignments.update', [basename($article), 'unknown']), ['assignees' => 'x'])->assertNotFound();
        $photo = $this->register('photo');
        $this->put($photo.'/assignments/photography', ['assignees' => '外部カメラマン'])->assertSessionHasNoErrors();
        $this->assertSame(['外部カメラマン'], $this->nodeValues($this->get($photo), '//*[@id="assignees-photography"]'));
    }

    // CQRS + イベントソーシングの構成

    public function test_the_read_model_is_rebuilt_identically_by_replaying_events(): void
    {
        $audio = $this->register('audio', ['progress' => 'recorded']);
        $article = $this->register('article', ['url' => 'https://example.org/blog/edit/1', 'progress' => 'draft']);
        $this->post($article.'/materials', ['material_id' => basename($audio)]);
        $this->put($article.'/recording-wait', ['waiting' => '1']);
        $this->put($article.'/publication', ['planned_on' => '2026-12-24', 'publication_medium' => 'blog']);
        $this->put($article.'/assignments/writing', ['assignees' => '外部ライター']);
        $this->patch($article, ['url' => 'https://example.org/blog/edit/2']);

        $before = $this->readModelSnapshot();
        Artisan::call('event-sourcing:replay', ['--no-interaction' => true]);

        $this->assertSame($before, $this->readModelSnapshot());
    }

    public function test_the_read_model_cannot_be_written_outside_the_projector(): void
    {
        $this->expectException(ReadonlyProjection::class);

        StudioResource::query()->create(['kind' => 'audio']);
    }

    public function test_resources_saved_before_event_sourcing_are_imported_with_their_ids(): void
    {
        DB::table('studio_resources')->insert([
            ['id' => 7, 'kind' => 'audio', 'url' => null, 'summary' => null],
            ['id' => 9, 'kind' => 'article', 'url' => 'https://example.org/blog/edit/9', 'summary' => null],
        ]);
        DB::table('studio_article_materials')->insert(['article_id' => 9, 'material_id' => 7]);

        $this->artisan('studio:import-legacy-resources')->assertSuccessful();
        $this->artisan('studio:import-legacy-resources')->expectsOutput('取り込む Resource はありません。');

        $this->assertDatabaseCount('stored_events', 3);
        $this->assertSame([7, 9], StudioResource::query()->orderBy('id')->pluck('id')->all());
        $article = route('studio.resources.show', 9);
        $this->put($article.'/progress', ['progress' => 'editing'])->assertSessionHasNoErrors();
        $this->get($article)->assertOk()->assertSee('href="'.route('studio.resources.show', 7).'"', false);
        $this->assertSame('編集中', $this->currentProgress($article));
    }

    private function register(string $kind, array $fields = []): string
    {
        return $this->post(route('studio.resources.store'), ['name' => '取材メモ', 'kind' => $kind, ...$fields])
            ->assertRedirect()->assertSessionHasNoErrors()->headers->get('Location');
    }

    private function currentProgress(string $resource): string
    {
        $text = $this->nodeValues($this->get($resource)->assertOk(), '//p[@id="current-progress"]')[0] ?? '';

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    private function readModelSnapshot(): array
    {
        return collect(['studio_resources', 'studio_article_materials', 'studio_resource_assignments', 'studio_resource_comments'])
            ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->get()->map(fn ($row) => (array) $row)->all()])
            ->all();
    }

    private function nodeValues(TestResponse $response, string $expression): array
    {
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $nodes = (new DOMXPath($document))->query($expression);

        return array_map(fn ($node) => trim($node->nodeValue), iterator_to_array($nodes));
    }
}
