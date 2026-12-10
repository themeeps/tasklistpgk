@extends('layouts.app')
@section('title', 'Tambah user')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">
            <a href="{{ route('users.index') }}" class="small text-decoration-none text-muted"><i class="bi bi-arrow-left"></i> Kelola user</a>
            <h1 class="page-title mt-2 mb-1">Tambah user</h1>
            <p class="text-muted mb-4">Buat akun untuk anggota tim. Berikan username/email dan password ini kepada orangnya agar ia bisa login.</p>

            <form method="POST" action="{{ route('users.store') }}" class="card" novalidate>
                <div class="card-body p-4">
                    @csrf
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="name" class="form-label">Nama lengkap</label>
                            <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="255" autofocus
                                   class="form-control @error('name') is-invalid @enderror" placeholder="Budi Santoso">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label for="username" class="form-label">Username</label>
                            <div class="input-group has-validation">
                                <span class="input-group-text">@</span>
                                <input type="text" id="username" name="username" value="{{ old('username') }}" required minlength="3" maxlength="30"
                                       autocomplete="off" autocapitalize="none" spellcheck="false"
                                       class="form-control @error('username') is-invalid @enderror" placeholder="budi_santoso">
                                @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-text">3–30 karakter: huruf, angka, titik, atau garis bawah.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="off"
                                   class="form-control @error('email') is-invalid @enderror" placeholder="budi@perusahaan.com">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label">Role</label>
                            <div class="row g-2">
                                @foreach(\App\Enums\UserRole::cases() as $role)
                                    <div class="col-sm-6">
                                        <input type="radio" class="btn-check" name="role" id="role-{{ $role->value }}" value="{{ $role->value }}"
                                               @checked(old('role', \App\Enums\UserRole::Staff->value) === $role->value)>
                                        <label class="role-option" for="role-{{ $role->value }}">
                                            @include('partials.role-badge', ['role' => $role])
                                            <span class="d-block small mt-2 fw-normal">{{ $role->description() }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            @error('role')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" id="password" name="password" required autocomplete="new-password"
                                   class="form-control @error('password') is-invalid @enderror" placeholder="Min. 8 karakter">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label">Ulangi password</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"
                                   class="form-control" placeholder="Ulangi password">
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Buat user</button>
                        <a href="{{ route('users.index') }}" class="btn btn-light">Batal</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
