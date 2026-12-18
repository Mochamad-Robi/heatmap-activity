<?php

namespace App\Http\Controllers;

use App\Enums\EventType;
use App\Models\Dealer;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Services\Dashboard\DashboardDetailService;
use App\Services\Dashboard\DashboardFilters;
use App\Services\Dashboard\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Menu Dashboard (BRD 8.2). Semua role boleh melihat; user Dealer default ke kabupaten dealernya. */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $f = DashboardFilters::fromRequest($request, $request->user());
        $service = new DashboardService($f);
        $detail = new DashboardDetailService($f);
        $period = $f->heatmapPeriod();

        return view('dashboard.index', [
            'f' => $f,
            'period' => $period,
            'summary' => $service->categorySummary($period),
            'recap' => $service->brandRecap(),
            // Bagian bawah (Tahap 7c)
            'wilayah' => $detail->wilayahTable($period),
            'kabCards' => $detail->kabupatenCards($period),
            'prospekHigh' => $detail->eventsByProspek('desc'),
            'prospekLow' => $detail->eventsByProspek('asc'),
            'chartData' => [
                'month' => $f->month,
                'brand' => $detail->monthlyBrand(),
                'category' => $detail->monthlyCategory(),
            ],
            // Pilihan filter
            'years' => DashboardFilters::availableYears(),
            'kabupatens' => Kabupaten::query()->orderBy('code')->get(),
            'kecamatans' => Kecamatan::query()->with('kabupaten:id,code,type,name')
                ->when($f->kabId, fn ($q) => $q->where('kabupaten_id', $f->kabId))
                ->get(['id', 'kabupaten_id', 'name'])
                ->sortBy(fn ($k) => [$k->kabupaten->code, $k->name])
                ->groupBy(fn ($k) => $k->kabupaten->display_name),
            'dealers' => Dealer::query()->when($f->kabId, fn ($q) => $q->where('kabupaten_id', $f->kabId))->orderBy('name')->get(['id', 'name']),
            'types' => EventType::cases(),
        ]);
    }
}