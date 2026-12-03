<?php

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StudioResourceListTest extends TestCase
{
    use RefreshDatabase;

    private const ROWS = '//table[@id="resource-list"]/tbody/tr';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-03 10:00:00');
        $this->actingAsStudioManager();
    }

    public function test_each_row_shows_name_kind_project_progress_planned_date_and_recording_wait(): void
    {
        $article = $this->register('article', '冬の特集', ['progress' => 'editing']);
        $this->put($article.'/recording-wait', ['waiting' => '1']);
        $this->put($article.'/publication', ['planned_on' => '2026-12-20']);

        $row = $this->rows()[0];

        $this->assertSame('冬の特集', $row[0]);
        $this->assertSame('記事', $row[1]);
        $this->assertSame('', $row[2]);
        $this->assertStringStartsWith('編集中', $row[3]);
        $this->assertSame('2026-12-20', $row[4]);
        $this->assertSame('収録待ち', $row[5]);
    }

    public function test_the_list_is_newest_first_and_can_be_sorted_by_each_column(): void
    {
        $this->register('audio', 'B 収録', ['progress' => 'recorded']);
        $this->travel(1)->minutes();
        $article = $this->register('article', 'A 記事', ['progress' => 'draft']);
        $this->put($article.'/publication', ['planned_on' => '2026-12-24']);
        $this->travel(1)->minutes();
        $review = $this->register('article', 'C 原稿', ['progress' => 'in_review']);
        $this->put($review.'/publication', ['planned_on' => '2026-12-10']);
        $this->travel(1)->minutes();
        $this->register('photo', 'D 写真');

        $this->assertSame(['D 写真', 'C 原稿', 'A 記事', 'B 収録'], $this->names());
        $this->assertSame(['A 記事', 'B 収録', 'C 原稿', 'D 写真'], $this->names(['sort' => 'name']));
        $this->assertSame(['D 写真', 'C 原稿', 'B 収録', 'A 記事'], $this->names(['sort' => 'name', 'direction' => 'desc']));
        // 種類と進捗は enum の定義順（制作の流れの順）で、進捗のない写真は最後。
        $this->assertSame(['B 収録', 'D 写真', 'A 記事', 'C 原稿'], $this->names(['sort' => 'kind']));
        $this->assertSame(['B 収録', 'A 記事', 'C 原稿', 'D 写真'], $this->names(['sort' => 'progress']));
        // 公開予定日のないものは、昇順でも降順でも最後。
        $this->assertSame(['C 原稿', 'A 記事', 'B 収録', 'D 写真'], $this->names(['sort' => 'planned_on']));
        $this->assertSame(['A 記事', 'C 原稿', 'D 写真', 'B 収録'], $this->names(['sort' => 'planned_on', 'direction' => 'desc']));
        // 想定外の値は既定の並びに戻す。
        $this->assertSame(['D 写真', 'C 原稿', 'A 記事', 'B 収録'], $this->names(['sort' => 'summary; drop table', 'direction' => 'sideways']));

        $header = $this->get(route('studio.resources.index', ['sort' => 'name']));
        $this->assertSame(['ascending'], $this->nodeValues($header, '//th/@aria-sort'));
    }

    public function test_sidebar_filters_show_waiting_articles_and_upcoming_unpublished_resources_with_counts(): void
    {
        $waiting = $this->register('article', '収録待ちの記事', ['progress' => 'draft']);
        $this->put($waiting.'/recording-wait', ['waiting' => '1']);
        $soon = $this->register('audio', '来週公開');
        $this->put($soon.'/publication', ['planned_on' => '2026-12-10']);
        $limit = $this->register('video', '14 日後に公開');
        $this->put($limit.'/publication', ['planned_on' => '2026-12-17']);
        $later = $this->register('video', '来月公開');
        $this->put($later.'/publication', ['planned_on' => '2027-01-20']);
        $past = $this->register('audio', '予定日を過ぎた');
        $this->put($past.'/publication', ['planned_on' => '2026-12-01']);
        $published = $this->register('article', '公開済み', ['progress' => 'scheduled']);
        $this->put($published.'/publication', ['planned_on' => '2026-12-05']);
        $this->put($published.'/progress', ['progress' => 'published']);
        $recorded = $this->register('article', '公開日を記録済み');
        $this->put($recorded.'/publication', ['planned_on' => '2026-12-05', 'published_on' => '2026-12-03']);

        $this->assertSame(['収録待ちの記事'], $this->names(['filter' => 'waiting']));
        $this->assertEqualsCanonicalizing(['来週公開', '14 日後に公開'], $this->names(['filter' => 'upcoming']));
        $this->assertCount(7, $this->names(['filter' => 'unknown']));

        $sidebar = $this->get(route('studio.resources.index', ['filter' => 'waiting']));
        $this->assertSame(['すべて 7', '収録待ち 1', '公開予定が近い 2'], $this->nodeValues($sidebar, '//nav[@aria-label="Resource の絞り込み"]/ul[1]//a'));
        $this->assertSame(['収録待ち 1'], $this->nodeValues($sidebar, '//nav//a[@aria-current="page"]'));
        // 詳細画面でもサイドバーの件数を出す。
        $this->assertSame(['すべて 7', '収録待ち 1', '公開予定が近い 2'], $this->nodeValues($this->get($waiting), '//nav[@aria-label="Resource の絞り込み"]/ul[1]//a'));
    }

    public function test_the_sidebar_lists_every_progress_with_counts_and_filters_by_it(): void
    {
        $this->register('article', '下書きの記事', ['progress' => 'draft']);
        $this->register('article', '編集中の記事', ['progress' => 'editing']);
        $this->register('video', '編集中の動画', ['progress' => 'editing']);
        $this->register('photo', '進捗のない写真');

        $sidebar = $this->get(route('studio.resources.index', ['filter' => 'editing']))->assertOk();
        $this->assertSame(
            ['収録予定 0', '収録済み 0', '下書き 1', '編集中 2', 'レビュー中 0', 'レビューOK 0', '素材として完了 0', '公開予約済み 0', '公開済み 0'],
            $this->nodeValues($sidebar, '//ul[@aria-labelledby="sidebar-progress"]//a'),
        );
        $this->assertSame(['編集中 2'], $this->nodeValues($sidebar, '//nav//a[@aria-current="page"]'));
        $this->assertSame(['進捗: 編集中 2 件'], $this->nodeValues($sidebar, '//main//h1'));

        $this->assertEqualsCanonicalizing(['編集中の記事', '編集中の動画'], $this->names(['filter' => 'editing']));
        $this->assertSame(['編集中の動画'], $this->names(['filter' => 'editing', 'q' => '動画']));
        $this->assertSame([], $this->names(['filter' => 'published']));
        $this->get(route('studio.resources.index', ['filter' => 'published']))->assertSee('進捗: 公開済みの Resource はありません。');
    }

    public function test_resources_can_be_searched_by_name_or_number_within_a_filter(): void
    {
        $winter = $this->register('article', '冬の特集', ['progress' => 'draft']);
        $this->put($winter.'/recording-wait', ['waiting' => '1']);
        $this->register('audio', '冬の収録');
        $this->register('photo', '100%_還元');

        $this->assertEqualsCanonicalizing(['冬の特集', '冬の収録'], $this->names(['q' => '冬']));
        $this->assertSame(['冬の特集'], $this->names(['q' => '冬', 'filter' => 'waiting']));
        $this->assertSame(['冬の収録'], $this->names(['q' => '#2']));
        // LIKE の記号は文字そのものとして探す。
        $this->assertSame(['100%_還元'], $this->names(['q' => '%_']));
        $this->assertSame([], $this->names(['q' => '春']));

        $this->get(route('studio.resources.index', ['q' => '春']))->assertOk()->assertSee('「春」に一致する Resource はありません。');
        $this->get(route('studio.resources.index', ['q' => '冬', 'filter' => 'waiting']))
            ->assertSee('name="filter" value="waiting"', false)->assertSee('value="冬"', false);
    }

    private function register(string $kind, string $name, array $fields = []): string
    {
        return $this->post(route('studio.resources.store'), ['kind' => $kind, 'name' => $name, ...$fields])
            ->assertRedirect()->assertSessionHasNoErrors()->headers->get('Location');
    }

    private function names(array $query = []): array
    {
        return $this->nodeValues($this->get(route('studio.resources.index', $query))->assertOk(), self::ROWS.'/td[1]/a');
    }

    /** @return list<list<string>> */
    private function rows(): array
    {
        $response = $this->get(route('studio.resources.index'))->assertOk();
        $count = count($this->nodeValues($response, self::ROWS));

        return array_map(
            fn (int $row) => $this->nodeValues($response, self::ROWS.'['.$row.']/td'),
            range(1, $count),
        );
    }

    private function nodeValues(TestResponse $response, string $expression): array
    {
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $nodes = (new DOMXPath($document))->query($expression);

        return array_map(fn ($node) => trim(preg_replace('/\s+/u', ' ', $node->nodeValue)), iterator_to_array($nodes));
    }
}
