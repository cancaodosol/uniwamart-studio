<?php

namespace App\Http\Controllers;

use App\Models\StudioProject;
use Illuminate\Contracts\View\View;

class StudioProjectController extends Controller
{
    public function index(): View
    {
        return view('studio.projects.index', [
            'projects' => StudioProject::query()->withCount('resources')
                ->orderByDesc('updated_at')->orderByDesc('id')->paginate(30),
        ]);
    }

    public function create(): View
    {
        return view('studio.projects.create');
    }

    public function show(StudioProject $project): View
    {
        return view('studio.projects.show', [
            'project' => $project,
            'resources' => $project->resources()->orderByDesc('updated_at')->orderByDesc('id')->get(),
            'comments' => $project->visibleComments()->with(['author', 'editor'])->get(),
        ]);
    }

    public function edit(StudioProject $project): View
    {
        return view('studio.projects.edit', ['project' => $project]);
    }
}
