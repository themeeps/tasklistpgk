<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $sort = $this->sort($request);
        $myTasks = $this->myTasks($user, $sort);

        // Project progress: every project for roles that see them all, otherwise my own.
        $projects = ($user->role->seesAllProjects() ? Project::query() : $user->projects())
            ->withCount([
                'tasks',
                'tasks as open_tasks_count' => fn ($q) => $q->whereNotIn('status', TaskStatus::closed()),
                'tasks as done_tasks_count' => fn ($q) => $q->where('status', TaskStatus::Done),
                'tasks as take_out_tasks_count' => fn ($q) => $q->where('status', TaskStatus::TakeOut),
            ])
            ->orderByDesc('projects.id')
            ->get();

        $stats = [
            'open' => $this->openTasks($user)->count(),
            'overdue' => $this->openTasks($user)->whereDate('due_date', '<', today())->count(),
            'doneThisWeek' => $this->assignedTasks($user)->where('status', TaskStatus::Done)->where('updated_at', '>=', now()->startOfWeek())->count(),
            'projects' => $projects->count(),
        ];

        return view('dashboard', compact('myTasks', 'sort', 'projects', 'stats'));
    }

    /** The next 10 rows of "Ditugaskan ke saya", fetched while scrolling. */
    public function tasks(Request $request): JsonResponse
    {
        $tasks = $this->myTasks($request->user(), $this->sort($request));

        return response()->json([
            'html' => view('partials.my-task-rows', compact('tasks'))->render(),
            'next' => $tasks->nextPageUrl(),
        ]);
    }

    /** Open tasks assigned to the user in their own projects. */
    private function openTasks(User $user): Builder
    {
        return $this->assignedTasks($user)->whereNotIn('status', TaskStatus::closed());
    }

    private function assignedTasks(User $user): Builder
    {
        return Task::whereHas('assignees', fn ($q) => $q->whereKey($user->id))
            ->whereIn('project_id', $user->projects()->select('projects.id'));
    }

    /** Order of "Ditugaskan ke saya": newest first unless ?sort=oldest. */
    private function sort(Request $request): string
    {
        return $request->query('sort') === 'oldest' ? 'oldest' : 'newest';
    }

    /** 10 at a time. A cursor, so tasks added or finished meanwhile cause no doubles or gaps. */
    private function myTasks(User $user, string $sort): CursorPaginator
    {
        return $this->openTasks($user)
            ->with('project')
            ->orderBy('id', $sort === 'oldest' ? 'asc' : 'desc')
            ->cursorPaginate(10)
            ->withPath(route('dashboard.tasks'))
            ->appends('sort', $sort);
    }
}
