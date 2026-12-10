@extends('layouts.app')
@section('title', 'Pengaturan '.$project->name)

@section('content')
    @include('partials.project-header')

    <div class="row g-4">
        <div class="col-lg-6">
            @cannot('update', $project)
                <div class="card card-body p-4">
                    <h2 class="h6 mb-2">Detail project</h2>
                    <dl class="detail-list small mb-0">
                        <dt>Nama</dt><dd>{{ $project->name }}</dd>
                        <dt>Kode</dt><dd>{{ $project->key }}</dd>
                        <dt>Pemilik</dt><dd>{{ $project->owner->name }}</dd>
                    </dl>
                    <p class="small text-muted mb-0"><i class="bi bi-lock me-1"></i>Hanya pemilik project yang bisa mengubah detail project.</p>
                </div>
            @else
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
            @endcannot

            @can('delete', $project)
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
            @endcan
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header fw-semibold">Anggota ({{ $project->members->count() }})</div>
                <ul class="list-group list-group-flush">
                    @foreach($project->members as $member)
                        <li class="list-group-item d-flex align-items-center gap-2">
                            @include('partials.avatar', ['user' => $member])
                            <div class="flex-grow-1" style="min-width:0">
                                <div>{{ $member->name }}</div>
                                <div class="small text-muted text-truncate">{{ '@'.$member->username }} · {{ $member->email }}</div>
                            </div>
                            @include('partials.role-badge', ['role' => $member->role])
                            @if($project->isOwner($member))
                                <span class="pill pill-secondary"><i class="bi bi-star-fill"></i>Pemilik</span>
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
                        {{-- Suggestions while typing: resources/js/member-picker.js --}}
                        <div class="position-relative" data-member-picker>
                            <div class="input-group has-validation">
                                <input type="text" id="member" name="member" value="{{ old('member') }}" required autocapitalize="none" spellcheck="false"
                                       autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="member-suggestions"
                                       class="form-control @error('member') is-invalid @enderror" placeholder="Ketik nama, username, atau email">
                                <button class="btn btn-outline-primary">Tambah</button>
                                @error('member')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div id="member-suggestions" class="member-suggest" role="listbox" hidden></div>
                            <script type="application/json" data-member-candidates>@json($candidates)</script>
                        </div>
                        <div class="form-text">Ketik nama, username, atau email, lalu pilih dari daftar.</div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
