<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
{{-- Sidebar: fixed on desktop, slide-in (offcanvas) on mobile --}}
<aside class="app-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="Navigasi utama">
    <div class="offcanvas-body">
        <div class="d-flex align-items-start justify-content-between">
            <a href="{{ route('dashboard') }}" class="sidebar-brand">
                <span class="brand-mark"><i class="bi bi-kanban"></i></span> {{ config('app.name') }}
            </a>
            <button type="button" class="btn-close btn-close-white d-lg-none mt-1" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
        </div>

        <nav class="d-flex flex-column gap-1">
            <a href="{{ route('dashboard') }}" class="sidebar-link @if(request()->routeIs('dashboard')) active @endif">
                <i class="bi bi-grid-1x2"></i> Dashboard
            </a>
            <a href="{{ route('projects.index') }}" class="sidebar-link @if(request()->routeIs('projects.index')) active @endif">
                <i class="bi bi-folder2"></i> Semua project
            </a>
            @can('manage-users')
                <a href="{{ route('users.index') }}" class="sidebar-link @if(request()->routeIs('users.*')) active @endif">
                    <i class="bi bi-people"></i> Kelola user
                </a>
                <a href="{{ route('category-codes.index') }}" class="sidebar-link @if(request()->routeIs('category-codes.*')) active @endif">
                    <i class="bi bi-tags"></i> Kode kategori
                </a>
            @endcan
        </nav>

        {{-- Supervisors: projects they have not joined, still viewable and manageable --}}
        @if(auth()->user()->role === \App\Enums\UserRole::Supervisor)
            <div class="sidebar-heading"><span>Project lain</span></div>
            <nav class="sidebar-projects sidebar-projects-other d-flex flex-column gap-1">
                @forelse($sidebarOtherProjects as $navProject)
                    @php($inProject = request()->route('project')?->is($navProject))
                    <a href="{{ route('projects.board', $navProject) }}" class="sidebar-link @if($inProject) active @endif" title="{{ $navProject->name }}">
                        <span class="project-dot" style="background: {{ $navProject->color() }}">{{ mb_substr($navProject->key, 0, 2) }}</span>
                        <span class="text-truncate">{{ $navProject->name }}</span>
                    </a>
                @empty
                    <span class="sidebar-link small" style="color:#7c84a3">Tidak ada.</span>
                @endforelse
            </nav>
        @endif

        <div class="sidebar-heading">
            {{-- Managers see every project here; everyone else only the ones they joined --}}
            <span>{{ auth()->user()->role === \App\Enums\UserRole::Manager ? 'Semua project' : 'Project saya' }}</span>
            @can('create', App\Models\Project::class)
                <a href="{{ route('projects.create') }}" title="Buat project" aria-label="Buat project"><i class="bi bi-plus-lg"></i></a>
            @endcan
        </div>
        <nav class="sidebar-projects d-flex flex-column gap-1">
            @forelse($sidebarProjects as $navProject)
                @php($inProject = request()->route('project')?->is($navProject))
                <a href="{{ route('projects.board', $navProject) }}" class="sidebar-link @if($inProject) active @endif" title="{{ $navProject->name }}">
                    <span class="project-dot" style="background: {{ $navProject->color() }}">{{ mb_substr($navProject->key, 0, 2) }}</span>
                    <span class="text-truncate">{{ $navProject->name }}</span>
                </a>
            @empty
                <a href="{{ route('projects.create') }}" class="sidebar-link"><i class="bi bi-plus-circle"></i> Buat project pertama</a>
            @endforelse
        </nav>

        <div class="sidebar-user dropup">
            <button class="sidebar-link w-100 border-0 bg-transparent text-start" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="avatar" style="background: {{ auth()->user()->avatarColor() }}; box-shadow: none">{{ auth()->user()->initials() }}</span>
                <span class="flex-grow-1 text-truncate">
                    <span class="d-block text-white small fw-semibold text-truncate">{{ auth()->user()->name }}</span>
                    <span class="d-block small text-truncate" style="color:#8a91ad">{{ '@'.auth()->user()->username }} · {{ auth()->user()->role->label() }}</span>
                </span>
                <i class="bi bi-three-dots-vertical"></i>
            </button>
            <ul class="dropdown-menu shadow">
                <li>
                    <a href="{{ route('password.edit') }}" class="dropdown-item"><i class="bi bi-key me-1"></i> Ubah password</a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="dropdown-item"><i class="bi bi-box-arrow-right me-1"></i> Keluar</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</aside>

<div class="app-main">
    {{-- Top bar (mobile only: menu button + brand) --}}
    <header class="app-topbar d-lg-none">
        <div class="d-flex align-items-center gap-2 px-3 py-2">
            <button class="btn btn-light btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Buka menu">
                <i class="bi bi-list fs-5"></i>
            </button>
            <a href="{{ route('dashboard') }}" class="fw-bold text-decoration-none text-body">{{ config('app.name') }}</a>
        </div>
    </header>

    <main class="app-content">
        @include('partials.flash')
        @yield('content')
    </main>
</div>
</body>
</html>
