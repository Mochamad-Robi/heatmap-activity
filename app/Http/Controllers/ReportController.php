<?php

namespace App\Http\Controllers;

use App\Models\BtlEvent;
use App\Models\Dealer;
use App\Models\Kabupaten;
use App\Services\Reports\ReportFilters;
use App\Services\Reports\ReportService;
use App\Support\ActivityLogger;
use App\Support\Xlsx\SimpleXlsxWriter;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Menu Laporan (BRD bab 6): tampil di layar + ekspor Excel dengan filter yang sama. */
class ReportController extends Controller
{
    private const SCREEN_LIMIT = 1000;

    public function show(Request $request, string $report = 'persebaran'): View
    {
        abort_unless(isset(ReportService::REPORTS[$report]), 404);

        $f = ReportFilters::fromRequest($request);
        $data = (new ReportService($f))->build($report);

        $years = BtlEvent::query()->distinct()->pluck('year')->push((int) now()->year)
            ->map(fn ($y) => (int) $y)->unique()->sortDesc()->values();

        return view('laporan.show', [
            'report' => $report,
            'reports' => ReportService::REPORTS,
            'f' => $f,
            'columns' => $data['columns'],
            'rows' => $data['rows']->take(self::SCREEN_LIMIT),
            'rowCount' => $data['rows']->count(),
            'totals' => $this->totals($data),
            'limit' => self::SCREEN_LIMIT,
            'years' => $years,
            'kabupatens' => Kabupaten::query()->orderBy('code')->get(),
            'dealers' => Dealer::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function export(Request $request, string $report): BinaryFileResponse
    {
        abort_unless(isset(ReportService::REPORTS[$report]), 404);

        $f = ReportFilters::fromRequest($request);
        $data = (new ReportService($f))->build($report);
        $title = ReportService::REPORTS[$report][0];

        $headers = array_map(fn ($c) => $c[1], $data['columns']);
        $rows = $data['rows']->map(fn ($row) => array_map(fn ($c) => $this->cell($row[$c[0]] ?? null, $c[2]), $data['columns']));

        $totals = $this->totals($data);
        if ($totals) {
            $rows->push(array_map(fn ($c, $i) => $i === 0 ? 'TOTAL' : ($totals[$c[0]] ?? null), $data['columns'], array_keys($data['columns'])));
        }

        $path = SimpleXlsxWriter::write(mb_substr($title, 0, 31), $headers, $rows,
            array_map(fn ($h) => max(12, min(40, mb_strlen($h) + 6)), $headers));

        ActivityLogger::log('export', "Ekspor laporan \"{$title}\" ({$f->label()}, {$data['rows']->count()} baris).");

        $name = sprintf('Laporan_%s_%s.xlsx', str_replace(' ', '_', $title), $f->month ? sprintf('%04d-%02d', $f->year, $f->month) : $f->year);

        return response()->download($path, preg_replace('/[^A-Za-z0-9_.\-]/', '', $name), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    private function totals(array $data): array
    {
        $out = [];
        foreach ($data['totals'] ?? [] as $key) {
            $out[$key] = (int) $data['rows']->sum(fn ($r) => (int) ($r[$key] ?? 0));
        }

        return $out;
    }

    /** Nilai sel Excel: kategori jadi nama, angka tetap angka. */
    private function cell(mixed $v, string $format): string|int|float|null
    {
        return match (true) {
            $v === null => null,
            $format === 'category' => $v->name ?? null,
            is_int($v) || is_float($v) => $v,
            default => (string) $v,
        };
    }
}