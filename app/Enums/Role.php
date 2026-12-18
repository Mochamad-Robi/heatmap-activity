<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';   // Main Dealer
    case Dealer = 'dealer'; // User

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Main Dealer',
            self::Dealer => 'Dealer',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Akses penuh & ubah password',
            self::Admin => 'Admin semua modul (tanpa ubah password)',
            self::Dealer => 'Dashboard wilayah dealer & profil',
        };
    }

    /** Hak akses menu per role, sesuai tabel "Menu pada Sistem" di BRD. */
    public function canAccess(string $menu): bool
    {
        return match ($menu) {
            'dashboard', 'profile' => true,
            'data-market', 'data-wilayah', 'mapping-location', 'laporan' => in_array($this, [self::SuperAdmin, self::Admin], true),
            'master-role', 'log-activity' => $this === self::SuperAdmin,
            default => false,
        };
    }

    /** @return array<string, string> ['super_admin' => 'Super Admin', ...] */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}