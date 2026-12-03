<?php

namespace App\Console\Commands;

use App\Studio\ResourceKind;
use App\Studio\StudioResourceAggregate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * イベントソーシング導入前に Eloquent で直接保存した Resource と素材の紐付けを、
 * 登録・紐付けのイベントとして記録し直す。既存の行の id は保たれる。一度実行すれば以降は何もしない。
 */
class ImportLegacyStudioResources extends Command
{
    protected $signature = 'studio:import-legacy-resources';

    protected $description = 'イベントを持たない既存の Studio Resource をイベントストアへ取り込む';

    public function handle(): int
    {
        $legacy = DB::table('studio_resources')->whereNull('uuid')->orderBy('id')->get();

        if ($legacy->isEmpty()) {
            $this->info('取り込む Resource はありません。');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($legacy) {
            $uuids = [];

            foreach ($legacy as $row) {
                $uuids[$row->id] = (string) Str::uuid();
                // Projector は uuid で既存の行を見つけて上書きするため、先に採番だけ行う。
                DB::table('studio_resources')->where('id', $row->id)->update(['uuid' => $uuids[$row->id]]);

                StudioResourceAggregate::retrieve($uuids[$row->id])
                    ->importLegacy(ResourceKind::from($row->kind), $row->url, $row->summary)
                    ->persist();
            }

            $kinds = $legacy->pluck('kind', 'id');
            $links = DB::table('studio_article_materials')->whereIn('article_id', array_keys($uuids))
                ->orderBy('article_id')->orderBy('material_id')->get();

            foreach ($links->groupBy('article_id') as $articleId => $materials) {
                $article = StudioResourceAggregate::retrieve($uuids[$articleId]);

                foreach ($materials as $link) {
                    $materialUuid = $uuids[$link->material_id]
                        ?? DB::table('studio_resources')->where('id', $link->material_id)->value('uuid');
                    $materialKind = $kinds[$link->material_id]
                        ?? DB::table('studio_resources')->where('id', $link->material_id)->value('kind');
                    $article->attachMaterial($materialUuid, ResourceKind::from($materialKind), legacy: true);
                }

                $article->persist();
            }
        });

        $this->info($legacy->count().' 件の Resource を取り込みました。');

        return self::SUCCESS;
    }
}
