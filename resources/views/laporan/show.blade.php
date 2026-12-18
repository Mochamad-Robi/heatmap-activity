@extends('layouts.app')

@section('title', 'Laporan')

@php
    $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $sel = 'mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm';
    $query = $f->query();
    $fmt = function ($v, string $format) {
        if ($v === null || $v === '') {
            return '–';
        }
        return match ($format) {
            'num' => number_format((int) $v, 0, ',', '.'),
            'money' => 'Rp ' . number_format((int) $v, 0, ',', '.'),
            'dec' => number_format((float) $v, 1, ',', '.'),
            default => $v,
        };
    };
    $right = fn (string $format) => in_array($format, ['num', 'money', 'dec'], true) ? 'text-right' : '';
    // Filter yang relevan per laporan
    $useBrand = ! in_array($report, ['karakteristik'], true);
    $useDealer = $report === 'dealer';
    $usePeriod = true;
@endphp

@section('content')
<div class="space-y-4">

    {{-- Pilihan laporan --}}
    <div class="flex flex-wrap gap-2">
        @foreach ($reports as $key => [$title])
            <a href="{{ route('laporan.show', ['report' => $key] + $query) }}"
               class="rounded-lg px-3 py-2 text-sm font-semibold {{ $report === $key ? 'bg-red-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                {{ $loop->iteration }}. {{ $title }}
            </a>
        @endforeach
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <h2 class="text-lg font-bold">{{ $reports[$report][0] }}</h2>
                <p class="text-sm text-slate-500">{{ $reports[$report][1] }}</p>
                @if (in_array($report, ['persebaran', 'potensi', 'karakteristik', 'evaluasi'], true))
                    <p class="mt-1 text-xs text-slate-400">Kategori & market share dari Data Heatmap {{ $f->month ? $f->label() : 'bulan terakhir tahun ' . $f->year }}.</p>
                @endif
            </div>
            <a href="{{ route('laporan.export', ['report' => $report] + $query) }}"
               class="shrink-0 rounded-lg bg-green-700 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-green-800">⇩ Ekspor Excel</a>
        </div>

        {{-- Filter --}}
        <form method="GET" action="{{ route('laporan.show', $report) }}" class="mt-4 grid gap-3 rounded-lg bg-slate-50 p-3 sm:grid-cols-3 lg:grid-cols-6">
            @if ($usePeriod)
                <label class="block text-xs font-semibold text-slate-600">Tahun
                    <select name="tahun" onchange="this.form.submit()" class="{{ $sel }}">
                        @foreach ($years as $yr)<option value="{{ $yr }}" @selected($yr === $f->year)>{{ $yr }}</option>@endforeach
                    </select>
                </label>
                <label class="block text-xs font-semibold text-slate-600">Bulan
                    <select name="bulan" onchange="this.form.submit()" class="{{ $sel }}">
                        <option value="0">Semua Bulan</option>
                        @foreach ($months as $i => $m)<option value="{{ $i + 1 }}" @selected($f->month === $i + 1)>{{ $m }}</option>@endforeach
                    </select>
                </label>
            @endif
            @if ($report !== 'import')
                <label class="block text-xs font-semibold text-slate-600">Kabupaten / Kota
                    <select name="kab" onchange="this.form.submit()" class="{{ $sel }}">
                        <option value="">Semua Wilayah</option>
                        @foreach ($kabupatens as $kab)<option value="{{ $kab->id }}" @selected($f->kabId === $kab->id)>{{ $kab->display_name }}</option>@endforeach
                    </select>
                </label>
            @endif
            @if ($useBrand)
                <label class="block text-xs font-semibold text-slate-600">Merek
                    <select name="brand" onchange="this.form.submit()" class="{{ $sel }}">
                        <option value="">Honda & Yamaha</option>
                        <option value="honda" @selected($f->brand === 'honda')>Honda</option>
                        <option value="yamaha" @selected($f->brand === 'yamaha')>Yamaha</option>
                    </select>
                </label>
            @endif
            @if ($useDealer)
                <label class="block text-xs font-semibold text-slate-600 sm:col-span-2">Dealer
                    <select name="dealer" onchange="this.form.submit()" class="{{ $sel }}">
                        <option value="">Semua Dealer</option>
                        @foreach ($dealers as $d)<option value="{{ $d->id }}" @selected($f->dealerId === $d->id)>{{ $d->name }}</option>@endforeach
                    </select>
                </label>
            @endif
            <noscript><button class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white">Terapkan</button></noscript>
        </form>

        <p class="mt-3 text-xs text-slate-500">
            {{ number_format($rowCount, 0, ',', '.') }} baris · {{ $f->label() }}
            @if ($rowCount > $limit) · <span class="text-amber-700">layar menampilkan {{ $limit }} baris pertama, gunakan Ekspor Excel untuk data lengkap</span> @endif
        </p>

        {{-- Tabel --}}
        <div class="mt-2 max-h-[640px] overflow-auto rounded-lg border border-slate-100">
            <table class="min-w-full text-sm">
                <thead class="sticky top-0 z-10 bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-3 py-3">No</th>
                        @foreach ($columns as [$key, $label, $format])
                            <th class="whitespace-nowrap px-3 py-3 {{ $right($format) }}">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $i => $row)
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-2 text-slate-400">{{ $i + 1 }}</td>
                            @foreach ($columns as [$key, $label, $format])
                                <td class="px-3 py-2 {{ $right($format) }} {{ $format === 'text' ? '' : 'whitespace-nowrap' }}">
                                    @if ($format === 'category')
                                        @if ($row[$key])
                                            <span class="whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold" style="background-color: {{ $row[$key]->color }}; color: {{ $row[$key]->textColor() }}">{{ $row[$key]->name }}</span>
                                        @else
                                            <span class="text-slate-400">–</span>
                                        @endif
                                    @else
                                        {{ $fmt($row[$key] ?? null, $format) }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($columns) + 1 }}" class="px-3 py-10 text-center text-slate-500">Tidak ada data untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
                @if ($totals && $rows->isNotEmpty())
                    <tfoot class="sticky bottom-0 bg-slate-100 font-bold">
                        <tr>
                            <td class="px-3 py-3"></td>
                            @foreach ($columns as $idx => [$key, $label, $format])
                                <td class="whitespace-nowrap px-3 py-3 {{ $right($format) }}">
                                    {{ $idx === 0 ? 'TOTAL' : (array_key_exists($key, $totals) ? $fmt($totals[$key], $format) : '') }}
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection