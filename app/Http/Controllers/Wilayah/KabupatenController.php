<?php

namespace App\Http\Controllers\Wilayah;

use App\Http\Controllers\Controller;
use App\Models\Kabupaten;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Data Wilayah → tab Data Kabupaten (BRD 8.5 no. 1). */
class KabupatenController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $items = Kabupaten::query()
            ->withCount(['kecamatans', 'dealers'])
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%")))
            ->orderBy('code')
            ->get();

        return view('data-wilayah.kabupaten', compact('items', 'q'));
    }

    public function store(Request $request): RedirectResponse
    {
        $item = Kabupaten::create($this->validated($request));

        ActivityLogger::log('create', "Data Kabupaten: menambah {$item->display_name}.", $item);

        return $this->back("{$item->display_name} ditambahkan.");
    }

    public function update(Request $request, Kabupaten $kabupaten): RedirectResponse
    {
        $kabupaten->fill($this->validated($request, $kabupaten->id));
        $changed = array_keys($kabupaten->getDirty());
        $kabupaten->save();

        if ($changed) {
            ActivityLogger::log('update', "Data Kabupaten: mengubah {$kabupaten->display_name}.", $kabupaten, ['kolom' => $changed]);
        }

        return $this->back("{$kabupaten->display_name} disimpan.");
    }

    public function destroy(Kabupaten $kabupaten): RedirectResponse
    {
        $this->ensureDeletable($kabupaten);

        $label = $kabupaten->display_name;
        $kabupaten->delete();
        ActivityLogger::log('delete', "Data Kabupaten: menghapus {$label}.");

        return $this->back("{$label} dihapus.");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']],
            ['ids.required' => 'Centang minimal satu data untuk dihapus.']);

        $items = Kabupaten::query()->withCount(['kecamatans', 'dealers'])->whereIn('id', $data['ids'])->get();
        foreach ($items as $item) {
            $this->ensureDeletable($item);
        }

        $labels = $items->map->display_name->all();
        Kabupaten::query()->whereIn('id', $items->modelKeys())->delete();
        ActivityLogger::log('delete', 'Data Kabupaten: menghapus ' . count($labels) . ' data.', properties: ['nama' => $labels]);

        return $this->back(count($labels) . ' kabupaten/kota dihapus.');
    }

    /** Kabupaten yang masih punya kecamatan/dealer tidak boleh dihapus. */
    private function ensureDeletable(Kabupaten $kabupaten): void
    {
        $kabupaten->loadCount(['kecamatans', 'dealers']);
        if ($kabupaten->kecamatans_count > 0 || $kabupaten->dealers_count > 0) {
            throw ValidationException::withMessages(['ids' => sprintf(
                '%s tidak bisa dihapus karena masih memiliki %d kecamatan dan %d dealer. Pindahkan atau hapus data tersebut dulu.',
                $kabupaten->display_name, $kabupaten->kecamatans_count, $kabupaten->dealers_count
            )]);
        }
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        // Terima format "4.200.000" atau "Rp 4.200.000" untuk UMR, dan "76,5" untuk persen.
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'code' => trim((string) $request->input('code')),
            'umr' => $request->filled('umr') ? preg_replace('/\D+/', '', (string) $request->input('umr')) : null,
            'target_market_share' => $request->filled('target_market_share')
                ? str_replace(',', '.', trim((string) $request->input('target_market_share'))) : null,
        ]);

        return $request->validate([
            'type' => ['required', 'in:kabupaten,kota'],
            'name' => ['required', 'string', 'max:100',
                Rule::unique('kabupatens', 'name')->where('type', $request->input('type'))->ignore($ignoreId)],
            'code' => ['required', 'regex:/^\d{4}$/', Rule::unique('kabupatens', 'code')->ignore($ignoreId)],
            'umr' => ['nullable', 'integer', 'min:0', 'max:999999999'],
            'target_market_share' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'type.required' => 'Pilih Kota atau Kabupaten.',
            'name.required' => 'Nama kota/kabupaten wajib diisi.',
            'name.unique' => 'Kota/kabupaten dengan nama ini sudah ada.',
            'code.required' => 'Kode wilayah wajib diisi.',
            'code.regex' => 'Kode wilayah 4 digit angka, contoh 3601.',
            'code.unique' => 'Kode wilayah sudah dipakai.',
            'umr.integer' => 'Nilai UMR harus angka.',
            'target_market_share.numeric' => 'Target market share harus angka.',
            'target_market_share.max' => 'Target market share maksimal 100%.',
        ]);
    }

    private function back(string $message): RedirectResponse
    {
        return redirect()->route('data-wilayah.kabupaten.index')->with('status', $message);
    }
}