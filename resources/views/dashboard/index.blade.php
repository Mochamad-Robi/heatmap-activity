@extends('layouts.app')

@section('title', 'Dashboard')

@php
    $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $sel = 'w-full rounded-xl border border-slate-200 bg-white/90 px-3 py-2 text-sm shadow-sm transition focus:border-red-400 focus:ring-2 focus:ring-red-100';
    $num = fn ($n) => number_format($n, 0, ',', '.');
    $h = $recap['honda'];
    $y = $recap['yamaha'];
    $totalTitik = $h['titik'] + $y['titik'];
    $totalProspek = $h['prospek'] + $y['prospek'];
    $totalDeal = $h['deal'] + $y['deal'];
    $conversion = $totalProspek ? round($totalDeal * 100 / $totalProspek, 1) : 0;
    $tabs = [
        'ringkasan' => ['Ringkasan', 'M3 3h7v7H3zM14 3h7v7h-7zM14 14h7v7h-7zM3 14h7v7H3z'],
        'peta' => ['Peta GIS', 'M9 20l-6-3V4l6 3 6-3 6 3v13l-6-3-6 3zM9 7v13M15 4v13'],
        'wilayah' => ['Data Wilayah', 'M4 6h16M4 12h16M4 18h16'],
        'grafik' => ['Grafik', 'M4 20V10M10 20V4M16 20v-7M22 20H2'],
        'kabupaten' => ['Kab/Kota & Prospek', 'M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11z'],
    ];
    $activeFilters = collect([
        $f->kabId ? $kabupatens->firstWhere('id', $f->kabId)?->display_name : null,
        $f->kecId ? $kecamatans->flatten()->firstWhere('id', $f->kecId)?->name : null,
        $f->dealerId ? $dealers->firstWhere('id', $f->dealerId)?->name : null,
        $f->type?->label(),
    ])->filter();
@endphp

@section('content')
<div class="space-y-5" x-data="dashboardTabs()">

    {{-- ===================== HERO + KPI ===================== --}}
    <section class="anim-fade-up relative overflow-hidden rounded-3xl bg-gradient-to-br from-red-700 via-red-600 to-rose-500 p-6 text-white shadow-xl shadow-red-900/20 sm:p-8">
        <div class="anim-blob pointer-events-none absolute -right-16 -top-20 h-64 w-64 rounded-full bg-white/10 blur-2xl"></div>
        <div class="anim-blob pointer-events-none absolute -bottom-24 left-1/3 h-56 w-56 rounded-full bg-amber-300/20 blur-3xl" style="animation-delay: -4s"></div>

        <div class="relative flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-red-100">
                    <span class="live-dot text-emerald-300"></span> Monitoring Event BTL · Provinsi Banten
                </p>
                <h2 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">Heatmap Activity {{ $f->monthLabel() }}</h2>
                <p class="mt-1 text-sm text-red-100">
                    @if ($period) Peta kategori: Data Heatmap <strong class="text-white">{{ $period->label }}</strong> @else <span class="rounded bg-white/15 px-1.5">Data Heatmap periode ini belum diimpor</span> @endif
                    @foreach ($activeFilters as $af) · <span class="rounded-full bg-white/15 px-2 py-0.5 text-xs">{{ $af }}</span> @endforeach
                </p>
            </div>
            <button type="button" @click="filterOpen = !filterOpen"
                    class="shine inline-flex items-center gap-2 self-start rounded-xl bg-white/15 px-4 py-2 text-sm font-semibold backdrop-blur transition hover:bg-white/25 lg:self-auto">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5h18l-7 8v6l-4 2v-8z"/></svg>
                <span x-text="filterOpen ? 'Sembunyikan Filter' : 'Filter Data'"></span>
            </button>
        </div>

        <div class="relative mt-6 grid grid-cols-2 gap-3 lg:grid-cols-5">
            @foreach ([
                ['Titik Event', $totalTitik, '', 'H ' . $num($h['titik']) . ' · Y ' . $num($y['titik'])],
                ['Kecamatan Terjangkau', $summary['kecWithEvents'], '', 'dari ' . $summary['regionCount'] . ' kecamatan di peta'],
                ['Prospek', $totalProspek, '', 'Pengunjung event'],
                ['Deal', $totalDeal, '', 'Penjualan (SPK)'],
                ['Konversi', $conversion, '%', 'Deal ÷ Prospek'],
            ] as $i => [$label, $value, $suffix, $hint])
                <div class="anim-fade-up rounded-2xl bg-white/10 p-4 ring-1 ring-white/15 backdrop-blur transition hover:bg-white/15" style="--d: {{ 120 + $i * 80 }}ms">
                    <p class="text-xs font-medium uppercase tracking-wide text-red-100">{{ $label }}</p>
                    <p class="mt-1 text-2xl font-extrabold tabular-nums sm:text-3xl">
                        <span data-count="{{ $value }}" data-decimals="{{ $suffix === '%' ? 1 : 0 }}">0</span>{{ $suffix }}
                    </p>
                    <p class="mt-0.5 truncate text-xs text-red-100/90">{{ $hint }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ===================== FILTER ===================== --}}
    <section x-show="filterOpen" x-collapse x-cloak class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <form method="GET" action="{{ route('dashboard') }}" class="grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
            <label class="block text-xs font-semibold text-slate-500">Tahun
                <select name="tahun" onchange="this.form.submit()" class="mt-1 {{ $sel }}">
                    @foreach ($years as $yr)<option value="{{ $yr }}" @selected($yr === $f->year)>{{ $yr }}</option>@endforeach
                </select>
            </label>
            <label class="block text-xs font-semibold text-slate-500">Bulan
                <select name="bulan" onchange="this.form.submit()" class="mt-1 {{ $sel }}">
                    <option value="0" @selected($f->month === 0)>Semua Bulan</option>
                    @foreach ($months as $i => $m)<option value="{{ $i + 1 }}" @selected($f->month === $i + 1)>{{ $m }}</option>@endforeach
                </select>
            </label>
            <label class="block text-xs font-semibold text-slate-500">Kabupaten / Kota
                <select name="kab" onchange="this.form.kec.value = ''; this.form.dealer.value = ''; this.form.submit()" class="mt-1 {{ $sel }}">
                    <option value="">Semua Wilayah Banten</option>
                    @foreach ($kabupatens as $kab)<option value="{{ $kab->id }}" @selected($f->kabId === $kab->id)>{{ $kab->display_name }}</option>@endforeach
                </select>
            </label>
            <label class="block text-xs font-semibold text-slate-500">Kecamatan
                <select name="kec" onchange="this.form.submit()" class="mt-1 {{ $sel }}">
                    <option value="">Semua Kecamatan</option>
                    @foreach ($kecamatans as $kabName => $list)
                        <optgroup label="{{ $kabName }}">
                            @foreach ($list as $kec)<option value="{{ $kec->id }}" @selected($f->kecId === $kec->id)>{{ $kec->name }}</option>@endforeach
                        </optgroup>
                    @endforeach
                </select>
            </label>
            <label class="block text-xs font-semibold text-slate-500">Dealer
                <select name="dealer" onchange="this.form.submit()" class="mt-1 {{ $sel }}">
                    <option value="">Semua Dealer ({{ $dealers->count() }})</option>
                    @foreach ($dealers as $d)<option value="{{ $d->id }}" @selected($f->dealerId === $d->id)>{{ $d->name }}</option>@endforeach
                </select>
            </label>
            <label class="block text-xs font-semibold text-slate-500">Type Event
                <select name="type" onchange="this.form.submit()" class="mt-1 {{ $sel }}">
                    <option value="">Semua Type Event</option>
                    @foreach ($types as $t)<option value="{{ $t->value }}" @selected($f->type === $t)>{{ $t->label() }}</option>@endforeach
                </select>
            </label>
        </form>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
            <span>
                @if ($f->dealerDefault) Filter Kabupaten otomatis mengikuti wilayah dealer Anda. @else Pilihan langsung diterapkan. @endif
            </span>
            <a href="{{ route('dashboard') }}" class="font-semibold text-red-600 hover:underline">↺ Reset filter</a>
        </div>
    </section>

    {{-- ===================== TAB BAR ===================== --}}
    <nav class="sticky top-[65px] z-10 -mx-1 overflow-x-auto rounded-2xl border border-slate-200 bg-white/80 p-1.5 shadow-sm backdrop-blur scrollbar-thin">
        <div class="flex min-w-max gap-1">
            @foreach ($tabs as $key => [$label, $icon])
                <button type="button" @click="show('{{ $key }}')"
                        :class="tab === '{{ $key }}' ? 'bg-gradient-to-r from-red-600 to-rose-500 text-white shadow-md shadow-red-600/30' : 'text-slate-600 hover:bg-slate-100'"
                        class="flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-all duration-200">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </nav>

    {{-- ===================== TAB: RINGKASAN ===================== --}}
    <section x-show="tab === 'ringkasan'" x-transition.opacity.duration.300ms class="space-y-5">
        <div>
            <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h3 class="text-lg font-bold">Ringkasan Wilayah by Category</h3>
                    <p class="text-xs text-slate-500">{{ $summary['regionCount'] }} kecamatan · {{ $num($summary['titik']) }} titik. Klik kartu untuk melihat daftar kecamatan.</p>
                </div>
                @if ($summary['uncategorized'])
                    <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-200">⚠ {{ $summary['uncategorized'] }} titik belum berkategori</span>
                @endif
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($summary['cards'] as $i => $card)
                    @php $cat = $card['category']; @endphp
                    <div x-data="{ more: false }" class="anim-fade-up lift group relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" style="--d: {{ $i * 90 }}ms">
                        <div class="absolute inset-x-0 top-0 h-1.5" style="background: linear-gradient(90deg, {{ $cat->color }}, {{ $cat->color }}88)"></div>
                        <div class="pointer-events-none absolute -right-10 -top-10 h-32 w-32 rounded-full opacity-10 transition-transform duration-500 group-hover:scale-125" style="background-color: {{ $cat->color }}"></div>

                        <div class="relative flex items-start justify-between">
                            <div>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase tracking-wide" style="background-color: {{ $cat->color }}; color: {{ $cat->textColor() }}">{{ $cat->name }}</span>
                                <p class="mt-3 flex items-baseline gap-1.5">
                                    <span class="text-4xl font-extrabold tabular-nums" data-count="{{ $card['kecamatan'] }}">0</span>
                                    <span class="text-sm text-slate-500">kecamatan</span>
                                </p>
                            </div>
                            {{-- Cincin persentase --}}
                            <div class="anim-spin-in relative grid h-16 w-16 place-items-center rounded-full" style="--d: {{ 200 + $i * 90 }}ms; background: conic-gradient({{ $cat->color }} {{ $card['percent'] * 3.6 }}deg, rgb(241 245 249) 0deg)">
                                <div class="grid h-12 w-12 place-items-center rounded-full bg-white text-sm font-bold">{{ $card['percent'] }}%</div>
                            </div>
                        </div>

                        <p class="relative mt-2 truncate text-xs uppercase text-slate-400" title="{{ collect($card['list'])->pluck('name')->implode(', ') }}">
                            {{ collect($card['list'])->pluck('name')->take(4)->implode(', ') ?: '–' }}
                        </p>

                        <div class="relative mt-4 grid grid-cols-3 gap-2 rounded-xl bg-slate-50 p-2 text-center">
                            <div><p class="text-base font-bold tabular-nums" data-count="{{ $card['titik'] }}">0</p><p class="text-[11px] text-slate-500">Titik</p></div>
                            <div><p class="text-base font-bold tabular-nums" data-count="{{ $card['prospek'] }}">0</p><p class="text-[11px] text-slate-500">Prospek</p></div>
                            <div><p class="text-base font-bold tabular-nums text-red-600" data-count="{{ $card['deal'] }}">0</p><p class="text-[11px] text-slate-500">Deal</p></div>
                        </div>

                        @if ($card['list'])
                            <button type="button" @click="more = !more" class="relative mt-3 flex w-full items-center justify-between text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                                <span>Lihat {{ $card['kecamatan'] }} kecamatan</span>
                                <svg class="h-4 w-4 transition-transform duration-300" :class="more && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg>
                            </button>
                            <ul x-show="more" x-collapse x-cloak class="scrollbar-thin relative mt-2 max-h-52 space-y-1 overflow-y-auto pe-1 text-xs">
                                @foreach ($card['list'] as $row)
                                    <li class="flex justify-between rounded-lg bg-slate-50 px-2 py-1.5">
                                        <span>{{ $row['name'] }}</span>
                                        <span class="{{ $row['titik'] ? 'font-bold' : 'text-slate-400' }}">{{ $row['titik'] }} titik</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Honda vs Yamaha --}}
        <div class="anim-fade-up rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" style="--d: 300ms">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-lg font-bold">Rekap Event BTL · Honda vs Yamaha</h3>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ $f->monthLabel() }}</span>
            </div>

            <div class="mt-4 grid items-stretch gap-4 lg:grid-cols-[1fr_1.2fr_1fr]">
                <div class="shine lift flex items-center gap-4 rounded-2xl bg-gradient-to-br from-red-600 to-red-800 p-5 text-white shadow-lg shadow-red-700/20">
                    <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-white text-2xl font-black text-red-600 shadow">H</span>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-red-100">Honda BTL</p>
                        <p class="text-3xl font-extrabold tabular-nums"><span data-count="{{ $h['titik'] }}">0</span> <span class="text-base font-semibold">titik</span></p>
                        <p class="text-xs text-red-100">{{ $num($h['prospek']) }} prospek · <strong class="text-white">{{ $num($h['deal']) }} deal</strong></p>
                    </div>
                </div>

                <div class="flex flex-col justify-center rounded-2xl border border-slate-100 bg-slate-50/60 p-5">
                    <div class="flex justify-between text-sm font-bold">
                        <span class="text-red-600">{{ $recap['hondaPercent'] }}%</span>
                        <span class="text-xs font-semibold uppercase tracking-widest text-slate-400">porsi titik</span>
                        <span class="text-blue-700">{{ round(100 - $recap['hondaPercent'], 1) }}%</span>
                    </div>
                    <div class="mt-2 flex h-4 overflow-hidden rounded-full bg-blue-600 shadow-inner">
                        <div class="anim-grow-x h-full rounded-e-full bg-gradient-to-r from-red-500 to-red-700" style="width: {{ $recap['hondaPercent'] }}%"></div>
                    </div>
                    <dl class="mt-4 grid grid-cols-3 gap-2 text-center text-xs">
                        @foreach ([['Prospek', 'prospek'], ['Deal', 'deal'], ['SPK', 'spk']] as [$lbl, $k])
                            <div class="rounded-xl bg-white p-2 shadow-sm">
                                <dt class="text-slate-500">{{ $lbl }}</dt>
                                <dd class="font-bold"><span class="text-red-600">{{ $num($h[$k]) }}</span> <span class="text-slate-300">vs</span> <span class="text-blue-700">{{ $num($y[$k]) }}</span></dd>
                            </div>
                        @endforeach
                    </dl>
                </div>

                <div class="shine lift flex items-center gap-4 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-800 p-5 text-white shadow-lg shadow-blue-700/20">
                    <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-white text-2xl font-black text-blue-700 shadow">Y</span>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-blue-100">Yamaha BTL</p>
                        <p class="text-3xl font-extrabold tabular-nums"><span data-count="{{ $y['titik'] }}">0</span> <span class="text-base font-semibold">titik</span></p>
                        <p class="text-xs text-blue-100">{{ $num($y['prospek']) }} prospek · <strong class="text-white">{{ $num($y['deal']) }} deal</strong></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ===================== TAB: PETA ===================== --}}
    <section x-show="tab === 'peta'" x-transition.opacity.duration.300ms x-cloak class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3">
            <div class="flex flex-wrap items-center gap-2">
                <h3 class="font-bold">Peta GIS Provinsi Banten</h3>
                <span class="rounded-full bg-slate-900 px-2.5 py-0.5 text-xs font-semibold text-white">{{ $num($totalTitik) }} titik</span>
                <span class="rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-red-700">H {{ $num($h['titik']) }}</span>
                <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700">Y {{ $num($y['titik']) }}</span>
            </div>
            <div class="flex items-center gap-2">
                <p id="map-status" class="hidden text-xs text-slate-500 md:block">Memuat peta…</p>
                <button type="button" id="map-fit" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">⟲ Pusatkan</button>
            </div>
        </div>

        <div class="relative">
            <div id="dashboard-map" class="relative isolate z-0 h-[calc(100vh-260px)] min-h-[460px]"
                 data-url="{{ route('dashboard.map', request()->query()) }}"
                data-color-url="{{ route('dashboard.region-color', ['region' => '__ID__']) }}"
                 data-category-url="{{ route('dashboard.region-category', ['region' => '__ID__']) }}"></div>

            {{-- Legenda mengambang --}}
            <div class="pointer-events-none absolute bottom-4 left-4 z-[500] max-w-xs rounded-xl bg-white/90 p-3 text-xs shadow-lg ring-1 ring-slate-200 backdrop-blur">
                <p class="mb-1.5 font-bold text-slate-700">Legenda</p>
                <div class="grid grid-cols-2 gap-x-3 gap-y-1">
                    @foreach ($summary['cards'] as $card)
                        <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm" style="background-color: {{ $card['category']->color }}"></span>{{ $card['category']->name }}</span>
                    @endforeach
                    <span class="flex items-center gap-1.5"><span class="grid h-4 w-4 place-items-center rounded-full bg-red-600 text-[9px] font-bold text-white">H</span>Honda</span>
                    <span class="flex items-center gap-1.5"><span class="grid h-4 w-4 place-items-center rounded-full bg-blue-700 text-[9px] font-bold text-white">Y</span>Yamaha</span>
                </div>
                @can('menu', 'data-wilayah')<p class="mt-1.5 text-slate-400">Klik poligon untuk ubah warna.</p>@endcan
            </div>
        </div>
    </section>

    {{-- ===================== TAB: DATA WILAYAH ===================== --}}
    <section x-show="tab === 'wilayah'" x-transition.opacity.duration.300ms x-cloak class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-lg font-bold">Data Titik Event BTL Wilayah</h3>
                <p class="text-xs text-slate-500">{{ $wilayah['rows']->count() }} kecamatan · {{ $num($wilayah['total']['titik']) }} titik · {{ $f->monthLabel() }}</p>
            </div>
            <input type="search" x-model="q" placeholder="Cari kecamatan / kabupaten…" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm sm:w-64">
        </div>

        <div class="scrollbar-thin mt-4 max-h-[calc(100vh-300px)] overflow-auto rounded-xl border border-slate-100">
            <table class="min-w-full text-sm">
                <thead class="sticky top-0 z-10 bg-slate-50/95 text-left text-xs uppercase tracking-wide text-slate-500 backdrop-blur">
                    <tr>
                        <th class="px-3 py-3">Kecamatan</th>
                        <th class="px-3 py-3">Kabupaten</th>
                        <th class="px-3 py-3">Category</th>
                        <th class="px-3 py-3 text-right">Avg Vol</th>
                        <th class="px-3 py-3">MS</th>
                        <th class="px-3 py-3">Density</th>
                        <th class="px-3 py-3 text-right">Prospek</th>
                        <th class="px-3 py-3 text-right">Deal</th>
                        <th class="px-3 py-3">Titik Event</th>
                        <th class="px-3 py-3">Type Event</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @php $maxTitik = max(1, (int) $wilayah['rows']->max('titik')); @endphp
                    @forelse ($wilayah['rows'] as $row)
                        <tr class="transition hover:bg-red-50/40" x-show="match(@js($row['kecamatan'] . ' ' . $row['kabupaten']))">
                            <td class="px-3 py-2.5 font-semibold">
                                {{ $row['kecamatan'] }}
                                @unless ($row['linked'])<span class="block text-xs font-normal text-amber-600">belum terhubung</span>@endunless
                            </td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-slate-500">{{ $row['kabupaten'] }}</td>
                            <td class="px-3 py-2.5">
                                @if ($row['category'])
                                    <span class="whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold" style="background-color: {{ $row['category']->color }}; color: {{ $row['category']->textColor() }}">{{ $row['category']->name }}</span>
                                @else <span class="text-slate-300">–</span> @endif
                            </td>
                            <td class="px-3 py-2.5 text-right">{{ $row['avgVol'] !== null ? number_format($row['avgVol'], 1, ',', '.') : '–' }}</td>
                            <td class="px-3 py-2.5">{{ $row['marketShare'] ?? '–' }}</td>
                            <td class="px-3 py-2.5">{{ $row['density'] ?? '–' }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ $num($row['prospek']) }}</td>
                            <td class="px-3 py-2.5 text-right font-semibold tabular-nums text-red-600">{{ $num($row['deal']) }}</td>
                            <td class="px-3 py-2.5">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 w-20 overflow-hidden rounded-full bg-slate-100">
                                        <div class="anim-grow-x h-full rounded-full bg-gradient-to-r from-amber-400 to-red-600" style="width: {{ round($row['titik'] * 100 / $maxTitik) }}%"></div>
                                    </div>
                                    <span class="font-bold tabular-nums">{{ $row['titik'] }}</span>
                                </div>
                            </td>
                            <td class="px-3 py-2.5">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($row['types'] as $label => $count)
                                        <span class="whitespace-nowrap rounded-md bg-slate-100 px-1.5 py-0.5 text-xs">{{ $label }} <b>{{ $count }}</b></span>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="px-3 py-12 text-center text-slate-500">Belum ada titik BTL untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
                @if ($wilayah['rows']->isNotEmpty())
                    <tfoot class="sticky bottom-0 bg-slate-900 text-sm font-bold text-white">
                        <tr>
                            <td class="px-3 py-3" colspan="3">TOTAL / RATA-RATA</td>
                            <td class="px-3 py-3 text-right">{{ $wilayah['total']['avgVol'] !== null ? number_format($wilayah['total']['avgVol'], 1, ',', '.') : '–' }}</td>
                            <td class="px-3 py-3" colspan="2"></td>
                            <td class="px-3 py-3 text-right">{{ $num($wilayah['total']['prospek']) }}</td>
                            <td class="px-3 py-3 text-right text-red-300">{{ $num($wilayah['total']['deal']) }}</td>
                            <td class="px-3 py-3">{{ $num($wilayah['total']['titik']) }}</td>
                            <td class="px-3 py-3"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </section>

    {{-- ===================== TAB: GRAFIK ===================== --}}
    <section x-show="tab === 'grafik'" x-transition.opacity.duration.300ms x-cloak class="grid gap-5 xl:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h3 class="font-bold">Data Event Honda vs Yamaha</h3>
                    <p class="text-xs text-slate-500">Titik event per bulan, {{ $f->year }}{{ $f->month ? ' · bulan terpilih lebih terang' : '' }}</p>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold">
                    <span class="text-red-600">H {{ $num(array_sum($chartData['brand']['honda'])) }}</span> · <span class="text-blue-700">Y {{ $num(array_sum($chartData['brand']['yamaha'])) }}</span>
                </span>
            </div>
            <div class="relative mt-4 h-[340px]"><canvas id="chart-brand"></canvas></div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h3 class="font-bold">Data Kategori per Wilayah</h3>
                    <p class="text-xs text-slate-500">Distribusi kategori per bulan, {{ $f->year }}</p>
                </div>
                <div class="flex gap-1 rounded-xl bg-slate-100 p-1">
                    <button type="button" data-category-mode="kecamatan" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition">Kecamatan</button>
                    <button type="button" data-category-mode="titik" class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600 transition">Titik Event</button>
                </div>
            </div>
            <div class="relative mt-4 h-[340px]"><canvas id="chart-category"></canvas></div>
        </div>
    </section>

    {{-- ===================== TAB: KAB/KOTA & PROSPEK ===================== --}}
    <section x-show="tab === 'kabupaten'" x-transition.opacity.duration.300ms x-cloak class="grid gap-5 xl:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="font-bold">Heatmap per Kabupaten / Kota</h3>
            <p class="text-xs text-slate-500">Titik event & rincian kategori kecamatan{{ $period ? ' · ' . $period->label : '' }}</p>
            <ol class="mt-4 space-y-3">
                @foreach ($kabCards as $i => $card)
                    <li class="anim-fade-up lift rounded-xl border border-slate-100 p-4" style="--d: {{ $i * 80 }}ms">
                        <div class="flex items-center gap-3">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-sm font-black {{ $i === 0 && $card['titik'] ? 'bg-gradient-to-br from-amber-400 to-red-600 text-white shadow' : 'bg-slate-100 text-slate-600' }}">{{ $i + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="font-semibold">{{ $card['kabupaten']->display_name }}</p>
                                    <p><span class="text-lg font-extrabold tabular-nums" data-count="{{ $card['titik'] }}">0</span> <span class="text-xs text-slate-500">titik</span></p>
                                </div>
                                <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100">
                                    <div class="anim-grow-x h-full rounded-full bg-gradient-to-r from-amber-400 via-orange-500 to-red-600" style="--d: {{ 200 + $i * 80 }}ms; width: {{ $card['percent'] }}%"></div>
                                </div>
                                <p class="mt-1.5 text-xs text-slate-500">H {{ $card['honda'] }} · Y {{ $card['yamaha'] }} · {{ $num($card['prospek']) }} prospek · <span class="font-semibold text-red-600">{{ $num($card['deal']) }} deal</span></p>
                            </div>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach ($card['categories'] as $c)
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $c['count'] ? '' : 'opacity-40' }}" style="background-color: {{ $c['category']->color }}1f; color: {{ $c['category']->color }}">
                                    {{ $c['category']->name }} {{ $c['count'] }}
                                </span>
                            @endforeach
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" x-data="{ order: 'high' }">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="font-bold">Titik BTL per Event (Prospek)</h3>
                    <p class="text-xs text-slate-500">{{ $num($summary['titik']) }} titik · maksimal 30 ditampilkan</p>
                </div>
                <div class="flex gap-1 rounded-xl bg-slate-100 p-1 text-xs font-semibold">
                    <button type="button" @click="order = 'high'" :class="order === 'high' ? 'bg-white text-red-600 shadow' : 'text-slate-500'" class="rounded-lg px-3 py-1.5 transition">▲ Tertinggi</button>
                    <button type="button" @click="order = 'low'" :class="order === 'low' ? 'bg-white text-red-600 shadow' : 'text-slate-500'" class="rounded-lg px-3 py-1.5 transition">▼ Terendah</button>
                </div>
            </div>
            <ul x-show="order === 'high'" x-transition.opacity class="scrollbar-thin mt-4 max-h-[calc(100vh-320px)] space-y-2 overflow-y-auto pe-1">
                @include('dashboard._event-list', ['events' => $prospekHigh])
            </ul>
            <ul x-show="order === 'low'" x-transition.opacity x-cloak class="scrollbar-thin mt-4 max-h-[calc(100vh-320px)] space-y-2 overflow-y-auto pe-1">
                @include('dashboard._event-list', ['events' => $prospekLow])
            </ul>
        </div>
    </section>

    <script type="application/json" id="dashboard-chart-data">@json($chartData)</script>
</div>
@endsection

@push('scripts')
    <script>
        function dashboardTabs() {
            const valid = ['ringkasan', 'peta', 'wilayah', 'grafik', 'kabupaten'];
            let saved = null;
            try { saved = localStorage.getItem('dashboard-tab'); } catch (e) {}
            return {
                tab: valid.includes(location.hash.slice(1)) ? location.hash.slice(1) : (valid.includes(saved) ? saved : 'ringkasan'),
                filterOpen: false,
                q: '',
                init() {
                    this.$nextTick(() => window.dispatchEvent(new CustomEvent('dashboard:tab', { detail: this.tab })));
                },
                show(t) {
                    this.tab = t;
                    try { localStorage.setItem('dashboard-tab', t); } catch (e) {}
                    history.replaceState(null, '', '#' + t);
                    this.$nextTick(() => window.dispatchEvent(new CustomEvent('dashboard:tab', { detail: t })));
                },
                match(text) {
                    return !this.q || text.toLowerCase().includes(this.q.toLowerCase());
                },
            };
        }
    </script>
    @vite(['resources/js/dashboard-map.js', 'resources/js/dashboard-charts.js'])
@endpush