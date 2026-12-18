@extends('layouts.app')

@section('title', 'Data Master - Data Wilayah')

@php
    $marketLabels = [
        'economic_driven_id' => ['economic_driven', 'Economic Driven'],
        'jenis_motor_id' => ['jenis_motor', 'Jenis Motor'],
        'jenis_pekerjaan_id' => ['jenis_pekerjaan', 'Jenis Pekerjaan'],
        'fincoy_id' => ['fincoy', 'Fincoy'],
    ];
    $fields = array_merge(['kabupaten_id', 'name'], array_keys($marketLabels));
    $blank = ['kabupaten_id' => (string) ($kabId ?? ''), 'name' => ''] + array_fill_keys(array_keys($marketLabels), '');
    $old = [];
    foreach ($fields as $fld) {
        $old[$fld] = (string) old($fld, $blank[$fld]);
    }
    $formInit = [
        'open' => $errors->hasAny($fields),
        'mode' => old('_mode', 'create'),
        'id' => old('_id'),
        'blank' => $blank,
        'f' => $old,
        'storeUrl' => route('data-wilayah.kecamatan.store'),
        'updateUrl' => route('data-wilayah.kecamatan.update', ['kecamatan' => '__ID__']),
    ];
@endphp

@section('content')
    <div x-data="crudPage(@js($formInit), @js($items->pluck('id')))" class="space-y-4">

        <x-wilayah-tabs active="kecamatan">
            <a href="{{ route('data-wilayah.kecamatan.template') }}"
                class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">⇩
                Template</a>
            <button type="button" @click="$dispatch('open-import')"
                class="rounded-lg bg-green-600 px-3 py-2 text-sm font-semibold text-white hover:bg-green-700">⇧ Import
                Excel</button>
            <button type="button" @click="create()"
                class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">+ Tambah
                Kecamatan</button>
        </x-wilayah-tabs>

        @if ($errors->import->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                <p class="font-semibold">Impor gagal. Data kecamatan tidak berubah.</p>
                <ul class="mt-1 list-disc ps-5">@foreach ($errors->import->all() as $e)
                <li>{{ $e }}</li>@endforeach
                </ul>
            </div>
        @endif

        {{-- Pop-up impor Excel --}}
        <div x-data="{ open: @js($errors->has('file')), busy: false }" @open-import.window="open = true">
            <div x-show="open" x-cloak
                class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 sm:items-center"
                @keydown.escape.window="open = false">
                <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-xl" @click.outside="open = false">
                    <div class="flex items-center justify-between bg-green-700 px-5 py-4 text-white">
                        <h3 class="font-semibold">Import Data Kecamatan (Excel)</h3>
                        <button type="button" @click="open = false" class="text-green-100 hover:text-white"
                            aria-label="Tutup">✕</button>
                    </div>
                    <form method="POST" action="{{ route('data-wilayah.kecamatan.import') }}" enctype="multipart/form-data"
                        class="space-y-4 px-5 py-5" @submit="busy = true">
                        @csrf
                        <ol class="list-decimal space-y-1 ps-5 text-sm text-slate-600">
                            <li>Klik <strong>⇩ Template</strong>, isinya berupa data kecamatan saat ini.</li>
                            <li>Tambah baris baru atau isi kolom Economic Driven, Jenis Motor, Jenis Pekerjaan, Fincoy
                                (harus sama persis dengan nama di Data Market).</li>
                            <li>Unggah kembali di sini. Kecamatan baru ditambahkan, yang sudah ada diperbarui. Tidak ada
                                data yang dihapus.</li>
                        </ol>
                        <p class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">
                            Kolom wajib: <strong>Nama Kecamatan</strong> dan <strong>Kode Kota</strong> (atau Nama
                            Kab/Kota). Maksimal 5 MB, format .xlsx.
                        </p>
                        <input type="file" name="file" accept=".xlsx" required
                            class="block w-full text-sm file:me-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2">
                        @error('file')
                        <p class="text-sm text-red-600">{{ $message }}</p>@enderror
                        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                            <button type="button" @click="open = false"
                                class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Batal</button>
                            <button :disabled="busy"
                                class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700 disabled:opacity-60"
                                x-text="busy ? 'Mengimpor…' : '⇧ Unggah & Impor'"></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @error('ids')
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>
        @enderror

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="font-bold text-amber-600">Master Data Kecamatan</h2>
                    <p class="text-xs text-slate-500">Kelola daftar nama kecamatan berdasarkan kota/kabupaten, beserta data
                        market dominannya.</p>
                </div>
            </div>

            {{-- Filter kabupaten + cari --}}
            <form method="GET"
                class="mt-4 flex flex-col gap-3 rounded-xl border border-green-200 bg-green-50 p-3 sm:flex-row sm:items-center">
                <div class="flex-1">
                    <p class="text-xs font-bold uppercase text-green-800">1. Pilih Kabupaten / Kota terlebih dahulu</p>
                    <p class="text-xs text-green-700">Sistem langsung menampilkan daftar kecamatan yang terdaftar pada
                        kabupaten ini.</p>
                </div>
                <select name="kab" onchange="this.form.submit()"
                    class="rounded-lg border border-green-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Kabupaten / Kota ({{ $kabupatens->count() }} Wilayah)</option>
                    @foreach ($kabupatens as $kab)
                        <option value="{{ $kab->id }}" @selected($kabId === $kab->id)>{{ $kab->display_name }}</option>
                    @endforeach
                </select>
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama kecamatan…"
                    class="rounded-lg border border-green-300 bg-white px-3 py-2 text-sm sm:w-56">
            </form>

            <form method="POST" action="{{ route('data-wilayah.kecamatan.bulk-destroy') }}" class="mt-3"
                @submit="if (!selected.length || !confirm('Hapus ' + selected.length + ' kecamatan terpilih?')) $event.preventDefault()">
                @csrf
                <input type="hidden" name="_kab" value="{{ $kabId }}">
                <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
                <div class="flex flex-wrap items-center gap-3 rounded-lg bg-slate-50 px-3 py-2 text-sm">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" :checked="allSelected()" @change="toggleAll()"
                            class="rounded border-slate-300">
                        Pilih Semua ({{ $items->count() }})
                    </label>
                    <button
                        class="rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-600 hover:bg-red-50 disabled:opacity-40"
                        :disabled="!selected.length">Hapus terpilih (<span x-text="selected.length"></span>)</button>
                </div>
            </form>

            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="w-8 px-3 py-3"></th>
                            <th class="px-3 py-3">No</th>
                            <th class="px-3 py-3">Nama Kecamatan</th>
                            <th class="px-3 py-3">Kabupaten / Kota</th>
                            <th class="px-3 py-3">Data Market Dominan</th>
                            <th class="px-3 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($items as $i => $item)
                            @php
                                $editData = ['kabupaten_id' => (string) $item->kabupaten_id, 'name' => $item->name];
                                foreach (array_keys($marketLabels) as $mk) {
                                    $editData[$mk] = (string) ($item->{$mk} ?? '');
                                }
                            @endphp
                            <tr>
                                <td class="px-3 py-3"><input type="checkbox" value="{{ $item->id }}" x-model.number="selected"
                                        class="rounded border-slate-300"></td>
                                <td class="px-3 py-3 text-slate-400">{{ $i + 1 }}</td>
                                <td class="px-3 py-3 font-semibold">{{ $item->name }}</td>
                                <td class="px-3 py-3"><span
                                        class="whitespace-nowrap rounded-full bg-green-50 px-2 py-0.5 text-xs font-semibold text-green-700">{{ $item->kabupaten->display_name }}</span>
                                </td>
                                <td class="px-3 py-3 text-xs text-slate-600">
                                    @php
                                        $market = array_filter([
                                            'Ekonomi' => $item->economicDriven?->name,
                                            'Motor' => $item->jenisMotor?->name,
                                            'Pekerjaan' => $item->jenisPekerjaan?->name,
                                            'Fincoy' => $item->fincoy?->name,
                                        ]);
                                    @endphp
                                    @forelse ($market as $label => $value)
                                        <span class="me-1 inline-block"><span class="text-slate-400">{{ $label }}:</span>
                                            {{ $value }}</span>
                                    @empty
                                        <span class="text-slate-400">Belum diisi</span>
                                    @endforelse
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" @click="edit({{ $item->id }}, @js($editData))"
                                            class="rounded-lg px-2 py-1 text-xs font-semibold text-blue-600 hover:bg-blue-50">Edit</button>
                                        <form method="POST" action="{{ route('data-wilayah.kecamatan.destroy', $item) }}"
                                            onsubmit="return confirm(@js('Hapus kecamatan ' . $item->name . '?'))">
                                            @csrf @method('DELETE')
                                            <input type="hidden" name="_kab" value="{{ $kabId }}">
                                            <button
                                                class="rounded-lg px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-10 text-center text-slate-500">Tidak ada kecamatan yang cocok.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pop-up tambah / edit --}}
        <div x-show="open" x-cloak
            class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 sm:items-center"
            @keydown.escape.window="open = false">
            <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-xl" @click.outside="open = false">
                <div class="flex items-center justify-between bg-slate-900 px-5 py-4 text-white">
                    <h3 class="font-semibold" x-text="mode === 'create' ? 'Tambah Kecamatan Baru' : 'Edit Kecamatan'"></h3>
                    <button type="button" @click="open = false" class="text-slate-300 hover:text-white"
                        aria-label="Tutup">✕</button>
                </div>

                <form method="POST" :action="action()" class="space-y-4 px-5 py-5">
                    @csrf
                    <template x-if="mode === 'edit'"><input type="hidden" name="_method" value="PUT"></template>
                    <input type="hidden" name="_mode" :value="mode">
                    <input type="hidden" name="_id" :value="id">
                    <input type="hidden" name="_kab" value="{{ $kabId }}">

                    @if ($errors->hasAny($fields))
                        <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                            <ul class="list-disc ps-5">@foreach ($fields as $fld)@foreach ($errors->get($fld) as $e)
                            <li>{{ $e }}</li>@endforeach @endforeach
                            </ul>
                        </div>
                    @endif

                    <label class="block text-sm">
                        <span class="font-medium">Pilih Kota / Kabupaten <span class="text-red-600">*</span></span>
                        <select name="kabupaten_id" x-model="f.kabupaten_id" required
                            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="">— Pilih —</option>
                            @foreach ($kabupatens as $kab)
                                <option value="{{ $kab->id }}">{{ $kab->display_name }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block text-sm">
                        <span class="font-medium">Nama Kecamatan <span class="text-red-600">*</span></span>
                        <input name="name" x-model="f.name" required maxlength="100"
                            placeholder="CONTOH: CIRUAS, KASEMEN, PANDEGLANG"
                            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 uppercase">
                    </label>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <p class="text-xs font-semibold text-slate-600">Data Market Dominan <span
                                class="font-normal text-slate-400">(opsional, tampil di Dashboard)</span></p>
                        <div class="mt-2 grid gap-3 sm:grid-cols-2">
                            @foreach ($marketLabels as $field => [$type, $label])
                                <label class="block text-xs">
                                    <span class="font-medium text-slate-600">{{ $label }}</span>
                                    <select name="{{ $field }}" x-model="f.{{ $field }}"
                                        class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm">
                                        <option value="">— Belum diisi —</option>
                                        @foreach ($marketOptions[$type] ?? [] as $id => $name)
                                            <option value="{{ $id }}">{{ $name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="button" @click="open = false"
                            class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Batal</button>
                        <button class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700"
                            x-text="mode === 'create' ? '✓ Tambahkan' : '✓ Simpan Perubahan'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection