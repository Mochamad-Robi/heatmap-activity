<?php

namespace App\Http\Controllers\Wilayah;

use App\Http\Controllers\Controller;
use App\Models\HeatmapPeriod;
use App\Services\Heatmap\HeatmapImportException;
use App\Services\Heatmap\HeatmapImportService;
use App\Services\Heatmap\Kml\KmlParseException;
use App\Services\Heatmap\Kml\KmlParser;
use App\Services\Events\BtlEventLocator;
use App\Support\ActivityLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

/** Data Wilayah → tab Data Heatmap: impor KML poligon kecamatan per bulan. */
class HeatmapController extends Controller
{
    public function index(): View
    {
        $periods = HeatmapPeriod::query()->with('importer:id,name')->latestFirst()->get();

        // Untuk peringatan "periode sudah ada": "2026-10" => {label, version}
        $periodMap = $periods->mapWithKeys(fn (HeatmapPeriod $p) => [
            $p->key_month => ['label' => $p->label, 'version' => $p->version],
        ]);

        return view('data-wilayah.heatmap', [
            'periods' => $periods,
            'periodMap' => $periodMap,
            'maxMb' => round(config('heatmap.kml_max_kb') / 1024),
        ]);
    }

    public function store(Request $request, HeatmapImportService $service): RedirectResponse
    {
        $request->validate([
            'data_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
            'file' => ['bail', 'required', 'file', 'max:' . config('heatmap.kml_max_kb'), function ($attr, $value, $fail) {
                $ext = $value instanceof UploadedFile ? strtolower($value->getClientOriginalExtension()) : '';
                if (! in_array($ext, ['kml', 'xml'], true)) {
                    $fail('File harus berekstensi .kml atau .xml.');
                }
            }],
            'confirm_replace' => ['nullable', 'boolean'],
            'expected_version' => ['nullable', 'integer', 'min:1'],
        ], [
            'data_date.required' => 'Tanggal Data wajib diisi sebelum impor.',
            'data_date.date_format' => 'Format Tanggal Data tidak valid.',
            'data_date.after_or_equal' => 'Tanggal Data tidak boleh sebelum tahun 2000.',
            'data_date.before_or_equal' => 'Tanggal Data tidak boleh melewati hari ini.',
            'file.required' => 'Pilih file KML/XML terlebih dahulu.',
            'file.uploaded' => 'Upload file gagal. Periksa batas upload_max_filesize/post_max_size di php.ini.',
            'file.max' => 'Ukuran file melebihi batas ' . round(config('heatmap.kml_max_kb') / 1024) . ' MB.',
        ]);

        // Periode dari Tanggal Data, bukan nama file / tanggal upload.
        $dataDate = CarbonImmutable::createFromFormat('!Y-m-d', $request->input('data_date'));
        $file = $request->file('file');

        try {
            $parsed = KmlParser::fromConfig()->parseFile($file->getRealPath()); // validasi penuh di luar transaksi
            $result = $service->import(
                $parsed, $dataDate, $file->getClientOriginalName(), $request->user(),
                $request->boolean('confirm_replace'),
                $request->filled('expected_version') ? (int) $request->input('expected_version') : null,
            );
        } catch (KmlParseException $e) {
            return back()->withInput($request->except('file'))->withErrors(['heatmap' => $e->errors()], 'heatmap');
        } catch (HeatmapImportException $e) {
            return back()->withInput($request->except('file'))->withErrors(['heatmap' => [$e->getMessage()]], 'heatmap');
        }

        $p = $result->period;
        $message = sprintf('Impor berhasil: %s, %d wilayah, %d bagian poligon, %d cocok dengan master Kecamatan.',
            $p->label, $p->region_count, $p->polygon_count, $p->matched_count);
        if ($result->replaced) {
            $message .= sprintf(' Peta lama diganti: %d warna manual dipertahankan, %d wilayah baru, %d wilayah dihapus.',
                $result->keptColorOverrides, $result->created, $result->removed);
        }

        $warnings = [];
        if ($result->unmatchedKecamatan) {
            $warnings[] = count($result->unmatchedKecamatan) . ' wilayah tidak ditemukan di Data Kecamatan: '
                . implode(', ', array_slice($result->unmatchedKecamatan, 0, 15))
                . (count($result->unmatchedKecamatan) > 15 ? ', …' : '')
                . '. Wilayah ini tetap tampil di peta; samakan namanya di Data Kecamatan lalu impor ulang agar terhubung.';
        }
        if ($result->unmatchedCategories) {
            $warnings[] = 'Kategori dari KML yang belum ada di Data Poligon: ' . implode(', ', $result->unmatchedCategories)
                . '. Tambahkan kategori tersebut di tab Data Poligon lalu impor ulang agar warnanya mengikuti.';
        }

        // Titik BTL bulan ini ikut dihitung ulang kecamatan & kategorinya.
        $relocated = (new BtlEventLocator($p->year, $p->month))->relocateAll();
        if ($relocated['total']) {
            $message .= " Lokasi {$relocated['total']} titik BTL bulan ini ikut diperbarui.";
        }

        ActivityLogger::log('import', "Impor Data Heatmap {$p->label} dari \"{$p->source_filename}\": {$p->region_count} wilayah.", $p, [
            'versi' => $p->version,
            'cocok_kecamatan' => $p->matched_count,
            'tidak_cocok' => count($result->unmatchedKecamatan),
        ]);

        return redirect()->route('data-wilayah.heatmap.index')
            ->with('status', $message)
            ->with('heatmap_warnings', $warnings);
    }

    public function destroy(HeatmapPeriod $period): RedirectResponse
    {
        $label = $period->label;
        [$year, $month] = [$period->year, $period->month];
        $period->delete(); // wilayah ikut terhapus (cascade)
        (new BtlEventLocator($year, $month))->relocateAll(); // kategori titik bulan ini dikosongkan

        ActivityLogger::log('delete', "Menghapus Data Heatmap {$label}.");

        return redirect()->route('data-wilayah.heatmap.index')->with('status', "Data Heatmap {$label} dihapus.");
    }
}