<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttachStudioMaterialRequest;
use App\Http\Requests\SaveStudioResourceRequest;
use App\Models\StudioResource;
use App\Studio\ResourceCommands;
use Illuminate\Http\RedirectResponse;

class StudioResourceCommandController extends Controller
{
    public function __construct(private ResourceCommands $commands) {}

    public function store(SaveStudioResourceRequest $request): RedirectResponse
    {
        $resource = $this->commands->register($request->validated());

        return to_route('studio.resources.show', $resource);
    }

    public function update(SaveStudioResourceRequest $request, StudioResource $resource): RedirectResponse
    {
        $this->commands->update($resource, $request->validated());

        return to_route('studio.resources.show', $resource);
    }

    public function attach(AttachStudioMaterialRequest $request, string $resource): RedirectResponse
    {
        $this->commands->attach($resource, $request->integer('material_id'));

        return to_route('studio.resources.show', ['resource' => $resource]);
    }
}
