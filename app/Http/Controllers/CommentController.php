<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function store(Request $request, Project $project, Task $task): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ], [], ['body' => 'komentar']);

        $task->comments()->create($data + ['user_id' => $request->user()->id]);

        return redirect()->to(route('projects.tasks.show', [$project, $task]).'#comments')
            ->with('success', 'Komentar ditambahkan.');
    }

    public function destroy(Project $project, Task $task, Comment $comment): RedirectResponse
    {
        Gate::authorize('delete', $comment);

        $comment->delete();

        return redirect()->to(route('projects.tasks.show', [$project, $task]).'#comments')
            ->with('success', 'Komentar dihapus.');
    }
}
