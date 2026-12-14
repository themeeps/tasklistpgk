<?php

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use App\Http\Requests\TaskRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskNoteRevision;
use App\Support\LineDiff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Every route here sits behind "can:view,project" (members, or managers/supervisors),
 * and tasks are scoped to the project in the URL.
 */
class TaskController extends Controller
{
    /** Kanban board: one column per status. */
    public function board(Request $request, Project $project): View
    {
        $filters = $request->only(['q', 'type', 'priority', 'assignee']);

        $tasks = $project->tasks()
            ->with(['assignees', 'project'])
            ->withCount('comments')
            ->filter($filters)
            ->orderBy('position')
            ->get()
            ->groupBy(fn (Task $task) => $task->status->value);

        $members = $project->members;

        return view('projects.board', compact('project', 'tasks', 'members', 'filters'));
    }

    /** Backlog: every task in a filterable, paginated table. */
    public function index(Request $request, Project $project): View
    {
        $filters = $request->only(['q', 'status', 'type', 'priority', 'assignee']);

        $tasks = $project->tasks()
            ->with(['assignees', 'project'])
            ->filter($filters)
            // Open tasks first, then Done, then Take Out (cancelled).
            ->orderByRaw("case status when 'done' then 1 when 'take_out' then 2 else 0 end")
            ->orderByDesc('number')
            ->paginate(25)
            ->withQueryString();

        $members = $project->members;

        return view('tasks.index', compact('project', 'tasks', 'members', 'filters'));
    }

    public function create(Request $request, Project $project): View
    {
        $task = new Task([
            'type' => TaskType::Task,
            'priority' => TaskPriority::Medium,
            'status' => TaskStatus::tryFrom((string) $request->query('status')) ?? TaskStatus::Todo,
        ]);

        return view('tasks.create', [
            'project' => $project,
            'task' => $task,
            'members' => $project->members,
        ]);
    }

    public function store(TaskRequest $request, Project $project): RedirectResponse
    {
        $task = $project->createTask($request->validated() + [
            'reporter_id' => $request->user()->id,
        ]);

        return redirect()->route('projects.tasks.show', [$project, $task])
            ->with('success', "Task {$project->key}-{$task->number} dibuat.");
    }

    public function show(Project $project, Task $task): View
    {
        $task->load(['assignees', 'reporter', 'notesEditor', 'comments.user']);

        // Note history, newest first: each version compared with the one before it.
        // One extra version is loaded so the oldest one shown still has something to compare with.
        $shown = 10;
        $revisions = $task->noteRevisions()->reorder()->latest('id')->with('user')->limit($shown + 1)->get();
        $noteHistory = $revisions->take($shown)->map(fn (TaskNoteRevision $revision, int $i) => [
            'revision' => $revision,
            'changes' => LineDiff::changes($revisions[$i + 1]->body ?? null, $revision->body),
        ]);
        $noteHistoryTotal = $revisions->count() > $shown ? $task->noteRevisions()->count() : $revisions->count();

        return view('tasks.show', compact('project', 'task', 'noteHistory', 'noteHistoryTotal'));
    }

    /** Save the task's shared note (the "Catatan" card next to the comments). */
    public function updateNotes(Request $request, Project $project, Task $task): RedirectResponse
    {
        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:20000'],
        ], [], ['notes' => 'catatan']);

        // Browsers send Windows line endings; store plain "\n" so the history compares lines cleanly.
        $notes = filled($data['notes'] ?? null) ? rtrim(str_replace("\r\n", "\n", $data['notes'])) : null;

        // Saving without changes adds nothing to the history.
        if ($notes !== $task->notes) {
            DB::transaction(function () use ($task, $notes, $request) {
                $task->forceFill([
                    'notes' => $notes,
                    'notes_updated_by' => $request->user()->id,
                    'notes_updated_at' => now(),
                ])->save();

                $task->noteRevisions()->create(['user_id' => $request->user()->id, 'body' => $notes]);
            });
        }

        return redirect()->to(route('projects.tasks.show', [$project, $task]).'#notes')
            ->with('success', 'Catatan disimpan.');
    }

    public function edit(Project $project, Task $task): View
    {
        return view('tasks.edit', [
            'project' => $project,
            'task' => $task,
            'members' => $project->members,
        ]);
    }

    public function update(TaskRequest $request, Project $project, Task $task): RedirectResponse
    {
        $data = $request->validated();
        // No member ticked means nobody is assigned any more.
        $assigneeIds = Arr::pull($data, 'assignee_ids') ?? [];

        if ($data['status'] !== $task->status->value && $request->user()->cannot('move', $task)) {
            return back()->withInput()
                ->withErrors(['status' => 'Hanya assignee, pembuat task, atau supervisor yang bisa mengubah status.']);
        }

        // Moving to another status via the form puts the task at the bottom of that column.
        if ($data['status'] !== $task->status->value) {
            $data['position'] = (int) $project->tasks()->where('status', $data['status'])->max('position') + 1;
        }

        DB::transaction(function () use ($task, $data, $assigneeIds) {
            $task->update($data);
            $task->assignees()->sync($assigneeIds);
        });

        return redirect()->route('projects.tasks.show', [$project, $task])->with('success', 'Task diperbarui.');
    }

    public function destroy(Project $project, Task $task): RedirectResponse
    {
        Gate::authorize('delete', $task);

        $label = "{$project->key}-{$task->number}";
        $task->delete();

        return redirect()->route('projects.board', $project)->with('success', "Task {$label} dihapus.");
    }

    /**
     * Called by the board's drag & drop: sets the task's new status and saves
     * the order of the column it was dropped into.
     */
    public function move(Request $request, Project $project, Task $task): JsonResponse
    {
        Gate::authorize('move', $task);

        $data = $request->validate([
            'status' => ['required', Rule::enum(TaskStatus::class)],
            'order' => ['required', 'array', 'max:1000'],
            'order.*' => ['integer'],
        ]);

        DB::transaction(function () use ($project, $task, $data) {
            $task->update(['status' => $data['status']]);

            // Only reorder tasks that really belong to this project and column.
            $ids = $project->tasks()
                ->where('status', $data['status'])
                ->whereIn('number', $data['order'])
                ->pluck('id', 'number');

            foreach (array_values(array_unique($data['order'])) as $position => $number) {
                if (isset($ids[$number])) {
                    Task::whereKey($ids[$number])->update(['position' => $position]);
                }
            }
        });

        return response()->json([
            'status' => $task->status->value,
            'label' => $task->status->label(),
        ]);
    }
}
