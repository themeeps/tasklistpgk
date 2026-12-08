<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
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
        $projects = $request->user()->projects()
            ->with('owner')
            ->withCount([
                'members',
                'tasks',
                'tasks as open_tasks_count' => fn ($q) => $q->where('status', '!=', TaskStatus::Done),
            ])
            ->orderBy('name')
            ->get();

        return view('projects.index', compact('projects'));
    }

    public function create(): View
    {
        return view('projects.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['key' => strtoupper((string) $request->input('key'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'key' => ['required', 'regex:/^[A-Z][A-Z0-9]{1,9}$/', 'unique:projects,key'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'key.regex' => 'Kode project harus 2–10 karakter: huruf kapital/angka, diawali huruf (contoh: TL).',
        ]);

        $project = DB::transaction(function () use ($request, $data) {
            $project = Project::create($data + ['owner_id' => $request->user()->id]);
            $project->members()->attach($request->user()->id);

            return $project;
        });

        return redirect()->route('projects.board', $project)
            ->with('success', "Project {$project->name} berhasil dibuat.");
    }

    /** Opening a project goes straight to its board, like Jira. */
    public function show(Project $project): RedirectResponse
    {
        return redirect()->route('projects.board', $project);
    }

    public function edit(Project $project): View
    {
        Gate::authorize('update', $project);

        $project->load('members');

        return view('projects.edit', compact('project'));
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $project->update($data);

        return redirect()->route('projects.edit', $project)->with('success', 'Pengaturan project disimpan.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);

        $project->delete();

        return redirect()->route('projects.index')->with('success', "Project {$project->name} dihapus.");
    }

    public function addMember(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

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
        Gate::authorize('update', $project);

        if ($project->isOwner($user)) {
            return back()->with('error', 'Pemilik project tidak bisa dikeluarkan.');
        }

        DB::transaction(function () use ($project, $user) {
            $project->members()->detach($user->id);
            // Their open tasks in this project become unassigned.
            $project->tasks()->where('assignee_id', $user->id)->update(['assignee_id' => null]);
        });

        return back()->with('success', "{$user->name} dikeluarkan dari project.");
    }
}
