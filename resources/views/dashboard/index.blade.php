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

    <div class="rounded-xl border border-dashed border-slate-300 bg-white/60 p-5 text-center text-sm text-slate-500">
        Peta GIS (poligon heatmap + titik H/Y), tabel Data Titik BTL Wilayah, dan grafik menyusul di Tahap 7b–7c.
    </div>
</div>
@endsection