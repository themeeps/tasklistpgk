@extends('layouts.app')
@section('title', 'Board '.$project->name)

@section('content')
    @include('partials.project-header')
    @include('partials.task-filters')

    {{-- data-board turns on drag & drop (resources/js/board.js) --}}
    <div class="board" @can('work', $project) data-board @endcan>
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
                           data-move-url="{{ route('projects.tasks.move', [$project, $task]) }}"
                           @can('move', $task) data-movable @else title="Hanya assignee, pembuat task, atau supervisor yang bisa memindahkan kartu ini" @endcan>
                            <div class="task-card-title mb-2">{{ $task->title }}</div>
                            @php($showDue = $task->due_date && $task->status !== \App\Enums\TaskStatus::Done)
                            @if($showDue || $task->comments_count)
                                <div class="meta d-flex align-items-center gap-3 mb-2 {{ $task->comments_count ? '' : 'due-only' }}">
                                    @if($showDue)
                                        <span class="card-due {{ $task->isOverdue() ? 'pill pill-danger' : '' }}" title="Tenggat">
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
                                <span class="task-key {{ $task->status->isClosed() ? 'done' : '' }}">{{ $task->key_label }}</span>
                                <span class="ms-auto d-flex align-items-center gap-2">
                                    @include('partials.priority-icon', ['priority' => $task->priority])
                                    @include('partials.assignees', ['users' => $task->assignees, 'max' => 3])
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>

                {{-- No "add" in Take Out: a new task is never cancelled straight away --}}
                @if($status !== \App\Enums\TaskStatus::TakeOut && auth()->user()->can('work', $project))
                    <a href="{{ route('projects.tasks.create', [$project, 'status' => $status->value]) }}" class="board-add">
                        <i class="bi bi-plus-lg"></i> Tambah task
                    </a>
                @endif
            </section>
        @endforeach
    </div>
    @can('work', $project)
        <p class="small text-muted mt-1"><i class="bi bi-arrows-move"></i> Seret kartu untuk mengubah status atau urutan. Kartu hanya bisa digeser oleh assignee, pembuat task, atau supervisor.</p>
    @endcan
@endsection
