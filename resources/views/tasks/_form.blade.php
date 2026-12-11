@csrf
<div class="row g-3">
    <div class="col-12">
        <label for="title" class="form-label">Judul</label>
        <input type="text" id="title" name="title" value="{{ old('title', $task->title) }}" required maxlength="255" autofocus
               class="form-control @error('title') is-invalid @enderror" placeholder="Apa yang perlu dikerjakan?">
        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="type" class="form-label">Tipe</label>
        <select id="type" name="type" class="form-select @error('type') is-invalid @enderror">
            @foreach(\App\Enums\TaskType::cases() as $type)
                <option value="{{ $type->value }}" @selected(old('type', $task->type?->value) === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </select>
        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label for="priority" class="form-label">Prioritas</label>
        <select id="priority" name="priority" class="form-select @error('priority') is-invalid @enderror">
            @foreach(\App\Enums\TaskPriority::cases() as $priority)
                <option value="{{ $priority->value }}" @selected(old('priority', $task->priority?->value) === $priority->value)>{{ $priority->label() }}</option>
            @endforeach
        </select>
        @error('priority')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        {{-- Existing task: only its assignee or creator may change the status --}}
        @php($statusLocked = $task->exists && auth()->user()->cannot('move', $task))
        <label for="status" class="form-label">Status</label>
        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" @disabled($statusLocked)>
            @foreach(\App\Enums\TaskStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(old('status', $task->status?->value) === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        @if($statusLocked)
            <input type="hidden" name="status" value="{{ $task->status->value }}">
            <div class="form-text"><i class="bi bi-lock me-1"></i>Hanya assignee, pembuat task, atau supervisor yang bisa mengubah status.</div>
        @endif
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        {{-- After a failed submit, an empty old('assignee_ids') means "nobody ticked", not "use the saved ones". --}}
        @php($checkedAssignees = array_map('intval', old('title') !== null
            ? (array) old('assignee_ids', [])
            : ($task->exists ? $task->assignees->modelKeys() : [])))
        <span class="form-label d-block" id="assignees-label">Assignee <span class="text-muted">(multi-assign)</span></span>
        <div class="assignee-picker @if($errors->has('assignee_ids') || $errors->has('assignee_ids.*')) is-invalid @endif"
             role="group" aria-labelledby="assignees-label">
            @forelse($members as $member)
                <label class="assignee-option">
                    <input type="checkbox" class="form-check-input" name="assignee_ids[]" value="{{ $member->id }}"
                           @checked(in_array($member->id, $checkedAssignees, true))>
                    @include('partials.avatar', ['user' => $member])
                    <span class="text-truncate">{{ $member->name }}@if($member->id === auth()->id()) <span class="text-muted">(saya)</span>@endif</span>
                </label>
            @empty
                <div class="small text-muted p-2">Project ini belum punya anggota.</div>
            @endforelse
        </div>
        @if($errors->has('assignee_ids') || $errors->has('assignee_ids.*'))
            <div class="invalid-feedback d-block">{{ $errors->first('assignee_ids') ?: $errors->first('assignee_ids.*') }}</div>
        @endif
        <div class="form-text">
            Kosongkan semua jika belum di-assign. Hanya anggota project yang bisa dipilih.
            @can('manageMembers', $project)
                <a href="{{ route('projects.edit', $project) }}" class="text-decoration-none">Tambah anggota di Pengaturan</a>.
            @else
                Minta pemilik project atau supervisor untuk menambahkan anggota.
            @endcan
        </div>
    </div>
    <div class="col-md-6">
        <label for="due_date" class="form-label">Tenggat <span class="text-muted">(opsional)</span></label>
        <input type="date" id="due_date" name="due_date" value="{{ old('due_date', $task->due_date?->format('Y-m-d')) }}"
               class="form-control @error('due_date') is-invalid @enderror">
        @error('due_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label for="description" class="form-label">Deskripsi</label>
        <textarea id="description" name="description" rows="8" class="form-control @error('description') is-invalid @enderror"
                  placeholder="Detail, langkah reproduksi bug, kriteria selesai, ...">{{ old('description', $task->description) }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
