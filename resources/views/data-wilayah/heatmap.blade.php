@extends('layouts.app')

@section('title', 'Data Master - Data Wilayah')

@section('content')
    <div class="space-y-4">

        <x-wilayah-tabs active="heatmap" />

        @foreach (session('heatmap_warnings', []) as $warning)
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">⚠ {{ $warning }}</div>
        @endforeach

        @if ($errors->heatmap->any() || $errors->hasAny(['data_date', 'file', 'confirm_replace', 'expected_version']))
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                <p class="font-semibold">Impor gagal. Peta yang sudah aktif tidak berubah.</p>
                <ul class="mt-1 list-disc space-y-0.5 ps-5">
                    @foreach ($errors->heatmap->all() as $e)
                    <li>{{ $e }}</li>@endforeach
                    @foreach (['data_date', 'file', 'confirm_replace', 'expected_version'] as $fld)
                        @foreach ($errors->get($fld) as $e)
                        <li>{{ $e }}</li>@endforeach
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Form impor KML --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
            x-data="heatmapImport(@js($periodMap), @js(old('data_date', '')))">
            <h2 class="font-bold text-red-700">Impor Peta Heatmap (KML / XML)</h2>
            <p class="text-xs text-slate-500">
                Isi <strong>Tanggal Data</strong> dulu: periode peta (bulan-tahun) diambil dari tanggal ini.
                File .kml atau .xml berisi KML, maksimal {{ $maxMb }} MB. Wilayah dicocokkan otomatis ke Data Kecamatan,
                dan kategori ke Data Poligon.
            </p>

            <form method="POST" action="{{ route('data-wilayah.heatmap.store') }}" enctype="multipart/form-data"
                class="mt-4 space-y-4" @submit="busy = true">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-sm">
                        <span class="font-medium">Tanggal Data <span class="text-red-600">*</span></span>
                        <input type="date" name="data_date" x-model="date" required min="2000-01-01"
                            max="{{ now()->toDateString() }}"
                            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        <span class="mt-1 block text-xs" :class="valid() ? 'text-green-700' : 'text-slate-500'"
                            x-text="hint()"></span>
                    </label>

                    <label class="block text-sm">
                        <span class="font-medium">File KML / XML <span class="text-red-600">*</span></span>
                        <input type="file" name="file" accept=".kml,.xml" required :disabled="!valid()"
                            @change="hasFile = $event.target.files.length > 0"
                            class="mt-1 block w-full text-sm file:me-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 disabled:opacity-50">
                    </label>
                </div>

                <template x-if="existing()">
                    <div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        <p><strong>Peta <span x-text="existing().label"></span> sudah ada.</strong>
                            Impor ini mengganti poligon dan atribut periode tersebut. Warna manual wilayah yang masih ada
                            dipertahankan;
                            wilayah yang tidak ada di file baru dihapus. Bulan lain tidak terpengaruh.</p>
                        <label class="mt-2 flex items-start gap-2">
                            <input type="checkbox" name="confirm_replace" value="1" required
                                class="mt-0.5 rounded border-slate-300">
                            <span>Saya mengerti dan ingin mengganti peta <span x-text="existing().label"></span>.</span>
                        </label>
                        <input type="hidden" name="expected_version" :value="existing().version">
                    </div>
                </template>

                <div class="flex items-center gap-3">
                    <button :disabled="!valid() || !hasFile || busy"
                        class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50"
                        x-text="busy ? 'Mengimpor…' : '⇧ Impor Peta'"></button>
                    <span x-show="busy" x-cloak class="text-sm text-slate-500">Membaca dan menyimpan poligon, mohon
                        tunggu…</span>
                </div>
            </form>
        </div>

        {{-- Daftar periode --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-bold">Periode Peta Tersimpan</h2>

            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-3 py-3">Bulan</th>
                            <th class="px-3 py-3">Tanggal Data</th>
                            <th class="px-3 py-3">File</th>
                            <th class="px-3 py-3 text-right">Wilayah</th>
                            <th class="px-3 py-3 text-right">Bagian Poligon</th>
                            <th class="px-3 py-3">Cocok Master</th>
                            <th class="px-3 py-3">Diimpor</th>
                            <th class="px-3 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($periods as $p)
                            @php $allMatched = $p->matched_count === $p->region_count; @endphp
                            <tr>
                                <td class="px-3 py-3 font-semibold">{{ $p->label }}</td>
                                <td class="px-3 py-3">{{ $p->data_date?->format('d-m-Y') }}</td>
                                <td class="max-w-[14rem] truncate px-3 py-3" title="{{ $p->source_filename }}">
                                    {{ $p->source_filename }}
                                </td>
                                <td class="px-3 py-3 text-right">{{ $p->region_count }}</td>
                                <td class="px-3 py-3 text-right">{{ $p->polygon_count }}</td>
                                <td class="px-3 py-3">
                                    <span
                                        class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $allMatched ? 'bg-green-50 text-green-700' : 'bg-amber-50 text-amber-700' }}">
                                        {{ $p->matched_count }} / {{ $p->region_count }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    {{ $p->importer?->name ?? '–' }}<br>
                                    <span class="text-xs text-slate-500">{{ $p->imported_at?->format('d-m-Y H:i') }} ·
                                        v{{ $p->version }}</span>
                                </td>
                                <td class="px-3 py-3 text-right">
                                    <form method="POST" action="{{ route('data-wilayah.heatmap.destroy', $p) }}"
                                        onsubmit="return confirm(@js('Hapus Data Heatmap ' . $p->label . '? Semua poligon & warna manual bulan ini ikut terhapus.'))">
                                        @csrf @method('DELETE')
                                        <button
                                            class="rounded-lg px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-3 py-10 text-center text-slate-500">Belum ada peta yang diimpor.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function heatmapImport(periodMap, initialDate) {
            const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            const d = new Date();
            const today = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
            return {
                date: initialDate,
                hasFile: false,
                busy: false,
                valid() {
                    return /^\d{4}-\d{2}-\d{2}$/.test(this.date) && this.date >= '2000-01-01' && this.date <= today;
                },
                key() {
                    return this.valid() ? this.date.slice(0, 7) : null;
                },
                existing() {
                    return this.key() ? periodMap[this.key()] ?? null : null;
                },
                hint() {
                    if (!this.date) return 'Pilih tanggal untuk mengaktifkan pilihan file.';
                    if (!this.valid()) return 'Tanggal Data tidak valid (2000 s.d. hari ini).';
                    return 'Periode peta: ' + months[parseInt(this.date.slice(5, 7), 10) - 1] + ' ' + this.date.slice(0, 4);
                },
            };
        }
    </script>
@endpush