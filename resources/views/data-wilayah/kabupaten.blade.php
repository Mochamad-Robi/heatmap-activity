@extends('layouts.app')

@section('title', 'Data Master - Data Wilayah')

@php
    $fields = ['type', 'name', 'code', 'umr', 'target_market_share'];
    $formInit = [
        'open' => $errors->hasAny($fields),
        'mode' => old('_mode', 'create'),
        'id' => old('_id'),
        'blank' => ['type' => 'kabupaten', 'name' => '', 'code' => '', 'umr' => '', 'target_market_share' => '', 'kecamatans_count' => 0, 'dealers_count' => 0],
        'f' => [
            'type' => old('type', 'kabupaten'),
            'name' => old('name', ''),
            'code' => old('code', ''),
            'umr' => old('umr', ''),
            'target_market_share' => old('target_market_share', ''),
            'kecamatans_count' => 0,
            'dealers_count' => 0,
        ],
        'storeUrl' => route('data-wilayah.kabupaten.store'),
        'updateUrl' => route('data-wilayah.kabupaten.update', ['kabupaten' => '__ID__']),
    ];
@endphp

@section('content')
    <div x-data="crudPage(@js($formInit), @js($items->pluck('id')))" class="space-y-4">

        <x-wilayah-tabs active="kabupaten">
            <button type="button" @click="create()"
                class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">+ Tambah Kabupaten
                / Kota</button>
        </x-wilayah-tabs>

        @error('ids')
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>
        @enderror

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="font-bold text-green-700">Master Data Kabupaten &amp; Kota Provinsi Banten</h2>
                    <p class="text-xs text-slate-500">Kelola data kota/kabupaten, nilai UMR, dan target market share.</p>
                </div>
                <form method="GET" class="w-full sm:w-64">
                    <input type="search" name="q" value="{{ $q }}" placeholder="Cari kabupaten/kota…"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </form>
            </div>

            <form method="POST" action="{{ route('data-wilayah.kabupaten.bulk-destroy') }}" class="mt-4"
                @submit="if (!selected.length || !confirm('Hapus ' + selected.length + ' kabupaten/kota terpilih?')) $event.preventDefault()">
                @csrf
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
                            <th class="px-3 py-3">Kabupaten / Kota</th>
                            <th class="px-3 py-3 text-center">Jml Kecamatan<br><span
                                    class="normal-case text-[10px]">(otomatis)</span></th>
                            <th class="px-3 py-3 text-center text-red-600">Dealer Honda<br><span
                                    class="normal-case text-[10px]">(otomatis)</span></th>
                            <th class="px-3 py-3 text-center text-blue-600">Dealer Yamaha<br><span
                                    class="normal-case text-[10px]">(otomatis)</span></th>
                            <th class="px-3 py-3">Nilai UMR</th>
                            <th class="px-3 py-3">Target Market Share</th>
                            <th class="px-3 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($items as $i => $item)
                            <tr>
                                <td class="px-3 py-3"><input type="checkbox" value="{{ $item->id }}" x-model.number="selected"
                                        class="rounded border-slate-300"></td>
                                <td class="px-3 py-3 text-slate-400">{{ $i + 1 }}</td>
                                <td class="px-3 py-3">
                                    <p class="font-semibold">{{ $item->display_name }}</p>
                                    <p class="text-xs text-slate-400">Kode {{ $item->code }}</p>
                                </td>
                                <td class="px-3 py-3 text-center"><span
                                        class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs">{{ $item->kecamatans_count }}
                                        Kec.</span></td>
                                <td class="px-3 py-3 text-center"><span
                                        class="rounded bg-red-50 px-2 py-0.5 font-mono text-xs text-red-700">{{ $item->dealers_count }}
                                        Dealer</span></td>
                                <td class="px-3 py-3 text-center"
                                    title="Dihitung dari titik Dealer Yamaha setelah menu Mapping Location tersedia">
                                    <span class="rounded bg-blue-50 px-2 py-0.5 font-mono text-xs text-blue-700">– Dealer</span>
                                </td>
                                <td class="px-3 py-3 font-mono text-xs text-green-700">
                                    {{ $item->umr !== null ? 'Rp ' . number_format($item->umr, 0, ',', '.') : '–' }}
                                </td>
                                <td class="px-3 py-3">
                                    @if ($item->target_market_share !== null)
                                        <span
                                            class="rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">{{ rtrim(rtrim(number_format((float) $item->target_market_share, 2, ',', '.'), '0'), ',') }}%</span>
                                    @else
                                        <span class="text-slate-400">–</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex justify-end gap-1">
                                        <button type="button"
                                            @click="edit({{ $item->id }}, @js(['type' => $item->type, 'name' => $item->name, 'code' => $item->code, 'umr' => (string) ($item->umr ?? ''), 'target_market_share' => (string) ($item->target_market_share ?? ''), 'kecamatans_count' => $item->kecamatans_count, 'dealers_count' => $item->dealers_count]))"
                                            class="rounded-lg px-2 py-1 text-xs font-semibold text-blue-600 hover:bg-blue-50">Edit</button>
                                        <form method="POST" action="{{ route('data-wilayah.kabupaten.destroy', $item) }}"
                                            onsubmit="return confirm(@js('Hapus ' . $item->display_name . '?'))">
                                            @csrf @method('DELETE')
                                            <button
                                                class="rounded-lg px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-3 py-10 text-center text-slate-500">Belum ada data.</td>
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
                    <h3 class="font-semibold"
                        x-text="mode === 'create' ? 'Tambah Kabupaten / Kota Baru' : 'Edit Kabupaten / Kota'"></h3>
                    <button type="button" @click="open = false" class="text-slate-300 hover:text-white"
                        aria-label="Tutup">✕</button>
                </div>

                <form method="POST" :action="action()" class="space-y-4 px-5 py-5">
                    @csrf
                    <template x-if="mode === 'edit'"><input type="hidden" name="_method" value="PUT"></template>
                    <input type="hidden" name="_mode" :value="mode">
                    <input type="hidden" name="_id" :value="id">

                    @if ($errors->hasAny($fields))
                        <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                            <ul class="list-disc ps-5">@foreach ($fields as $fld)@foreach ($errors->get($fld) as $e)
                            <li>{{ $e }}</li>@endforeach @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid gap-4 sm:grid-cols-3">
                        <label class="block text-sm">
                            <span class="font-medium">Kota / Kabupaten <span class="text-red-600">*</span></span>
                            <select name="type" x-model="f.type"
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                                <option value="kabupaten">Kabupaten</option>
                                <option value="kota">Kota</option>
                            </select>
                        </label>
                        <label class="block text-sm sm:col-span-2">
                            <span class="font-medium">Nama Kota <span class="text-red-600">*</span></span>
                            <input name="name" x-model="f.name" required maxlength="100"
                                placeholder="Contoh: Cilegon, Serang"
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                    </div>

                    <label class="block text-sm">
                        <span class="font-medium">Kode Wilayah (BPS) <span class="text-red-600">*</span></span>
                        <input name="code" x-model="f.code" required inputmode="numeric" maxlength="4"
                            placeholder="Contoh: 3601"
                            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    </label>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <p class="flex items-center justify-between text-xs font-semibold text-slate-600">
                            Akumulasi Otomatis (Dari Data Kecamatan)
                            <span class="rounded bg-green-100 px-1.5 py-0.5 text-[10px] text-green-700">OTOMATIS
                                SISTEM</span>
                        </p>
                        <div class="mt-2 grid grid-cols-3 gap-2 text-center text-xs">
                            <div class="rounded-lg bg-white p-2">
                                <p class="text-slate-500">Jml Kecamatan</p>
                                <p class="font-mono font-bold" x-text="f.kecamatans_count + ' Kec.'"></p>
                            </div>
                            <div class="rounded-lg bg-red-50 p-2">
                                <p class="text-red-600">Dealer Honda</p>
                                <p class="font-mono font-bold text-red-700" x-text="f.dealers_count + ' Dealer'"></p>
                            </div>
                            <div class="rounded-lg bg-blue-50 p-2">
                                <p class="text-blue-600">Dealer Yamaha</p>
                                <p class="font-mono font-bold text-blue-700">–</p>
                            </div>
                        </div>
                        <p class="mt-2 text-[11px] text-slate-500">* Terisi otomatis dari data kecamatan dan dealer di
                            wilayah ini.</p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-sm">
                            <span class="font-medium">Nilai UMR (IDR)</span>
                            <input name="umr" x-model="f.umr" inputmode="numeric" placeholder="Contoh: 4200000"
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </label>
                        <label class="block text-sm">
                            <span class="font-medium">Target Market Share (%)</span>
                            <input name="target_market_share" x-model="f.target_market_share" inputmode="decimal"
                                placeholder="Contoh: 76.0"
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </label>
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