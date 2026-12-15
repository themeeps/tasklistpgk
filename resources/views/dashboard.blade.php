@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    {{-- Managers oversee projects rather than receive tasks: no "Ditugaskan ke saya" card --}}
    @php($isManager = auth()->user()->role === \App\Enums\UserRole::Manager)
    <div class="welcome-banner mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <div class="small opacity-75">{{ now()->translatedFormat('l, d F Y') }}</div>
            <h1 class="h3 fw-bold mb-1 d-flex flex-wrap align-items-center gap-2">
                <span>Halo, {{ auth()->user()->name }} 👋</span>
                <span class="welcome-role badge rounded-pill bg-white bg-opacity-25 text-white fw-semibold" title="{{ auth()->user()->role->description() }}">{{ auth()->user()->role->label() }}</span>
            </h1>
            <div class="opacity-75">
                @if($isManager)
                    Pantau progres {{ $projects->count() }} project tim di bawah ini.
                @elseif($stats['open'])
                    Ada {{ $stats['open'] }} task terbuka yang ditugaskan ke Anda.
                @else
                    Tidak ada task terbuka. Waktunya ambil pekerjaan baru!
                @endif
            </div>
        </div>
        @can('create', App\Models\Project::class)
            <a href="{{ route('projects.create') }}" class="btn btn-light fw-semibold"><i class="bi bi-plus-lg me-1"></i> Project baru</a>
        @endcan
    </div>

    <div class="row g-3 mb-4">
        @foreach([
            ['Task terbuka', $stats['open'], 'bi-list-check', '#eef2ff', '#4f46e5'],
            ['Lewat tenggat', $stats['overdue'], 'bi-alarm', '#fee2e2', '#dc2626'],
            ['Selesai minggu ini', $stats['doneThisWeek'], 'bi-check2-circle', '#d1fae5', '#059669'],
            ['Project', $stats['projects'], 'bi-folder2-open', '#fef3c7', '#d97706'],
        ] as [$label, $value, $icon, $bg, $fg])
            <div class="col-6 col-xl-3">
                <div class="card stat-card h-100">
                    <span class="stat-icon" style="background: {{ $bg }}; color: {{ $fg }}"><i class="bi {{ $icon }}"></i></span>
                    <div>
                        <div class="stat-value">{{ $value }}</div>
                        <div class="stat-label">{{ $label }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-4">
        @unless($isManager)
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header d-flex flex-wrap align-items-center gap-2">
                    <span class="fw-semibold">Ditugaskan ke saya</span>
                    <span class="pill pill-primary">{{ $stats['open'] }}</span>
                    @if($stats['open'] > 1)
                        <div class="btn-group btn-group-sm ms-auto" role="group" aria-label="Urutkan task">
                            @foreach(['newest' => ['Terbaru', 'bi-sort-down'], 'oldest' => ['Terlama', 'bi-sort-up']] as $value => [$label, $icon])
                                <a href="{{ route('dashboard', $value === 'newest' ? [] : ['sort' => $value]) }}"
                                   class="btn btn-outline-primary {{ $sort === $value ? 'active' : '' }}" @if($sort === $value) aria-current="true" @endif>
                                    <i class="bi {{ $icon }} me-1"></i>{{ $label }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
                @if($myTasks->isEmpty())
                    <div class="empty-state">
                        <span class="icon"><i class="bi bi-cup-hot"></i></span>
                        <div class="fw-semibold text-body">Semua beres!</div>
                        <div class="small">Tidak ada task terbuka yang ditugaskan ke Anda.</div>
                    </div>
                @else
                    <div class="task-scroll">
                    <div class="list-group list-group-flush" id="my-tasks">
                        @include('partials.my-task-rows', ['tasks' => $myTasks])
                    </div>
                    {{-- resources/js/load-more.js fetches the next 10 once this scrolls into view; a click works too --}}
                    @if($myTasks->hasMorePages())
                        <div class="text-center p-3 border-top">
                            <button type="button" class="btn btn-sm btn-light" data-load-more="{{ $myTasks->nextPageUrl() }}" data-target="#my-tasks">Muat lagi</button>
                        </div>
                    @endif
                    </div>
                @endif
            </div>
        </div>

        @endunless

        <div class="{{ $isManager ? 'col-12' : 'col-xl-4' }}">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Progres project</span>
                    <a href="{{ route('projects.index') }}" class="small text-decoration-none">Lihat semua</a>
                </div>
                @if($projects->isEmpty())
                    <div class="empty-state">
                        <span class="icon"><i class="bi bi-folder-plus"></i></span>
                        <div class="small">{{ auth()->user()->role->seesAllProjects() ? 'Belum ada project.' : 'Anda belum tergabung di project mana pun.' }}</div>
                        @can('create', App\Models\Project::class)
                            <a href="{{ route('projects.create') }}" class="btn btn-primary btn-sm mt-3">Buat project pertama</a>
                        @endcan
                    </div>
                @else
                    {{-- Full width for managers: lay the projects out in columns --}}
                    <div class="list-group list-group-flush {{ $isManager ? 'project-progress-grid' : '' }}">
                        @foreach($projects as $project)
                            {{-- Take Out (cancelled) tasks do not count towards progress --}}
                            @php($done = $project->done_tasks_count)
                            @php($total = $project->tasks_count - $project->take_out_tasks_count)
                            @php($pct = $total ? round($done / $total * 100) : 0)
                            <a href="{{ route('projects.board', $project) }}" class="list-group-item list-group-item-action py-3">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    @include('partials.project-key')
                                    <span class="fw-medium text-truncate flex-grow-1">{{ $project->name }}</span>
                                    <span class="small text-muted">{{ $pct }}%</span>
                                </div>
                                <div class="progress" style="height: 6px" role="progressbar" aria-label="Progres {{ $project->name }}"
                                     aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="progress-bar" style="width: {{ $pct }}%; background: {{ $project->color() }}"></div>
                                </div>
                                <div class="small text-muted mt-1">{{ $done }} dari {{ $total }} task selesai</div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
