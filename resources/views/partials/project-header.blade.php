<div class="mb-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-2">
            <li class="breadcrumb-item"><a href="{{ route('projects.index') }}" class="text-decoration-none text-muted">Projects</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $project->name }}</li>
        </ol>
    </nav>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3" style="min-width:0">
            <span class="d-inline-flex align-items-center justify-content-center rounded-3 text-white fw-bold flex-shrink-0"
                  style="width:44px;height:44px;background:{{ $project->color() }};font-size:.85rem">{{ mb_substr($project->key, 0, 3) }}</span>
            <div style="min-width:0">
                <h1 class="page-title mb-0">{{ $project->name }}</h1>
                @if($project->description)
                    <div class="small text-muted text-truncate" style="max-width: 40rem">{{ $project->description }}</div>
                @endif
            </div>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="d-none d-md-flex" title="Anggota project">
                @foreach($project->members->take(5) as $member)
                    <span style="{{ $loop->first ? '' : 'margin-left:-8px' }}">@include('partials.avatar', ['user' => $member])</span>
                @endforeach
                @if($project->members->count() > 5)
                    <span class="avatar avatar-empty" style="margin-left:-8px">+{{ $project->members->count() - 5 }}</span>
                @endif
            </div>
            @can('work', $project)
                <a href="{{ route('projects.tasks.create', $project) }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> Buat task
                </a>
            @endcan
        </div>
    </div>
    <ul class="nav project-tabs mt-3">
        <li class="nav-item">
            <a class="nav-link @if(request()->routeIs('projects.board')) active @endif" href="{{ route('projects.board', $project) }}">
                <i class="bi bi-kanban me-1"></i> Board
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link @if(request()->routeIs('projects.tasks.*')) active @endif" href="{{ route('projects.tasks.index', $project) }}">
                <i class="bi bi-list-task me-1"></i> Backlog
            </a>
        </li>
        @can('manageMembers', $project)
            <li class="nav-item">
                <a class="nav-link @if(request()->routeIs('projects.edit')) active @endif" href="{{ route('projects.edit', $project) }}">
                    <i class="bi bi-gear me-1"></i> Pengaturan
                </a>
            </li>
        @endcan
    </ul>
</div>
