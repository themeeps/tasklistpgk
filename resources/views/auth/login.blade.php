@extends('layouts.guest')
@section('title', 'Masuk')

@section('content')
    <h1 class="page-title mb-1">Selamat datang</h1>
    <p class="text-muted mb-4">Masuk untuk melanjutkan pekerjaan Anda.</p>

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <div class="mb-3">
            <label for="login" class="form-label">Email atau username</label>
            <input type="text" id="login" name="login" value="{{ old('login') }}" required autofocus autocomplete="username"
                   autocapitalize="none" spellcheck="false"
                   class="form-control form-control-lg @error('login') is-invalid @enderror" placeholder="nama@email.com atau username">
            @error('login')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password"
                   class="form-control form-control-lg @error('password') is-invalid @enderror" placeholder="••••••••">
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label" for="remember">Ingat saya</label>
        </div>
        <button class="btn btn-primary btn-lg w-100">Masuk</button>
    </form>
    <p class="text-center text-muted mt-4 mb-0">Belum punya akun? <a href="{{ route('register') }}" class="fw-semibold text-decoration-none">Daftar</a></p>
@endsection
