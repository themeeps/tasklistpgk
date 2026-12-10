@extends('layouts.app')
@section('title', 'Projects')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="page-title mb-0">Projects</h1>
            <div class="text-muted small">{{ $seesAll ? 'Semua project tim, termasuk yang tidak Anda ikuti.' : 'Semua project tempat Anda menjadi anggota.' }}</div>
        </div>
        @can('create', App\Models\Project::class)
            <a href="{{ route('projects.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Buat project</a>
        @endcan
    </div>

    {{-- Filters: search inline, the rest in a popup (modal) --}}
    @php
        $progressOptions = [
            'open' => ['Masih ada task terbuka', 'bi-hourglass-split', 'primary'],
            'finished' => ['Semua task selesai', 'bi-check2-circle', 'success'],
            'empty' => ['Belum ada task', 'bi-inbox', 'secondary'],
        ];
        $membershipOptions = ['' => 'Semua project', 'mine' => 'Project saya', 'others' => 'Project lain'];
        $current = fn (string $key) => (string) ($filters[$key] ?? '');
        $activeOwner = $owners->firstWhere('id', (int) $current('owner'));
        // Active filters shown as removable chips (search has its own box).
        $chips = array_filter([
            'membership' => $seesAll && isset($membershipOptions[$current('membership')]) && $current('membership') !== '' ? $membershipOptions[$current('membership')] : null,
            'owner' => $activeOwner ? 'Pemilik: '.$activeOwner->name : null,
            'progress' => $progressOptions[$current('progress')][0] ?? null,
        ]);
    @endphp

    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <form method="GET" class="input-group" style="max-width: 22rem">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="search" name="q" value="{{ $current('q') }}" class="form-control border-start-0 ps-0" placeholder="Cari nama atau kode project" aria-label="Cari project">
            @foreach(['membership', 'owner', 'progress'] as $key)
                @if($current($key) !== '')<input type="hidden" name="{{ $key }}" value="{{ $current($key) }}">@endif
            @endforeach
        </form>

        <button type="button" class="btn btn-filter" data-bs-toggle="modal" data-bs-target="#projectFilters">
            <i class="bi bi-sliders me-1"></i> Filter
            @if(count($chips))<span class="badge rounded-pill text-bg-primary ms-1">{{ count($chips) }}</span>@endif
        </button>

        @foreach($chips as $key => $label)
            <a href="{{ route('projects.index', \Illuminate\Support\Arr::except(array_filter($filters), $key)) }}" class="filter-chip" title="Hapus filter ini">
                {{ $label }} <i class="bi bi-x-lg"></i>
            </a>
        @endforeach
        @if(array_filter($filters))
            <a href="{{ route('projects.index') }}" class="btn btn-link btn-sm text-decoration-none text-muted">Reset semua</a>
        @endif
    </div>

    <div class="modal fade" id="projectFilters" tabindex="-1" aria-labelledby="projectFiltersTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form method="GET" class="modal-content filter-modal">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h2 class="modal-title h5 mb-0" id="projectFiltersTitle"><i class="bi bi-sliders text-primary me-2"></i>Filter project</h2>
                        <div class="small text-muted">Pilih satu atau beberapa filter, lalu terapkan.</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    @if($current('q') !== '')<input type="hidden" name="q" value="{{ $current('q') }}">@endif

                    @if($seesAll)
                        <div class="filter-section">
                            <div class="filter-label">Keanggotaan</div>
                            <div class="btn-group w-100" role="group" aria-label="Keanggotaan">
                                @foreach($membershipOptions as $value => $label)
                                    <input type="radio" class="btn-check" name="membership" id="membership-{{ $value ?: 'all' }}" value="{{ $value }}" @checked($current('membership') === $value)>
                                    <label class="btn btn-outline-primary" for="membership-{{ $value ?: 'all' }}">{{ $label }}</label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="filter-section">
                        <div class="filter-label">Progres</div>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="progress" id="progress-all" value="" @checked($current('progress') === '')>
                                <label class="filter-option" for="progress-all"><i class="bi bi-grid text-muted"></i> Semua</label>
                            </div>
                            @foreach($progressOptions as $value => [$label, $icon, $color])
                                <div class="col-6">
                                    <input type="radio" class="btn-check" name="progress" id="progress-{{ $value }}" value="{{ $value }}" @checked($current('progress') === $value)>
                                    <label class="filter-option" for="progress-{{ $value }}"><i class="bi {{ $icon }} text-{{ $color }}"></i> {{ $label }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="filter-section mb-0">
                        <div class="filter-label">Pemilik</div>
                        <div class="filter-owner-list">
                            <input type="radio" class="btn-check" name="owner" id="owner-all" value="" @checked($current('owner') === '')>
                            <label class="filter-option" for="owner-all">
                                <span class="avatar avatar-empty"><i class="bi bi-people"></i></span> Semua pemilik
                            </label>
                            @foreach($owners as $owner)
                                <input type="radio" class="btn-check" name="owner" id="owner-{{ $owner->id }}" value="{{ $owner->id }}" @checked($current('owner') === (string) $owner->id)>
                                <label class="filter-option" for="owner-{{ $owner->id }}">
                                    @include('partials.avatar', ['user' => $owner])
                                    <span class="text-truncate">{{ $owner->name }}</span>
                                    <span class="small text-muted ms-auto">{{ '@'.$owner->username }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <a href="{{ route('projects.index', array_filter(['q' => $current('q')])) }}" class="btn btn-light me-auto">Reset</a>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Terapkan</button>
                </div>
            </form>
        </div>
    </div>

    @if($projects->isEmpty() && array_filter($filters))
        <div class="card">
            <div class="empty-state">
                <span class="icon"><i class="bi bi-search"></i></span>
                <div class="fw-semibold text-body">Tidak ada hasil</div>
                <div class="small">Tidak ada project yang cocok dengan filter.</div>
            </div>
        </div>
    @elseif($projects->isEmpty())
        <div class="card">
            <div class="empty-state">
                <span class="icon"><i class="bi bi-folder2-open"></i></span>
                <div class="fw-semibold text-body">Belum ada project</div>
                <div class="small mb-3">Project mengelompokkan task dan anggota tim.</div>
                @can('create', App\Models\Project::class)
                    <a href="{{ route('projects.create') }}" class="btn btn-primary">Buat project pertama</a>
                @else
                    <div class="small text-muted">Belum ada project yang dibuat oleh tim.</div>
                @endcan
            </div>
        </div>
    @else
        <div class="row g-3">
            @foreach($projects as $project)
                {{-- Take Out (cancelled) tasks do not count towards progress --}}
                @php($total = $project->tasks_count - $project->take_out_tasks_count)
                @php($pct = $total ? round($project->done_tasks_count / $total * 100) : 0)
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
