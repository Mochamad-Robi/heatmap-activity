@forelse ($events as $e)
    <li class="flex items-start gap-3 rounded-lg border border-slate-100 p-3">
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-sm font-black text-white {{ $e->brand === 'yamaha' ? 'bg-blue-700' : 'bg-red-600' }}">{{ $e->brand === 'yamaha' ? 'Y' : 'H' }}</span>
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold">{{ $e->event_name }}</p>
            <p class="truncate text-xs text-slate-500">
                {{ $e->kecamatan?->name ?? $e->kecamatan_name ?? '–' }}, {{ $e->kecamatan?->kabupaten?->display_name ?? $e->kabupaten_name }} · {{ $e->event_type->label() }} · {{ $e->period_label }}
            </p>
            @if ($e->dealer_name)<p class="truncate text-xs text-slate-400">🏪 {{ $e->dealer_name }}</p>@endif
        </div>
        <div class="shrink-0 text-right">
            <p class="text-sm font-bold">{{ number_format($e->prospek ?? 0, 0, ',', '.') }} <span class="text-xs font-normal text-slate-500">Prospek</span></p>
            <p class="text-xs font-semibold text-red-600">{{ number_format($e->deal ?? 0, 0, ',', '.') }} Deal</p>
        </div>
    </li>
@empty
    <li class="py-8 text-center text-sm text-slate-500">Belum ada titik dengan data prospek.</li>
@endforelse