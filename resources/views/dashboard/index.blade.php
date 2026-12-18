@extends('layouts.app')

@section('title', 'Dashboard')

@php
    $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $sel = 'mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm';
    $num = fn ($n) => number_format($n, 0, ',', '.');
    $h = $recap['honda'];
    $y = $recap['yamaha'];
@endphp

@section('content')
<div class="space-y-5">

    {{-- Filter --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm" x-data="{ open: true }">
        <div class="flex items-center justify-between px-5 py-4">
            <h2 class="flex items-center gap-2 font-bold"><span class="text-red-600">⏷</span> Filter Data Wilayah, Dealer & Waktu</h2>
            <div class="flex items-center gap-2">
                <a href="{{ route('dashboard') }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">Reset</a>
                <button type="button" @click="open = !open" class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700"
                        x-text="open ? 'Tutup Filter ▲' : 'Buka Filter ▼'"></button>
            </div>
        </div>

        <form x-show="open" method="GET" action="{{ route('dashboard') }}"
              class="grid gap-3 border-t border-slate-100 px-5 py-4 sm:grid-cols-3 lg:grid-cols-6">
            <label class="block text-xs font-semibold text-slate-600">Tahun
                <select name="tahun" onchange="this.form.submit()" class="{{ $sel }}">
                    @foreach ($years as $yr)<option value="{{ $yr }}" @selected($yr === $f->year)>{{ $yr }}</option>@endforeach
                </select>
            </label>
            <label class="block text-xs font-semibold text-slate-600">Bulan
                <select name="bulan" onchange="this.form.submit()" class="{{ $sel }}">
                    <option value="0" @selected($f->month === 0)>Semua Bulan</option>
                    @foreach ($months as $i => $m)<option value="{{ $i + 1 }}" @selected($f->month === $i + 1)>{{ $m }}</option>@endforeach
                </select>
            </label>
            <label class="block text-xs font-semibold text-slate-600">Kabupaten / Kota
                <select name="kab" onchange="this.form.kec.value = ''; this.form.dealer.value = ''; this.form.submit()" class="{{ $sel }}">
                    <option value="">Semua ({{ $kabupatens->count() }} Wilayah Banten)</option>
                    @foreach ($kabupatens as $kab)<option value="{{ $kab->id }}" @selected($f->kabId === $kab->id)>{{ $kab->display_name }}</option>@endforeach
                </select>
            </label>
            <label class="block text-xs font-semibold text-slate-600">Kecamatan
                <select name="kec" onchange="this.form.submit()" class="{{ $sel }}">
                    <option value="">Semua ({{ $kecamatans->flatten()->count() }} Kecamatan)</option>
                    @foreach ($kecamatans as $kabName => $list)
                        <optgroup label="{{ $kabName }}">
                            @foreach ($list as $kec)<option value="{{ $kec->id }}" @selected($f->kecId === $kec->id)>{{ $kec->name }}</option>@endforeach
                        </optgroup>
                    @endforeach
                </select>
            </label>
            <label class="block text-xs font-semibold text-slate-600">Dealer
                <select name="dealer" onchange="this.form.submit()" class="{{ $sel }}">
                    <option value="">Semua Dealer ({{ $dealers->count() }})</option>
                    @foreach ($dealers as $d)<option value="{{ $d->id }}" @selected($f->dealerId === $d->id)>{{ $d->name }}</option>@endforeach
                </select>
            </label>
            <label class="block text-xs font-semibold text-slate-600">Type Event
                <select name="type" onchange="this.form.submit()" class="{{ $sel }}">
                    <option value="">Semua Type Event</option>
                    @foreach ($types as $t)<option value="{{ $t->value }}" @selected($f->type === $t)>{{ $t->label() }}</option>@endforeach
                </select>
            </label>
            <noscript><button class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white">Terapkan</button></noscript>
        </form>

        @if ($f->dealerDefault)
            <p class="border-t border-slate-100 px-5 py-2 text-xs text-slate-500">Filter Kabupaten otomatis mengikuti wilayah dealer Anda. Pilih "Semua" untuk melihat seluruh Banten.</p>
        @endif
    </div>

    {{-- Ringkasan Wilayah by Category --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="font-bold">Ringkasan Wilayah by Category</h2>
            <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
                {{ $summary['regionCount'] }} Kecamatan · {{ $num($summary['titik']) }} Titik (H: {{ $num($h['titik']) }} · Y: {{ $num($y['titik']) }})
            </span>
            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">{{ $f->monthLabel() }}</span>
        </div>
        <p class="mt-1 text-xs text-slate-500">
            @if ($period)
                Kategori kecamatan dari Data Heatmap <strong>{{ $period->label }}</strong>. Klik "Lihat" pada kartu untuk daftar kecamatan & jumlah titiknya.
            @else
                <span class="font-semibold text-amber-700">Data Heatmap untuk {{ $f->monthLabel() }} belum diimpor</span>, jadi jumlah kecamatan per kategori belum tersedia.
            @endif
            @if ($summary['uncategorized'])
                <span class="text-amber-700">{{ $summary['uncategorized'] }} titik belum berkategori (di luar poligon / Data Heatmap bulannya belum ada).</span>
            @endif
        </p>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($summary['cards'] as $card)
                @php $cat = $card['category']; @endphp
                <div class="flex flex-col rounded-xl border border-slate-200 border-t-4 bg-white p-4 shadow-sm" style="border-top-color: {{ $cat->color }}"
                     x-data="{ more: false }">
                    <div class="flex items-center justify-between">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase" style="background-color: {{ $cat->color }}; color: {{ $cat->textColor() }}">● {{ $cat->name }}</span>
                        <span class="text-xs text-slate-400">{{ $card['percent'] }}%</span>
                    </div>
                    <p class="mt-3"><span class="text-3xl font-bold">{{ $card['kecamatan'] }}</span> <span class="text-sm text-slate-500">Kecamatan</span></p>
                    <p class="mt-1 truncate text-xs uppercase text-slate-500" title="{{ collect($card['list'])->pluck('name')->implode(', ') }}">
                        {{ collect($card['list'])->pluck('name')->take(5)->implode(', ') ?: '–' }}
                    </p>
                    <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 text-xs">
                        <span>{{ $num($card['titik']) }} Titik</span>
                        <span>{{ $num($card['prospek']) }} Prospek</span>
                        <span class="font-bold text-red-600">{{ $num($card['deal']) }} Deal</span>
                    </div>
                    @if ($card['list'])
                        <button type="button" @click="more = !more" class="mt-2 flex items-center justify-between text-xs font-semibold text-indigo-700">
                            <span>Lihat {{ $card['kecamatan'] }} kecamatan & titiknya</span><span x-text="more ? '▲' : '▼'"></span>
                        </button>
                        <ul x-show="more" x-cloak class="mt-2 max-h-56 space-y-1 overflow-y-auto pe-1 text-xs">
                            @foreach ($card['list'] as $row)
                                <li class="flex justify-between rounded bg-slate-50 px-2 py-1">
                                    <span>{{ $row['name'] }}</span>
                                    <span class="{{ $row['titik'] ? 'font-semibold' : 'text-slate-400' }}">{{ $row['titik'] }} titik</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    {{-- Rekap Honda vs Yamaha --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="font-bold">Rekap Event BTL (Honda vs Yamaha)</h2>
            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">{{ $f->monthLabel() }}</span>
        </div>
        <p class="mt-1 text-xs text-slate-500">Perbandingan jumlah titik event BTL, prospek, dan deal antara Honda dan Yamaha.</p>

        <div class="mt-4 grid gap-4 lg:grid-cols-3">
            <div class="flex items-center gap-4 rounded-xl bg-gradient-to-br from-red-600 to-red-700 p-5 text-white shadow">
                <span class="flex h-12 w-12 items-center justify-center rounded-lg bg-white text-xl font-black text-red-600">H</span>
                <div>
                    <p class="text-xs font-semibold uppercase opacity-80">Honda BTL</p>
                    <p class="text-2xl font-bold">{{ $num($h['titik']) }} Event Titik</p>
                    <p class="text-xs opacity-90">{{ $num($h['prospek']) }} Prospek · <strong>{{ $num($h['deal']) }} Deal</strong> · {{ $num($h['spk']) }} SPK</p>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 p-5">
                <div class="flex justify-between text-sm font-semibold">
                    <span class="text-red-600">Honda: {{ $num($h['titik']) }} Titik</span>
                    <span class="text-slate-400">vs</span>
                    <span class="text-blue-700">Yamaha: {{ $num($y['titik']) }} Titik</span>
                </div>
                <div class="mt-3 flex h-3 overflow-hidden rounded-full bg-blue-600">
                    <div class="bg-red-600" style="width: {{ $recap['hondaPercent'] }}%"></div>
                </div>
                <div class="mt-3 flex justify-between text-xs text-slate-500">
                    <span>Total Deal:</span>
                    <span><strong class="text-red-600">{{ $num($h['deal']) }}</strong> vs <strong class="text-blue-700">{{ $num($y['deal']) }}</strong> Deal</span>
                </div>
                <div class="mt-1 flex justify-between text-xs text-slate-500">
                    <span>Pengunjung:</span>
                    <span>{{ $num($h['visitors']) }} vs {{ $num($y['visitors']) }}</span>
                </div>
            </div>

            <div class="flex items-center gap-4 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-700 p-5 text-white shadow">
                <span class="flex h-12 w-12 items-center justify-center rounded-lg bg-white text-xl font-black text-blue-700">Y</span>
                <div>
                    <p class="text-xs font-semibold uppercase opacity-80">Yamaha BTL</p>
                    <p class="text-2xl font-bold">{{ $num($y['titik']) }} Event Titik</p>
                    <p class="text-xs opacity-90">{{ $num($y['prospek']) }} Prospek · <strong>{{ $num($y['deal']) }} Deal</strong> · {{ $num($y['spk']) }} SPK</p>
                </div>
            </div>
        </div>
    </div>

        {{-- Peta GIS --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="font-bold">Peta GIS Provinsi Banten</h2>
                <span class="rounded-full bg-slate-900 px-2.5 py-0.5 text-xs font-semibold text-white">Total: {{ $num($h['titik'] + $y['titik']) }} Titik</span>
                <span class="rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-red-700">H: {{ $num($h['titik']) }}</span>
                <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700">Y: {{ $num($y['titik']) }}</span>
            </div>
            <button type="button" id="map-fit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">⟲ Pusatkan Peta</button>
        </div>
        <p id="map-status" class="mt-1 text-xs text-slate-500">Memuat peta…</p>

        <div id="dashboard-map" class="relative isolate z-0 mt-3 h-[560px] overflow-hidden rounded-xl border border-slate-200"
             data-url="{{ route('dashboard.map', request()->query()) }}"
             data-color-url="{{ route('dashboard.region-color', ['region' => '__ID__']) }}"></div>

        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
            @foreach ($summary['cards'] as $card)
                <span class="flex items-center gap-1"><span class="inline-block h-3 w-3 rounded-sm" style="background-color: {{ $card['category']->color }}"></span>{{ $card['category']->name }}</span>
            @endforeach
            <span class="flex items-center gap-1"><span class="inline-flex h-4 w-4 items-center justify-center rounded-full bg-red-600 text-[9px] font-bold text-white">H</span>Honda</span>
            <span class="flex items-center gap-1"><span class="inline-flex h-4 w-4 items-center justify-center rounded-full bg-blue-700 text-[9px] font-bold text-white">Y</span>Yamaha</span>
            @can('menu', 'data-wilayah')
                <span class="text-slate-400">· Klik poligon untuk mengubah warna kecamatan bulan ini.</span>
            @endcan
        </div>
    </div>

        {{-- Data Titik BTL Wilayah --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="font-bold">Data Titik Event BTL Wilayah</h2>
            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">{{ $wilayah['rows']->count() }} kecamatan · {{ $num($wilayah['total']['titik']) }} titik · {{ $f->monthLabel() }}</span>
        </div>
        <p class="mt-1 text-xs text-slate-500">Category Market dari Data Heatmap, Avg Vol Market / Market Share / Density dari Excel titik BTL.</p>

        <div class="mt-3 max-h-[480px] overflow-auto rounded-lg border border-slate-100">
            <table class="min-w-full text-sm">
                <thead class="sticky top-0 z-10 bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-3 py-3">Kecamatan</th>
                        <th class="px-3 py-3">Kabupaten</th>
                        <th class="px-3 py-3">Category Market</th>
                        <th class="px-3 py-3 text-right">Avg Vol Market</th>
                        <th class="px-3 py-3">Market Share</th>
                        <th class="px-3 py-3">Density</th>
                        <th class="px-3 py-3 text-right">Prospek</th>
                        <th class="px-3 py-3 text-right">Deal</th>
                        <th class="px-3 py-3 text-right">Titik Event</th>
                        <th class="px-3 py-3">Type Event</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($wilayah['rows'] as $row)
                        <tr>
                            <td class="px-3 py-2 font-semibold">
                                {{ $row['kecamatan'] }}
                                @unless ($row['linked'])<span class="block text-xs font-normal text-amber-600">belum terhubung</span>@endunless
                            </td>
                            <td class="whitespace-nowrap px-3 py-2 text-slate-600">{{ $row['kabupaten'] }}</td>
                            <td class="px-3 py-2">
                                @if ($row['category'])
                                    <span class="whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold" style="background-color: {{ $row['category']->color }}; color: {{ $row['category']->textColor() }}">● {{ $row['category']->name }}</span>
                                @else
                                    <span class="text-xs text-slate-400">–</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-2 text-right">{{ $row['avgVol'] !== null ? number_format($row['avgVol'], 1, ',', '.') : '–' }}</td>
                            <td class="px-3 py-2">{{ $row['marketShare'] ?? '–' }}</td>
                            <td class="px-3 py-2">{{ $row['density'] ?? '–' }}</td>
                            <td class="px-3 py-2 text-right">{{ $num($row['prospek']) }}</td>
                            <td class="px-3 py-2 text-right font-semibold text-red-600">{{ $num($row['deal']) }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right">
                                <strong>{{ $row['titik'] }}</strong>
                                <span class="text-xs text-slate-400">(H{{ $row['honda'] }}·Y{{ $row['yamaha'] }})</span>
                            </td>
                            <td class="px-3 py-2">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($row['types'] as $label => $count)
                                        <span class="whitespace-nowrap rounded bg-slate-100 px-1.5 py-0.5 text-xs">{{ $label }} {{ $count }}</span>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="px-3 py-10 text-center text-slate-500">Belum ada titik BTL untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
                @if ($wilayah['rows']->isNotEmpty())
                    <tfoot class="sticky bottom-0 bg-slate-100 text-sm font-bold">
                        <tr>
                            <td class="px-3 py-3" colspan="3">TOTAL / RATA-RATA</td>
                            <td class="px-3 py-3 text-right">{{ $wilayah['total']['avgVol'] !== null ? number_format($wilayah['total']['avgVol'], 1, ',', '.') : '–' }}</td>
                            <td class="px-3 py-3" colspan="2"></td>
                            <td class="px-3 py-3 text-right">{{ $num($wilayah['total']['prospek']) }}</td>
                            <td class="px-3 py-3 text-right text-red-600">{{ $num($wilayah['total']['deal']) }}</td>
                            <td class="px-3 py-3 text-right">{{ $num($wilayah['total']['titik']) }}</td>
                            <td class="px-3 py-3"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- Grafik Honda vs Yamaha --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-bold">Data Event Honda vs Yamaha</h2>
                <p class="text-xs text-slate-500">Jumlah titik event BTL per bulan tahun {{ $f->year }}{{ $f->month ? ', bulan terpilih ditampilkan lebih terang' : '' }}.</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold">
                Total {{ $f->year }}: {{ $num(array_sum($chartData['brand']['honda']) + array_sum($chartData['brand']['yamaha'])) }} Event
                (<span class="text-red-600">H: {{ $num(array_sum($chartData['brand']['honda'])) }}</span> · <span class="text-blue-700">Y: {{ $num(array_sum($chartData['brand']['yamaha'])) }}</span>)
            </span>
        </div>
        <div class="relative mt-4 h-72"><canvas id="chart-brand"></canvas></div>
    </div>

    {{-- Grafik Kategori per Wilayah --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-bold">Data Kategori per Wilayah</h2>
                <p class="text-xs text-slate-500">Distribusi kategori (Champion, Challenging, Rising Force, Weak) per bulan tahun {{ $f->year }}.</p>
            </div>
            <div class="flex gap-1 rounded-lg bg-slate-50 p-1">
                <button type="button" data-category-mode="kecamatan" class="rounded-md bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white">Jumlah Kecamatan</button>
                <button type="button" data-category-mode="titik" class="rounded-md bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">Jumlah Titik Event</button>
            </div>
        </div>
        <div class="relative mt-4 h-72"><canvas id="chart-category"></canvas></div>
    </div>

    {{-- Heatmap per Kab/Kota & Titik BTL per Event --}}
    <div class="grid gap-5 xl:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-bold">Heatmap per Kabupaten / Kota</h2>
            <p class="text-xs text-slate-500">Jumlah titik event per wilayah dan rincian kategori kecamatannya{{ $period ? ' (' . $period->label . ')' : '' }}.</p>
            <ol class="mt-4 space-y-3">
                @foreach ($kabCards as $i => $card)
                    <li class="rounded-lg border border-slate-100 p-3">
                        <div class="flex items-center gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold">{{ $i + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="font-semibold">{{ $card['kabupaten']->display_name }}</p>
                                    <p class="text-sm"><strong>{{ $num($card['titik']) }}</strong> <span class="text-xs text-slate-500">titik</span></p>
                                </div>
                                <div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-gradient-to-r from-amber-400 to-red-600" style="width: {{ $card['percent'] }}%"></div>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">
                                    H: {{ $card['honda'] }} · Y: {{ $card['yamaha'] }} · {{ $card['kabupaten']->kecamatans_count }} kec ·
                                    {{ $num($card['prospek']) }} prospek · <span class="text-red-600">{{ $num($card['deal']) }} deal</span>
                                </p>
                            </div>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-x-3 gap-y-1 border-t border-slate-50 pt-2 text-xs">
                            <span class="text-slate-400">Rincian Kategori:</span>
                            @foreach ($card['categories'] as $c)
                                <span class="{{ $c['count'] ? '' : 'text-slate-400' }}"><span style="color: {{ $c['category']->color }}">●</span> {{ $c['category']->name }} {{ $c['count'] }}</span>
                            @endforeach
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm" x-data="{ order: 'high' }">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-bold">Titik BTL per Event (Prospek)</h2>
                    <p class="text-xs text-slate-500">{{ $num($summary['titik']) }} titik · {{ $f->monthLabel() }} · maksimal 30 ditampilkan</p>
                </div>
                <div class="flex gap-1 rounded-lg bg-slate-50 p-1 text-xs font-semibold">
                    <button type="button" @click="order = 'high'" :class="order === 'high' ? 'bg-red-600 text-white' : 'text-slate-600'" class="rounded-md px-3 py-1.5">Prospek Tertinggi</button>
                    <button type="button" @click="order = 'low'" :class="order === 'low' ? 'bg-red-600 text-white' : 'text-slate-600'" class="rounded-md px-3 py-1.5">Prospek Terendah</button>
                </div>
            </div>
            <ul x-show="order === 'high'" class="mt-4 max-h-[640px] space-y-2 overflow-y-auto pe-1">
                @include('dashboard._event-list', ['events' => $prospekHigh])
            </ul>
            <ul x-show="order === 'low'" x-cloak class="mt-4 max-h-[640px] space-y-2 overflow-y-auto pe-1">
                @include('dashboard._event-list', ['events' => $prospekLow])
            </ul>
        </div>
    </div>

    <script type="application/json" id="dashboard-chart-data">@json($chartData)</script>
</div>
@endsection

@push('scripts')
    @vite(['resources/js/dashboard-map.js', 'resources/js/dashboard-charts.js'])
@endpush