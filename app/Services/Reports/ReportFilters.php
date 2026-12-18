<?php

namespace App\Services\Reports;

use App\Models\BtlEvent;
use App\Models\HeatmapPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Filter laporan: Tahun, Bulan (0 = semua), Kabupaten/Kota, Merek, Dealer. */
class ReportFilters
{
    public function __construct(
        public readonly int $year,
        public readonly int $month,
        public readonly ?int $kabId,
        public readonly ?string $brand,
        public readonly ?int $dealerId,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $year = (int) $request->query('tahun', now()->year);
        $year = $year >= 2000 && $year <= now()->year + 1 ? $year : (int) now()->year;
        $brand = $request->query('brand');

        return new self(
            $year,
            max(0, min(12, (int) $request->query('bulan', 0))),
            $request->integer('kab') ?: null,
            in_array($brand, ['honda', 'yamaha'], true) ? $brand : null,
            $request->integer('dealer') ?: null,
        );
    }

    public function events(): Builder
    {
        return BtlEvent::query()
            ->where('year', $this->year)
            ->when($this->month, fn ($q) => $q->where('month', $this->month))
            ->when($this->kabId, fn ($q) => $q->whereHas('kecamatan', fn ($k) => $k->where('kabupaten_id', $this->kabId)))
            ->when($this->brand, fn ($q) => $q->where('brand', $this->brand))
            ->when($this->dealerId, fn ($q) => $q->where('dealer_id', $this->dealerId));
    }

    /** Data Heatmap acuan: bulan terpilih, atau bulan terakhir di tahun itu. */
    public function heatmapPeriod(): ?HeatmapPeriod
    {
        return HeatmapPeriod::query()->where('year', $this->year)
            ->when($this->month, fn ($q) => $q->where('month', $this->month))
            ->orderByDesc('month')->first();
    }

    public function label(): string
    {
        $names = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return ($this->month ? $names[$this->month - 1] . ' ' : 'Semua Bulan ') . $this->year;
    }

    public function query(): array
    {
        return array_filter([
            'tahun' => $this->year, 'bulan' => $this->month, 'kab' => $this->kabId,
            'brand' => $this->brand, 'dealer' => $this->dealerId,
        ], fn ($v) => $v !== null && $v !== 0);
    }
}