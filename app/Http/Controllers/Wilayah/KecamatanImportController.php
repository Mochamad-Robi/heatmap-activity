<?php

namespace App\Http\Controllers\Wilayah;

use App\Http\Controllers\Controller;
use App\Services\Wilayah\KecamatanImporter;
use App\Support\ActivityLogger;
use App\Support\Xlsx\SimpleXlsxWriter;
use App\Support\Xlsx\XlsxException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Impor Excel & unduh template untuk tab Data Kecamatan. */
class KecamatanImportController extends Controller
{
    public function template(KecamatanImporter $importer): BinaryFileResponse
    {
        $path = SimpleXlsxWriter::write('Data Kecamatan', KecamatanImporter::HEADERS, $importer->templateRows(), [24, 12, 18, 36, 18, 36, 16]);

        ActivityLogger::log('export', 'Mengunduh template / data Kecamatan (Excel).');

        return response()->download($path, 'Template_Data_Kecamatan.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    public function import(Request $request, KecamatanImporter $importer): RedirectResponse
    {
        $request->validate([
            'file' => ['bail', 'required', 'file', 'max:5120', function ($attr, $value, $fail) {
                if (! $value instanceof UploadedFile || strtolower($value->getClientOriginalExtension()) !== 'xlsx') {
                    $fail('File harus berekstensi .xlsx (Excel Workbook).');
                }
            }],
        ], [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $result = $importer->import($request->file('file')->getRealPath());
        } catch (XlsxException $e) {
            return back()->withErrors(['import' => $e->errors()], 'import');
        }

        $message = sprintf('Impor kecamatan selesai: %d baru, %d diperbarui, %d tidak berubah.',
            $result['created'], $result['updated'], $result['unchanged']);

        ActivityLogger::log('import', 'Impor Data Kecamatan dari "' . $request->file('file')->getClientOriginalName() . '": ' . $message, properties: $result);

        return back()->with('status', $message);
    }
}