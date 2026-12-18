<?php

namespace App\Enums;

/** Type Event titik BTL (hardcode sesuai BRD 8.6). */
enum EventType: string
{
    case Exhibition = 'exhibition';
    case Roadshow = 'roadshow';
    case SupportEvent = 'support_event';
    case ShowroomEvent = 'showroom_event';
    case DealerYamaha = 'dealer_yamaha';
    case BtlYamaha = 'btl_yamaha';

    public function label(): string
    {
        return match ($this) {
            self::Exhibition => 'Exhibition',
            self::Roadshow => 'Roadshow',
            self::SupportEvent => 'Support Event',
            self::ShowroomEvent => 'Showroom Event (Honda)',
            self::DealerYamaha => 'Dealer Yamaha',
            self::BtlYamaha => 'BTL Yamaha',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Exhibition => '#7C3AED',
            self::Roadshow => '#0F766E',
            self::SupportEvent => '#EA580C',
            self::ShowroomEvent => '#DC2626',
            self::DealerYamaha => '#1D4ED8',
            self::BtlYamaha => '#0EA5E9',
        };
    }

    /** @return list<self> tipe yang berlaku untuk merek tertentu */
    public static function forBrand(string $brand): array
    {
        return $brand === 'yamaha'
            ? [self::DealerYamaha, self::BtlYamaha]
            : [self::Exhibition, self::Roadshow, self::SupportEvent, self::ShowroomEvent];
    }

    /** Kenali dari teks Excel: "EXHIBITION", "Showroom Event", "BTL Yamaha", dll. */
    public static function fromText(?string $text): ?self
    {
        $t = trim(preg_replace('/[^a-z]+/', ' ', mb_strtolower((string) $text)) ?? '');
        $t = trim(str_replace('honda', '', $t));

        return match (true) {
            $t === '' => null,
            str_starts_with($t, 'exhibition') || $t === 'pameran' => self::Exhibition,
            str_starts_with($t, 'roadshow') || $t === 'road show' => self::Roadshow,
            str_starts_with($t, 'support') => self::SupportEvent,
            str_starts_with($t, 'showroom') => self::ShowroomEvent,
            $t === 'dealer yamaha' => self::DealerYamaha,
            $t === 'btl yamaha' || $t === 'yamaha' => self::BtlYamaha,
            default => null,
        };
    }

    /** @return array<string, string> */
    public static function options(?string $brand = null): array
    {
        $out = [];
        foreach ($brand ? self::forBrand($brand) : self::cases() as $c) {
            $out[$c->value] = $c->label();
        }

        return $out;
    }
}