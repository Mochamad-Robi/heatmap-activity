@extends('layouts.app')

@section('title', 'Data Master - Data Wilayah')

@php
    $editing = old('_mode') === 'edit';
    $formInit = [
        'open' => $editing && $errors->hasAny(['name', 'color']),
        'mode' => 'edit',
        'id' => old('_id'),
        'blank' => ['name' => '', 'color' => '#16A34A'],
        'f' => ['name' => $editing ? old('name', '') : '', 'color' => $editing ? old('color', '#16A34A') : '#16A34A'],
        'storeUrl' => route('data-wilayah.poligon.store'),
        'updateUrl' => route('data-wilayah.poligon.update', ['category' => '__ID__']),
    ];
@endphp

@section('content')
    <div x-data="crudPage(@js($formInit))" class="space-y-4">

        <x-wilayah-tabs active="poligon" />

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div>
                <h2 class="font-bold text-violet-700">
                    Pengaturan Kategori Area &amp; Warna Poligon
                    <span class="ms-1 rounded-full bg-violet-50 px-2 py-0.5 text-xs">{{ $items->count() }} Kategori</span>
                </h2>
                <p class="text-xs text-slate-500">
                    Isi Kategori Area dan pilih Warna. Semua kategori yang ditambahkan otomatis muncul di
                    <strong>Peta GIS</strong>, <strong>Titik BTL</strong>, dan <strong>Dashboard</strong>.
                </p>
            </div>

            {{-- Form tambah kategori (langsung di halaman, sesuai mockup) --}}
            <form method="POST" action="{{ route('data-wilayah.poligon.store') }}"
                x-data="{ name: @js($editing ? '' : old('name', '')), color: @js($editing ? '#F97316' : old('color', '#F97316')), text(c) { return window.contrastText(c) } }"
                class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                @csrf
                <p class="text-xs font-bold uppercase text-violet-700">Tambah Kategori Baru
                    <span class="ms-2 font-normal normal-case text-slate-500">Bebas menambahkan kategori baru sesuai
                        kebutuhan</span>
                </p>

                @if (!$editing && $errors->hasAny(['name', 'color']))
                    <div class="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                        {{ $errors->first('name') ?: $errors->first('color') }}
                    </div>
                @endif

                <div class="mt-3 grid gap-4 lg:grid-cols-[1fr_auto_auto] lg:items-end">
                    <label class="block text-sm">
                        <span class="font-medium">Nama Kategori Area <span class="text-red-600">*</span></span>
                        <input name="name" x-model="name" required maxlength="50"
                            placeholder="Ketik nama kategori baru (misal: Prioritas, Potensial, Strong)…"
                            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
                    </label>
                    <div class="text-sm">
                        <span class="font-medium">Pilih Warna Kategori <span class="text-red-600">*</span></span>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <input type="color" :value="color.toLowerCase()"
                                @input="color = $event.target.value.toUpperCase()"
                                class="h-9 w-10 cursor-pointer rounded border border-slate-300 bg-white p-0.5"
                                aria-label="Pilih warna">
                            <input name="color" x-model="color" maxlength="7" required
                                class="w-24 rounded-lg border border-slate-300 bg-white px-2 py-2 font-mono text-xs uppercase">
                            @foreach ($presets as $hex => $label)
                                <button type="button" @click="color = '{{ $hex }}'" title="{{ $label }}"
                                    class="h-6 w-6 rounded-full ring-offset-1 hover:ring-2 hover:ring-slate-400"
                                    :class="color === '{{ $hex }}' ? 'ring-2 ring-slate-900' : ''"
                                    style="background: {{ $hex }}"><span class="sr-only">{{ $label }}</span></button>
                            @endforeach
                        </div>
                    </div>
                    <button
                        class="rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-700">+
                        Tambah Kategori</button>
                </div>

                <p class="mt-3 text-xs text-slate-500">
                    Pratinjau tampilan badge di Titik BTL &amp; Dashboard:
                    <span class="ms-1 rounded-full px-2.5 py-0.5 text-xs font-bold uppercase"
                        :style="`background:${color};color:${text(color)}`"
                        x-text="'● ' + (name || 'Contoh Kategori')"></span>
                </p>
            </form>

            {{-- Daftar kategori --}}
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-3 py-3">No</th>
                            <th class="px-3 py-3">Kategori Area</th>
                            <th class="px-3 py-3">Pratinjau Badge</th>
                            <th class="px-3 py-3">Warna</th>
                            <th class="px-3 py-3">Diperbarui</th>
                            <th class="px-3 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($items as $i => $item)
                            <tr>
                                <td class="px-3 py-3 text-slate-400">{{ $i + 1 }}</td>
                                <td class="px-3 py-3 font-semibold">{{ $item->name }}</td>
                                <td class="px-3 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase"
                                        style="background: {{ $item->color }}; color: {{ $item->textColor() }}">●
                                        {{ $item->name }}</span>
                                </td>
                                <td class="px-3 py-3">
                                    <span
                                        class="inline-flex items-center gap-2 rounded-full border border-slate-200 px-2 py-0.5 font-mono text-xs">
                                        <span class="h-3 w-3 rounded-full" style="background: {{ $item->color }}"></span>
                                        {{ ($presets[$item->color] ?? 'Kustom') . ' (' . $item->color . ')' }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-xs text-slate-500">{{ $item->updated_at?->format('Y-m-d') }}</td>
                                <td class="px-3 py-3">
                                    <div class="flex justify-end gap-1">
                                        <button type="button"
                                            @click="edit({{ $item->id }}, @js(['name' => $item->name, 'color' => $item->color]))"
                                            class="rounded-lg px-2 py-1 text-xs font-semibold text-blue-600 hover:bg-blue-50">Edit</button>
                                        <form method="POST" action="{{ route('data-wilayah.poligon.destroy', $item) }}"
                                            onsubmit="return confirm(@js('Hapus kategori ' . $item->name . '? Wilayah yang memakai kategori ini akan tampil tanpa kategori.'))">
                                            @csrf @method('DELETE')
                                            <button
                                                class="rounded-lg px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-10 text-center text-slate-500">Belum ada kategori.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pop-up edit --}}
        <div x-show="open" x-cloak
            class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 sm:items-center"
            @keydown.escape.window="open = false">
            <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-xl" @click.outside="open = false">
                <div class="flex items-center justify-between bg-slate-900 px-5 py-4 text-white">
                    <h3 class="font-semibold">Edit Kategori Area</h3>
                    <button type="button" @click="open = false" class="text-slate-300 hover:text-white"
                        aria-label="Tutup">✕</button>
                </div>
                <form method="POST" :action="action()" class="space-y-4 px-5 py-5">
                    @csrf @method('PUT')
                    <input type="hidden" name="_mode" value="edit">
                    <input type="hidden" name="_id" :value="id">

                    @if ($editing && $errors->hasAny(['name', 'color']))
                        <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                            {{ $errors->first('name') ?: $errors->first('color') }}
                        </div>
                    @endif

                    <label class="block text-sm">
                        <span class="font-medium">Nama Kategori Area <span class="text-red-600">*</span></span>
                        <input name="name" x-model="f.name" required maxlength="50"
                            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    </label>
                    <div class="text-sm">
                        <span class="font-medium">Warna <span class="text-red-600">*</span></span>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <input type="color" :value="f.color.toLowerCase()"
                                @input="f.color = $event.target.value.toUpperCase()"
                                class="h-9 w-10 cursor-pointer rounded border border-slate-300 p-0.5"
                                aria-label="Pilih warna">
                            <input name="color" x-model="f.color" maxlength="7" required
                                class="w-24 rounded-lg border border-slate-300 px-2 py-2 font-mono text-xs uppercase">
                            @foreach ($presets as $hex => $label)
                                <button type="button" @click="f.color = '{{ $hex }}'" title="{{ $label }}"
                                    class="h-6 w-6 rounded-full hover:ring-2 hover:ring-slate-400"
                                    style="background: {{ $hex }}"><span class="sr-only">{{ $label }}</span></button>
                            @endforeach
                        </div>
                    </div>
                    <p class="text-xs text-slate-500">Pratinjau:
                        <span class="ms-1 rounded-full px-2.5 py-0.5 text-xs font-bold uppercase"
                            :style="`background:${f.color};color:${window.contrastText(f.color)}`"
                            x-text="'● ' + (f.name || '-')"></span>
                    </p>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="button" @click="open = false"
                            class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Batal</button>
                        <button
                            class="rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-700">✓
                            Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Sama dengan AreaCategory::contrastText(): teks gelap untuk warna terang.
        window.contrastText = function (hex) {
            const m = /^#?([0-9a-f]{6})$/i.exec(hex || '');
            if (!m) return '#FFFFFF';
            const n = parseInt(m[1], 16);
            const lum = (0.299 * (n >> 16) + 0.587 * ((n >> 8) & 255) + 0.114 * (n & 255)) / 255;
            return lum > 0.6 ? '#1E293B' : '#FFFFFF';
        };
    </script>
@endpush