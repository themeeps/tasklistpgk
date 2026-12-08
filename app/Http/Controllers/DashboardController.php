<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $myTasks = Task::with('project')
            ->where('assignee_id', $user->id)
            ->where('status', '!=', TaskStatus::Done)
            ->whereIn('project_id', $user->projects()->select('projects.id'))
            ->orderByRaw('due_date is null, due_date')
            ->latest('updated_at')
            ->limit(20)
            ->get();

        $projects = $user->projects()
            ->withCount([
                'tasks',
                'tasks as open_tasks_count' => fn ($q) => $q->where('status', '!=', TaskStatus::Done),
            ])
            ->latest('projects.updated_at')
            ->get();

        $mine = Task::where('assignee_id', $user->id)
            ->whereIn('project_id', $user->projects()->select('projects.id'));

        $stats = [
            'open' => (clone $mine)->where('status', '!=', TaskStatus::Done)->count(),
            'overdue' => (clone $mine)->where('status', '!=', TaskStatus::Done)->whereDate('due_date', '<', today())->count(),
            'doneThisWeek' => (clone $mine)->where('status', TaskStatus::Done)->where('updated_at', '>=', now()->startOfWeek())->count(),
            'projects' => $projects->count(),
        ];

        return view('dashboard', compact('myTasks', 'projects', 'stats'));
    }
}
