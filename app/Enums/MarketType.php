<?php

namespace App\Enums;

/** 4 tab di menu Data Market (BRD 8.4). */
enum MarketType: string
{
    case EconomicDriven = 'economic_driven';
    case JenisMotor = 'jenis_motor';
    case JenisPekerjaan = 'jenis_pekerjaan';
    case Fincoy = 'fincoy';

    public function label(): string
    {
        return match ($this) {
            self::EconomicDriven => 'Economic Driven',
            self::JenisMotor => 'Jenis Motor',
            self::JenisPekerjaan => 'Jenis Pekerjaan',
            self::Fincoy => 'Fincoy',
        };
    }

    public function title(): string
    {
        return match ($this) {
            self::EconomicDriven => 'Type Economic Driven',
            self::JenisMotor => 'Type Jenis Motor',
            self::JenisPekerjaan => 'Type Jenis Pekerjaan',
            self::Fincoy => 'Type Fincoy (Finance Company / Leasing)',
        };
    }

    public function placeholder(): string
    {
        return match ($this) {
            self::EconomicDriven => 'Contoh: Industri Pengolahan',
            self::JenisMotor => 'Contoh: VARIO 160, Matic Low',
            self::JenisPekerjaan => 'Contoh: Karyawan Swasta / Buruh Pabrik',
            self::Fincoy => 'Contoh: FIFGROUP, Adira Finance',
        };
    }
}