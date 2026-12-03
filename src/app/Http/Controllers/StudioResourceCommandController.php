<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttachStudioFilesRequest;
use App\Http\Requests\AttachStudioMaterialRequest;
use App\Http\Requests\RecordStudioAssigneesRequest;
use App\Http\Requests\RecordStudioProgressRequest;
use App\Http\Requests\RecordStudioPublicationRequest;
use App\Http\Requests\RecordStudioRecordingWaitRequest;
use App\Http\Requests\SaveStudioCommentRequest;
use App\Http\Requests\SaveStudioResourceRequest;
use App\Models\StudioResource;
use App\Models\StudioResourceComment;
use App\Studio\ProductionStage;
use App\Studio\ResourceCommands;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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

    public function recordProgress(RecordStudioProgressRequest $request, StudioResource $resource): RedirectResponse
    {
        $this->commands->recordProgress($resource, $request->progress());

        return to_route('studio.resources.show', $resource);
    }

    public function recordRecordingWait(RecordStudioRecordingWaitRequest $request, StudioResource $resource): RedirectResponse
    {
        $this->commands->setWaitingForRecording($resource, $request->boolean('waiting'));

        return to_route('studio.resources.show', $resource);
    }

    public function recordPublication(RecordStudioPublicationRequest $request, StudioResource $resource): RedirectResponse
    {
        $this->commands->recordPublication(
            $resource,
            $request->validated('planned_on'),
            $request->validated('published_on'),
            $request->medium(),
            $request->validated('publication_url'),
        );

        return to_route('studio.resources.show', $resource);
    }

    public function storeComment(SaveStudioCommentRequest $request, StudioResource $resource): RedirectResponse
    {
        $this->commands->postComment($resource, $request->user()->id, $request->validated('body'));

        return to_route('studio.resources.show', $resource)->withFragment('comments');
    }

    public function updateComment(SaveStudioCommentRequest $request, StudioResource $resource, StudioResourceComment $comment): RedirectResponse
    {
        $this->commands->editComment($resource, $comment, $request->user()->id, $request->validated('body'));

        return to_route('studio.resources.show', $resource)->withFragment('comment-'.$comment->id);
    }

    public function destroyComment(Request $request, StudioResource $resource, StudioResourceComment $comment): RedirectResponse
    {
        $this->commands->deleteComment($resource, $comment, $request->user()->id);

        return to_route('studio.resources.show', $resource)->withFragment('comments')->with('status', 'コメントを削除しました。');
    }

    public function recordAssignees(RecordStudioAssigneesRequest $request, StudioResource $resource, ProductionStage $stage): RedirectResponse
    {
        $this->commands->recordStageAssignees($resource, $stage, $request->assignees());

        return to_route('studio.resources.show', $resource);
    }

    public function attachFiles(AttachStudioFilesRequest $request, StudioResource $resource): RedirectResponse
    {
        $count = $this->commands->attachFiles($resource, $request->file('files'));

        return to_route('studio.resources.show', $resource)->with('status', $count.' 件のファイルを保存しました。');
    }
}
