{{--
    Shared filter bar for the board and backlog, same pattern as the project list:
    search inline, the other filters in a popup (modal), active filters as removable chips.
    $showStatus adds the status filter (backlog only; the board already has a column per status).
--}}
@use('App\Enums\TaskPriority')
@use('App\Enums\TaskStatus')
@use('App\Enums\TaskType')
@php
    $showStatus = $showStatus ?? false;
    $keys = array_values(array_filter(['status', 'type', 'priority', 'assignee'], fn ($key) => $key !== 'status' || $showStatus));
    $current = fn (string $key) => (string) ($filters[$key] ?? '');
    $activeAssignee = $members->firstWhere('id', (int) $current('assignee'));

    // Active filters shown as removable chips (search has its own box).
    $chips = array_filter([
        'status' => $showStatus ? TaskStatus::tryFrom($current('status'))?->label() : null,
        'type' => ($type = TaskType::tryFrom($current('type'))) ? 'Tipe: '.$type->label() : null,
        'priority' => ($priority = TaskPriority::tryFrom($current('priority'))) ? 'Prioritas: '.$priority->label() : null,
        'assignee' => match (true) {
            $current('assignee') === 'none' => 'Belum di-assign',
            $activeAssignee !== null => 'Assignee: '.$activeAssignee->name,
            default => null,
        },
    ]);
@endphp

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <form method="GET" class="input-group" style="max-width: 20rem">
        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
        <input type="search" name="q" value="{{ $current('q') }}" class="form-control border-start-0 ps-0" placeholder="Cari judul atau {{ $project->key }}-12" aria-label="Cari task">
        @foreach($keys as $key)
            @if($current($key) !== '')<input type="hidden" name="{{ $key }}" value="{{ $current($key) }}">@endif
        @endforeach
    </form>

    <button type="button" class="btn btn-filter" data-bs-toggle="modal" data-bs-target="#taskFilters">
        <i class="bi bi-sliders me-1"></i> Filter
        @if(count($chips))<span class="badge rounded-pill text-bg-primary ms-1">{{ count($chips) }}</span>@endif
    </button>

    @foreach($chips as $key => $label)
        <a href="{{ request()->fullUrlWithoutQuery([$key, 'page']) }}" class="filter-chip" title="Hapus filter ini">
            {{ $label }} <i class="bi bi-x-lg"></i>
        </a>
    @endforeach
    @if(array_filter($filters))
        <a href="{{ url()->current() }}" class="btn btn-link btn-sm text-decoration-none text-muted">Reset semua</a>
    @endif
</div>

<div class="modal fade" id="taskFilters" tabindex="-1" aria-labelledby="taskFiltersTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form method="GET" class="modal-content filter-modal">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h2 class="modal-title h5 mb-0" id="taskFiltersTitle"><i class="bi bi-sliders text-primary me-2"></i>Filter task</h2>
                    <div class="small text-muted">Pilih satu atau beberapa filter, lalu terapkan.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                @if($current('q') !== '')<input type="hidden" name="q" value="{{ $current('q') }}">@endif

                @if($showStatus)
                    <div class="filter-section">
                        <div class="filter-label">Status</div>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="status" id="tf-status-all" value="" @checked($current('status') === '')>
                                <label class="filter-option" for="tf-status-all"><i class="bi bi-grid text-muted"></i> Semua status</label>
                            </div>
                            @foreach(TaskStatus::cases() as $status)
                                <div class="col-6">
                                    <input type="radio" class="btn-check" name="status" id="tf-status-{{ $status->value }}" value="{{ $status->value }}" @checked($current('status') === $status->value)>
                                    <label class="filter-option" for="tf-status-{{ $status->value }}">
                                        <i class="bi bi-circle-fill text-{{ $status->color() }}" style="font-size: 0.55rem"></i> {{ $status->label() }}
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="filter-section">
                    <div class="filter-label">Tipe</div>
                    <div class="row g-2">
                        <div class="col-6 col-sm-3">
                            <input type="radio" class="btn-check" name="type" id="tf-type-all" value="" @checked($current('type') === '')>
                            <label class="filter-option" for="tf-type-all"><i class="bi bi-grid text-muted"></i> Semua</label>
                        </div>
                        @foreach(TaskType::cases() as $type)
                            <div class="col-6 col-sm-3">
                                <input type="radio" class="btn-check" name="type" id="tf-type-{{ $type->value }}" value="{{ $type->value }}" @checked($current('type') === $type->value)>
                                <label class="filter-option" for="tf-type-{{ $type->value }}">@include('partials.type-icon', ['type' => $type]) {{ $type->label() }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="filter-section">
                    <div class="filter-label">Prioritas</div>
                    <div class="row g-2">
                        <div class="col-6 col-sm-4">
                            <input type="radio" class="btn-check" name="priority" id="tf-priority-all" value="" @checked($current('priority') === '')>
                            <label class="filter-option" for="tf-priority-all"><i class="bi bi-grid text-muted"></i> Semua</label>
                        </div>
                        @foreach(TaskPriority::cases() as $priority)
                            <div class="col-6 col-sm-4">
                                <input type="radio" class="btn-check" name="priority" id="tf-priority-{{ $priority->value }}" value="{{ $priority->value }}" @checked($current('priority') === $priority->value)>
                                <label class="filter-option" for="tf-priority-{{ $priority->value }}">@include('partials.priority-icon', ['priority' => $priority]) {{ $priority->label() }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="filter-section mb-0">
                    <div class="filter-label">Assignee</div>
                    <div class="filter-owner-list">
                        <input type="radio" class="btn-check" name="assignee" id="tf-assignee-all" value="" @checked($current('assignee') === '')>
                        <label class="filter-option" for="tf-assignee-all">
                            <span class="avatar avatar-empty"><i class="bi bi-people"></i></span> Semua orang
                        </label>
                        <input type="radio" class="btn-check" name="assignee" id="tf-assignee-none" value="none" @checked($current('assignee') === 'none')>
                        <label class="filter-option" for="tf-assignee-none">
                            @include('partials.avatar', ['user' => null]) Belum di-assign
                        </label>
                        @foreach($members as $member)
                            <input type="radio" class="btn-check" name="assignee" id="tf-assignee-{{ $member->id }}" value="{{ $member->id }}" @checked($current('assignee') === (string) $member->id)>
                            <label class="filter-option" for="tf-assignee-{{ $member->id }}">
                                @include('partials.avatar', ['user' => $member])
                                <span class="text-truncate">{{ $member->name }}{{ $member->id === auth()->id() ? ' (saya)' : '' }}</span>
                                <span class="small text-muted ms-auto">{{ '@'.$member->username }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <a href="{{ url()->current().($current('q') !== '' ? '?'.http_build_query(['q' => $current('q')]) : '') }}" class="btn btn-light me-auto">Reset</a>
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Terapkan</button>
            </div>
        </form>
    </div>
</div>
