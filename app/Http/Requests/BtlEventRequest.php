<?php

namespace App\Http\Requests;

use App\Enums\EventType;
use App\Models\BtlEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Input manual / edit satu titik BTL. Akses menu dijaga middleware menu:mapping-location. */
class BtlEventRequest extends FormRequest
{
    public const INT_FIELDS = ['visitors', 'spk', 'riding_test', 'unit_entry', 'pit', 'mekanik', 'prospek', 'deal'];

    public function authorize(): bool
    {
        return true;
    }

    /** Merek dari titik yang diedit; untuk titik baru dari form. */
    public function brand(): string
    {
        $event = $this->route('event');

        return $event instanceof BtlEvent ? $event->brand : (string) $this->input('brand');
    }

    protected function prepareForValidation(): void
    {
        $clean = [];
        foreach (['latitude', 'longitude', 'avg_vol_market'] as $f) {
            if (is_string($this->input($f))) {
                $clean[$f] = str_replace(',', '.', trim($this->input($f)));
            }
        }
        foreach (['event_name', 'dealer_name', 'dealer_code'] as $f) {
            if (is_string($this->input($f))) {
                $clean[$f] = trim(preg_replace('/\s+/u', ' ', $this->input($f)) ?? '');
            }
        }
        $this->merge($clean);
    }

    public function rules(): array
    {
        $types = array_map(fn (EventType $t) => $t->value, EventType::forBrand($this->brand()));
        $text = fn (int $max) => ['nullable', 'string', "max:{$max}"];

        $rules = [
            'brand' => [$this->route('event') ? 'nullable' : 'required', Rule::in(array_keys(BtlEvent::BRANDS))],
            'periode' => [$this->route('event') ? 'nullable' : 'required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'event_type' => ['required', Rule::in($types)],
            'event_name' => ['required', 'string', 'max:255'],
            'sub_category' => $text(100),
            'dealer_code' => $text(20),
            'dealer_name' => $text(255),
            'integrated_btl' => $text(100),
            'duration' => $text(50),
            'loc_status' => $text(100),
            'kecamatan_id' => ['nullable', 'integer', 'exists:kecamatans,id'],
            'kelurahan' => $text(255),
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'event_cost' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'category_market' => $text(100),
            'avg_vol_market' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'market_share' => $text(50),
            'density' => $text(50),
        ];
        foreach (self::INT_FIELDS as $f) {
            $rules[$f] = ['nullable', 'integer', 'min:0', 'max:4294967295'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'event_type.in' => 'Type Event tidak berlaku untuk merek ini.',
            'latitude.between' => 'Latitude harus antara -90 dan 90 (Banten sekitar -6).',
            'longitude.between' => 'Longitude harus antara -180 dan 180 (Banten sekitar 106).',
        ];
    }

    public function attributes(): array
    {
        return [
            'event_type' => 'Type Event', 'event_name' => 'Event Name', 'sub_category' => 'Sub Category Program',
            'dealer_code' => 'Dealer Code', 'dealer_name' => 'Dealer Name', 'kecamatan_id' => 'Kecamatan',
            'latitude' => 'Latitude', 'longitude' => 'Longitude', 'visitors' => 'Jumlah Pengunjung',
            'spk' => 'Jumlah Penjualan (SPK)', 'riding_test' => 'Peserta Riding Test', 'unit_entry' => 'Unit Entry',
            'pit' => 'Jumlah PIT', 'mekanik' => 'Jumlah Mekanik', 'event_cost' => 'Event Cost',
            'avg_vol_market' => 'Avg Vol Market', 'prospek' => 'Prospek', 'deal' => 'Deal',
        ];
    }
}