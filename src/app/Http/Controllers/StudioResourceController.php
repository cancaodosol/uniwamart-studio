<?php

namespace App\Http\Controllers;

use App\Models\StudioResource;
use App\Studio\ProductionStage;
use App\Studio\PublicationMedium;
use App\Studio\ResourceKind;
use App\Studio\ResourceList;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class StudioResourceController extends Controller
{
    public function index(Request $request): View
    {
        $filter = ResourceList::isFilter($request->query('filter')) ? $request->query('filter') : null;
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $sort = in_array($request->query('sort'), ResourceList::SORTS, true) ? $request->query('sort') : ResourceList::DEFAULT_SORT;
        // 更新日は新しい順、それ以外は昇順を既定にする。
        $direction = in_array($request->query('direction'), ['asc', 'desc'], true)
            ? $request->query('direction')
            : ($sort === 'updated_at' ? 'desc' : 'asc');

        return view('studio.index', [
            'resources' => ResourceList::query($filter, $search, $sort, $direction)->paginate(30)->withQueryString(),
            'filter' => $filter,
            'search' => $search,
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function create(?ResourceKind $kind = null): View
    {
        // 廃止した原稿の登録画面は開けない。
        abort_if($kind !== null && ! $kind->isRegistrable(), 404);

        return view('studio.create', ['kind' => $kind, 'kinds' => ResourceKind::registrable()]);
    }

    public function show(StudioResource $resource): View
    {
        $resource->load(['destinations', 'assignments', 'files']);
        $data = [
            'resource' => $resource,
            'media' => PublicationMedium::cases(),
            'stages' => ProductionStage::cases(),
        ];

        if ($resource->kind === ResourceKind::Article) {
            $data['materials'] = $resource->materials()->orderBy('studio_resources.id')
                ->simplePaginate(30, ['studio_resources.id', 'studio_resources.kind', 'studio_resources.name'], 'materials')->withQueryString();
            $data['availableMaterials'] = StudioResource::query()
                ->whereNotIn('kind', [ResourceKind::Article->value, ResourceKind::Draft->value])
                ->whereNotIn('id', $resource->materials()->newPivotQuery()->select('material_id'))
                ->orderBy('id')->simplePaginate(30, ['id', 'kind', 'name'], 'available')->withQueryString();
        }

        return view('studio.show', $data);
    }

    public function edit(StudioResource $resource): View
    {
        return view('studio.edit', ['resource' => $resource]);
    }
}
