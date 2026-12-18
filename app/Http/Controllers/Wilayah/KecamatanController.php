<?php

namespace App\Http\Controllers\Wilayah;

use App\Http\Controllers\Controller;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Models\MarketReference;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Data Wilayah → tab Data Kecamatan (BRD 8.5 no. 2). */
class KecamatanController extends Controller
{
    public function index(Request $request): View
    {
        $kabupatens = Kabupaten::query()->orderBy('code')->get();
        $kabId = $request->integer('kab') ?: null;
        $q = trim((string) $request->query('q'));

        $items = Kecamatan::query()
            ->with(['kabupaten', 'economicDriven', 'jenisMotor', 'jenisPekerjaan', 'fincoy'])
            ->when($kabId, fn ($query) => $query->where('kabupaten_id', $kabId))
            ->when($q !== '', fn ($query) => $query->where('name', 'like', "%{$q}%"))
            ->orderBy('name')
            ->get();

        // Pilihan dropdown data market dominan: ['economic_driven' => [id => nama], ...]
        $marketOptions = MarketReference::query()->orderBy('sort_order')->orderBy('name')->get()
            ->groupBy(fn ($m) => $m->type->value)
            ->map(fn ($list) => $list->pluck('name', 'id'));

        return view('data-wilayah.kecamatan', compact('items', 'kabupatens', 'kabId', 'q', 'marketOptions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $item = Kecamatan::create($this->validated($request));
        $item->load('kabupaten');

        ActivityLogger::log('create', "Data Kecamatan: menambah {$item->name} ({$item->kabupaten->display_name}).", $item);

        return $this->back($request, "Kecamatan {$item->name} ditambahkan.");
    }

    public function update(Request $request, Kecamatan $kecamatan): RedirectResponse
    {
        $kecamatan->fill($this->validated($request, $kecamatan->id));
        $changed = array_keys($kecamatan->getDirty());
        $kecamatan->save();

        if ($changed) {
            ActivityLogger::log('update', "Data Kecamatan: mengubah {$kecamatan->name}.", $kecamatan, ['kolom' => $changed]);
        }

        return $this->back($request, "Kecamatan {$kecamatan->name} disimpan.");
    }

    public function destroy(Request $request, Kecamatan $kecamatan): RedirectResponse
    {
        $label = $kecamatan->name;
        $kecamatan->delete(); // dealer di kecamatan ini otomatis dikosongkan kolom kecamatannya

        ActivityLogger::log('delete', "Data Kecamatan: menghapus {$label}.");

        return $this->back($request, "Kecamatan {$label} dihapus.");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']],
            ['ids.required' => 'Centang minimal satu kecamatan untuk dihapus.']);

        $names = Kecamatan::query()->whereIn('id', $data['ids'])->pluck('name')->all();
        Kecamatan::query()->whereIn('id', $data['ids'])->delete();

        ActivityLogger::log('delete', 'Data Kecamatan: menghapus ' . count($names) . ' data.', properties: ['nama' => $names]);

        return $this->back($request, count($names) . ' kecamatan dihapus.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $request->merge(['name' => Kecamatan::normalizeName($request->input('name'))]);

        $rules = [
            'kabupaten_id' => ['required', 'integer', 'exists:kabupatens,id'],
            'name' => ['required', 'string', 'max:100',
                Rule::unique('kecamatans', 'name')->where('kabupaten_id', $request->integer('kabupaten_id'))->ignore($ignoreId)],
        ];
        foreach (Kecamatan::MARKET_FIELDS as $field => $type) {
            $rules[$field] = ['nullable', 'integer', Rule::exists('market_references', 'id')->where('type', $type)];
        }

        return $request->validate($rules, [
            'kabupaten_id.required' => 'Pilih kota/kabupaten.',
            'name.required' => 'Nama kecamatan wajib diisi.',
            'name.unique' => 'Kecamatan ini sudah ada di kota/kabupaten yang dipilih.',
            '*.exists' => 'Pilihan data market tidak valid.',
        ]);
    }

    /** Kembali ke daftar dengan filter kabupaten yang sedang dipakai. */
    private function back(Request $request, string $message): RedirectResponse
    {
        return redirect()->route('data-wilayah.kecamatan.index', array_filter(['kab' => $request->input('_kab')]))
            ->with('status', $message);
    }
}