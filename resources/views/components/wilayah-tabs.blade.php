{{-- Tab menu Data Wilayah. Pemakaian: <x-wilayah-tabs active="kabupaten"> tombol aksi </x-wilayah-tabs> --}}
@props(['active'])
@php
    $tabs = [
        'kabupaten' => ['Data Kabupaten', 'data-wilayah.kabupaten.index', \App\Models\Kabupaten::count()],
        'kecamatan' => ['Data Kecamatan', 'data-wilayah.kecamatan.index', \App\Models\Kecamatan::count()],
        'dealer' => ['Data Dealer', 'data-wilayah.dealer.index', \App\Models\Dealer::count()],
        'poligon' => ['Data Poligon', 'data-wilayah.poligon.index', \App\Models\AreaCategory::count()],
        'heatmap' => ['Data Heatmap', 'data-wilayah.heatmap.index', \App\Models\HeatmapPeriod::count()],
    ];
@endphp
<div class="flex flex-col gap-3 rounded-xl bg-white p-3 shadow-sm lg:flex-row lg:items-center lg:justify-between">
    <nav class="flex flex-wrap gap-1 rounded-lg bg-slate-100 p-1">
        @foreach ($tabs as $key => [$label, $route, $count])
            <a href="{{ route($route) }}"
                class="flex items-center gap-2 rounded-md px-3 py-1.5 text-sm {{ $key === $active ? 'bg-white font-semibold text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                {{ $label }}
                @if ($count !== null)
                    <span class="rounded-full bg-slate-200 px-1.5 text-xs">{{ $count }}</span>
                @endif
            </a>
        @endforeach
    </nav>
    <div class="flex flex-wrap gap-2">{{ $slot }}</div>
</div>