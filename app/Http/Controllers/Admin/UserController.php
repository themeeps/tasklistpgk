<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** User & role management. Routes are behind "can:manage-users" (superadmins only). */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'role']);

        $users = User::query()
            ->withCount(['projects', 'ownedProjects'])
            ->when($filters['q'] ?? null, function ($query, string $search) {
                $query->where(fn ($q) => $q->whereLike('name', "%{$search}%")
                    ->orWhereLike('username', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%"));
            })
            ->when(UserRole::tryFrom((string) ($filters['role'] ?? '')), fn ($q, UserRole $role) => $q->where('role', $role))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $roleCounts = User::query()->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');

        return view('admin.users.index', compact('users', 'filters', 'roleCounts'));
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = new User($data);   // name, username, email, password (hashed by the model cast)
        $user->role = UserRole::from($data['role']);
        $user->save();

        return redirect()->route('users.index')
            ->with('success', "User {$user->name} (@{$user->username}) dibuat sebagai {$user->role->label()}.");
    }

    public function edit(User $user): View
    {
        $user->loadCount(['ownedProjects', 'projects', 'assignedTasks']);

        return view('admin.users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        $user->fill(Arr::only($data, ['name', 'username', 'email']));

        if (filled($data['password'] ?? null)) {
            $user->password = $data['password'];   // hashed by the model cast
        }

        // A superadmin cannot change their own role (they could lock themselves out).
        if (isset($data['role']) && ! $user->is($request->user())) {
            $user->role = UserRole::from($data['role']);
        }

        $user->save();

        return redirect()->route('users.index')->with('success', "Data {$user->name} (@{$user->username}) disimpan.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak bisa menghapus akun Anda sendiri.');
        }

        // Deleting the owner would delete whole projects; make that an explicit, separate decision.
        $owned = $user->ownedProjects()->orderBy('name')->pluck('name');
        if ($owned->isNotEmpty()) {
            return back()->with('error', "{$user->name} masih pemilik project: {$owned->implode(', ')}. Hapus project tersebut dulu sebelum menghapus user ini.");
        }

        DB::transaction(function () use ($user) {
            // Tasks they reported and their comments stay (shown as "User dihapus");
            // assigned tasks become unassigned; memberships are removed. See the FK rules.
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        });

        return redirect()->route('users.index')->with('success', "User {$user->name} (@{$user->username}) dihapus.");
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        // Guard against a superadmin locking themselves out.
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak bisa mengubah role Anda sendiri.');
        }

        $data = $request->validate([
            'role' => ['required', Rule::enum(UserRole::class)],
        ]);

        $user->role = UserRole::from($data['role']);
        $user->save();

        return back()->with('success', "Role {$user->name} diubah menjadi {$user->role->label()}.");
    }
}
