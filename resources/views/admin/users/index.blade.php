@extends('layouts.app')
@section('title', 'Kelola user')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="page-title mb-0">Kelola user</h1>
            <div class="text-muted small">Buat, edit, dan hapus akun anggota tim, serta atur role-nya.</div>
        </div>
        <a href="{{ route('users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Tambah user</a>
    </div>

    {{-- Role summary; each card filters the list --}}
    <div class="row g-3 mb-4">
        @foreach(\App\Enums\UserRole::cases() as $role)
            <div class="col-6 col-xl-3">
                <a href="{{ route('users.index', ['role' => $role->value]) }}" class="card h-100 text-decoration-none text-body p-3 {{ ($filters['role'] ?? '') === $role->value ? 'border-primary' : '' }}">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        @include('partials.role-badge', ['role' => $role])
                        <span class="fs-4 fw-bold">{{ $roleCounts[$role->value] ?? 0 }}</span>
                    </div>
                    <div class="small text-muted">{{ $role->description() }}</div>
                </a>
            </div>
        @endforeach
    </div>

    <form method="GET" class="d-flex flex-wrap gap-2 mb-3">
        <div class="input-group" style="max-width: 20rem">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control border-start-0 ps-0" placeholder="Cari nama, username, email" aria-label="Cari user">
        </div>
        <select name="role" class="form-select w-auto" aria-label="Role">
            <option value="">Semua role</option>
            @foreach(\App\Enums\UserRole::cases() as $role)
                <option value="{{ $role->value }}" @selected(($filters['role'] ?? '') === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
        @if(array_filter($filters))
            <a href="{{ route('users.index') }}" class="btn btn-link text-decoration-none text-muted"><i class="bi bi-x-lg me-1"></i>Reset</a>
        @endif
    </form>

    @if($users->isEmpty())
        <div class="card"><div class="empty-state">
            <span class="icon"><i class="bi bi-person-x"></i></span>
            <div class="small">Tidak ada user yang cocok.</div>
        </div></div>
    @else
        <div class="table-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                    <tr>
                        <th class="ps-3">User</th>
                        <th>Email</th>
                        <th class="text-end">Project</th>
                        <th>Bergabung</th>
                        <th style="width: 17rem">Role</th>
                        <th class="pe-3 text-end"><span class="visually-hidden">Aksi</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($users as $user)
                        <tr>
                            <td class="ps-3">
                                <div class="d-flex align-items-center gap-2">
                                    @include('partials.avatar', ['user' => $user])
                                    <div>
                                        <div class="fw-medium">{{ $user->name }} @if($user->is(auth()->user()))<span class="small text-muted">(Anda)</span>@endif</div>
                                        <div class="small text-muted">{{ '@'.$user->username }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="small">{{ $user->email }}</td>
                            <td class="text-end">{{ $user->projects_count }}</td>
                            <td class="small text-muted text-nowrap">{{ $user->created_at?->translatedFormat('d M Y') }}</td>
                            <td>
                                @if($user->is(auth()->user()))
                                    @include('partials.role-badge', ['role' => $user->role])
                                    <div class="small text-muted mt-1">Role sendiri tidak bisa diubah.</div>
                                @else
                                    <form method="POST" action="{{ route('users.role', $user) }}" class="d-flex gap-2">
                                        @csrf @method('PATCH')
                                        <select name="role" class="form-select form-select-sm" aria-label="Role {{ $user->name }}">
                                            @foreach(\App\Enums\UserRole::cases() as $role)
                                                <option value="{{ $role->value }}" @selected($user->role === $role)>{{ $role->label() }}</option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-sm btn-outline-primary">Simpan</button>
                                    </form>
                                @endif
                            </td>
                            <td class="pe-3 text-end text-nowrap">
                                <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-light" title="Edit" aria-label="Edit {{ $user->name }}"><i class="bi bi-pencil"></i></a>
                                @if($user->is(auth()->user()))
                                    {{-- cannot delete yourself --}}
                                @elseif($user->owned_projects_count > 0)
                                    <span class="d-inline-block" title="Masih pemilik {{ $user->owned_projects_count }} project, hapus project-nya dulu">
                                        <button class="btn btn-sm btn-light text-danger" disabled aria-label="Hapus {{ $user->name }}"><i class="bi bi-trash"></i></button>
                                    </span>
                                @else
                                    <form method="POST" action="{{ route('users.destroy', $user) }}" class="d-inline"
                                          data-confirm="Hapus user {{ $user->name }} ({{ '@'.$user->username }})? Ia dikeluarkan dari semua project dan task yang ditugaskan kepadanya menjadi belum di-assign. Tindakan ini tidak bisa dibatalkan.">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-light text-danger" title="Hapus" aria-label="Hapus {{ $user->name }}"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $users->links() }}</div>
    @endif

    <!-- <p class="small text-muted mt-3 mb-0">
        <i class="bi bi-info-circle me-1"></i>Hanya Superadmin yang dapat mengelola user
    </p> -->
@endsection
