@extends('layouts.app')
@section('title', 'Projects')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="page-title mb-0">Projects</h1>
            <div class="text-muted small">Semua project tempat Anda menjadi anggota.</div>
        </div>
        <a href="{{ route('projects.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Buat project</a>
    </div>

    @if($projects->isEmpty())
        <div class="card">
            <div class="empty-state">
                <span class="icon"><i class="bi bi-folder2-open"></i></span>
                <div class="fw-semibold text-body">Belum ada project</div>
                <div class="small mb-3">Buat project untuk mulai mengelola task bersama tim.</div>
                <a href="{{ route('projects.create') }}" class="btn btn-primary">Buat project pertama</a>
            </div>
        </div>
    @else
        <div class="row g-3">
            @foreach($projects as $project)
                @php($done = $project->tasks_count - $project->open_tasks_count)
                @php($pct = $project->tasks_count ? round($done / $project->tasks_count * 100) : 0)
                <div class="col-md-6 col-xl-4">
                    <a href="{{ route('projects.board', $project) }}" class="card h-100 text-decoration-none text-body task-card p-0" style="cursor:pointer">
                        <div class="card-body">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-3 text-white fw-bold"
                                      style="width:42px;height:42px;background:{{ $project->color() }};font-size:.8rem">{{ mb_substr($project->key, 0, 3) }}</span>
                                <div class="min-w-0" style="min-width:0">
                                    <div class="fw-semibold text-truncate">{{ $project->name }}</div>
                                    <div class="small text-muted">{{ $project->key }} · {{ $project->members_count }} anggota</div>
                                </div>
                            </div>
                            <p class="small text-muted mb-3" style="min-height: 2.5em">{{ \Illuminate\Support\Str::limit($project->description ?: 'Tanpa deskripsi.', 90) }}</p>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">{{ $project->open_tasks_count }} task terbuka</span>
                                <span class="fw-semibold">{{ $pct }}%</span>
                            </div>
                            <div class="progress" style="height: 6px" role="progressbar" aria-label="Progres" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: {{ $pct }}%; background: {{ $project->color() }}"></div>
                            </div>
                        </div>
                        <div class="card-footer bg-transparent d-flex align-items-center gap-2 small text-muted">
                            @include('partials.avatar', ['user' => $project->owner])
                            Pemilik: {{ $project->owner->name }}
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    @endif
@endsection
