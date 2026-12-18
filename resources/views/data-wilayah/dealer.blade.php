@extends('layouts.app')

@section('title', 'Data Master - Data Wilayah')

@php
    $fields = ['name', 'code', 'kabupaten_id', 'kecamatan_id'];
    $blank = ['name' => '', 'code' => '', 'kabupaten_id' => (string) ($kabId ?? ''), 'kecamatan_id' => ''];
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
        'storeUrl' => route('data-wilayah.dealer.store'),
        'updateUrl' => route('data-wilayah.dealer.update', ['dealer' => '__ID__']),
    ];
    $chip = fn(bool $on) => $on ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200';
@endphp

@section('content')
    <div x-data="crudPage(@js($formInit), @js($items->pluck('id')))" class="space-y-4">

        <x-wilayah-tabs active="dealer">
            <button type="button" @click="create()"
                class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">+ Tambah
                Dealer</button>
        </x-wilayah-tabs>

        @error('ids')
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>
        @enderror

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="font-bold text-blue-700">Master Data Dealer Provinsi Banten</h2>
                    <p class="text-xs text-slate-500">Daftar jaringan dealer resmi beserta wilayah operasionalnya.</p>
                </div>
                <form method="GET" class="w-full sm:w-64">
                    @if ($kabId)<input type="hidden" name="kab" value="{{ $kabId }}">@endif
                    <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama dealer atau kode…"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </form>
            </div>

            {{-- Filter wilayah --}}
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('data-wilayah.dealer.index', array_filter(['q' => $q])) }}"
                    class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $chip(!$kabId) }}">Semua
                    ({{ $kabupatens->sum('dealers_count') }})</a>
                @foreach ($kabupatens as $kab)
                    <a href="{{ route('data-wilayah.dealer.index', array_filter(['kab' => $kab->id, 'q' => $q])) }}"
                        class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $chip($kabId === $kab->id) }}">{{ $kab->display_name }}
                        ({{ $kab->dealers_count }})</a>
                @endforeach
            </div>

            <form method="POST" action="{{ route('data-wilayah.dealer.bulk-destroy') }}" class="mt-3"
                @submit="if (!selected.length || !confirm('Hapus ' + selected.length + ' dealer terpilih?')) $event.preventDefault()">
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
                            <th class="px-3 py-3">Nama Dealer</th>
                            <th class="px-3 py-3">Kabupaten / Kota</th>
                            <th class="px-3 py-3">Kecamatan</th>
                            <th class="px-3 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($items as $i => $item)
                            @php
                                $editData = [
                                    'name' => $item->name,
                                    'code' => (string) $item->code,
                                    'kabupaten_id' => (string) $item->kabupaten_id,
                                    'kecamatan_id' => (string) $item->kecamatan_id,
                                ];
                            @endphp
                            <tr>
                                <td class="px-3 py-3"><input type="checkbox" value="{{ $item->id }}" x-model.number="selected"
                                        class="rounded border-slate-300"></td>
                                <td class="px-3 py-3 text-slate-400">{{ $i + 1 }}</td>
                                <td class="px-3 py-3">
                                    <p class="font-semibold">{{ $item->name }}</p>
                                    <p class="text-xs text-slate-400">
                                        Kode: {{ $item->code ?? '–' }}
                                        @if ($item->users_count) · {{ $item->users_count }} akun @endif
                                    </p>
                                </td>
                                <td class="px-3 py-3"><span
                                        class="whitespace-nowrap rounded-full bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-700">📍
                                        {{ $item->kabupaten->display_name }}</span></td>
                                <td class="px-3 py-3">
                                    @if ($item->kecamatan)
                                        <span
                                            class="whitespace-nowrap rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">{{ $item->kecamatan->name }}</span>
                                    @else
                                        <span class="text-xs text-red-500">Belum diisi</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" @click="edit({{ $item->id }}, @js($editData))"
                                            class="rounded-lg px-2 py-1 text-xs font-semibold text-blue-600 hover:bg-blue-50">Edit</button>
                                        <form method="POST" action="{{ route('data-wilayah.dealer.destroy', $item) }}"
                                            onsubmit="return confirm(@js('Hapus dealer ' . $item->name . '?'))">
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
                                <td colspan="6" class="px-3 py-10 text-center text-slate-500">Tidak ada dealer yang cocok.</td>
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
            <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-xl" @click.outside="open = false"
                x-data="{ kec: @js($kecByKab) }">
                <div class="flex items-center justify-between bg-slate-900 px-5 py-4 text-white">
                    <h3 class="font-semibold" x-text="mode === 'create' ? 'Tambah Data Dealer Baru' : 'Edit Data Dealer'">
                    </h3>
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

                    <div class="grid gap-4 sm:grid-cols-3">
                        <label class="block text-sm sm:col-span-2">
                            <span class="font-medium">Nama Dealer <span class="text-red-600">*</span></span>
                            <input name="name" x-model="f.name" required maxlength="150" placeholder="Contoh: KJM MULIA"
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label class="block text-sm">
                            <span class="font-medium">Dealer Code</span>
                            <input name="code" x-model="f.code" maxlength="20" placeholder="Contoh: 9598"
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono uppercase">
                        </label>
                    </div>

                    <label class="block text-sm">
                        <span class="font-medium">Pilih Kabupaten / Kota <span class="text-red-600">*</span></span>
                        <select name="kabupaten_id" x-model="f.kabupaten_id" @change="f.kecamatan_id = ''" required
                            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="">— Pilih —</option>
                            @foreach ($kabupatens as $kab)
                                <option value="{{ $kab->id }}">{{ $kab->display_name }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block text-sm">
                        <span class="font-medium">Pilih Kecamatan <span class="text-red-600">*</span></span>
                        <select name="kecamatan_id" x-model="f.kecamatan_id" required :disabled="!f.kabupaten_id"
                            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 disabled:bg-slate-50">
                            <option value=""
                                x-text="f.kabupaten_id ? '— Pilih kecamatan —' : '— Pilih kabupaten/kota dulu —'"></option>
                            <template x-for="k in (kec[f.kabupaten_id] || [])" :key="k.id">
                                <option :value="String(k.id)" x-text="k.name" :selected="String(k.id) === f.kecamatan_id">
                                </option>
                            </template>
                        </select>
                    </label>

                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="button" @click="open = false"
                            class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Batal</button>
                        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"
                            x-text="mode === 'create' ? '✓ Tambahkan Dealer' : '✓ Simpan Perubahan'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection