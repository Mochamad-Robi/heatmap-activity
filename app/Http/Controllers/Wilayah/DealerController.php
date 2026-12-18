<?php

namespace App\Http\Controllers\Wilayah;

use App\Http\Controllers\Controller;
use App\Models\Dealer;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Data Wilayah → tab Data Dealer (BRD 8.5 no. 3). */
class DealerController extends Controller
{
    public function index(Request $request): View
    {
        $kabupatens = Kabupaten::query()->withCount('dealers')->orderBy('code')->get();
        $kabId = $request->integer('kab') ?: null;
        $q = trim((string) $request->query('q'));

        $items = Dealer::query()
            ->with(['kabupaten', 'kecamatan'])
            ->withCount('users')
            ->when($kabId, fn ($query) => $query->where('kabupaten_id', $kabId))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%")))
            ->orderBy('name')
            ->get();

        // Untuk dropdown kecamatan yang mengikuti kabupaten: {kabupaten_id: [{id, name}, ...]}
        $kecByKab = Kecamatan::query()->orderBy('name')->get(['id', 'kabupaten_id', 'name'])
            ->groupBy('kabupaten_id')
            ->map(fn ($list) => $list->map(fn ($k) => ['id' => $k->id, 'name' => $k->name])->values());

        return view('data-wilayah.dealer', compact('items', 'kabupatens', 'kabId', 'q', 'kecByKab'));
    }

    public function store(Request $request): RedirectResponse
    {
        $item = Dealer::create($this->validated($request));

        ActivityLogger::log('create', "Data Dealer: menambah {$item->name}.", $item);

        return $this->back($request, "Dealer {$item->name} ditambahkan.");
    }

    public function update(Request $request, Dealer $dealer): RedirectResponse
    {
        $dealer->fill($this->validated($request, $dealer->id));
        $changed = array_keys($dealer->getDirty());
        $dealer->save();

        if ($changed) {
            ActivityLogger::log('update', "Data Dealer: mengubah {$dealer->name}.", $dealer, ['kolom' => $changed]);
        }

        return $this->back($request, "Dealer {$dealer->name} disimpan.");
    }

    public function destroy(Request $request, Dealer $dealer): RedirectResponse
    {
        $this->ensureDeletable($dealer);

        $name = $dealer->name;
        $dealer->delete();
        ActivityLogger::log('delete', "Data Dealer: menghapus {$name}.");

        return $this->back($request, "Dealer {$name} dihapus.");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']],
            ['ids.required' => 'Centang minimal satu dealer untuk dihapus.']);

        $items = Dealer::query()->whereIn('id', $data['ids'])->get();
        foreach ($items as $item) {
            $this->ensureDeletable($item);
        }

        $names = $items->pluck('name')->all();
        Dealer::query()->whereIn('id', $items->modelKeys())->delete();
        ActivityLogger::log('delete', 'Data Dealer: menghapus ' . count($names) . ' data.', properties: ['nama' => $names]);

        return $this->back($request, count($names) . ' dealer dihapus.');
    }

    /** Dealer yang masih dipakai akun pengguna tidak boleh dihapus. */
    private function ensureDeletable(Dealer $dealer): void
    {
        $users = $dealer->users()->count();
        if ($users > 0) {
            throw ValidationException::withMessages(['ids' => sprintf(
                'Dealer %s tidak bisa dihapus karena masih dipakai %d akun pengguna. Ubah dealer akun tersebut di Master Role dulu.',
                $dealer->name, $users
            )]);
        }
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'name' => trim(preg_replace('/\s+/u', ' ', (string) $request->input('name')) ?? ''),
            'code' => $request->filled('code') ? strtoupper(trim((string) $request->input('code'))) : null,
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('dealers', 'name')->ignore($ignoreId)],
            'code' => ['nullable', 'regex:/^[A-Z0-9._-]{1,20}$/', Rule::unique('dealers', 'code')->ignore($ignoreId)],
            'kabupaten_id' => ['required', 'integer', 'exists:kabupatens,id'],
            'kecamatan_id' => ['required', 'integer',
                Rule::exists('kecamatans', 'id')->where('kabupaten_id', $request->integer('kabupaten_id'))],
        ], [
            'name.required' => 'Nama dealer wajib diisi.',
            'name.unique' => 'Nama dealer sudah ada.',
            'code.regex' => 'Dealer Code maksimal 20 karakter: huruf, angka, titik, strip, garis bawah.',
            'code.unique' => 'Dealer Code sudah dipakai dealer lain.',
            'kabupaten_id.required' => 'Pilih kabupaten/kota.',
            'kecamatan_id.required' => 'Pilih kecamatan.',
            'kecamatan_id.exists' => 'Kecamatan tidak sesuai dengan kabupaten/kota yang dipilih.',
        ]);
    }

    private function back(Request $request, string $message): RedirectResponse
    {
        return redirect()->route('data-wilayah.dealer.index', array_filter(['kab' => $request->input('_kab')]))
            ->with('status', $message);
    }
}