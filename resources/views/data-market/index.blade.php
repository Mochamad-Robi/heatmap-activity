@extends('layouts.app')

@section('title', 'Data Master - Data Market')

@use('App\Enums\MarketType')

@php
    $formInit = [
        'open' => $errors->hasAny(['name', 'description']),
        'mode' => old('_mode', 'create'),
        'id' => old('_id'),
        'name' => old('name', ''),
        'description' => old('description', ''),
        'storeUrl' => route('data-market.store'),
        'updateUrl' => route('data-market.update', ['reference' => '__ID__']),
    ];
@endphp

@section('content')
    <div x-data="marketPage(@js($formInit), @js($items->pluck('id')))" class="space-y-4">

        {{-- Tab + tombol tambah --}}
        <div class="flex flex-col gap-3 rounded-xl bg-white p-3 shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <nav class="flex flex-wrap gap-1 rounded-lg bg-slate-100 p-1">
                @foreach (MarketType::cases() as $t)
                    <a href="{{ route('data-market.index', ['tab' => $t->value]) }}"
                        class="flex items-center gap-2 rounded-md px-3 py-1.5 text-sm {{ $t === $tab ? 'bg-white font-semibold text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        {{ $t->label() }}
                        <span class="rounded-full bg-slate-200 px-1.5 text-xs">{{ $counts[$t->value] ?? 0 }}</span>
                    </a>
                @endforeach
            </nav>
            <button type="button" @click="create()"
                class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">+ Add
                Data</button>
        </div>

        @if ($errors->has('ids'))
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first('ids') }}
            </div>
        @endif

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="font-bold text-blue-700">{{ $tab->title() }}</h2>
                    <p class="text-xs text-slate-500">Daftar master {{ $tab->label() }}. Data ini dipakai sebagai referensi
                        analisis BTL &amp; pasar Banten.</p>
                </div>
                <form method="GET" class="w-full sm:w-64">
                    <input type="hidden" name="tab" value="{{ $tab->value }}">
                    <input type="search" name="q" value="{{ $q }}" placeholder="Cari di {{ $tab->label() }}…"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </form>
            </div>

            {{-- Aksi massal --}}
            <form method="POST" action="{{ route('data-market.bulk-destroy') }}" class="mt-4"
                @submit="if (!selected.length || !confirm('Hapus ' + selected.length + ' data terpilih?')) $event.preventDefault()">
                @csrf
                <input type="hidden" name="type" value="{{ $tab->value }}">
                <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>

                <div class="flex flex-wrap items-center gap-3 rounded-lg bg-slate-50 px-3 py-2 text-sm">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" :checked="allSelected()" @change="toggleAll()"
                            class="rounded border-slate-300">
                        Pilih Semua ({{ $items->count() }})
                    </label>
                    <button
                        class="rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-600 hover:bg-red-50 disabled:opacity-40"
                        :disabled="!selected.length">
                        Hapus terpilih (<span x-text="selected.length"></span>)
                    </button>
                </div>
            </form>

            {{-- Daftar --}}
            <ul class="mt-3 divide-y divide-slate-100">
                @forelse ($items as $i => $item)
                    <li class="flex items-start gap-3 py-3">
                        <input type="checkbox" value="{{ $item->id }}" x-model.number="selected"
                            class="mt-1 rounded border-slate-300">
                        <span class="w-6 shrink-0 pt-0.5 text-xs text-slate-400">{{ $i + 1 }}.</span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">{{ $item->name }}</p>
                            @if ($item->description)
                                <p class="text-xs text-slate-500">{{ $item->description }}</p>
                            @endif
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            <button type="button"
                                @click="edit(@js(['id' => $item->id, 'name' => $item->name, 'description' => $item->description]))"
                                class="rounded-lg px-2 py-1 text-xs font-semibold text-blue-600 hover:bg-blue-50">Edit</button>
                            <form method="POST" action="{{ route('data-market.destroy', $item) }}"
                                onsubmit="return confirm(@js('Hapus "' . $item->name . '"?'))">
                                @csrf @method('DELETE')
                                <button
                                    class="rounded-lg px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50">Delete</button>
                            </form>
                        </div>
                    </li>
                @empty
                    <li class="py-10 text-center text-sm text-slate-500">
                        {{ $q !== '' ? 'Tidak ada data yang cocok dengan pencarian.' : 'Belum ada data. Klik "+ Add Data" untuk menambahkan.' }}
                    </li>
                @endforelse
            </ul>
        </div>

        {{-- Pop-up tambah / edit --}}
        <div x-show="open" x-cloak
            class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 sm:items-center"
            @keydown.escape.window="open = false">
            <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-xl" @click.outside="open = false">
                <div class="flex items-center justify-between bg-slate-900 px-5 py-4 text-white">
                    <h3 class="font-semibold"
                        x-text="(mode === 'create' ? 'Tambah Data Baru' : 'Edit Data') + ' - {{ $tab->label() }}'"></h3>
                    <button type="button" @click="open = false" class="text-slate-300 hover:text-white"
                        aria-label="Tutup">✕</button>
                </div>

                <form method="POST" :action="action()" class="space-y-4 px-5 py-5">
                    @csrf
                    <template x-if="mode === 'edit'"><input type="hidden" name="_method" value="PUT"></template>
                    <input type="hidden" name="_mode" :value="mode">
                    <input type="hidden" name="_id" :value="id">
                    <input type="hidden" name="type" value="{{ $tab->value }}">

                    @if ($errors->hasAny(['name', 'description']))
                        <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                            {{ $errors->first('name') ?: $errors->first('description') }}
                        </div>
                    @endif

                    <label class="block text-sm">
                        <span class="font-medium">Nama Data / Kategori <span class="text-red-600">*</span></span>
                        <input name="name" x-model="f.name" required maxlength="150" placeholder="{{ $tab->placeholder() }}"
                            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    </label>
                    <label class="block text-sm">
                        <span class="font-medium">Keterangan / Deskripsi Singkat <span
                                class="text-slate-400">(Opsional)</span></span>
                        <textarea name="description" x-model="f.description" rows="3" maxlength="500"
                            placeholder="Deskripsi detail mengenai sektor, tipe motor, profesi, atau leasing ini…"
                            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                    </label>

                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="button" @click="open = false"
                            class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Batal</button>
                        <button class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700"
                            x-text="mode === 'create' ? '✓ Tambahkan Data' : '✓ Simpan Perubahan'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function marketPage(init, allIds) {
            return {
                open: init.open,
                mode: init.mode,
                id: init.id,
                f: {name: init.name, description: init.description},
                selected: [],
                action() {
                    return this.mode === 'create' ? init.storeUrl : init.updateUrl.replace('__ID__', this.id);
                },
                create() {
                    this.mode = 'create';
                    this.id = null;
                    this.f = {name: '', description: ''};
                    this.open = true;
                },
                edit(item) {
                    this.mode = 'edit';
                    this.id = item.id;
                    this.f = {name: item.name ?? '', description: item.description ?? ''};
                    this.open = true;
                },
                allSelected() {
                    return allIds.length > 0 && this.selected.length === allIds.length;
                },
                toggleAll() {
                    this.selected = this.allSelected() ? [] : [...allIds];
                },
            };
        }
    </script>
@endpush