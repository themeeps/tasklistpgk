@extends('layouts.app')
@section('title', 'Ubah password')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-7 col-xl-6">
            <h1 class="page-title mb-1">Ubah password</h1>
            <p class="text-muted mb-4">
                Akun {{ auth()->user()->name }} ({{ '@'.auth()->user()->username }}).
                Masukkan password saat ini, lalu password baru dua kali.
            </p>

            <form method="POST" action="{{ route('password.update') }}" class="card" novalidate>
                <div class="card-body p-4">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="current_password" class="form-label">Password saat ini</label>
                            <input type="password" id="current_password" name="current_password" required autofocus autocomplete="current-password"
                                   class="form-control @error('current_password') is-invalid @enderror">
                            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label for="password" class="form-label">Password baru</label>
                            <input type="password" id="password" name="password" required autocomplete="new-password"
                                   class="form-control @error('password') is-invalid @enderror" placeholder="Min. 8 karakter">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label">Ulangi password baru</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"
                                   class="form-control" placeholder="Ulangi password baru">
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button class="btn btn-primary"><i class="bi bi-key me-1"></i> Simpan password</button>
                        <a href="{{ route('dashboard') }}" class="btn btn-light">Batal</a>
                    </div>
                </div>
            </form>

            @if(auth()->user()->isSuperadmin())
                <p class="small text-muted mt-3 mb-0">
                    <i class="bi bi-info-circle me-1"></i>Untuk mengganti password user lain, buka
                    <a href="{{ route('users.index') }}" class="text-decoration-none">Kelola user</a> lalu edit user-nya.
                </p>
            @else
                <p class="small text-muted mt-3 mb-0">
                    <i class="bi bi-info-circle me-1"></i>Lupa password saat ini? Minta superadmin untuk menggantinya.
                </p>
            @endif
        </div>
    </div>
@endsection
