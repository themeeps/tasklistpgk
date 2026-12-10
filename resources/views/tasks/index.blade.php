@extends('layouts.app')
@section('title', 'Backlog '.$project->name)

@section('content')
    @include('partials.project-header')
    @include('partials.task-filters', ['showStatus' => true])

    @if($tasks->isEmpty())
        <div class="card">
            <div class="empty-state">
                <span class="icon"><i class="bi bi-inbox"></i></span>
                @if(array_filter($filters))
                    <div class="fw-semibold text-body">Tidak ada hasil</div>
                    <div class="small">Tidak ada task yang cocok dengan filter.</div>
                @else
                    <div class="fw-semibold text-body">Backlog masih kosong</div>
                    @can('work', $project)
                        <div class="small mb-3">Tambahkan task pertama untuk project ini.</div>
                        <a href="{{ route('projects.tasks.create', $project) }}" class="btn btn-primary btn-sm">Buat task</a>
                    @else
                        <div class="small">Belum ada task di project ini.</div>
                    @endcan
                @endif
            </div>
        </div>
    @else
        <div class="table-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                    <tr>
                        <th class="ps-3" style="width: 7rem">Kode</th>
                        <th>Judul</th>
                        <th>Status</th>
                        <th>Prioritas</th>
                        <th>Assignee</th>
                        <th>Tenggat</th>
                        <th class="pe-3">Diperbarui</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($tasks as $task)
                        <tr>
                            <td class="ps-3 text-nowrap">
                                @include('partials.type-icon', ['type' => $task->type])
                                <a href="{{ route('projects.tasks.show', [$project, $task]) }}" class="task-key text-decoration-none ms-1 {{ $task->status->isClosed() ? 'done' : '' }}">{{ $task->key_label }}</a>
                            </td>
                            <td><a href="{{ route('projects.tasks.show', [$project, $task]) }}" class="text-body text-decoration-none fw-medium">{{ $task->title }}</a></td>
                            <td>@include('partials.status-badge', ['status' => $task->status])</td>
                            <td>@include('partials.priority-pill', ['priority' => $task->priority])</td>
                            <td class="text-nowrap">
                                <span class="d-inline-flex align-items-center gap-2">
                                    @include('partials.avatar', ['user' => $task->assignee])
                                    <span class="small {{ $task->assignee ? '' : 'text-muted' }}">{{ $task->assignee?->name ?? 'Belum di-assign' }}</span>
                                </span>
                            </td>
                            <td class="text-nowrap small">
                                @if($task->due_date)
                                    <span class="{{ $task->isOverdue() ? 'pill pill-danger' : '' }}">{{ $task->due_date->translatedFormat('d M Y') }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="pe-3 text-nowrap small text-muted">{{ $task->updated_at->diffForHumans() }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $tasks->links() }}</div>
    @endif
@endsection
