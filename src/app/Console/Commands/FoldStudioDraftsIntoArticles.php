<?php

namespace App\Console\Commands;

use App\Models\StudioResource;
use App\Studio\ResourceKind;
use App\Studio\StudioResourceAggregate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * 廃止した「原稿」Resource を記事へ移す。原稿の URL を記事の原稿 URL に、概要文を記事の概要文に記録し、
 * 原稿は廃止して一覧・素材から外す。どちらもイベントとして記録するため、履歴から経緯を追える。
 *
 * 引数なしでは、記事 1 件だけに紐付き、その記事に紐付く原稿もそれだけ、という対応が明らかなものだけを移す。
 * それ以外（紐付けなし・複数の記事に紐付く・記事に原稿が複数ある・記事側に別の値がある）は移さずに一覧で知らせる。
 * 知らされた原稿は --draft と --article で移し先を指定するか、--draft と --retire-only で移さずに廃止する。
 */
class FoldStudioDraftsIntoArticles extends Command
{
    protected $signature = 'studio:fold-drafts-into-articles
        {--draft= : 対象の原稿の番号（#の後ろの数字）}
        {--article= : 移し先の記事の番号。--draft と一緒に指定する}
        {--retire-only : 記事へ移さずに原稿を廃止する。--draft と一緒に指定する}';

    protected $description = '廃止した「原稿」Resource の URL と概要文を記事へ移し、原稿を一覧から外す';

    public function handle(): int
    {
        if ($this->option('draft') !== null) {
            return $this->handleOne();
        }

        if ($this->option('article') !== null || $this->option('retire-only')) {
            $this->error('--article と --retire-only は --draft と一緒に指定してください。');

            return self::INVALID;
        }

        $drafts = $this->drafts()->get();

        if ($drafts->isEmpty()) {
            $this->info('移す原稿はありません。');

            return self::SUCCESS;
        }

        $folded = 0;
        $skipped = [];

        foreach ($drafts as $draft) {
            $articleIds = $this->linkedArticleIds($draft);
            $problem = match (true) {
                $articleIds === [] => 'どの記事にも紐付いていません',
                count($articleIds) > 1 => '複数の記事（#'.implode('、#', $articleIds).'）に紐付いています',
                $this->linkedDraftCount($articleIds[0]) > 1 => '記事 #'.$articleIds[0].' に原稿が複数紐付いています',
                default => null,
            };

            $article = $problem === null ? StudioResource::query()->find($articleIds[0]) : null;
            $problem ??= $this->conflict($draft, $article);

            if ($problem !== null) {
                $skipped[] = [$draft->id, $draft->displayName(), $problem];

                continue;
            }

            $this->fold($draft, $article);
            $folded++;
        }

        $this->info($folded.' 件の原稿を記事へ移しました。');

        if ($skipped !== []) {
            $this->warn(count($skipped).' 件の原稿は移していません。--draft と --article（または --retire-only）で個別に指定してください。');
            $this->table(['原稿', '名前', '理由'], array_map(fn ($row) => ['#'.$row[0], $row[1], $row[2]], $skipped));
        }

        return self::SUCCESS;
    }

    private function handleOne(): int
    {
        $draft = $this->drafts()->find($this->option('draft'));

        if ($draft === null) {
            $this->error('原稿 #'.$this->option('draft').' は見つかりません（廃止済みか、原稿ではありません）。');

            return self::FAILURE;
        }

        if ($this->option('retire-only')) {
            if ($this->option('article') !== null) {
                $this->error('--article と --retire-only は同時に指定できません。');

                return self::INVALID;
            }

            $this->fold($draft, null);
            $this->info('原稿 #'.$draft->id.' を記事へ移さずに廃止しました。');

            return self::SUCCESS;
        }

        if ($this->option('article') === null) {
            $this->error('--article で移し先の記事を指定するか、--retire-only を指定してください。');

            return self::INVALID;
        }

        $article = StudioResource::query()->where('kind', ResourceKind::Article->value)->find($this->option('article'));

        if ($article === null) {
            $this->error('記事 #'.$this->option('article').' は見つかりません。');

            return self::FAILURE;
        }

        if (($problem = $this->conflict($draft, $article)) !== null) {
            $this->error($problem.'。記事を編集してから、もう一度実行してください。');

            return self::FAILURE;
        }

        $this->fold($draft, $article);
        $this->info('原稿 #'.$draft->id.' を記事 #'.$article->id.' へ移しました。');

        return self::SUCCESS;
    }

    /** 記事側にすでに別の値があれば、上書きせずに理由を返す。 */
    private function conflict(StudioResource $draft, StudioResource $article): ?string
    {
        if ($draft->url !== null && $article->manuscript_url !== null && $article->manuscript_url !== $draft->url) {
            return '記事 #'.$article->id.' に別の原稿 URL が登録されています';
        }

        if ($draft->summary !== null && $article->summary !== null && $article->summary !== $draft->summary) {
            return '記事 #'.$article->id.' に別の概要文が登録されています';
        }

        return null;
    }

    /** 記事への記録と原稿の廃止は、どちらかが失敗すれば両方とも保存しない。 */
    private function fold(StudioResource $draft, ?StudioResource $article): void
    {
        DB::transaction(function () use ($draft, $article) {
            if ($article !== null) {
                $aggregate = StudioResourceAggregate::retrieve($article->uuid);

                if ($draft->url !== null) {
                    $aggregate->recordManuscriptUrl($draft->url);
                }

                if ($draft->summary !== null) {
                    $aggregate->updateDetails(null, ['summary' => $draft->summary]);
                }

                $aggregate->persist();
            }

            StudioResourceAggregate::retrieve($draft->uuid)->retire()->persist();
        });
    }

    private function drafts()
    {
        return StudioResource::query()->where('kind', ResourceKind::Draft->value)->whereNotNull('uuid')->orderBy('id');
    }

    /** @return list<int> */
    private function linkedArticleIds(StudioResource $draft): array
    {
        return DB::table('studio_article_materials')->where('material_id', $draft->id)
            ->orderBy('article_id')->pluck('article_id')->map(fn ($id) => (int) $id)->all();
    }

    private function linkedDraftCount(int $articleId): int
    {
        return DB::table('studio_article_materials')
            ->join('studio_resources', 'studio_resources.id', '=', 'studio_article_materials.material_id')
            ->where('studio_article_materials.article_id', $articleId)
            ->where('studio_resources.kind', ResourceKind::Draft->value)
            ->count();
    }
}
