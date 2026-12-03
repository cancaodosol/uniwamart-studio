<?php

namespace App\Studio;

use App\Models\StudioResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Studio Resource 一覧の読み出し条件（絞り込み・検索・並べ替え）。Read Model を読むだけで、書き込みはしない。
 */
class ResourceList
{
    /** 「公開予定が近い」とみなす、今日からの日数。 */
    public const UPCOMING_DAYS = 14;

    public const FILTERS = [
        'waiting' => '収録待ち',
        'upcoming' => '公開予定が近い',
    ];

    /** 絞り込みの値として正しいか。固定の絞り込みのほか、進捗の値（例: editing）で進捗別に絞り込める。 */
    public static function isFilter(?string $filter): bool
    {
        return is_string($filter) && (array_key_exists($filter, self::FILTERS) || ResourceProgress::tryFrom($filter) !== null);
    }

    public static function filterLabel(string $filter): string
    {
        return self::FILTERS[$filter] ?? '進捗: '.ResourceProgress::from($filter)->label();
    }

    public const SORTS = ['name', 'kind', 'progress', 'planned_on', 'updated_at'];

    /** 並べ替えを指定しなかったときは、最近更新したものから並べる。 */
    public const DEFAULT_SORT = 'updated_at';

    /** プロジェクトでの絞り込みで「プロジェクトなし」を表す値。 */
    public const NO_PROJECT = 'none';

    /** @param ?string $project プロジェクトの id、NO_PROJECT、または null（絞り込まない） */
    public static function query(?string $filter, ?string $search, string $sort, string $direction, ?string $project = null): Builder
    {
        $query = self::filtered($filter)->with('project:id,name');

        if ($project === self::NO_PROJECT) {
            $query->whereNull('project_id');
        } elseif ($project !== null) {
            $query->where('project_id', (int) $project);
        }
        $search = trim((string) $search);

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search) {
                // % と _ は文字そのものとして探す。エスケープ文字は DB ごとの既定に頼らず明示する。
                $query->whereRaw("name like ? escape '!'", ['%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%']);

                if (preg_match('/^#?(\d+)$/', $search, $matches) === 1) {
                    $query->orWhere('id', (int) $matches[1]);
                }
            });
        }

        return self::sorted($query, $sort, $direction);
    }

    public static function filtered(?string $filter): Builder
    {
        $query = StudioResource::query();

        if (! self::isFilter($filter)) {
            return $query;
        }

        return match ($filter) {
            'waiting' => $query->where('waiting_for_recording', true),
            'upcoming' => $query
                ->where('planned_on', '>=', Carbon::today()->toDateString())
                ->where('planned_on', '<', Carbon::today()->addDays(self::UPCOMING_DAYS + 1)->toDateString())
                ->whereNull('published_on')
                ->where(fn (Builder $query) => $query
                    ->whereNull('progress')
                    ->orWhere('progress', '!=', ResourceProgress::Published->value)),
            null => $query,
            default => $query->where('progress', ResourceProgress::from($filter)->value),
        };
    }

    /** @return array<string, int> 絞り込みの値（すべては ''）=> 件数 */
    public static function counts(): array
    {
        $counts = ['' => StudioResource::query()->count()];

        foreach (array_keys(self::FILTERS) as $filter) {
            $counts[$filter] = self::filtered($filter)->count();
        }

        $byProgress = StudioResource::query()->whereNotNull('progress')
            ->selectRaw('progress, count(*) as aggregate')->groupBy('progress')->pluck('aggregate', 'progress');

        foreach (ResourceProgress::cases() as $progress) {
            $counts[$progress->value] = (int) ($byProgress[$progress->value] ?? 0);
        }

        return $counts;
    }

    private static function sorted(Builder $query, string $sort, string $direction): Builder
    {
        $direction = $direction === 'desc' ? 'desc' : 'asc';

        // 種類と進捗は値の文字列順ではなく、enum に定義した順（制作の流れの順）に並べる。未設定は常に最後。
        match ($sort) {
            'kind' => self::orderByCases($query, 'kind', ResourceKind::cases(), $direction),
            'progress' => self::orderByCases($query->orderByRaw('progress is null'), 'progress', ResourceProgress::cases(), $direction),
            'planned_on' => $query->orderByRaw('planned_on is null')->orderBy('planned_on', $direction),
            'name' => $query->orderByRaw('name is null')->orderBy('name', $direction),
            default => $query->orderBy('updated_at', $direction),
        };

        return $query->orderBy('id', $direction);
    }

    /** @param list<\BackedEnum> $cases */
    private static function orderByCases(Builder $query, string $column, array $cases, string $direction): Builder
    {
        $whens = implode(' ', array_fill(0, count($cases), 'when ? then ?'));
        $bindings = [];

        foreach ($cases as $position => $case) {
            array_push($bindings, $case->value, $position);
        }

        return $query->orderByRaw("case {$column} {$whens} end {$direction}", $bindings);
    }
}
