<?php

namespace App\Enums;

/**
 * Daftar preset perlengkapan/amenitas ruangan kampus.
 */
enum FacilityAmenity: string
{
    case Projector = 'projector';
    case AirConditioning = 'ac';
    case SoundSystem = 'sound_system';
    case Whiteboard = 'whiteboard';
    case Computer = 'computer';
    case Wifi = 'wifi';
    case Accessible = 'accessible';
    case Stage = 'stage';

    /**
     * Label amenitas untuk UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::Projector => 'Proyektor / LCD',
            self::AirConditioning => 'AC',
            self::SoundSystem => 'Sound System',
            self::Whiteboard => 'Whiteboard',
            self::Computer => 'Komputer / PC',
            self::Wifi => 'Wi-Fi Kampus',
            self::Accessible => 'Akses Difabel',
            self::Stage => 'Panggung',
        };
    }

    /**
     * Daftar opsi amenitas terurut untuk form dan filter UI.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $amenity): array => [
                'value' => $amenity->value,
                'label' => $amenity->label(),
            ],
            self::cases(),
        );
    }

    /**
     * Daftar seluruh nilai string amenitas yang valid.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $amenity): string => $amenity->value,
            self::cases(),
        );
    }
}
