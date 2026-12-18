<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kabupaten extends Model
{
    protected $table = 'kabupatens';

    protected $fillable = ['code', 'type', 'name', 'umr', 'target_market_share'];

    protected function casts(): array
    {
        return [
            'umr' => 'integer',
            'target_market_share' => 'decimal:2',
        ];
    }

    public function kecamatans(): HasMany
    {
        return $this->hasMany(Kecamatan::class);
    }

    public function dealers(): HasMany
    {
        return $this->hasMany(Dealer::class);
    }

    /** Contoh: "Kab. Serang", "Kota Cilegon" */
    public function getDisplayNameAttribute(): string
    {
        return ($this->type === 'kota' ? 'Kota ' : 'Kab. ') . $this->name;
    }
}