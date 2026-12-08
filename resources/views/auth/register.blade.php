@extends('layouts.guest')
@section('title', 'Daftar')

@section('content')
    <h1 class="page-title mb-1">Buat akun baru</h1>
    <p class="text-muted mb-4">Mulai kelola task tim Anda dalam hitungan detik.</p>

    <form method="POST" action="{{ route('register') }}" novalidate>
        @csrf
        <div class="mb-3">
            <label for="name" class="form-label">Nama</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                   class="form-control form-control-lg @error('name') is-invalid @enderror" placeholder="Nama lengkap">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="username" class="form-label">Username</label>
            <div class="input-group has-validation">
                <span class="input-group-text">@</span>
                <input type="text" id="username" name="username" value="{{ old('username') }}" required minlength="3" maxlength="30"
                       autocomplete="username" autocapitalize="none" spellcheck="false" pattern="[A-Za-z0-9_.]+"
                       class="form-control form-control-lg @error('username') is-invalid @enderror" placeholder="budi_santoso">
                @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="form-text">3–30 karakter: huruf, angka, titik, atau garis bawah. Bisa dipakai untuk login.</div>
        </div>
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                   class="form-control form-control-lg @error('email') is-invalid @enderror" placeholder="nama@email.com">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="row g-3 mb-4">
            <div class="col-sm-6">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" required autocomplete="new-password"
                       class="form-control form-control-lg @error('password') is-invalid @enderror" placeholder="Min. 8 karakter">
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6">
                <label for="password_confirmation" class="form-label">Ulangi password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"
                       class="form-control form-control-lg" placeholder="Ulangi">
            </div>
        </div>
        <button class="btn btn-primary btn-lg w-100">Daftar</button>
    </form>
    <p class="text-center text-muted mt-4 mb-0">Sudah punya akun? <a href="{{ route('login') }}" class="fw-semibold text-decoration-none">Masuk</a></p>
@endsection
