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
                        <label for="category_code_id" class="form-label">Kode</label>
                        @if($categories->isEmpty())
                            <div class="alert alert-warning small mb-0">
                                Belum ada kode kategori.
                                @can('manage-users')
                                    <a href="{{ route('category-codes.index') }}">Tambahkan di Kode kategori</a> dulu.
                                @else
                                    Minta superadmin menambahkannya dulu.
                                @endcan
                            </div>
                        @else
                            <select id="category_code_id" name="category_code_id" required
                                    class="form-select @error('category_code_id') is-invalid @enderror" style="max-width: 22rem">
                                <option value="" disabled @selected(! old('category_code_id'))>Pilih kode kategori…</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" data-next-key="{{ $category->nextProjectKey() }}"
                                            @selected((int) old('category_code_id') === $category->id)>{{ $category->code }} — {{ $category->full_code }}</option>
                                @endforeach
                            </select>
                            @error('category_code_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text" id="key-preview">Kode project dibuat otomatis dari kode kategori + nomor urut, misalnya <strong>NET1</strong>. Tidak bisa diubah setelah dibuat.</div>
                            <script>
                                (() => {
                                    const select = document.getElementById('category_code_id');
                                    const preview = document.getElementById('key-preview');
                                    const show = () => {
                                        const key = select.selectedOptions[0]?.dataset.nextKey;
                                        if (key) preview.innerHTML = `Kode project: <strong>${key}</strong>, task-nya jadi <strong>${key}-1</strong>, <strong>${key}-2</strong>, … Tidak bisa diubah setelah dibuat.`;
                                    };
                                    select.addEventListener('change', show);
                                    show();
                                })();
                            </script>
                        @endif
                    </div>
                    <div class="mb-4">
                        <label for="description" class="form-label">Deskripsi <span class="text-muted fw-normal">(opsional)</span></label>
                        <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror" placeholder="Tujuan project ini...">{{ old('description') }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary" @disabled($categories->isEmpty())>Buat project</button>
                        <a href="{{ route('projects.index') }}" class="btn btn-light">Batal</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
