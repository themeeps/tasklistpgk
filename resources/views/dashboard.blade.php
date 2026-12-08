@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    <div class="welcome-banner mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <div class="small opacity-75">{{ now()->translatedFormat('l, d F Y') }}</div>
            <h1 class="h3 fw-bold mb-1">Halo, {{ auth()->user()->name }} 👋</h1>
            <div class="opacity-75">
                @if($stats['open'])
                    Ada {{ $stats['open'] }} task terbuka yang ditugaskan ke Anda.
                @else
                    Tidak ada task terbuka. Waktunya ambil pekerjaan baru!
                @endif
            </div>
        </div>
        <a href="{{ route('projects.create') }}" class="btn btn-light fw-semibold"><i class="bi bi-plus-lg me-1"></i> Project baru</a>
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
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="fw-semibold">Ditugaskan ke saya</span>
                    <span class="pill pill-primary">{{ $myTasks->count() }}</span>
                </div>
                @if($myTasks->isEmpty())
                    <div class="empty-state">
                        <span class="icon"><i class="bi bi-cup-hot"></i></span>
                        <div class="fw-semibold text-body">Semua beres!</div>
                        <div class="small">Tidak ada task terbuka yang ditugaskan ke Anda.</div>
                    </div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach($myTasks as $task)
                            <a href="{{ route('projects.tasks.show', [$task->project, $task]) }}" class="list-group-item list-group-item-action task-row">
                                @include('partials.type-icon', ['type' => $task->type])
                                <div class="flex-grow-1 min-w-0" style="min-width:0">
                                    <div class="text-truncate fw-medium">{{ $task->title }}</div>
                                    <div class="small text-muted">
                                        <span class="task-key">{{ $task->key_label }}</span> · {{ $task->project->name }}
                                        @if($task->due_date)
                                            · <span class="{{ $task->isOverdue() ? 'text-danger fw-semibold' : '' }}"><i class="bi bi-calendar-event"></i> {{ $task->due_date->translatedFormat('d M') }}</span>
                                        @endif
                                    </div>
                                </div>
                                <span class="d-none d-sm-inline">@include('partials.priority-pill', ['priority' => $task->priority])</span>
                                @include('partials.status-badge', ['status' => $task->status])
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Progres project</span>
                    <a href="{{ route('projects.index') }}" class="small text-decoration-none">Lihat semua</a>
                </div>
                @if($projects->isEmpty())
                    <div class="empty-state">
                        <span class="icon"><i class="bi bi-folder-plus"></i></span>
                        <div class="small">Anda belum tergabung di project mana pun.</div>
                        <a href="{{ route('projects.create') }}" class="btn btn-primary btn-sm mt-3">Buat project pertama</a>
                    </div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach($projects as $project)
                            @php($done = $project->tasks_count - $project->open_tasks_count)
                            @php($pct = $project->tasks_count ? round($done / $project->tasks_count * 100) : 0)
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
                                <div class="small text-muted mt-1">{{ $done }} dari {{ $project->tasks_count }} task selesai</div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
