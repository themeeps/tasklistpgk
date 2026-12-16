<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\CategoryCode;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $seesAll = $user->role->seesAllProjects();
        $filters = $request->only(['q', 'owner', 'progress', 'membership']);
        $open = fn ($q) => $q->whereNotIn('status', TaskStatus::closed());

        // Superadmins, managers and supervisors see every project; staff only the ones they belong to.
        $visible = fn () => $seesAll ? Project::query() : $user->projects();

        $projects = $visible()
            ->when($filters['q'] ?? null, fn ($q, string $search) => $q->where(fn ($q) => $q
                ->whereLike('projects.name', "%{$search}%")
                ->orWhereLike('projects.key', "%{$search}%")))
            ->when($filters['owner'] ?? null, fn ($q, $owner) => $q->where('owner_id', (int) $owner))
            ->when($filters['progress'] ?? null, fn ($q, string $progress) => match ($progress) {
                'open' => $q->whereHas('tasks', $open),                                   // still has open tasks
                'finished' => $q->whereHas('tasks')->whereDoesntHave('tasks', $open),   // every task closed
                'empty' => $q->whereDoesntHave('tasks'),
                default => $q,
            })
            ->when($seesAll ? ($filters['membership'] ?? null) : null, fn ($q, string $membership) => match ($membership) {
                'mine' => $q->whereHas('members', fn ($m) => $m->whereKey($user->id)),
                'others' => $q->whereDoesntHave('members', fn ($m) => $m->whereKey($user->id)),
                default => $q,
            })
            ->with('owner')
            ->withCount([
                'members',
                'tasks',
                'tasks as open_tasks_count' => fn ($q) => $q->whereNotIn('status', TaskStatus::closed()),
                'tasks as done_tasks_count' => fn ($q) => $q->where('status', TaskStatus::Done),
                'tasks as take_out_tasks_count' => fn ($q) => $q->where('status', TaskStatus::TakeOut),
            ])
            ->orderByDesc('projects.id')
            ->get();

        // Owners to choose from: the owners of every project this user can see.
        $owners = User::whereIn('id', $visible()->select('owner_id'))->orderBy('name')->get();

        return view('projects.index', compact('projects', 'filters', 'owners', 'seesAll'));
    }

    public function create(): View
    {
        Gate::authorize('create', Project::class);

        $categories = CategoryCode::orderBy('code')->get();

        return view('projects.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Project::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'category_code_id' => ['required', 'integer', 'exists:category_code,id'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'category_code_id.required' => 'Pilih kode kategori project.',
            'category_code_id.exists' => 'Kode kategori tidak ditemukan.',
        ]);

        $project = DB::transaction(function () use ($request, $data) {
            // Lock the category so two projects made at once do not get the same number.
            $category = CategoryCode::lockForUpdate()->findOrFail($data['category_code_id']);

            $project = Project::create($data + [
                'key' => $category->nextProjectKey(),
                'owner_id' => $request->user()->id,
            ]);
            $project->members()->attach($request->user()->id);

            return $project;
        });

        return redirect()->route('projects.board', $project)
            ->with('success', "Project {$project->name} ({$project->key}) berhasil dibuat.");
    }

    /** Opening a project goes straight to its board, like Jira. */
    public function show(Project $project): RedirectResponse
    {
        return redirect()->route('projects.board', $project);
    }

    /** Settings page: owners edit details; managers/supervisors in the project manage members. */
    public function edit(Project $project): View
    {
        Gate::authorize('manageMembers', $project);

        // Newest member first.
        $project->load(['members' => fn ($q) => $q->reorder()->orderByDesc('project_user.id')]);

        // People who can still be added, for the suggestions under "Tambah anggota".
        $candidates = User::whereNotIn('id', $project->members->modelKeys())
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => [
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->memberListRole()->label(),
                'roleColor' => $user->memberListRole()->color(),
                'initials' => $user->initials(),
                'color' => $user->avatarColor(),
            ]);

        $categories = CategoryCode::orderBy('code')->get();

        return view('projects.edit', compact('project', 'candidates', 'categories'));
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            // Empty keeps the current code (projects made before category codes may have none); a category is never removed.
            'category_code_id' => ['nullable', 'integer', 'exists:category_code,id'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'category_code_id.exists' => 'Kode kategori tidak ditemukan.',
        ]);

        $oldKey = $project->key;

        DB::transaction(function () use ($project, $data) {
            $categoryId = isset($data['category_code_id']) ? (int) $data['category_code_id'] : null;

            // A different category gives the project a new key (NET3), and so new task numbers (NET3-1, ...).
            if ($categoryId && $categoryId !== $project->category_code_id) {
                $category = CategoryCode::lockForUpdate()->findOrFail($categoryId);
                $project->key = $category->nextProjectKey();
                $project->category_code_id = $category->id;
            }

            $project->fill(['name' => $data['name'], 'description' => $data['description'] ?? null])->save();
        });

        $message = $project->key === $oldKey
            ? 'Pengaturan project disimpan.'
            : "Pengaturan project disimpan. Kode project berubah dari {$oldKey} menjadi {$project->key}.";

        return redirect()->route('projects.edit', $project)->with('success', $message);
    }

    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);

        $project->delete();

        return redirect()->route('projects.index')->with('success', "Project {$project->name} dihapus.");
    }

    public function addMember(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('manageMembers', $project);

        $data = $request->validate([
            'member' => ['required', 'string', 'max:255'],
        ], [], ['member' => 'email atau username']);

        $user = User::findByLogin($data['member']);

        if (! $user) {
            return back()
                ->withErrors(['member' => 'Belum ada pengguna dengan email atau username ini.'])
                ->withInput();
        }
        $project->members()->syncWithoutDetaching([$user->id]);

        return back()->with('success', "{$user->name} ditambahkan ke project.");
    }

    public function removeMember(Project $project, User $user): RedirectResponse
    {
        Gate::authorize('manageMembers', $project);

        if ($project->isOwner($user)) {
            return back()->with('error', 'Pemilik project tidak bisa dikeluarkan.');
        }

        DB::transaction(function () use ($project, $user) {
            $project->members()->detach($user->id);
            // They are taken off every task of this project they were assigned to.
            $user->assignedTasks()->detach($project->tasks()->pluck('id'));
        });

        return back()->with('success', "{$user->name} dikeluarkan dari project.");
    }
}
