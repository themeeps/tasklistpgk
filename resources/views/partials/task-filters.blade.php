{{-- Shared filter bar for the board and backlog. $showStatus adds the status dropdown. --}}
<form method="GET" class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div class="input-group" style="max-width: 18rem">
        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control border-start-0 ps-0" placeholder="Cari judul atau {{ $project->key }}-12" aria-label="Cari task">
    </div>
    @if($showStatus ?? false)
        <select name="status" class="form-select w-auto" aria-label="Status">
            <option value="">Semua status</option>
            @foreach(\App\Enums\TaskStatus::cases() as $s)
                <option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>
            @endforeach
        </select>
    @endif
    <select name="type" class="form-select w-auto" aria-label="Tipe">
        <option value="">Semua tipe</option>
        @foreach(\App\Enums\TaskType::cases() as $t)
            <option value="{{ $t->value }}" @selected(($filters['type'] ?? '') === $t->value)>{{ $t->label() }}</option>
        @endforeach
    </select>
    <select name="priority" class="form-select w-auto" aria-label="Prioritas">
        <option value="">Semua prioritas</option>
        @foreach(\App\Enums\TaskPriority::cases() as $p)
            <option value="{{ $p->value }}" @selected(($filters['priority'] ?? '') === $p->value)>{{ $p->label() }}</option>
        @endforeach
    </select>
    <select name="assignee" class="form-select w-auto" aria-label="Assignee">
        <option value="">Semua orang</option>
        <option value="none" @selected(($filters['assignee'] ?? '') === 'none')>Belum di-assign</option>
        @foreach($members as $member)
            <option value="{{ $member->id }}" @selected((string) ($filters['assignee'] ?? '') === (string) $member->id)>{{ $member->name }}</option>
        @endforeach
    </select>
    <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
    @if(array_filter($filters))
        <a href="{{ url()->current() }}" class="btn btn-link text-decoration-none text-muted"><i class="bi bi-x-lg me-1"></i>Reset</a>
    @endif
</form>
