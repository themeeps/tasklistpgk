@extends('layouts.app')
@section('title', 'Buat project')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-7 col-xl-6">
            <a href="{{ route('projects.index') }}" class="small text-decoration-none text-muted"><i class="bi bi-arrow-left"></i> Kembali</a>
            <h1 class="page-title mt-2 mb-1">Buat project</h1>
            <p class="text-muted mb-4">Project mengelompokkan task, anggota tim, dan board kanban.</p>
            <form method="POST" action="{{ route('projects.store') }}" class="card">
                <div class="card-body p-4">
                    @csrf
                    <div class="mb-3">
                        <label for="name" class="form-label">Nama project</label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="100" autofocus
                               class="form-control @error('name') is-invalid @enderror" placeholder="Contoh: Website Toko">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="key" class="form-label">Kode</label>
                        <input type="text" id="key" name="key" value="{{ old('key') }}" required maxlength="10"
                               class="form-control text-uppercase fw-semibold @error('key') is-invalid @enderror" placeholder="WT" style="max-width: 10rem">
                        @error('key')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Awalan nomor task, misalnya <strong>WT-1</strong>. Tidak bisa diubah setelah dibuat.</div>
                    </div>
                    <div class="mb-4">
                        <label for="description" class="form-label">Deskripsi <span class="text-muted fw-normal">(opsional)</span></label>
                        <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror" placeholder="Tujuan project ini...">{{ old('description') }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary">Buat project</button>
                        <a href="{{ route('projects.index') }}" class="btn btn-light">Batal</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
