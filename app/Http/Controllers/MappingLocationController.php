<?php

namespace App\Http\Controllers;

use App\Enums\EventType;
use App\Http\Requests\BtlEventRequest;
use App\Models\BtlEvent;
use App\Models\Dealer;
use App\Models\HeatmapPeriod;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Services\Events\BtlEventImportService;
use App\Services\Events\BtlEventLocator;
use App\Services\Events\BtlEventParser;
use App\Support\ActivityLogger;
use App\Support\Xlsx\SimpleXlsxWriter;
use App\Support\Xlsx\XlsxException;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\Eloquent\Builder;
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
        $f = $this->filters($request);
        ['brand' => $brand, 'year' => $year, 'month' => $month] = $f;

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

        $items = $this->filteredQuery($f)
            ->with(['kecamatan.kabupaten', 'category', 'dealer:id,name,code'])
            ->paginate(50)->withQueryString();

        $kabupatens = Kabupaten::query()->orderBy('code')->get();

        return view('mapping-location.index', $f + [
            'periodLabel' => Carbon::create($year, $month, 1)->locale('id')->translatedFormat('F Y'),
            'importCounts' => BtlEvent::query()->where('brand', $brand)->where('source', 'import')
                ->selectRaw('year, month, COUNT(*) as total')->groupBy('year', 'month')->get()
                ->mapWithKeys(fn ($p) => [sprintf('%04d-%02d', $p->year, $p->month) => (int) $p->total]),
            'kabupatens' => $kabupatens,
            'types' => EventType::forBrand($brand),
            'summary' => $summary,
            'items' => $items,
            'hasHeatmap' => HeatmapPeriod::query()->where('year', $year)->where('month', $month)->exists(),
            // Pilihan form input manual
            'dealerNames' => Dealer::query()->orderBy('name')->pluck('name'),
            'kecamatanOptions' => Kecamatan::query()->with('kabupaten')->get()
                ->sortBy(fn ($k) => [$k->kabupaten->code, $k->name])
                ->groupBy(fn ($k) => $k->kabupaten->display_name)
                ->map(fn ($list) => $list->pluck('name', 'id')),
        ]);
    }

    public function store(BtlEventRequest $request): RedirectResponse
    {
        $data = $request->validated();
        [$year, $month] = array_map('intval', explode('-', $data['periode']));

        $event = new BtlEvent([
            'brand' => $data['brand'],
            'year' => $year,
            'month' => $month,
            'provinsi' => 'Banten',
            'source' => 'manual',
            'created_by' => $request->user()->id,
        ]);
        $this->fillAndSave($event, $data);

        ActivityLogger::log('create', "Input manual titik BTL \"{$event->event_name}\" ({$event->brand} {$event->period_label}).", $event);

        return redirect()->route('mapping-location.index', ['brand' => $event->brand, 'periode' => $data['periode']])
            ->with('status', "Titik \"{$event->event_name}\" ditambahkan." . $this->locationNote($event));
    }

    public function update(BtlEventRequest $request, BtlEvent $event): RedirectResponse
    {
        $this->fillAndSave($event, $request->validated());

        ActivityLogger::log('update', "Mengubah titik BTL \"{$event->event_name}\" ({$event->brand} {$event->period_label}).", $event);

        return back()->with('status', "Titik \"{$event->event_name}\" diperbarui." . $this->locationNote($event));
    }

    /** Ekspor titik sesuai filter yang sedang aktif (format sama dengan template, bisa diimpor ulang). */
    public function export(Request $request): BinaryFileResponse
    {
        $f = $this->filters($request);
        $events = $this->filteredQuery($f)->with(['kecamatan.kabupaten', 'category'])->get();

        $rows = $events->map(fn (BtlEvent $e) => [
            $e->year, $e->month, $e->event_name, $e->sub_category, $e->dealer_code, $e->dealer_name,
            $e->integrated_btl, $e->duration, $e->loc_status, $e->provinsi, $e->kabupaten_name, $e->kecamatan_name, $e->kelurahan,
            $e->latitude, $e->longitude, $e->visitors, $e->spk, $e->riding_test,
            $e->unit_entry, $e->pit, $e->mekanik, $e->event_cost, $e->category_market, $e->avg_vol_market,
            $e->market_share, $e->density, $e->prospek, $e->deal, $e->event_type->label(),
            $e->kecamatan?->name, $e->kecamatan?->kabupaten->display_name, $e->category?->name,
            match ($e->location_source) { 'poligon' => 'Poligon', 'nama' => 'Nama kecamatan', default => 'Belum terhubung' },
            $e->source === 'manual' ? 'Manual' : 'Impor',
        ]);

        $headers = array_merge(BtlEventParser::TEMPLATE_HEADERS, ['Kecamatan (Peta)', 'Kab/Kota (Peta)', 'Kategori Area', 'Sumber Lokasi', 'Sumber Data']);
        $path = SimpleXlsxWriter::write('Titik BTL', $headers, $rows,
            array_map(fn ($h) => max(12, min(28, mb_strlen($h) + 4)), $headers));

        $name = sprintf('Titik_BTL_%s_%s.xlsx', ucfirst($f['brand']), $f['periode']);
        ActivityLogger::log('export', "Ekspor {$events->count()} titik BTL {$f['brand']} {$f['periode']} (Excel).");

        return response()->download($path, $name, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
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

    /** Merek, periode & filter dari query string (dipakai daftar dan ekspor). */
    private function filters(Request $request): array
    {
        $brand = $request->query('brand') === 'yamaha' ? 'yamaha' : 'honda';

        // Periode yang punya data untuk merek ini: "2026-10" => jumlah titik
        $periods = BtlEvent::query()->where('brand', $brand)
            ->selectRaw('year, month, COUNT(*) as total')
            ->groupBy('year', 'month')->orderByDesc('year')->orderByDesc('month')->get()
            ->mapWithKeys(fn ($p) => [sprintf('%04d-%02d', $p->year, $p->month) => (int) $p->total]);

        $periode = (string) $request->query('periode', '');
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
            $periode = $periods->keys()->first() ?? now()->format('Y-m');
        }
        [$year, $month] = array_map('intval', explode('-', $periode));

        $type = EventType::tryFrom((string) $request->query('type'));

        return [
            'brand' => $brand,
            'periods' => $periods,
            'periode' => $periode,
            'year' => $year,
            'month' => $month,
            'kabId' => $request->integer('kab') ?: null,
            'type' => $type && in_array($type, EventType::forBrand($brand), true) ? $type : null,
            'q' => mb_substr(trim((string) $request->query('q', '')), 0, 100),
        ];
    }

    private function filteredQuery(array $f): Builder
    {
        return BtlEvent::query()->where('brand', $f['brand'])->forMonth($f['year'], $f['month'])
            ->when($f['kabId'], fn ($qq) => $qq->whereHas('kecamatan', fn ($k) => $k->where('kabupaten_id', $f['kabId'])))
            ->when($f['type'], fn ($qq) => $qq->where('event_type', $f['type']->value))
            ->when($f['q'] !== '', fn ($qq) => $qq->where(fn ($w) => $w
                ->where('event_name', 'like', '%' . $f['q'] . '%')
                ->orWhere('dealer_name', 'like', '%' . $f['q'] . '%')
                ->orWhere('kecamatan_name', 'like', '%' . $f['q'] . '%')))
            ->orderBy('source_row')->orderBy('id');
    }

    /** Isi field dari form, cocokkan dealer & kecamatan ke master, lalu hitung lokasi dari Data Heatmap. */
    private function fillAndSave(BtlEvent $event, array $data): void
    {
        $fields = ['event_type', 'event_name', 'sub_category', 'dealer_code', 'dealer_name', 'integrated_btl', 'duration',
            'loc_status', 'kelurahan', 'latitude', 'longitude', 'event_cost', 'category_market', 'avg_vol_market',
            'market_share', 'density', ...BtlEventRequest::INT_FIELDS];
        foreach ($fields as $f) {
            $v = $data[$f] ?? null;
            $event->{$f} = $v === '' ? null : $v;
        }
        $event->dealer_code = $event->dealer_code ? strtoupper($event->dealer_code) : null;
        $event->coordinates_swapped = false;
        $event->prospek ??= $event->visitors;
        $event->deal ??= $event->spk;

        // Dealer: cocokkan kode dulu, lalu nama.
        $norm = fn (?string $s) => trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower((string) $s)) ?? '');
        $event->dealer_id = null;
        if ($event->dealer_code || $event->dealer_name) {
            $dealers = Dealer::query()->get(['id', 'code', 'name']);
            $event->dealer_id = ($event->dealer_code ? $dealers->first(fn ($d) => $d->code && strtoupper($d->code) === $event->dealer_code)?->id : null)
                ?? ($event->dealer_name ? $dealers->first(fn ($d) => $norm($d->name) === $norm($event->dealer_name))?->id : null);
        }

        // Kecamatan dipilih dari master → nama ikut disimpan (dipakai bila titik di luar poligon).
        if (! empty($data['kecamatan_id'])) {
            $kec = Kecamatan::query()->with('kabupaten')->find($data['kecamatan_id']);
            $event->kecamatan_name = $kec->name;
            $event->kabupaten_name = $kec->kabupaten->display_name;
        }

        $event->fill((new BtlEventLocator($event->year, $event->month))
            ->locate((float) $event->latitude, (float) $event->longitude, $event->kecamatan_name, $event->kabupaten_name));
        $event->save();
    }

    private function locationNote(BtlEvent $event): string
    {
        return match ($event->location_source) {
            'poligon' => ' Lokasi terhubung lewat poligon Data Heatmap.',
            'nama' => ' Titik di luar poligon Data Heatmap; kecamatan dicocokkan dari nama.',
            default => ' ⚠ Titik belum terhubung ke kecamatan: periksa koordinat atau pilih Kecamatan.',
        };
    }
}