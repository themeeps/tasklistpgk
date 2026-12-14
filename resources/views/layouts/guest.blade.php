<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white">
<div class="container-fluid">
    <div class="row min-vh-100">
        {{-- Decorative panel with a computer and a mini board preview (desktop only) --}}
        <div class="col-lg-6 auth-hero d-none d-lg-flex flex-column justify-content-between p-5 position-relative overflow-hidden">
            <div class="d-flex align-items-center gap-2 fw-bold fs-5">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-white text-primary" style="width:36px;height:36px"><i class="bi bi-kanban"></i></span>
                {{ config('app.name') }} <br>
            </div>

            <div>
                {{-- Computer illustration (inline SVG, gently floating in the top-right corner) --}}
                <svg class="auth-computer" viewBox="0 0 240 230" width="250" height="240" aria-hidden="true">
                    <defs>
                        <linearGradient id="pcBody" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#ffffff"/>
                            <stop offset="1" stop-color="#dfe3ff"/>
                        </linearGradient>
                        <linearGradient id="pcScreen" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0" stop-color="#312e81"/>
                            <stop offset="1" stop-color="#4f46e5"/>
                        </linearGradient>
                    </defs>
                    {{-- sparkles --}}
                    <g fill="#fff">
                        <circle cx="14" cy="30" r="2.5" opacity=".8"/>
                        <circle cx="228" cy="22" r="3" opacity=".9"/>
                        <circle cx="222" cy="120" r="2" opacity=".6"/>
                        <circle cx="10" cy="140" r="1.8" opacity=".6"/>
                    </g>
                    {{-- monitor --}}
                    <rect x="22" y="14" width="196" height="138" rx="12" fill="url(#pcBody)"/>
                    <rect x="32" y="24" width="176" height="110" rx="6" fill="url(#pcScreen)"/>
                    <circle cx="120" cy="143" r="3" fill="#a5b4fc"/>
                    {{-- screen: window bar --}}
                    <circle cx="42" cy="33" r="2.6" fill="#f472b6"/>
                    <circle cx="51" cy="33" r="2.6" fill="#fbbf24"/>
                    <circle cx="60" cy="33" r="2.6" fill="#34d399"/>
                    {{-- screen: mini kanban --}}
                    <g>
                        <rect x="42" y="44" width="46" height="80" rx="4" fill="#fff" opacity=".1"/>
                        <rect x="97" y="44" width="46" height="80" rx="4" fill="#fff" opacity=".1"/>
                        <rect x="152" y="44" width="46" height="80" rx="4" fill="#fff" opacity=".1"/>
                        <rect x="47" y="50" width="36" height="14" rx="3" fill="#fff" opacity=".9"/>
                        <rect x="47" y="68" width="36" height="14" rx="3" fill="#fff" opacity=".9"/>
                        <rect x="47" y="86" width="36" height="14" rx="3" fill="#fff" opacity=".9"/>
                        <rect x="102" y="50" width="36" height="14" rx="3" fill="#fde68a"/>
                        <rect x="102" y="68" width="36" height="14" rx="3" fill="#fde68a"/>
                        <rect x="157" y="50" width="36" height="14" rx="3" fill="#a7f3d0"/>
                        <rect x="51" y="55" width="20" height="3" rx="1.5" fill="#6366f1"/>
                        <rect x="51" y="73" width="26" height="3" rx="1.5" fill="#6366f1"/>
                        <rect x="51" y="91" width="16" height="3" rx="1.5" fill="#6366f1"/>
                        <rect x="106" y="55" width="24" height="3" rx="1.5" fill="#92400e"/>
                        <rect x="106" y="73" width="18" height="3" rx="1.5" fill="#92400e"/>
                        <rect x="161" y="55" width="22" height="3" rx="1.5" fill="#065f46"/>
                        {{-- typing cursor --}}
                        <rect class="auth-computer-cursor" x="157" y="70" width="3" height="11" rx="1" fill="#fff"/>
                    </g>
                    {{-- stand --}}
                    <path d="M104 152 L136 152 L142 182 L98 182 Z" fill="#c7d2fe"/>
                    <rect x="82" y="180" width="76" height="8" rx="4" fill="#a5b4fc"/>
                    {{-- keyboard --}}
                    <rect x="46" y="200" width="148" height="20" rx="6" fill="url(#pcBody)"/>
                    <g fill="#c7d2fe">
                        <rect x="54" y="205" width="12" height="4" rx="1.5"/><rect x="70" y="205" width="12" height="4" rx="1.5"/>
                        <rect x="86" y="205" width="12" height="4" rx="1.5"/><rect x="102" y="205" width="12" height="4" rx="1.5"/>
                        <rect x="118" y="205" width="12" height="4" rx="1.5"/><rect x="134" y="205" width="12" height="4" rx="1.5"/>
                        <rect x="150" y="205" width="12" height="4" rx="1.5"/><rect x="166" y="205" width="20" height="4" rx="1.5"/>
                        <rect x="70" y="212" width="100" height="4" rx="1.5"/>
                    </g>
                </svg>

                
                <h2 class="display-5 fw-bold mb-3" style="letter-spacing:-0.02em">IT Task<br>Management<br>System</h2>
                <div class="pb-4">Let's Fly Higher Together</div>
                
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
