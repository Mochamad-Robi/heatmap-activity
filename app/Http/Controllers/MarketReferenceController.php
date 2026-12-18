<?php

namespace App\Http\Controllers;

use App\Enums\MarketType;
use App\Models\MarketReference;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\View\View;

/** Menu Data Market (BRD 8.4): Economic Driven, Jenis Motor, Jenis Pekerjaan, Fincoy. */
class MarketReferenceController extends Controller
{
    public function index(Request $request): View
    {
        $tab = MarketType::tryFrom((string) $request->query('tab')) ?? MarketType::EconomicDriven;
        $q = trim((string) $request->query('q'));

        $items = MarketReference::query()
            ->ofType($tab)
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('description', 'like', "%{$q}%")))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $counts = MarketReference::query()->selectRaw('type, COUNT(*) as total')->groupBy('type')->pluck('total', 'type');

        return view('data-market.index', compact('tab', 'items', 'counts', 'q'));
    }

    public function store(Request $request): RedirectResponse
    {
        $type = MarketType::from($request->validate(['type' => ['required', new Enum(MarketType::class)]])['type']);
        $data = $this->validated($request, $type);

        $item = MarketReference::create($data + [
            'type' => $type,
            'sort_order' => (int) MarketReference::query()->ofType($type)->max('sort_order') + 1,
        ]);

        ActivityLogger::log('create', "Data Market {$type->label()}: menambah \"{$item->name}\".", $item);

        return $this->back($type, "\"{$item->name}\" ditambahkan ke {$type->label()}.");
    }

    public function update(Request $request, MarketReference $reference): RedirectResponse
    {
        $type = $reference->type;
        $reference->fill($this->validated($request, $type, $reference->id));
        $changed = array_keys($reference->getDirty());
        $reference->save();

        if ($changed) {
            ActivityLogger::log('update', "Data Market {$type->label()}: mengubah \"{$reference->name}\".", $reference, ['kolom' => $changed]);
        }

        return $this->back($type, "\"{$reference->name}\" disimpan.");
    }

    public function destroy(MarketReference $reference): RedirectResponse
    {
        $type = $reference->type;
        $name = $reference->name;
        $reference->delete();

        ActivityLogger::log('delete', "Data Market {$type->label()}: menghapus \"{$name}\".");

        return $this->back($type, "\"{$name}\" dihapus.");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', new Enum(MarketType::class)],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], ['ids.required' => 'Centang minimal satu data untuk dihapus.']);

        $type = MarketType::from($data['type']);
        $query = MarketReference::query()->ofType($type)->whereIn('id', $data['ids']);
        $names = $query->pluck('name')->all();
        $deleted = $query->delete();

        ActivityLogger::log('delete', "Data Market {$type->label()}: menghapus {$deleted} data.", properties: ['nama' => $names]);

        return $this->back($type, "{$deleted} data {$type->label()} dihapus.");
    }

    private function validated(Request $request, MarketType $type, ?int $ignoreId = null): array
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);

        return $request->validate([
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('market_references', 'name')->where('type', $type->value)->ignore($ignoreId),
            ],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama data / kategori wajib diisi.',
            'name.unique' => 'Nama ini sudah ada di ' . $type->label() . '.',
            'description.max' => 'Keterangan maksimal 500 karakter.',
        ]);
    }

    private function back(MarketType $type, string $message): RedirectResponse
    {
        return redirect()->route('data-market.index', ['tab' => $type->value])->with('status', $message);
    }
}