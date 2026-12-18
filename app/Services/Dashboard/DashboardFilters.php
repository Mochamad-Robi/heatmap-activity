<?php

namespace App\Services\Dashboard;

use App\Enums\EventType;
use App\Enums\Role;
use App\Models\BtlEvent;
use App\Models\Dealer;
use App\Models\HeatmapPeriod;
use App\Models\Kecamatan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Filter dashboard: Tahun, Bulan (0 = semua), Kabupaten/Kota, Kecamatan, Dealer, Type Event. */
class DashboardFilters
{
    public function __construct(
        public readonly int $year,
        public readonly int $month,
        public readonly ?int $kabId,
        public readonly ?int $kecId,
        public readonly ?int $dealerId,
        public readonly ?EventType $type,
        public readonly bool $dealerDefault,
    ) {
    }

  /** Salinan filter dengan bulan berbeda (0 = semua bulan), dipakai grafik bulanan. */
    public function withMonth(int $month): self
    {
        return new self($this->year, $month, $this->kabId, $this->kecId, $this->dealerId, $this->type, $this->dealerDefault);
    }

    public static function fromRequest(Request $request, User $user): self
    {
        $years = self::availableYears();
        $year = (int) $request->query('tahun');
        if (! in_array($year, $years, true)) {
            $year = $years[0];
        }

        // Bulan default = bulan terakhir yang punya data di tahun itu; "0" = Semua Bulan.
        $month = $request->query('bulan');
        if ($month === null || $month === '') {
            $month = self::latestMonth($year);
        }
        $month = max(0, min(12, (int) $month));

        // User Dealer: default ke kabupaten dealernya (boleh diganti / dikosongkan lewat filter).
        $dealerDefault = false;
        if ($request->has('kab')) {
            $kabId = $request->integer('kab') ?: null;
        } else {
            $kabId = null;
            if ($user->role === Role::Dealer && $user->dealer) {
                $kabId = $user->dealer->kabupaten_id;
                $dealerDefault = true;
            }
        }

        $kecId = $request->integer('kec') ?: null;
        if ($kecId && $kabId && ! Kecamatan::query()->whereKey($kecId)->where('kabupaten_id', $kabId)->exists()) {
            $kecId = null; // kecamatan bukan bagian kabupaten terpilih
        }

        $dealerId = $request->integer('dealer') ?: null;
        if ($dealerId && ! Dealer::query()->whereKey($dealerId)->exists()) {
            $dealerId = null;
        }

        return new self($year, $month, $kabId, $kecId, $dealerId, EventType::tryFrom((string) $request->query('type')), $dealerDefault);
    }

    /** @return list<int> tahun yang punya data (terbaru dulu), minimal tahun berjalan. */
    public static function availableYears(): array
    {
        $years = BtlEvent::query()->distinct()->pluck('year')
            ->merge(HeatmapPeriod::query()->distinct()->pluck('year'))
            ->push((int) now()->year)
            ->map(fn ($y) => (int) $y)->unique()->sortDesc()->values()->all();

        return $years;
    }

    private static function latestMonth(int $year): int
    {
        return (int) max(
            (int) BtlEvent::query()->where('year', $year)->max('month'),
            (int) HeatmapPeriod::query()->where('year', $year)->max('month'),
        );
    }

    /** Query titik BTL sesuai filter (semua merek). */
    public function events(): Builder
    {
        return BtlEvent::query()
            ->where('year', $this->year)
            ->when($this->month, fn ($q) => $q->where('month', $this->month))
            ->when($this->kabId, fn ($q) => $q->whereHas('kecamatan', fn ($k) => $k->where('kabupaten_id', $this->kabId)))
            ->when($this->kecId, fn ($q) => $q->where('kecamatan_id', $this->kecId))
            ->when($this->dealerId, fn ($q) => $q->where('dealer_id', $this->dealerId))
            ->when($this->type, fn ($q) => $q->where('event_type', $this->type->value));
    }

    /** Periode peta acuan: bulan terpilih, atau bulan terakhir yang punya Data Heatmap di tahun itu. */
    public function heatmapPeriod(): ?HeatmapPeriod
    {
        return HeatmapPeriod::query()->where('year', $this->year)
            ->when($this->month, fn ($q) => $q->where('month', $this->month))
            ->orderByDesc('month')->first();
    }

    /** Parameter query string untuk tautan (filter dipertahankan). */
    public function query(array $override = []): array
    {
        return array_filter(array_merge([
            'tahun' => $this->year,
            'bulan' => $this->month,
            'kab' => $this->kabId,
            'kec' => $this->kecId,
            'dealer' => $this->dealerId,
            'type' => $this->type?->value,
        ], $override), fn ($v) => $v !== null && $v !== '');
    }

    public function monthLabel(): string
    {
        $names = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return $this->month ? $names[$this->month - 1] . ' ' . $this->year : "Semua Bulan {$this->year}";
    }
}