{{-- Rows of "Ditugaskan ke saya"; also returned by DashboardController@tasks when scrolling loads more --}}
@foreach($tasks as $task)
    <a href="{{ route('projects.tasks.show', [$task->project, $task]) }}" class="list-group-item list-group-item-action task-row">
        @include('partials.type-icon', ['type' => $task->type])
        <div class="task-row-main">
            <div class="text-truncate fw-medium">{{ $task->title }}</div>
            <div class="small text-muted">
                <span class="task-key">{{ $task->key_label }}</span> · {{ $task->project->name }}
                @if($task->due_date)
                    · <span class="{{ $task->isOverdue() ? 'text-danger fw-semibold' : '' }}" title="Tenggat"><i class="bi bi-calendar-event"></i> {{ $task->due_date->translatedFormat('d M') }}</span>
                @endif
                {{-- Narrow screens have no room for the middle column --}}
                <span class="d-md-none">· Dibuat {{ $task->created_at->translatedFormat('d M Y') }}</span>
            </div>
        </div>
        <div class="task-row-created d-none d-md-block small" title="{{ $task->created_at->translatedFormat('d M Y H:i') }}">
            <div class="text-muted">Dibuat</div>
            <div>{{ $task->created_at->translatedFormat('d M Y') }}</div>
        </div>
        <div class="task-row-end">
            <span class="d-none d-sm-inline">@include('partials.priority-pill', ['priority' => $task->priority])</span>
            @include('partials.status-badge', ['status' => $task->status])
        </div>
    </a>
@endforeach
