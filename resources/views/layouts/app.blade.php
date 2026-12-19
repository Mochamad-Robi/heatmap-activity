@php
    $user = auth()->user();
    $icons = [
        'dashboard' => 'M3 3h7v7H3zM14 3h7v7h-7zM14 14h7v7h-7zM3 14h7v7H3z',
        'data-market' => 'M3 17l6-6 4 4 8-8M14 7h7v7',
        'data-wilayah' => 'M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6',
        'mapping-location' => 'M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11zM12 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',
        'master-role' => 'M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z',
        'log-activity' => 'M3 12h4l3 8 4-16 3 8h4',
        'laporan' => 'M9 17V11M13 17V7M17 17v-4M4 21h16M4 3v18',
        'profile' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0',
    ];
    $sections = [
        null => [['dashboard', 'Dashboard', 'dashboard']],
        'Master Data' => [
            ['data-market', '1. Data Market', 'data-market.index'],
            ['data-wilayah', '2. Data Wilayah', 'data-wilayah.index'],
            ['mapping-location', '3. Mapping Location', 'mapping-location.index'],
            ['master-role', '4. Master Role', 'master-role.index'],
        ],
        'Laporan' => [['laporan', '5. Laporan', 'laporan.show']],
        'Super Admin' => [['log-activity', 'Log Activity', 'log-activity.index']],
    ];
    $roleLabel = $user->role?->label();
    $subtitle = strcasecmp($user->name, (string) $roleLabel) === 0 ? '@' . $user->username : $roleLabel;
    $menuIndex = 0;
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Heatmap Activity') · Heatmap Activity</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-msk-icon.png') }}">
    <script>
        // Status sidebar (lebar/ciut) diingat per browser.
        function appLayout() {
            let collapsed = false;
            try { collapsed = localStorage.getItem('sidebar-collapsed') === '1'; } catch (e) {}
            return {
                sidebar: false,      // HP: sidebar terbuka sebagai panel
                collapsed,           // Desktop: sidebar ciut (ikon saja)
                scrolled: false,     // header diberi bayangan saat halaman digulir
                toggleMenu() {
                    if (window.matchMedia('(min-width: 1024px)').matches) {
                        this.collapsed = !this.collapsed;
                        try { localStorage.setItem('sidebar-collapsed', this.collapsed ? '1' : '0'); } catch (e) {}
                        setTimeout(() => window.dispatchEvent(new Event('resize')), 320);
                    } else {
                        this.sidebar = !this.sidebar;
                    }
                },
            };
        }
    </script>
    <style>
        @keyframes page-in { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: none; } }
        @keyframes nav-in { from { opacity: 0; transform: translateX(-14px); } to { opacity: 1; transform: none; } }
        @keyframes bar-grow { from { transform: scaleY(0); } to { transform: scaleY(1); } }
        @keyframes icon-bounce { 0%, 100% { transform: scale(1); } 40% { transform: scale(1.25); } 70% { transform: scale(.95); } }
        @keyframes ring-pulse { 0% { box-shadow: 0 0 0 0 rgb(220 38 38 / .45); } 100% { box-shadow: 0 0 0 10px rgb(220 38 38 / 0); } }

        .page-in { animation: page-in .45s cubic-bezier(.2, .7, .2, 1) both; }
        .nav-in { animation: nav-in .4s cubic-bezier(.2, .7, .2, 1) both; animation-delay: var(--d, 0ms); }
        .nav-bar { transform-origin: top; animation: bar-grow .35s cubic-bezier(.2, .7, .2, 1) .15s both; }
        .nav-active-icon { animation: icon-bounce .6s ease .2s both; }
        .avatar-pulse { animation: ring-pulse 2.4s ease-out infinite; }

        /* Tooltip nama menu saat sidebar diciutkan */
        .nav-tip { pointer-events: none; opacity: 0; transform: translateX(-6px); transition: opacity .15s, transform .15s; }
        .group:hover > .nav-tip { opacity: 1; transform: none; }

        @media (prefers-reduced-motion: reduce) {
            .page-in, .nav-in, .nav-bar, .nav-active-icon, .avatar-pulse { animation: none !important; }
        }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>

<body class="min-h-screen bg-slate-100 text-slate-800 antialiased" x-data="appLayout()" @scroll.window="scrolled = window.scrollY > 8">
    @if (session('welcome'))
        <div id="welcome-splash" class="fixed inset-0 z-[400] flex flex-col items-center justify-center bg-white transition-opacity duration-500">
            <img src="{{ asset('images/logo-msk-icon.png') }}" alt="" class="ui-breathe h-20 w-20 object-contain">
            <p class="mt-6 text-lg font-bold text-slate-900">Selamat datang, {{ $user->name }}</p>
            <p class="mt-1 text-sm text-slate-500">Menyiapkan dashboard…</p>
            <div class="mt-5 h-1 w-56 overflow-hidden rounded-full bg-slate-100">
                <div class="ui-splash-bar h-full rounded-full bg-red-600"></div>
            </div>
        </div>
        <script>
            window.addEventListener('load', () => setTimeout(() => {
                const s = document.getElementById('welcome-splash');
                if (!s) return;
                s.style.opacity = '0';
                setTimeout(() => s.remove(), 500);
            }, 1000));
        </script>
    @endif

    <div class="flex min-h-screen">

        {{-- Latar gelap saat sidebar terbuka di HP --}}
        <div x-show="sidebar" x-cloak x-transition.opacity @click="sidebar = false"
            class="fixed inset-0 z-30 bg-slate-900/40 backdrop-blur-sm lg:hidden"></div>

        {{-- ============================== Sidebar ============================== --}}
        <aside :class="[sidebar ? 'translate-x-0' : '-translate-x-full', collapsed ? 'lg:w-20' : 'lg:w-64']"
            class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-slate-200 bg-white shadow-xl transition-all duration-300 ease-out lg:sticky lg:top-0 lg:h-screen lg:translate-x-0 lg:shadow-none">

            {{-- Logo perusahaan --}}
            <div class="flex h-[76px] shrink-0 items-center border-b border-slate-100 px-4" :class="collapsed && 'lg:justify-center lg:px-2'">
                <a href="{{ route('dashboard') }}" class="block w-full transition-transform duration-300 hover:scale-[1.03]" :class="collapsed && 'lg:w-auto'" title="PT. Mitra Sendang Kemakmuran">
                    <img src="{{ asset('images/logo-msk.png') }}" alt="PT. Mitra Sendang Kemakmuran"
                        class="h-12 w-auto max-w-full object-contain" :class="collapsed && 'lg:hidden'">
                    <img src="{{ asset('images/logo-msk-icon.png') }}" alt="MSK" x-cloak
                        class="hidden h-11 w-11 object-contain" :class="collapsed && 'lg:block'">
                </a>
            </div>

            {{-- Nama aplikasi --}}
            <div class="nav-in px-4 pb-1 pt-3" :class="collapsed && 'lg:hidden'">
                <div class="shine flex items-center gap-2 rounded-xl bg-gradient-to-r from-red-600 to-rose-500 px-3 py-2 text-white shadow-sm shadow-red-600/30">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['dashboard'] }}" />
                    </svg>
                    <div class="min-w-0 leading-tight">
                        <p class="truncate text-sm font-bold">Heatmap Activity</p>
                        <p class="truncate text-[11px] text-red-100">Provinsi Banten</p>
                    </div>
                </div>
            </div>

            {{-- Menu --}}
            <nav class="flex-1 space-y-4 overflow-y-auto px-3 py-3" :class="collapsed ? 'lg:overflow-visible' : 'overflow-x-hidden'">
                @foreach ($sections as $section => $items)
                    @php $visible = array_filter($items, fn($i) => $user->canAccessMenu($i[0])); @endphp
                    @if ($visible)
                        <div>
                            @if ($section)
                                <p class="nav-in truncate px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400"
                                    style="--d: {{ $menuIndex * 45 }}ms" :class="collapsed && 'lg:hidden'">{{ $section }}</p>
                                <div class="mx-auto mb-2 hidden h-px w-8 bg-slate-200" :class="collapsed && 'lg:block'"></div>
                            @endif
                            @foreach ($visible as [$key, $label, $route])
                                @php
                                    $active = request()->routeIs(str_replace(['.index', '.show'], '', $route) . '*');
                                    $menuIndex++;
                                @endphp
                                <a href="{{ route($route) }}"
                                    style="--d: {{ $menuIndex * 45 }}ms"
                                    :class="collapsed && 'lg:justify-center lg:px-0'"
                                    class="nav-in group relative mb-0.5 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition-all duration-200
                                        {{ $active ? 'bg-red-50 font-semibold text-red-700' : 'text-slate-600 hover:translate-x-0.5 hover:bg-slate-100 hover:text-slate-900' }}">
                                    @if ($active)
                                        <span class="nav-bar absolute inset-y-1.5 left-0 w-1 rounded-r-full bg-red-600"></span>
                                    @endif
                                    <svg class="h-5 w-5 shrink-0 transition-transform duration-200 group-hover:scale-110 {{ $active ? 'nav-active-icon' : '' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$key] }}" />
                                    </svg>
                                    <span class="truncate" :class="collapsed && 'lg:hidden'">{{ $label }}</span>

                                    {{-- Tooltip saat sidebar ciut --}}
                                    <span x-show="collapsed" x-cloak
                                        class="nav-tip absolute left-full top-1/2 z-50 ml-3 hidden -translate-y-1/2 whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-medium text-white shadow-lg lg:block">
                                        {{ $label }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </nav>

            {{-- Kaki sidebar --}}
            <div class="border-t border-slate-100 px-4 py-3 text-[11px] text-slate-400" :class="collapsed && 'lg:hidden'">
                © {{ now()->year }} PT. Mitra Sendang Kemakmuran
            </div>
        </aside>

        {{-- ============================== Konten ============================== --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header :class="scrolled ? 'shadow-md shadow-slate-900/5' : ''"
                class="sticky top-0 z-20 flex items-center justify-between gap-3 border-b border-slate-200 bg-white/90 px-4 py-3 backdrop-blur transition-shadow duration-300 sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    {{-- Hamburger: HP = buka/tutup panel, Desktop = lebar/ciut --}}
                    <button type="button" @click="toggleMenu()" aria-label="Buka/tutup menu"
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-slate-600 transition hover:bg-red-50 hover:text-red-600 active:scale-90">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24">
                            <path class="transition-all duration-300" :d="collapsed ? 'M4 6h10' : 'M4 6h16'" d="M4 6h16" />
                            <path d="M4 12h16" />
                            <path class="transition-all duration-300" :d="collapsed ? 'M4 18h10' : 'M4 18h16'" d="M4 18h16" />
                            <path class="transition-opacity duration-300" :class="collapsed ? 'opacity-100' : 'opacity-0'" d="M17 9l3 3-3 3" />
                        </svg>
                    </button>
                    <h1 class="page-in truncate text-base font-semibold sm:text-lg">@yield('title', 'Heatmap Activity')</h1>
                </div>

                {{-- Menu akun --}}
                <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="open"
                        class="group flex items-center gap-3 rounded-xl py-1 pe-2 ps-1 transition hover:bg-slate-100">
                        <span class="avatar-pulse relative grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-red-500 to-red-700 text-sm font-bold text-white shadow-sm shadow-red-600/30 transition-transform duration-200 group-hover:scale-105">
                            {{ $user->initials() }}
                            <span class="absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full border-2 border-white bg-emerald-500"></span>
                        </span>
                        <span class="hidden text-left sm:block">
                            <span class="block text-sm font-semibold leading-tight">{{ $user->name }}</span>
                            <span class="block text-xs text-slate-500">{{ $subtitle }}</span>
                        </span>
                        <svg class="hidden h-4 w-4 text-slate-400 transition-transform duration-300 sm:block" :class="open && 'rotate-180'"
                            fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6" /></svg>
                    </button>

                    <div x-show="open" x-cloak
                        x-transition:enter="transition ease-[cubic-bezier(.2,1.4,.4,1)] duration-250" x-transition:enter-start="opacity-0 -translate-y-2 scale-90" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                        x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 scale-95"
                        class="absolute right-0 z-50 mt-2 w-64 origin-top-right overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
                        <div class="relative flex items-center gap-3 overflow-hidden bg-gradient-to-br from-red-600 to-rose-500 px-4 py-4 text-white">
                            <div class="anim-blob pointer-events-none absolute -right-8 -top-8 h-24 w-24 rounded-full bg-white/10"></div>
                            <span class="relative grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white/20 text-base font-bold">{{ $user->initials() }}</span>
                            <div class="relative min-w-0">
                                <p class="truncate font-semibold">{{ $user->name }}</p>
                                <p class="truncate text-xs text-red-100">{{ '@' . $user->username }}{{ $user->email ? ' · ' . $user->email : '' }}</p>
                                <span class="mt-1 inline-block rounded-full bg-white/20 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide">{{ $roleLabel }}</span>
                            </div>
                        </div>
                        <div class="p-1.5">
                            @if ($user->canAccessMenu('profile'))
                                <a href="{{ route('profile') }}" class="group flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-700 transition hover:bg-slate-100">
                                    <svg class="h-4 w-4 text-slate-400 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['profile'] }}" />
                                    </svg>
                                    Profile & Edit Akun
                                </a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}" onsubmit="return confirm('Sesi Anda akan diakhiri. Anda perlu login lagi untuk masuk.')">
                                @csrf
                                <button type="submit" class="group flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-semibold text-red-600 transition hover:bg-red-50">
                                    <svg class="h-4 w-4 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3" />
                                    </svg>
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="page-in flex-1 space-y-4 p-4 sm:p-6">
                @if (session('status'))
                    <div class="anim-fade-up flex items-start gap-2 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                        <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>

</html>