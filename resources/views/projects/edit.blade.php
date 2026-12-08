@extends('layouts.app')
@section('title', 'Pengaturan '.$project->name)

@section('content')
    @include('partials.project-header')

    <div class="row g-4">
        <div class="col-lg-6">
            <form method="POST" action="{{ route('projects.update', $project) }}" class="card card-body p-4">
                @csrf @method('PUT')
                <h2 class="h6 mb-3">Detail project</h2>
                <div class="mb-3">
                    <label for="name" class="form-label">Nama project</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $project->name) }}" required maxlength="100"
                           class="form-control @error('name') is-invalid @enderror">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Kode</label>
                    <input type="text" value="{{ $project->key }}" class="form-control" disabled style="max-width: 10rem">
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label">Deskripsi</label>
                    <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror">{{ old('description', $project->description) }}</textarea>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div><button class="btn btn-primary">Simpan</button></div>
            </form>

            <div class="card border-danger mt-4">
                <div class="card-body">
                    <h2 class="h6 text-danger">Hapus project</h2>
                    <p class="small text-muted">Semua task dan komentar di project ini ikut terhapus permanen.</p>
                    <form method="POST" action="{{ route('projects.destroy', $project) }}"
                          data-confirm="Hapus project {{ $project->name }} beserta semua task-nya? Tindakan ini tidak bisa dibatalkan.">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline-danger">Hapus project</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header fw-semibold">Anggota ({{ $project->members->count() }})</div>
                <ul class="list-group list-group-flush">
                    @foreach($project->members as $member)
                        <li class="list-group-item d-flex align-items-center gap-2">
                            @include('partials.avatar', ['user' => $member])
                            <div class="flex-grow-1">
                                <div>{{ $member->name }}</div>
                                <div class="small text-muted">{{ '@'.$member->username }} · {{ $member->email }}</div>
                            </div>
                            @if($project->isOwner($member))
                                <span class="badge text-bg-secondary">Pemilik</span>
                            @else
                                <form method="POST" action="{{ route('projects.members.destroy', [$project, $member]) }}"
                                      data-confirm="Keluarkan {{ $member->name }} dari project? Task yang ditugaskan kepadanya akan menjadi belum di-assign.">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Keluarkan"><i class="bi bi-person-dash"></i></button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <div class="card-body border-top">
                    <form method="POST" action="{{ route('projects.members.store', $project) }}">
                        @csrf
                        <label for="member" class="form-label">Tambah anggota</label>
                        <div class="input-group has-validation">
                            <input type="text" id="member" name="member" value="{{ old('member') }}" required autocapitalize="none" spellcheck="false"
                                   class="form-control @error('member') is-invalid @enderror" placeholder="Email atau username">
                            <button class="btn btn-outline-primary">Tambah</button>
                            @error('member')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-text">Masukkan email atau username. Orang tersebut harus sudah mendaftar akun.</div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
