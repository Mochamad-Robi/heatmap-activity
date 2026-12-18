@extends('layouts.app')

@section('title', 'Mapping Location Event')

@php
    $chip = fn (bool $on) => $on ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200';
    $baseQuery = ['brand' => $brand, 'periode' => $periode];
    $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $importInit = [
        'month' => (int) old('month', $month),
        'year' => (int) old('year', $year),
        'counts' => $importCounts,
        'open' => $errors->import->any() || $errors->hasAny(['file', 'month', 'year']) || $summary['total'] === 0,
    ];
    $pageIds = $items->pluck('id');
@endphp

@section('content')
<div class="space-y-4">

    {{-- Tab merek --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-xl bg-white p-1 shadow-sm ring-1 ring-slate-200">
            @foreach (\App\Models\BtlEvent::BRANDS as $key => $label)
                <a href="{{ route('mapping-location.index', ['brand' => $key]) }}"
                   class="rounded-lg px-4 py-2 text-sm font-semibold {{ $brand === $key ? ($key === 'honda' ? 'bg-red-600 text-white' : 'bg-blue-700 text-white') : 'text-slate-600 hover:bg-slate-100' }}">
                    {{ $key === 'honda' ? '🔴' : '🔵' }} Titik {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" class="flex items-center gap-2 text-sm">
            <input type="hidden" name="brand" value="{{ $brand }}">
            <label for="periode" class="font-medium text-slate-600">Periode</label>
            <input id="periode" type="month" name="periode" value="{{ $periode }}" onchange="this.form.submit()"
                   class="rounded-lg border border-slate-300 px-3 py-2">
            @if ($periods->isNotEmpty())
                <select onchange="if (this.value) { this.form.periode.value = this.value; this.form.submit(); }"
                        class="rounded-lg border border-slate-300 px-2 py-2" aria-label="Periode yang ada datanya">
                    <option value="">Ada data…</option>
                    @foreach ($periods as $key => $total)
                        <option value="{{ $key }}" @selected($key === $periode)>
                            {{ $months[(int) substr($key, 5, 2) - 1] }} {{ substr($key, 0, 4) }} ({{ $total }})
                        </option>
                    @endforeach
                </select>
            @endif
        </form>
    </div>

    @foreach (session('event_warnings', []) as $warning)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">⚠ {{ $warning }}</div>
    @endforeach

    @if ($errors->import->any() || $errors->hasAny(['file', 'month', 'year', 'brand', 'ids']))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            <p class="font-semibold">Proses gagal. Data yang sudah ada tidak berubah.</p>
            <ul class="mt-1 list-disc space-y-0.5 ps-5">
                @foreach ($errors->import->all() as $e)<li>{{ $e }}</li>@endforeach
                @foreach (['file', 'month', 'year', 'brand', 'ids'] as $fld)
                    @foreach ($errors->get($fld) as $e)<li>{{ $e }}</li>@endforeach
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Impor Excel --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm" x-data="eventImport(@js($importInit))">
        <button type="button" @click="open = !open" class="flex w-full items-center justify-between px-5 py-4 text-left">
            <span>
                <span class="font-bold text-red-700">⇧ Impor Titik {{ \App\Models\BtlEvent::BRANDS[$brand] }} dari Excel</span>
                <span class="block text-xs text-slate-500">Format Automatic BTL (29 kolom BRD). Periode diambil dari Bulan/Tahun di bawah, bukan dari nama file.</span>
            </span>
            <span class="text-slate-400" x-text="open ? '▲' : '▼'"></span>
        </button>

        <form x-show="open" x-cloak method="POST" action="{{ route('mapping-location.import') }}" enctype="multipart/form-data"
              class="space-y-4 border-t border-slate-100 px-5 py-4" @submit="busy = true">
            @csrf
            <input type="hidden" name="brand" value="{{ $brand }}">

            <div class="grid gap-4 sm:grid-cols-4">
                <label class="block text-sm">
                    <span class="font-medium">Bulan <span class="text-red-600">*</span></span>
                    <select name="month" x-model.number="month" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        @foreach ($months as $i => $m)<option value="{{ $i + 1 }}">{{ $m }}</option>@endforeach
                    </select>
                </label>
                <label class="block text-sm">
                    <span class="font-medium">Tahun <span class="text-red-600">*</span></span>
                    <input type="number" name="year" x-model.number="year" min="2000" max="{{ now()->year + 1 }}" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                </label>
                <label class="block text-sm sm:col-span-2">
                    <span class="font-medium">File Excel (.xlsx, maks 5 MB) <span class="text-red-600">*</span></span>
                    <input type="file" name="file" accept=".xlsx" required @change="hasFile = $event.target.files.length > 0"
                           class="mt-1 block w-full text-sm file:me-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2">
                </label>
            </div>

            <template x-if="existing() > 0">
                <div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <p><strong>Sudah ada <span x-text="existing()"></span> titik hasil impor</strong> untuk {{ \App\Models\BtlEvent::BRANDS[$brand] }} periode ini.
                        Impor ini menggantinya. Titik yang diinput manual tidak ikut terhapus.</p>
                    <label class="mt-2 flex items-start gap-2">
                        <input type="checkbox" name="confirm_replace" value="1" required class="mt-0.5 rounded border-slate-300">
                        <span>Saya mengerti dan ingin mengganti titik impor periode ini.</span>
                    </label>
                </div>
            </template>

            <div class="flex flex-wrap items-center gap-3">
                <button :disabled="!hasFile || busy"
                        class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50"
                        x-text="busy ? 'Mengimpor…' : 'Impor Titik'"></button>
                <a href="{{ route('mapping-location.template', ['brand' => $brand]) }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">⇩ Template Excel</a>
                <span class="text-xs text-slate-500">Kolom wajib: Event Name, Loc. Latitude, Loc. Longitude. Kolom tambahan tetap disimpan.</span>
            </div>
        </form>
    </div>

    {{-- Ringkasan --}}
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Total Titik · {{ $periodLabel }}</p>
            <p class="mt-1 text-2xl font-bold">{{ number_format($summary['total'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">
                @foreach ($types as $t)
                    {{ $t->label() }}: {{ $summary['byType'][$t->value] ?? 0 }}@if (! $loop->last) · @endif
                @endforeach
            </p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Pengunjung / SPK</p>
            <p class="mt-1 text-2xl font-bold">{{ number_format($summary['visitors'], 0, ',', '.') }} <span class="text-base text-slate-400">/</span> {{ number_format($summary['spk'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase text-slate-500">Total Event Cost</p>
            <p class="mt-1 text-2xl font-bold">Rp {{ number_format($summary['cost'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border p-4 shadow-sm {{ $summary['unlocated'] ? 'border-amber-200 bg-amber-50' : 'border-slate-200 bg-white' }}">
            <p class="text-xs font-semibold uppercase text-slate-500">Lokasi Titik</p>
            <p class="mt-1 text-sm">
                @if (! $hasHeatmap)
                    <span class="font-semibold text-amber-700">Data Heatmap {{ $periodLabel }} belum ada</span>, kategori area belum bisa ditentukan.
                @elseif ($summary['unlocated'])
                    <span class="font-semibold text-amber-700">{{ $summary['unlocated'] }} titik</span> belum terhubung ke kecamatan.
                @else
                    <span class="font-semibold text-green-700">Semua titik terhubung</span> ke kecamatan.
                @endif
                @if ($summary['byName']) <span class="block text-xs text-slate-500">{{ $summary['byName'] }} titik dicocokkan lewat nama (di luar poligon).</span> @endif
            </p>
            @if ($summary['total'])
                <form method="POST" action="{{ route('mapping-location.relocate') }}" class="mt-2">
                    @csrf
                    <input type="hidden" name="brand" value="{{ $brand }}">
                    <input type="hidden" name="periode" value="{{ $periode }}">
                    <button class="text-xs font-semibold text-blue-700 hover:underline">↻ Hitung ulang lokasi</button>
                </form>
            @endif
        </div>
    </div>

    {{-- Daftar titik --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm" x-data="{ selected: [], ids: @js($pageIds) }">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <h2 class="font-bold">Daftar Titik {{ \App\Models\BtlEvent::BRANDS[$brand] }} · {{ $periodLabel }}</h2>
            <form method="GET" class="flex flex-wrap gap-2 text-sm">
                <input type="hidden" name="brand" value="{{ $brand }}">
                <input type="hidden" name="periode" value="{{ $periode }}">
                @if ($kabId)<input type="hidden" name="kab" value="{{ $kabId }}">@endif
                <select name="type" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-2 py-2">
                    <option value="">Semua Type Event</option>
                    @foreach ($types as $t)<option value="{{ $t->value }}" @selected($type === $t)>{{ $t->label() }}</option>@endforeach
                </select>
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari event, dealer, kecamatan…"
                       class="w-56 rounded-lg border border-slate-300 px-3 py-2">
            </form>
        </div>

        <div class="mt-3 flex flex-wrap gap-2">
            <a href="{{ route('mapping-location.index', $baseQuery + array_filter(['type' => $type?->value, 'q' => $q])) }}"
               class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $chip(! $kabId) }}">Semua Wilayah</a>
            @foreach ($kabupatens as $kab)
                <a href="{{ route('mapping-location.index', $baseQuery + array_filter(['kab' => $kab->id, 'type' => $type?->value, 'q' => $q])) }}"
                   class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $chip($kabId === $kab->id) }}">{{ $kab->display_name }}</a>
            @endforeach
        </div>

        <form method="POST" action="{{ route('mapping-location.bulk-destroy') }}" class="mt-3"
              @submit="if (!selected.length || !confirm('Hapus ' + selected.length + ' titik terpilih?')) $event.preventDefault()">
            @csrf
            <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
            <div class="flex flex-wrap items-center gap-3 rounded-lg bg-slate-50 px-3 py-2 text-sm">
                <label class="flex items-center gap-2">
                    <input type="checkbox" :checked="ids.length && selected.length === ids.length"
                           @change="selected = selected.length === ids.length ? [] : [...ids]" class="rounded border-slate-300">
                    Pilih semua di halaman ini ({{ $items->count() }})
                </label>
                <button class="rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-600 hover:bg-red-50 disabled:opacity-40"
                        :disabled="!selected.length">Hapus terpilih (<span x-text="selected.length"></span>)</button>
                <span class="ms-auto text-xs text-slate-500">Menampilkan {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }}</span>
            </div>
        </form>

        <div class="mt-3 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="w-8 px-3 py-3"></th>
                        <th class="px-3 py-3">Event</th>
                        <th class="px-3 py-3">Type</th>
                        <th class="px-3 py-3">Dealer</th>
                        <th class="px-3 py-3">Lokasi</th>
                        <th class="px-3 py-3">Kategori Area</th>
                        <th class="px-3 py-3 text-right">Pengunjung / SPK</th>
                        <th class="px-3 py-3 text-right">Cost</th>
                        <th class="px-3 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        <tr class="align-top">
                            <td class="px-3 py-3"><input type="checkbox" value="{{ $item->id }}" x-model.number="selected" class="rounded border-slate-300"></td>
                            <td class="px-3 py-3">
                                <p class="font-semibold">{{ $item->event_name }}</p>
                                <p class="text-xs text-slate-400">
                                    {{ $item->sub_category ?? '–' }}@if ($item->duration) · {{ $item->duration }}@endif
                                    · {{ $item->source === 'manual' ? 'Manual' : 'Baris ' . $item->source_row }}
                                </p>
                            </td>
                            <td class="px-3 py-3">
                                <span class="whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold text-white" style="background-color: {{ $item->event_type->color() }}">{{ $item->event_type->label() }}</span>
                            </td>
                            <td class="px-3 py-3">
                                <p>{{ $item->dealer_name ?? '–' }}</p>
                                <p class="text-xs {{ $item->dealer_id ? 'text-green-700' : 'text-slate-400' }}">
                                    {{ $item->dealer_code ? 'Kode ' . $item->dealer_code : '' }}{{ $item->dealer_id ? ' ✓ master' : '' }}
                                </p>
                            </td>
                            <td class="px-3 py-3">
                                @if ($item->kecamatan)
                                    <p class="font-medium">{{ $item->kecamatan->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->kecamatan->kabupaten->display_name }}
                                        @if ($item->location_source === 'nama') <span class="text-amber-600">· dari nama</span> @endif</p>
                                @else
                                    <p class="text-amber-700">{{ $item->kecamatan_name ?? '–' }}</p>
                                    <p class="text-xs text-amber-600">belum terhubung</p>
                                @endif
                                <p class="text-xs text-slate-400">{{ number_format($item->latitude, 6) }}, {{ number_format($item->longitude, 6) }}
                                    @if ($item->coordinates_swapped) <span title="Lat/Long tertukar di Excel, sudah dikoreksi">⇄</span> @endif</p>
                            </td>
                            <td class="px-3 py-3">
                                @if ($item->category)
                                    <span class="whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold"
                                          style="background-color: {{ $item->category->color }}; color: {{ $item->category->textColor() }}">{{ $item->category->name }}</span>
                                @else
                                    <span class="text-xs text-slate-400">–</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-right">{{ $item->visitors ?? '–' }} / {{ $item->spk ?? '–' }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right">{{ $item->event_cost !== null ? 'Rp ' . number_format($item->event_cost, 0, ',', '.') : '–' }}</td>
                            <td class="px-3 py-3 text-right">
                                <form method="POST" action="{{ route('mapping-location.destroy', $item) }}"
                                      onsubmit="return confirm(@js('Hapus titik ' . $item->event_name . '?'))">
                                    @csrf @method('DELETE')
                                    <button class="rounded-lg px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-3 py-10 text-center text-slate-500">Belum ada titik {{ \App\Models\BtlEvent::BRANDS[$brand] }} untuk {{ $periodLabel }}{{ $kabId || $type || $q ? ' dengan filter ini' : '' }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $items->links() }}</div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function eventImport(init) {
        return {
            open: init.open,
            month: init.month,
            year: init.year,
            hasFile: false,
            busy: false,
            existing() {
                const key = String(this.year).padStart(4, '0') + '-' + String(this.month).padStart(2, '0');
                return init.counts[key] ?? 0;
            },
        };
    }
</script>
@endpush