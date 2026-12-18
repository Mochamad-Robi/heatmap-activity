@extends('layouts.app')

@section('title', 'Master Role')

@use('App\Enums\Role')

@php
    $roleStyles = [
        'super_admin' => 'bg-red-50 text-red-700 ring-red-200',
        'admin' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'dealer' => 'bg-amber-50 text-amber-700 ring-amber-200',
    ];
    $menuSummary = [
        'super_admin' => 'Semua Menu + Ubah Password',
        'admin' => 'Semua Menu (Tanpa Password)',
        'dealer' => 'Dashboard & Profile',
    ];

    // Isi awal pop-up bila validasi gagal (form dibuka lagi dengan isian sebelumnya).
    $formInit = [
        'open' => $errors->hasAny(['name', 'username', 'email', 'phone', 'role', 'dealer_id', 'password', 'is_active']),
        'mode' => old('_mode', 'create'),
        'id' => old('_id'),
        'name' => old('name', ''),
        'username' => old('username', ''),
        'email' => old('email', ''),
        'phone' => old('phone', ''),
        'role' => old('role', 'dealer'),
        'dealer_id' => (string) old('dealer_id', ''),
        'is_active' => old('_mode') ? (bool) old('is_active') : true,
        'storeUrl' => route('master-role.store'),
        'updateUrl' => route('master-role.update', ['user' => '__ID__']),
    ];
@endphp

@section('content')
    <div x-data="userForm(@js($formInit))" class="space-y-4">

        {{-- Judul & tombol tambah --}}
        <div class="flex flex-col gap-3 rounded-xl bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-violet-600">Master Data · 4. Master Role</p>
                <h2 class="text-lg font-bold">Daftar Role &amp; Pengguna Sistem</h2>
            </div>
            <button type="button" @click="create()"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-700">
                + Tambah User
            </button>
        </div>

        @error('user')
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>
        @enderror

        {{-- Ringkasan --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-xl bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase text-slate-500">Total Pengguna</p>
                <p class="mt-1 text-2xl font-bold">{{ $counts->sum() }}</p>
            </div>
            @foreach (Role::cases() as $r)
                <div class="rounded-xl bg-white p-4 shadow-sm">
                    <p class="text-xs font-semibold uppercase {{ explode(' ', $roleStyles[$r->value])[1] }}">{{ $r->label() }}
                    </p>
                    <p class="mt-1 text-2xl font-bold">{{ $counts[$r->value] ?? 0 }}</p>
                    <p class="text-xs text-slate-500">{{ $r->description() }}</p>
                </div>
            @endforeach
        </div>

        {{-- Filter --}}
        <form method="GET" class="flex flex-col gap-3 rounded-xl bg-white p-4 shadow-sm sm:flex-row sm:items-center">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}"
                placeholder="Cari user, username, email, dealer…"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm sm:max-w-xs">
            <div class="flex flex-wrap gap-2">
                @php $current = $filters['role'] ?? ''; @endphp
                <a href="{{ route('master-role.index', array_filter(['q' => $filters['q'] ?? null])) }}"
                    class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $current === '' ? 'bg-violet-600 text-white' : 'bg-slate-100 text-slate-600' }}">Semua
                    Role</a>
                @foreach (Role::cases() as $r)
                    <a href="{{ route('master-role.index', array_filter(['q' => $filters['q'] ?? null, 'role' => $r->value])) }}"
                        class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $current === $r->value ? 'bg-violet-600 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $r->label() }}</a>
                @endforeach
            </div>
            <span class="text-xs text-slate-500 sm:ms-auto">Menampilkan {{ $users->count() }} dari {{ $users->total() }}
                pengguna</span>
        </form>

        {{-- Tabel pengguna --}}
        <div class="overflow-hidden rounded-xl bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Pengguna</th>
                            <th class="px-4 py-3">Role</th>
                            <th class="px-4 py-3">Penugasan Dealer</th>
                            <th class="px-4 py-3">Akses Menu</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($users as $u)
                            @php $isMe = $u->is(auth()->user()); @endphp
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-slate-800 text-xs font-bold text-white">
                                            {{ $u->initials() }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-semibold">
                                                {{ $u->name }}
                                                @if ($isMe)<span
                                                    class="ms-1 rounded bg-green-50 px-1.5 py-0.5 text-[10px] font-semibold text-green-700">Akun
                                                Anda</span>@endif
                                            </p>
                                            <p class="truncate text-xs text-slate-500">{{ '@' . $u->username }}@if ($u->email) ·
                                            {{ $u->email }}@endif @if ($u->phone) · {{ $u->phone }}@endif
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $roleStyles[$u->role->value] }}">{{ $u->role->label() }}</span>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    @if ($u->role === Role::Dealer)
                                        <p class="font-semibold">{{ $u->dealer?->name ?? '— belum dipilih —' }}</p>
                                        <p class="text-slate-500">Wilayah: {{ $u->dealer?->kabupaten?->display_name ?? '-' }}</p>
                                    @elseif ($u->role === Role::SuperAdmin)
                                        <span class="text-slate-600">Otoritas Tertinggi (Semua Data)</span>
                                    @else
                                        <span class="text-slate-600">HQ / Akses Semua Dealer</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">{{ $menuSummary[$u->role->value] }}</td>
                                <td class="px-4 py-3">
                                    @if ($u->is_active)
                                        <span class="rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700">●
                                            Aktif</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-500">●
                                            Nonaktif</span>
                                    @endif
                                    <p class="mt-1 text-[11px] text-slate-400">Login:
                                        {{ $u->last_login_at?->format('d-m-Y H:i') ?? 'belum pernah' }}
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" title="Edit"
                                            @click="edit(@js(['id' => $u->id, 'name' => $u->name, 'username' => $u->username, 'email' => $u->email, 'phone' => $u->phone, 'role' => $u->role->value, 'dealer_id' => (string) $u->dealer_id, 'is_active' => $u->is_active]))"
                                            class="rounded-lg px-2 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">Edit</button>

                                        @unless ($isMe)
                                            <form method="POST" action="{{ route('master-role.status', $u) }}">
                                                @csrf @method('PATCH')
                                                <button
                                                    class="rounded-lg px-2 py-1.5 text-xs font-semibold {{ $u->is_active ? 'text-amber-700 hover:bg-amber-50' : 'text-green-700 hover:bg-green-50' }}">
                                                    {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('master-role.destroy', $u) }}"
                                                onsubmit="return confirm(@js('Hapus pengguna ' . $u->name . '? Riwayat aktivitasnya tetap tersimpan.'))">
                                                @csrf @method('DELETE')
                                                <button
                                                    class="rounded-lg px-2 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50">Hapus</button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-slate-500">Tidak ada pengguna yang cocok.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($users->hasPages())
                <div class="border-t border-slate-100 px-4 py-3">{{ $users->links() }}</div>
            @endif
        </div>

        {{-- Pop-up tambah / edit --}}
        <div x-show="open" x-cloak
            class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 sm:items-center"
            @keydown.escape.window="open = false">
            <div class="w-full max-w-2xl rounded-2xl bg-white shadow-xl" @click.outside="open = false">
                <div class="flex items-start justify-between border-b border-slate-100 px-6 py-4">
                    <div>
                        <h3 class="text-lg font-bold" x-text="mode === 'create' ? 'Tambah Pengguna Baru' : 'Edit Pengguna'">
                        </h3>
                        <p class="text-xs text-slate-500">Lengkapi data akun, role pengguna, dan dealer terafiliasi.</p>
                    </div>
                    <button type="button" @click="open = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100"
                        aria-label="Tutup">✕</button>
                </div>

                <form method="POST" :action="action()" class="space-y-4 px-6 py-5">
                    @csrf
                    <template x-if="mode === 'edit'"><input type="hidden" name="_method" value="PUT"></template>
                    <input type="hidden" name="_mode" :value="mode">
                    <input type="hidden" name="_id" :value="id">

                    @if ($errors->any() && !$errors->has('user'))
                        <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                            <ul class="list-disc ps-5">@foreach ($errors->all() as $e)
                            <li>{{ $e }}</li>@endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-sm">
                            <span class="font-medium">Nama Lengkap <span class="text-red-600">*</span></span>
                            <input name="name" x-model="f.name" required maxlength="100" placeholder="Contoh: Budi Hartono"
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label class="block text-sm">
                            <span class="font-medium">Username / ID <span class="text-red-600">*</span></span>
                            <input name="username" x-model="f.username" required maxlength="50"
                                placeholder="Contoh: dealer.cikande"
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label class="block text-sm">
                            <span class="font-medium">Email <span class="text-slate-400">(opsional)</span></span>
                            <input type="email" name="email" x-model="f.email" maxlength="150"
                                placeholder="user@dealer.co.id"
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label class="block text-sm">
                            <span class="font-medium">No. Telepon <span class="text-slate-400">(opsional)</span></span>
                            <input name="phone" x-model="f.phone" maxlength="20" placeholder="Contoh: 081234567890"
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                    </div>

                    <div>
                        <p class="text-sm font-medium">Role Pengguna <span class="text-red-600">*</span></p>
                        <div class="mt-2 grid gap-2 sm:grid-cols-3">
                            @foreach (Role::cases() as $r)
                                <label class="cursor-pointer rounded-xl border p-3 text-sm"
                                    :class="f.role === '{{ $r->value }}' ? 'border-violet-500 bg-violet-50 ring-1 ring-violet-500' : 'border-slate-200 hover:bg-slate-50'">
                                    <input type="radio" name="role" value="{{ $r->value }}" x-model="f.role" class="sr-only">
                                    <span class="font-semibold">{{ $r->label() }}</span>
                                    <span class="block text-xs text-slate-500">{{ $r->description() }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <label class="block text-sm" x-show="f.role === 'dealer'">
                        <span class="font-medium">Nama Dealer <span class="text-red-600">*</span></span>
                        <select name="dealer_id" x-model="f.dealer_id" :required="f.role === 'dealer'"
                            :disabled="f.role !== 'dealer'"
                            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="">— Pilih dealer —</option>
                            @foreach ($dealers as $kab => $list)
                                <optgroup label="{{ $kab }}">
                                    @foreach ($list as $d)
                                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <span class="mt-1 block text-xs text-slate-500">Wilayah otomatis mengikuti Master Data
                            Dealer.</span>
                    </label>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-sm">
                            <span class="font-medium">Status Akun</span>
                            <select name="is_active" x-model="f.is_active"
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </label>
                        <label class="block text-sm">
                            <span class="font-medium">Password <span x-show="mode === 'create'"
                                    class="text-red-600">*</span></span>
                            <input type="password" name="password" :required="mode === 'create'" minlength="8"
                                maxlength="100" autocomplete="new-password"
                                :placeholder="mode === 'create' ? 'Minimal 8 karakter' : 'Kosongkan jika tidak diubah'"
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="button" @click="open = false"
                            class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Batal</button>
                        <button
                            class="rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-700"
                            x-text="mode === 'create' ? 'Tambah User' : 'Simpan Perubahan'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function userForm(init) {
            const blank = {name: '', username: '', email: '', phone: '', role: 'dealer', dealer_id: '', is_active: '1'};
            return {
                open: init.open,
                mode: init.mode,
                id: init.id,
                f: {
                    name: init.name, username: init.username, email: init.email, phone: init.phone,
                    role: init.role, dealer_id: init.dealer_id, is_active: init.is_active ? '1' : '0',
                },
                action() {
                    return this.mode === 'create' ? init.storeUrl : init.updateUrl.replace('__ID__', this.id);
                },
                create() {
                    this.mode = 'create';
                    this.id = null;
                    this.f = {...blank};
                    this.open = true;
                },
                edit(u) {
                    this.mode = 'edit';
                    this.id = u.id;
                    this.f = {
                        name: u.name ?? '', username: u.username ?? '', email: u.email ?? '', phone: u.phone ?? '',
                        role: u.role, dealer_id: u.dealer_id ?? '', is_active: u.is_active ? '1' : '0',
                    };
                    this.open = true;
                },
            };
        }
    </script>
@endpush