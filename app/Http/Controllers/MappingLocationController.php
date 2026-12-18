<?php

namespace App\Http\Controllers;

use App\Enums\EventType;
use App\Models\BtlEvent;
use App\Models\HeatmapPeriod;
use App\Models\Kabupaten;
use App\Services\Events\BtlEventImportService;
use App\Services\Events\BtlEventLocator;
use App\Services\Events\BtlEventParser;
use App\Support\ActivityLogger;
use App\Support\Xlsx\SimpleXlsxWriter;
use App\Support\Xlsx\XlsxException;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Menu 3. Mapping Location Event: titik BTL Honda & Yamaha per bulan. */
class MappingLocationController extends Controller
{
    public function index(Request $request): View
    {
        $brand = $request->query('brand') === 'yamaha' ? 'yamaha' : 'honda';

        // Periode yang punya data untuk merek ini: "2026-10" => jumlah titik
        $periods = BtlEvent::query()->where('brand', $brand)
            ->selectRaw('year, month, COUNT(*) as total')
            ->groupBy('year', 'month')->orderByDesc('year')->orderByDesc('month')->get()
            ->mapWithKeys(fn ($p) => [sprintf('%04d-%02d', $p->year, $p->month) => (int) $p->total]);

        $periode = (string) $request->query('periode', '');
        if (! preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $periode)) {
            $periode = $periods->keys()->first() ?? now()->format('Y-m');
        }
        [$year, $month] = array_map('intval', explode('-', $periode));

        $kabId = $request->integer('kab') ?: null;
        $type = EventType::tryFrom((string) $request->query('type'));
        $type = $type && in_array($type, EventType::forBrand($brand), true) ? $type : null;
        $q = trim((string) $request->query('q', ''));

        $base = BtlEvent::query()->where('brand', $brand)->forMonth($year, $month);

        $summary = [
            'total' => (clone $base)->count(),
            'byType' => (clone $base)->selectRaw('event_type, COUNT(*) as total')->groupBy('event_type')->pluck('total', 'event_type'),
            'unlocated' => (clone $base)->whereNull('kecamatan_id')->count(),
            'byName' => (clone $base)->where('location_source', 'nama')->count(),
            'visitors' => (int) (clone $base)->sum('visitors'),
            'spk' => (int) (clone $base)->sum('spk'),
            'cost' => (int) (clone $base)->sum('event_cost'),
        ];

        $items = (clone $base)
            ->with(['kecamatan.kabupaten', 'category', 'dealer:id,name,code'])
            ->when($kabId, fn ($qq) => $qq->whereHas('kecamatan', fn ($k) => $k->where('kabupaten_id', $kabId)))
            ->when($type, fn ($qq) => $qq->where('event_type', $type->value))
            ->when($q !== '', fn ($qq) => $qq->where(fn ($w) => $w
                ->where('event_name', 'like', "%{$q}%")
                ->orWhere('dealer_name', 'like', "%{$q}%")
                ->orWhere('kecamatan_name', 'like', "%{$q}%")))
            ->orderBy('source_row')->orderBy('id')
            ->paginate(50)->withQueryString();

        return view('mapping-location.index', [
            'brand' => $brand,
            'periode' => $periode,
            'periodLabel' => Carbon::create($year, $month, 1)->locale('id')->translatedFormat('F Y'),
            'year' => $year,
            'month' => $month,
            'periods' => $periods,
            'importCounts' => BtlEvent::query()->where('brand', $brand)->where('source', 'import')
                ->selectRaw('year, month, COUNT(*) as total')->groupBy('year', 'month')->get()
                ->mapWithKeys(fn ($p) => [sprintf('%04d-%02d', $p->year, $p->month) => (int) $p->total]),
            'kabupatens' => Kabupaten::query()->orderBy('code')->get(),
            'kabId' => $kabId,
            'type' => $type,
            'types' => EventType::forBrand($brand),
            'q' => $q,
            'summary' => $summary,
            'items' => $items,
            'hasHeatmap' => HeatmapPeriod::query()->where('year', $year)->where('month', $month)->exists(),
        ]);
    }

    public function template(Request $request): BinaryFileResponse
    {
        $brand = $request->query('brand') === 'yamaha' ? 'yamaha' : 'honda';
        $sample = $brand === 'yamaha'
            ? [now()->year, now()->month, 'Contoh BTL Yamaha', '', '', 'Dealer Yamaha Contoh', '', '1 Hari', '', 'Banten', 'Kabupaten Serang', 'Kibin', '', -6.17756, 106.299506, 100, 5, 0, 0, 0, 0, 2500000, '', '', '', '', 20, 5, 'BTL Yamaha']
            : [now()->year, now()->month, 'Contoh Pameran', 'Exhibition', '', 'Nama Dealer', '', '3 Hari', '', 'Banten', 'Kabupaten Serang', 'Kibin', '', -6.17756, 106.299506, 160, 20, 10, 0, 0, 0, 4800000, '', '', '', '', 40, 20, 'Exhibition'];

        $path = SimpleXlsxWriter::write('Titik BTL', BtlEventParser::TEMPLATE_HEADERS, [$sample],
            array_map(fn ($h) => max(12, min(28, mb_strlen($h) + 4)), BtlEventParser::TEMPLATE_HEADERS));

        return response()->download($path, 'Template_Titik_BTL_' . ucfirst($brand) . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    public function import(Request $request, BtlEventParser $parser, BtlEventImportService $service): RedirectResponse
    {
        $data = $request->validate([
            'brand' => ['required', Rule::in(array_keys(BtlEvent::BRANDS))],
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2000,' . (now()->year + 1)],
            'file' => ['bail', 'required', 'file', 'max:5120', function ($attr, $value, $fail) {
                if (! $value instanceof UploadedFile || strtolower($value->getClientOriginalExtension()) !== 'xlsx') {
                    $fail('File harus berekstensi .xlsx (Excel Workbook).');
                }
            }],
            'confirm_replace' => ['nullable', 'boolean'],
        ], [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
            'year.between' => 'Tahun harus antara 2000 dan ' . (now()->year + 1) . '.',
        ]);

        $brand = $data['brand'];
        $year = (int) $data['year'];
        $month = (int) $data['month'];
        $periode = sprintf('%04d-%02d', $year, $month);
        $back = fn () => redirect()->route('mapping-location.index', ['brand' => $brand, 'periode' => $periode]);
        $file = $request->file('file');

        try {
            $parsed = $parser->parseFile($file->getRealPath(), $brand, $year, $month);
            $r = $service->import($parsed, $brand, $year, $month, $file->getClientOriginalName(), $request->user(), $request->boolean('confirm_replace'));
        } catch (XlsxException $e) {
            return $back()->withInput($request->except('file'))->withErrors(['import' => $e->errors()], 'import');
        }

        $label = Carbon::create($year, $month, 1)->locale('id')->translatedFormat('F Y');
        $message = sprintf('Impor titik %s %s berhasil: %d titik.', BtlEvent::BRANDS[$brand], $label, $r['inserted']);
        if ($r['replaced']) {
            $message .= " {$r['replaced']} titik impor lama diganti.";
        }

        $warnings = [];
        if ($r['swapped']) {
            $warnings[] = "{$r['swapped']} titik memiliki Latitude/Longitude tertukar di Excel dan sudah dikoreksi otomatis.";
        }
        if (! $r['has_heatmap']) {
            $warnings[] = "Data Heatmap {$label} belum diimpor, jadi kategori area titik belum bisa ditentukan. "
                . 'Setelah Data Heatmap bulan ini diimpor, lokasi titik dihitung ulang otomatis.';
        }
        if ($r['tidak']) {
            $warnings[] = "{$r['tidak']} titik belum terhubung ke kecamatan (di luar poligon dan nama kecamatan tidak cocok dengan master).";
        }

        ActivityLogger::log('import', "Impor titik BTL {$brand} {$label} dari \"{$file->getClientOriginalName()}\": {$r['inserted']} titik.", properties: $r);

        return $back()->with('status', $message)->with('event_warnings', $warnings);
    }

    public function relocate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'brand' => ['required', Rule::in(array_keys(BtlEvent::BRANDS))],
            'periode' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);
        [$year, $month] = array_map('intval', explode('-', $data['periode']));

        $s = (new BtlEventLocator($year, $month))->relocateAll($data['brand']);

        ActivityLogger::log('update', "Hitung ulang lokasi titik {$data['brand']} {$data['periode']}.", properties: $s);

        return redirect()->route('mapping-location.index', ['brand' => $data['brand'], 'periode' => $data['periode']])
            ->with('status', sprintf('Lokasi %d titik dihitung ulang: %d lewat poligon, %d lewat nama kecamatan, %d belum terhubung.',
                $s['total'], $s['poligon'], $s['nama'], $s['tidak']));
    }

    public function destroy(Request $request, BtlEvent $event): RedirectResponse
    {
        $event->delete();
        ActivityLogger::log('delete', "Menghapus titik BTL \"{$event->event_name}\" ({$event->brand} {$event->period_label}).");

        return back()->with('status', "Titik \"{$event->event_name}\" dihapus.");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:1000'],
            'ids.*' => ['integer'],
        ], ['ids.required' => 'Pilih minimal satu titik.']);

        $count = BtlEvent::query()->whereIn('id', $data['ids'])->delete();
        ActivityLogger::log('delete', "Menghapus {$count} titik BTL sekaligus.");

        return back()->with('status', "{$count} titik dihapus.");
    }
}