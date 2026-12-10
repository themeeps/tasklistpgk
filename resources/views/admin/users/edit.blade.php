@extends('layouts.app')
@section('title', 'Edit user')

@php($isSelf = $user->is(auth()->user()))

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">
            <a href="{{ route('users.index') }}" class="small text-decoration-none text-muted"><i class="bi bi-arrow-left"></i> Kelola user</a>
            <div class="d-flex align-items-center gap-3 mt-2 mb-4">
                @include('partials.avatar', ['user' => $user, 'size' => 'lg'])
                <div>
                    <h1 class="page-title mb-0">Edit user</h1>
                    <div class="text-muted small">{{ $user->name }} · {{ '@'.$user->username }} @if($isSelf)<span>(Anda)</span>@endif</div>
                </div>
            </div>

            <form method="POST" action="{{ route('users.update', $user) }}" class="card" novalidate>
                <div class="card-body p-4">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="name" class="form-label">Nama lengkap</label>
                            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255"
                                   class="form-control @error('name') is-invalid @enderror">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label for="username" class="form-label">Username</label>
                            <div class="input-group has-validation">
                                <span class="input-group-text">@</span>
                                <input type="text" id="username" name="username" value="{{ old('username', $user->username) }}" required minlength="3" maxlength="30"
                                       autocomplete="off" autocapitalize="none" spellcheck="false"
                                       class="form-control @error('username') is-invalid @enderror">
                                @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-text">3–30 karakter: huruf, angka, titik, atau garis bawah.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="off"
                                   class="form-control @error('email') is-invalid @enderror">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label">Role</label>
                            @if($isSelf)
                                <div>@include('partials.role-badge', ['role' => $user->role])</div>
                                <div class="form-text">Role Anda sendiri tidak bisa diubah, supaya Anda tidak terkunci keluar dari Kelola user.</div>
                            @else
                                <div class="row g-2">
                                    @foreach(\App\Enums\UserRole::cases() as $role)
                                        <div class="col-sm-6">
                                            <input type="radio" class="btn-check" name="role" id="role-{{ $role->value }}" value="{{ $role->value }}"
                                                   @checked(old('role', $user->role->value) === $role->value)>
                                            <label class="role-option" for="role-{{ $role->value }}">
                                                @include('partials.role-badge', ['role' => $role])
                                                <span class="d-block small mt-2 fw-normal">{{ $role->description() }}</span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                                @error('role')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            @endif
                        </div>

                        <div class="col-12"><hr class="my-1"></div>
                        <div class="col-12">
                            <div class="fw-medium">Ganti password</div>
                            <div class="form-text mt-0">Kosongkan jika password tidak ingin diganti.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="password" class="form-label">Password baru</label>
                            <input type="password" id="password" name="password" autocomplete="new-password"
                                   class="form-control @error('password') is-invalid @enderror" placeholder="Min. 8 karakter">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label">Ulangi password baru</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                                   class="form-control" placeholder="Ulangi password baru">
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan perubahan</button>
                        <a href="{{ route('users.index') }}" class="btn btn-light">Batal</a>
                    </div>
                </div>
            </form>

            @unless($isSelf)
                <div class="card border-danger-subtle mt-4">
                    <div class="card-body p-4">
                        <h2 class="h6 text-danger mb-1">Hapus user</h2>
                        @if($user->owned_projects_count > 0)
                            <p class="small text-muted mb-0">
                                {{ $user->name }} masih pemilik {{ $user->owned_projects_count }} project, jadi belum bisa dihapus.
                                Hapus project-nya dulu.
                            </p>
                        @else
                            <p class="small text-muted mb-3">
                                Akun ini tidak bisa login lagi. Ia dikeluarkan dari {{ $user->projects_count }} project,
                                {{ $user->assigned_tasks_count }} task yang ditugaskan kepadanya menjadi belum di-assign,
                                dan task serta komentar yang ia buat tetap ada dengan nama "User dihapus".
                            </p>
                            <form method="POST" action="{{ route('users.destroy', $user) }}"
                                  data-confirm="Hapus user {{ $user->name }} ({{ '@'.$user->username }})? Tindakan ini tidak bisa dibatalkan.">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i> Hapus user</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endunless
        </div>
    </div>
@endsection
