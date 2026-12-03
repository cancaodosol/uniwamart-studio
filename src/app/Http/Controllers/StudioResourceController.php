<?php

namespace App\Http\Controllers;

use App\Models\StudioResource;
use App\Studio\ProductionStage;
use App\Studio\PublicationMedium;
use App\Studio\ResourceKind;
use Illuminate\Contracts\View\View;

class StudioResourceController extends Controller
{
    public function index(): View
    {
        return view('studio.index', [
            'resources' => StudioResource::query()->orderBy('id')->simplePaginate(30),
        ]);
    }

    public function create(?ResourceKind $kind = null): View
    {
        return view('studio.create', ['kind' => $kind, 'kinds' => ResourceKind::cases()]);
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
                ->where('kind', '!=', ResourceKind::Article->value)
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
