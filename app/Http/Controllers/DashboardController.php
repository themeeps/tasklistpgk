<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $assignedToMe = fn ($q) => $q->whereKey($user->id);

        $myTasks = Task::with('project')
            ->whereHas('assignees', $assignedToMe)
            ->whereNotIn('status', TaskStatus::closed())
            ->whereIn('project_id', $user->projects()->select('projects.id'))
            ->orderByRaw('due_date is null, due_date')
            ->latest('updated_at')
            ->limit(20)
            ->get();

        // Project progress: every project for roles that see them all, otherwise my own.
        $projects = ($user->role->seesAllProjects() ? Project::query() : $user->projects())
            ->withCount([
                'tasks',
                'tasks as open_tasks_count' => fn ($q) => $q->whereNotIn('status', TaskStatus::closed()),
                'tasks as done_tasks_count' => fn ($q) => $q->where('status', TaskStatus::Done),
                'tasks as take_out_tasks_count' => fn ($q) => $q->where('status', TaskStatus::TakeOut),
            ])
            ->latest('projects.updated_at')
            ->get();

        $mine = Task::whereHas('assignees', $assignedToMe)
            ->whereIn('project_id', $user->projects()->select('projects.id'));

        $stats = [
            'open' => (clone $mine)->whereNotIn('status', TaskStatus::closed())->count(),
            'overdue' => (clone $mine)->whereNotIn('status', TaskStatus::closed())->whereDate('due_date', '<', today())->count(),
            'doneThisWeek' => (clone $mine)->where('status', TaskStatus::Done)->where('updated_at', '>=', now()->startOfWeek())->count(),
            'projects' => $projects->count(),
        ];

        return view('dashboard', compact('myTasks', 'projects', 'stats'));
    }
}
