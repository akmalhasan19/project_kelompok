<?php

namespace App\Services;

use App\Models\Building;
use App\Models\Canteen;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Services\Availability\BookingRulesDto;
use Illuminate\Support\Facades\Cache;

/**
 * Cache terpusat untuk katalog publik dan aturan fasilitas dengan invalidation otomatis
 * saat master data berubah (F11.T02.S04).
 */
class CatalogCacheService
{
    public const KEY_BUILDINGS = 'campusspace:catalog:buildings';

    public const KEY_FACILITY_TYPES = 'campusspace:catalog:facility_types';

    public const KEY_CANTEENS = 'campusspace:catalog:canteens';

    public const KEY_FEATURED_FACILITIES = 'campusspace:catalog:featured_facilities';

    public const KEY_FACILITY_RULES_VERSION = 'campusspace:rules:facility_types_version';

    /**
     * Daftar gedung aktif untuk filter katalog.
     *
     * @return array<int, array{id: int, code: string, name: string}>
     */
    public function activeBuildings(): array
    {
        /** @var array<int, array{id: int, code: string, name: string}> $rows */
        $rows = Cache::remember(self::KEY_BUILDINGS, $this->ttlSeconds(), static function (): array {
            return Building::query()
                ->active()
                ->orderBy('name')
                ->get(['id', 'code', 'name'])
                ->map(fn (Building $building): array => [
                    'id' => (int) $building->id,
                    'code' => (string) $building->code,
                    'name' => (string) $building->name,
                ])
                ->all();
        });

        return $rows;
    }

    /**
     * Daftar tipe fasilitas aktif untuk filter katalog.
     *
     * @return array<int, array{id: int, name: string, slug: string}>
     */
    public function activeFacilityTypes(): array
    {
        /** @var array<int, array{id: int, name: string, slug: string}> $rows */
        $rows = Cache::remember(self::KEY_FACILITY_TYPES, $this->ttlSeconds(), static function (): array {
            return FacilityType::query()
                ->active()
                ->orderBy('name')
                ->get(['id', 'name', 'slug'])
                ->map(fn (FacilityType $type): array => [
                    'id' => (int) $type->id,
                    'name' => (string) $type->name,
                    'slug' => (string) $type->slug,
                ])
                ->all();
        });

        return $rows;
    }

    /**
     * Daftar kantin aktif beserta ringkasan meja dan slot untuk katalog publik.
     *
     * @return array<int, array<string, mixed>>
     */
    public function activeCanteenCatalog(): array
    {
        /** @var array<int, array<string, mixed>> $rows */
        $rows = Cache::remember(self::KEY_CANTEENS, $this->ttlSeconds(), static function (): array {
            return Canteen::query()
                ->active()
                ->withCount([
                    'tables as active_tables_count' => fn ($query) => $query->where('is_active', true),
                    'timeSlots as active_slots_count' => fn ($query) => $query->where('is_active', true),
                ])
                ->with(['tables' => fn ($query) => $query->where('is_active', true)])
                ->orderBy('name')
                ->get()
                ->map(fn (Canteen $canteen): array => [
                    'id' => $canteen->id,
                    'code' => $canteen->code,
                    'name' => $canteen->name,
                    'location' => $canteen->location,
                    'open_time' => $canteen->open_time?->format('H:i'),
                    'close_time' => $canteen->close_time?->format('H:i'),
                    'tables_count' => (int) $canteen->getAttribute('active_tables_count'),
                    'slots_count' => (int) $canteen->getAttribute('active_slots_count'),
                    'min_seats' => $canteen->tables->min('seat_count'),
                    'max_seats' => $canteen->tables->max('seat_count'),
                ])
                ->all();
        });

        return $rows;
    }

    /**
     * Daftar fasilitas unggulan untuk beranda, diurutkan kapasitas terbesar.
     *
     * Payload cache selalu memuat minimal slot featured standar (12) agar
     * pemanggilan dengan limit lebih kecil tetap terlayani dari cache yang sama.
     *
     * @return array<int, array<string, mixed>>
     */
    public function featuredFacilities(int $limit = 12): array
    {
        /** @var array<int, array<string, mixed>> $rows */
        $rows = Cache::remember(self::KEY_FEATURED_FACILITIES, $this->ttlSeconds(), static function () use ($limit): array {
            return Facility::query()
                ->active()
                ->with(['building:id,code,name', 'facilityType:id,name,slug,requires_approval', 'coverImage'])
                ->orderByDesc('capacity')
                ->limit(max($limit, 12))
                ->get()
                ->map(fn (Facility $facility): array => [
                    'id' => $facility->id,
                    'code' => $facility->code,
                    'name' => $facility->name,
                    'description' => $facility->description,
                    'amenities' => $facility->amenityItems(),
                    'capacity' => $facility->capacity,
                    'requires_approval' => (bool) ($facility->requires_approval ?? $facility->facilityType->requires_approval ?? true),
                    'building' => $facility->building?->only(['code', 'name']),
                    'type' => $facility->facilityType?->only(['name', 'slug']),
                    'cover_url' => $facility->coverImage?->publicUrl(),
                ])
                ->values()
                ->all();
        });

        return array_slice($rows, 0, max(0, $limit));
    }

    /**
     * Cache aturan efektif per fasilitas yang ikut terinvalidaasi saat Facility atau FacilityType berubah.
     *
     * @param  callable(): BookingRulesDto  $resolver
     */
    public function rememberFacilityRules(Facility $facility, callable $resolver): BookingRulesDto
    {
        $key = $this->facilityRulesKey((int) $facility->getKey());

        /** @var BookingRulesDto $rules */
        $rules = Cache::remember($key, $this->ttlSeconds(), $resolver);

        return $rules;
    }

    public function facilityRulesKey(int $facilityId): string
    {
        $version = (int) Cache::get(self::KEY_FACILITY_RULES_VERSION, 1);

        return sprintf('campusspace:rules:v%d:facility:%d', $version, $facilityId);
    }

    public function invalidateBuildings(): void
    {
        Cache::forget(self::KEY_BUILDINGS);
        Cache::forget(self::KEY_FEATURED_FACILITIES);
    }

    public function invalidateFacilityTypes(): void
    {
        Cache::forget(self::KEY_FACILITY_TYPES);
        Cache::forget(self::KEY_FEATURED_FACILITIES);
        $nextVersion = ((int) Cache::get(self::KEY_FACILITY_RULES_VERSION, 1)) + 1;
        Cache::forever(self::KEY_FACILITY_RULES_VERSION, $nextVersion);
    }

    public function invalidateFacility(int $facilityId): void
    {
        Cache::forget($this->facilityRulesKey($facilityId));
        Cache::forget(self::KEY_FEATURED_FACILITIES);
    }

    public function invalidateCanteenCatalog(): void
    {
        Cache::forget(self::KEY_CANTEENS);
    }

    private function ttlSeconds(): int
    {
        return max(10, (int) config('booking.cache_ttl_seconds', 300));
    }
}
