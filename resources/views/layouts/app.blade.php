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
        'Akun Saya' => [['profile', 'Profile & Edit Akun', 'profile']],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Heatmap Activity') · Heatmap Activity</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>

<body class="min-h-screen bg-slate-100 text-slate-800 antialiased" x-data="{ sidebar: false }">
    <div class="flex min-h-screen">

        {{-- Latar gelap saat sidebar terbuka di HP --}}
        <div x-show="sidebar" x-cloak @click="sidebar = false" class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden">
        </div>

        {{-- Sidebar --}}
        <aside :class="sidebar ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform lg:static lg:translate-x-0">
            <div class="flex items-center gap-3 px-5 py-5">
                <div class="grid h-9 w-9 place-items-center rounded-lg bg-red-600 text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['dashboard'] }}" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-bold leading-tight">Heatmap Activity</p>
                    <p class="text-xs text-slate-500">Provinsi Banten</p>
                </div>
            </div>

            <nav class="flex-1 space-y-4 overflow-y-auto px-3 pb-4">
                @foreach ($sections as $section => $items)
                    @php $visible = array_filter($items, fn($i) => $user->canAccessMenu($i[0])); @endphp
                    @if ($visible)
                        <div>
                            @if ($section)
                                <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                                    {{ $section }}
                                </p>
                            @endif
                            @foreach ($visible as [$key, $label, $route])
                                @php $active = request()->routeIs(str_replace('.index', '', $route) . '*'); @endphp
                                <a href="{{ route($route) }}"
                                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm {{ $active ? 'bg-red-50 font-semibold text-red-700' : 'text-slate-600 hover:bg-slate-50' }}">
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$key] }}" />
                                    </svg>
                                    {{ $label }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </nav>

            <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-200 p-3">
                @csrf
                <button type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3" />
                    </svg>
                    Keluar (Log Out)
                </button>
            </form>
        </aside>

        {{-- Konten --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header
                class="sticky top-0 z-20 flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3 sm:px-6">
                <div class="flex items-center gap-3">
                    <button type="button" @click="sidebar = true"
                        class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Buka menu">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <h1 class="text-base font-semibold sm:text-lg">@yield('title', 'Heatmap Activity')</h1>
                </div>

                <div class="flex items-center gap-3">
                    <div class="hidden text-right sm:block">
                        <p class="text-sm font-semibold leading-tight">
                            {{ $user->name }}
                            <span
                                class="ms-1 rounded bg-red-50 px-1.5 py-0.5 text-[10px] font-semibold text-red-700">{{ $user->role?->label() }}</span>
                        </p>
                        <p class="text-xs text-slate-500">@ {{ $user->username }}</p>
                    </div>
                    <div class="grid h-9 w-9 place-items-center rounded-lg bg-red-600 text-sm font-bold text-white">
                        {{ $user->initials() }}
                    </div>
                </div>
            </header>

            <main class="flex-1 space-y-4 p-4 sm:p-6">
                @if (session('status'))
                    <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                        {{ session('status') }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>

</html>