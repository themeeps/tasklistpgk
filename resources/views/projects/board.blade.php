@extends('layouts.app')
@section('title', 'Board '.$project->name)

@section('content')
    @include('partials.project-header')
    @include('partials.task-filters')

    <div class="board" data-board>
        @foreach(\App\Enums\TaskStatus::cases() as $status)
            @php($columnTasks = $tasks->get($status->value, collect()))
            <section class="board-column" aria-label="{{ $status->label() }}">
                <div class="board-column-header">
                    <span class="dot bg-{{ $status->color() }}"></span>
                    {{ $status->label() }}
                    <span class="count" data-count-for="{{ $status->value }}">{{ $columnTasks->count() }}</span>
                </div>

                <div class="board-list" data-status="{{ $status->value }}">
                    @foreach($columnTasks as $task)
                        <a href="{{ route('projects.tasks.show', [$project, $task]) }}" class="task-card"
                           style="--card-accent: var(--bs-{{ $task->priority->color() }})"
                           data-task="{{ $task->number }}"
                           data-move-url="{{ route('projects.tasks.move', [$project, $task]) }}">
                            <div class="task-card-title mb-2">{{ $task->title }}</div>
                            @if($task->due_date || $task->comments_count)
                                <div class="meta d-flex align-items-center gap-3 mb-2">
                                    @if($task->due_date)
                                        <span class="{{ $task->isOverdue() ? 'pill pill-danger' : '' }}" title="Tenggat">
                                            <i class="bi bi-calendar-event"></i> {{ $task->due_date->translatedFormat('d M') }}
                                        </span>
                                    @endif
                                    @if($task->comments_count)
                                        <span title="{{ $task->comments_count }} komentar"><i class="bi bi-chat-dots"></i> {{ $task->comments_count }}</span>
                                    @endif
                                </div>
                            @endif
                            <div class="d-flex align-items-center gap-2">
                                @include('partials.type-icon', ['type' => $task->type])
                                <span class="task-key {{ $task->status === \App\Enums\TaskStatus::Done ? 'done' : '' }}">{{ $task->key_label }}</span>
                                <span class="ms-auto d-flex align-items-center gap-2">
                                    @include('partials.priority-icon', ['priority' => $task->priority])
                                    @include('partials.avatar', ['user' => $task->assignee])
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>

                <a href="{{ route('projects.tasks.create', [$project, 'status' => $status->value]) }}" class="board-add">
                    <i class="bi bi-plus-lg"></i> Tambah task
                </a>
            </section>
        @endforeach
    </div>
    <p class="small text-muted mt-1"><i class="bi bi-arrows-move"></i> Seret kartu untuk mengubah status atau urutan.</p>
@endsection
