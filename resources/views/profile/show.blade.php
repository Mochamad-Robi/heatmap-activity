@extends('layouts.app')

@section('title', 'Profile & Edit Akun')

@php
    $editable = $user->isSuperAdmin();
    $dealerLabel = match ($user->role->value) {
        'super_admin' => 'HQ Honda Banten (Semua Dealer)',
        'admin' => 'HQ / Akses Semua Dealer',
        default => $user->dealer?->name ?? '—',
    };
    $input = 'mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm';
    $readonly = 'mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700';
@endphp

@section('content')
    <div class="grid gap-4 lg:grid-cols-3">

        {{-- Data akun --}}
        <div class="rounded-xl bg-white p-5 shadow-sm lg:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div
                        class="grid h-12 w-12 place-items-center rounded-xl {{ $editable ? 'bg-red-600' : 'bg-orange-500' }} text-base font-bold text-white">
                        {{ $user->initials() }}
                    </div>
                    <div>
                        <p class="flex flex-wrap items-center gap-2 text-sm">
                            <span
                                class="rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">{{ $user->role->label() }}</span>
                            <span class="text-xs font-semibold text-green-700">● Aktif</span>
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            @if ($user->dealer?->kabupaten)
                                Wilayah: {{ $user->dealer->kabupaten->display_name }} ·
                            @endif
                            Bergabung {{ $user->created_at?->translatedFormat('d F Y') }}
                        </p>
                    </div>
                </div>

                @if ($editable)
                    <a href="{{ route('master-role.index') }}"
                        class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">Kelola
                        User</a>
                @else
                    <span class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-500">🔒 Hanya
                        Baca</span>
                @endif
            </div>

            @if ($editable)
                <form method="POST" action="{{ route('profile.update') }}" class="mt-5 space-y-4">
                    @csrf @method('PUT')

                    @if ($errors->default->any())
                        <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                            <ul class="list-disc ps-5">@foreach ($errors->default->all() as $e)
                            <li>{{ $e }}</li>@endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-sm"><span class="font-medium">Nama Lengkap</span>
                            <input name="name" value="{{ old('name', $user->name) }}" required maxlength="100"
                                class="{{ $input }}"></label>
                        <label class="block text-sm"><span class="font-medium">Username</span>
                            <input name="username" value="{{ old('username', $user->username) }}" required maxlength="50"
                                class="{{ $input }}"></label>
                        <label class="block text-sm"><span class="font-medium">Nama Dealer</span>
                            <input value="{{ $dealerLabel }}" disabled class="{{ $readonly }}"></label>
                        <label class="block text-sm"><span class="font-medium">Email</span>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="150"
                                class="{{ $input }}"></label>
                        <label class="block text-sm"><span class="font-medium">No. Telepon</span>
                            <input name="phone" value="{{ old('phone', $user->phone) }}" maxlength="20"
                                class="{{ $input }}"></label>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        <p class="text-xs text-slate-500">Anda login sebagai Super Admin dan dapat mengubah data akun.</p>
                        <button class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Simpan
                            Perubahan</button>
                    </div>
                </form>
            @else
                <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm font-medium">Nama Lengkap</dt>
                        <dd class="{{ $readonly }}">{{ $user->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium">Username</dt>
                        <dd class="{{ $readonly }}">{{ '@' . $user->username }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium">Nama Dealer</dt>
                        <dd class="{{ $readonly }}">{{ $dealerLabel }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium">Email</dt>
                        <dd class="{{ $readonly }}">{{ $user->email ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium">No. Telepon</dt>
                        <dd class="{{ $readonly }}">{{ $user->phone ?? '—' }}</dd>
                    </div>
                </dl>
                <p class="mt-5 border-t border-slate-100 pt-4 text-xs text-slate-500">
                    🔒 Perubahan Nama Lengkap, Username, Nama Dealer, Email, dan Password hanya dapat dilakukan oleh
                    <strong>Super Admin</strong>.
                </p>
            @endif
        </div>

        {{-- Ubah password (khusus Super Admin) --}}
        @if ($editable)
            <div class="rounded-xl bg-white p-5 shadow-sm">
                <h2 class="font-bold">Ubah Password</h2>
                <p class="text-xs text-slate-500">Khusus akun Super Admin.</p>

                <form method="POST" action="{{ route('profile.password') }}" class="mt-4 space-y-3" x-data="{ show: false }">
                    @csrf @method('PUT')

                    @if ($errors->password->any())
                        <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                            <ul class="list-disc ps-5">@foreach ($errors->password->all() as $e)
                            <li>{{ $e }}</li>@endforeach
                            </ul>
                        </div>
                    @endif

                    <label class="block text-sm"><span class="font-medium">Password Saat Ini <span
                                class="text-red-600">*</span></span>
                        <input :type="show ? 'text' : 'password'" name="current_password" required
                            autocomplete="current-password" class="{{ $input }}"></label>
                    <label class="block text-sm"><span class="font-medium">Password Baru <span
                                class="text-red-600">*</span></span>
                        <input :type="show ? 'text' : 'password'" name="password" required minlength="8"
                            autocomplete="new-password" placeholder="Minimal 8 karakter" class="{{ $input }}"></label>
                    <label class="block text-sm"><span class="font-medium">Konfirmasi Password Baru <span
                                class="text-red-600">*</span></span>
                        <input :type="show ? 'text' : 'password'" name="password_confirmation" required minlength="8"
                            autocomplete="new-password" placeholder="Ulangi password baru" class="{{ $input }}"></label>
                    <label class="flex items-center gap-2 text-xs text-slate-600">
                        <input type="checkbox" x-model="show" class="rounded border-slate-300"> Tampilkan password
                    </label>

                    <div class="flex justify-end">
                        <button class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Ubah
                            Password</button>
                    </div>
                </form>
            </div>
        @endif
    </div>
@endsection