@extends('layouts.app')

@section('title', 'Log Activity')

@section('content')
    <div class="rounded-xl bg-white p-4 shadow-sm sm:p-5">
        <form method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari pengguna atau keterangan"
                class="rounded-lg border border-slate-300 px-3 py-2 text-sm lg:col-span-2">
            <select name="action" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua aktivitas</option>
                @foreach ($actions as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['action'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <div class="flex items-center gap-2">
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}"
                    class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm" aria-label="Dari tanggal">
                <span class="text-slate-400">–</span>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}"
                    class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm" aria-label="Sampai tanggal">
            </div>
            <div class="flex gap-2">
                <button
                    class="flex-1 rounded-lg bg-red-600 px-3 py-2 text-sm font-semibold text-white hover:bg-red-700">Filter</button>
                <a href="{{ route('log-activity.index') }}"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">Reset</a>
            </div>
        </form>
        @if ($errors->any())
            <p class="mt-2 text-sm text-red-600">{{ $errors->first() }}</p>
        @endif
    </div>

    <div class="overflow-hidden rounded-xl bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Pengguna</th>
                        <th class="px-4 py-3">Aktivitas</th>
                        <th class="px-4 py-3">Keterangan</th>
                        <th class="px-4 py-3">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        @php
                            $color = match ($log->action) {
                                'login' => 'bg-green-50 text-green-700',
                                'login_gagal', 'delete' => 'bg-red-50 text-red-700',
                                'import', 'export' => 'bg-blue-50 text-blue-700',
                                default => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-500">
                                {{ $log->created_at?->format('d-m-Y H:i:s') }}
                            </td>
                            <td class="px-4 py-3">{{ $log->user_label ?? '-' }}</td>
                            <td class="px-4 py-3"><span
                                    class="rounded px-2 py-0.5 text-xs font-semibold {{ $color }}">{{ $log->actionLabel() }}</span>
                            </td>
                            <td class="px-4 py-3">{{ $log->description }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-500">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-500">Belum ada aktivitas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection