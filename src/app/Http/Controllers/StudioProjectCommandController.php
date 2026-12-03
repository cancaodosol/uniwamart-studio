<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveStudioProjectCommentRequest;
use App\Http\Requests\SaveStudioProjectRequest;
use App\Models\StudioProject;
use App\Models\StudioProjectComment;
use App\Studio\ProjectCommands;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** プロジェクトとコメントの書き込み。コメントは進捗管理者なら誰でも編集・削除でき、誰が行ったかはイベントに残る。 */
class StudioProjectCommandController extends Controller
{
    public function __construct(private ProjectCommands $commands) {}

    public function store(SaveStudioProjectRequest $request): RedirectResponse
    {
        $project = $this->commands->create($request->validated('name'), $request->validated('summary'));

        return to_route('studio.projects.show', $project)->with('status', 'プロジェクトを作成しました。');
    }

    public function update(SaveStudioProjectRequest $request, StudioProject $project): RedirectResponse
    {
        $this->commands->update($project, $request->validated('name'), $request->validated('summary'));

        return to_route('studio.projects.show', $project)->with('status', 'プロジェクトを保存しました。');
    }

    public function storeComment(SaveStudioProjectCommentRequest $request, StudioProject $project): RedirectResponse
    {
        $this->commands->postComment($project, $request->user()->id, $request->validated('body'));

        return to_route('studio.projects.show', $project)->withFragment('comments');
    }

    public function updateComment(SaveStudioProjectCommentRequest $request, StudioProject $project, StudioProjectComment $comment): RedirectResponse
    {
        $this->commands->editComment($project, $comment, $request->user()->id, $request->validated('body'));

        return to_route('studio.projects.show', $project)->withFragment('comment-'.$comment->id);
    }

    public function destroyComment(Request $request, StudioProject $project, StudioProjectComment $comment): RedirectResponse
    {
        $this->commands->deleteComment($project, $comment, $request->user()->id);

        return to_route('studio.projects.show', $project)->withFragment('comments')->with('status', 'コメントを削除しました。');
    }
}
