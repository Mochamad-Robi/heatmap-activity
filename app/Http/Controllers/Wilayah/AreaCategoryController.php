<?php

namespace App\Http\Controllers\Wilayah;

use App\Http\Controllers\Controller;
use App\Models\AreaCategory;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Data Wilayah → tab Data Poligon: kategori area + warna poligon (BRD 8.5 no. 4). */
class AreaCategoryController extends Controller
{
    public const PRESETS = [
        '#16A34A' => 'Hijau',
        '#EAB308' => 'Kuning',
        '#2563EB' => 'Biru',
        '#DC2626' => 'Merah',
        '#F97316' => 'Oranye',
        '#9333EA' => 'Ungu',
        '#0891B2' => 'Tosca',
        '#DB2777' => 'Merah Muda',
        '#64748B' => 'Abu-abu',
    ];

    public function index(): View
    {
        $items = AreaCategory::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('data-wilayah.poligon', ['items' => $items, 'presets' => self::PRESETS]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['sort_order'] = (int) AreaCategory::query()->max('sort_order') + 1;
        $item = AreaCategory::create($data);

        ActivityLogger::log('create', "Data Poligon: menambah kategori {$item->name} ({$item->color}).", $item);

        return redirect()->route('data-wilayah.poligon.index')->with('status', "Kategori {$item->name} ditambahkan.");
    }

    public function update(Request $request, AreaCategory $category): RedirectResponse
    {
        $category->fill($this->validated($request, $category->id));
        $changed = array_keys($category->getDirty());
        $category->save();

        if ($changed) {
            ActivityLogger::log('update', "Data Poligon: mengubah kategori {$category->name}.", $category, ['kolom' => $changed]);
        }

        return redirect()->route('data-wilayah.poligon.index')->with('status', "Kategori {$category->name} disimpan.");
    }

    public function destroy(AreaCategory $category): RedirectResponse
    {
        $name = $category->name;
        $category->delete();

        ActivityLogger::log('delete', "Data Poligon: menghapus kategori {$name}.");

        return redirect()->route('data-wilayah.poligon.index')->with('status', "Kategori {$name} dihapus.");
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'name' => trim(preg_replace('/\s+/u', ' ', (string) $request->input('name')) ?? ''),
            'color' => strtoupper(trim((string) $request->input('color'))),
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('area_categories', 'name')->ignore($ignoreId)],
            'color' => ['required', 'regex:/^#[0-9A-F]{6}$/'],
        ], [
            'name.required' => 'Nama kategori area wajib diisi.',
            'name.unique' => 'Kategori dengan nama ini sudah ada.',
            'color.required' => 'Pilih warna kategori.',
            'color.regex' => 'Warna harus berformat #RRGGBB, contoh #16A34A.',
        ]);
    }
}