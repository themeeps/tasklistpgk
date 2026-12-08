<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white">
<div class="container-fluid">
    <div class="row min-vh-100">
        {{-- Decorative panel with a rocket and a mini board preview (desktop only) --}}
        <div class="col-lg-6 auth-hero d-none d-lg-flex flex-column justify-content-between p-5 position-relative overflow-hidden">
            <div class="d-flex align-items-center gap-2 fw-bold fs-5">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-white text-primary" style="width:36px;height:36px"><i class="bi bi-kanban"></i></span>
                {{ config('app.name') }}
            </div>

            <div>
                {{-- Rocket illustration (inline SVG, gently floating in the top-right corner) --}}
                <svg class="auth-rocket" viewBox="0 0 200 260" width="210" height="273" aria-hidden="true">
                    <defs>
                        <linearGradient id="rocketBody" x1="0" x2="1">
                            <stop offset="0" stop-color="#ffffff"/>
                            <stop offset="1" stop-color="#dfe3ff"/>
                        </linearGradient>
                        <linearGradient id="rocketFlame" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#fde68a"/>
                            <stop offset="0.5" stop-color="#f59e0b"/>
                            <stop offset="1" stop-color="#ef4444" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    {{-- stars --}}
                    <g fill="#fff">
                        <circle cx="22" cy="40" r="2.5" opacity=".8"/>
                        <circle cx="178" cy="70" r="2" opacity=".7"/>
                        <circle cx="160" cy="18" r="3" opacity=".9"/>
                        <circle cx="34" cy="150" r="1.8" opacity=".6"/>
                        <circle cx="185" cy="160" r="2.2" opacity=".6"/>
                    </g>
                    {{-- flame --}}
                    <path class="auth-rocket-flame" d="M86 196 Q100 262 114 196 Z" fill="url(#rocketFlame)"/>
                    {{-- fins --}}
                    <path d="M72 150 L44 196 L76 186 Z" fill="#f472b6"/>
                    <path d="M128 150 L156 196 L124 186 Z" fill="#f472b6"/>
                    {{-- body --}}
                    <path d="M100 12 C132 40 140 100 132 190 L68 190 C60 100 68 40 100 12 Z" fill="url(#rocketBody)"/>
                    {{-- nose --}}
                    <path d="M100 12 C116 26 125 44 129 62 L71 62 C75 44 84 26 100 12 Z" fill="#a855f7"/>
                    {{-- window --}}
                    <circle cx="100" cy="104" r="20" fill="#4f46e5" stroke="#c7d2fe" stroke-width="6"/>
                    <circle cx="93" cy="97" r="6" fill="#fff" opacity=".55"/>
                    {{-- nozzle --}}
                    <rect x="80" y="188" width="40" height="12" rx="4" fill="#6366f1"/>
                    <path d="M100 150 L100 188" stroke="#c7d2fe" stroke-width="4" stroke-linecap="round"/>
                </svg>

                <h2 class="display-5 fw-bold mb-3" style="letter-spacing:-0.02em">Let's Fly Higher<br>Together</h2>

                <div class="row g-3" style="max-width: 34rem" aria-hidden="true">
                    <div class="col-4"><div class="mock-col">
                        <div class="mock-col-title mb-2">To Do</div>
                    </div></div>
                    <div class="col-4"><div class="mock-col">
                        <div class="mock-col-title mb-2">In Progress</div>
                    </div></div>
                    <div class="col-4"><div class="mock-col">
                        <div class="mock-col-title mb-2">Done</div>
                    </div></div>
                </div>
            </div>

            <div class="small opacity-50">&copy; {{ date('Y') }} {{ config('app.name') }}</div>
        </div>

        <div class="col-lg-6 d-flex align-items-center justify-content-center p-4 p-md-5">
            <div class="auth-form">
                <div class="d-flex d-lg-none align-items-center gap-2 fw-bold fs-5 mb-4">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 text-white" style="width:36px;height:36px;background:linear-gradient(135deg,#6366f1,#a855f7)"><i class="bi bi-kanban"></i></span>
                    {{ config('app.name') }}
                </div>
                @yield('content')
            </div>
        </div>
    </div>
</div>
</body>
</html>
