@extends('layouts.app')
@section('title', 'Kode kategori')

@section('content')
    <div class="mb-4">
        <h1 class="page-title mb-0">Kode kategori</h1>
        <div class="text-muted small">
            Pilihan kode saat membuat project. Kode project dibuat dari kode kategori + nomor urut, misalnya <strong>NET1</strong>, <strong>NET2</strong>.
        </div>
    </div>

    {{-- Add --}}
    <form method="POST" action="{{ route('category-codes.store') }}" class="card mb-4">
        @csrf
        <div class="card-body d-flex flex-wrap align-items-start gap-2">
            <div style="width: 9rem">
                <input type="text" name="code" value="{{ $errors->any() ? old('code') : '' }}" required maxlength="6" placeholder="NET" aria-label="Kode"
                       class="form-control text-uppercase fw-semibold @error('code') is-invalid @enderror">
                @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="flex-grow-1" style="min-width: 14rem">
                <input type="text" name="full_code" value="{{ $errors->any() ? old('full_code') : '' }}" required maxlength="100" placeholder="Networking" aria-label="Nama lengkap"
                       class="form-control @error('full_code') is-invalid @enderror">
                @error('full_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Tambah kode</button>
        </div>
    </form>

    @if($categories->isEmpty())
        <div class="card"><div class="empty-state">
            <span class="icon"><i class="bi bi-tags"></i></span>
            <div class="small">Belum ada kode kategori. Tambahkan di atas, misalnya NET — Networking.</div>
        </div></div>
    @else
        <div class="table-card">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                    <tr>
                        <th class="ps-3" style="width: 10rem">Kode</th>
                        <th>Nama lengkap</th>
                        <th class="text-end">Project</th>
                        <th class="pe-3 text-end"><span class="visually-hidden">Aksi</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($categories as $category)
                        @php($bag = $errors->getBag('edit'.$category->id))
                        <tr>
                            <td class="ps-3">
                                <input type="text" name="code" form="edit-{{ $category->id }}" required maxlength="6" aria-label="Kode"
                                       value="{{ $bag->any() ? old('code') : $category->code }}"
                                       class="form-control form-control-sm text-uppercase fw-semibold {{ $bag->has('code') ? 'is-invalid' : '' }}">
                                @if($bag->has('code'))<div class="invalid-feedback">{{ $bag->first('code') }}</div>@endif
                            </td>
                            <td>
                                <input type="text" name="full_code" form="edit-{{ $category->id }}" required maxlength="100" aria-label="Nama lengkap"
                                       value="{{ $bag->any() ? old('full_code') : $category->full_code }}"
                                       class="form-control form-control-sm {{ $bag->has('full_code') ? 'is-invalid' : '' }}">
                                @if($bag->has('full_code'))<div class="invalid-feedback">{{ $bag->first('full_code') }}</div>@endif
                            </td>
                            <td class="text-end">{{ $category->projects_count }}</td>
                            <td class="pe-3 text-end text-nowrap">
                                <form id="edit-{{ $category->id }}" method="POST" action="{{ route('category-codes.update', $category) }}" class="d-inline">
                                    @csrf @method('PUT')
                                    <button class="btn btn-sm btn-outline-primary">Simpan</button>
                                </form>
                                @if($category->projects_count === 0)
                                    <form method="POST" action="{{ route('category-codes.destroy', $category) }}" class="d-inline"
                                          data-confirm="Hapus kode {{ $category->code }}?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
                                @else
                                    <button class="btn btn-sm btn-outline-secondary" disabled title="Masih dipakai project"><i class="bi bi-trash"></i></button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <p class="small text-muted mt-2">Mengubah kode tidak mengubah kode project yang sudah ada; hanya project baru yang memakai kode baru.</p>
    @endif
@endsection
