<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kecamatan extends Model
{
    protected $table = 'kecamatans';

    /** Kolom data market dominan => tipe Data Market-nya. */
    public const MARKET_FIELDS = [
        'economic_driven_id' => 'economic_driven',
        'jenis_motor_id' => 'jenis_motor',
        'jenis_pekerjaan_id' => 'jenis_pekerjaan',
        'fincoy_id' => 'fincoy',
    ];

    protected $fillable = [
        'kabupaten_id', 'name',
        'economic_driven_id', 'jenis_motor_id', 'jenis_pekerjaan_id', 'fincoy_id',
    ];

    public function kabupaten(): BelongsTo
    {
        return $this->belongsTo(Kabupaten::class);
    }

    public function dealers(): HasMany
    {
        return $this->hasMany(Dealer::class);
    }

    public function economicDriven(): BelongsTo
    {
        return $this->belongsTo(MarketReference::class, 'economic_driven_id');
    }

    public function jenisMotor(): BelongsTo
    {
        return $this->belongsTo(MarketReference::class, 'jenis_motor_id');
    }

    public function jenisPekerjaan(): BelongsTo
    {
        return $this->belongsTo(MarketReference::class, 'jenis_pekerjaan_id');
    }

    public function fincoy(): BelongsTo
    {
        return $this->belongsTo(MarketReference::class, 'fincoy_id');
    }

    /** Samakan penulisan nama: huruf besar, spasi tunggal. */
    public static function normalizeName(?string $name): string
    {
        return mb_strtoupper(trim(preg_replace('/\s+/u', ' ', (string) $name) ?? ''));
    }

    
    /** Kunci pencocokan nama: huruf besar tanpa spasi/tanda baca ("Curug Bitung" = "CURUGBITUNG"). */
    public static function matchKey(?string $name): string
    {
        return preg_replace('/[^A-Z0-9]/', '', mb_strtoupper((string) $name)) ?? '';
    }
}