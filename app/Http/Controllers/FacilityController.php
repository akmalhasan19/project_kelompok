<?php

namespace App\Http\Controllers;

use App\Enums\FacilityAmenity;
use App\Models\Facility;
use App\Models\FacilityImage;
use App\Models\OperatingHour;
use App\Services\Availability\AvailabilityService;
use App\Services\BlackoutDateService;
use App\Services\CatalogCacheService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class FacilityController extends Controller
{
    private const LOCAL_TIMEZONE = 'Asia/Jakarta';

    /**     * Pilihan urutan katalog yang di-whitelist: nilai => [kolom, arah].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const SORT_OPTIONS = [
        'name' => ['name', 'asc'],
        'capacity_desc' => ['capacity', 'desc'],
        'capacity_asc' => ['capacity', 'asc'],
    ];

    /**
     * Katalog fasilitas publik.
     */
    public function index(
        Request $request,
        CatalogCacheService $catalogCache,
        AvailabilityService $availability,
    ): Response {
        $selectedAmenities = $this->parseAmenitiesFilter($request->input('amenities'));
        $sort = (string) $request->input('sort', 'name');
        if (! array_key_exists($sort, self::SORT_OPTIONS)) {
            $sort = 'name';
        }
        [$sortColumn, $sortDirection] = self::SORT_OPTIONS[$sort];
        $filters = [
            'q' => mb_substr(trim((string) $request->input('q', '')), 0, 60),
            'type' => (string) $request->input('type', ''),
            'building' => (string) $request->input('building', ''),
            'capacity' => (string) $request->input('capacity', ''),
            'amenities' => $selectedAmenities,
            'date' => (string) $request->input('date', ''),
            'starts_at' => (string) $request->input('starts_at', ''),
            'ends_at' => (string) $request->input('ends_at', ''),
            'participants' => (string) $request->input('participants', ''),
            'sort' => $sort,
        ];

        $search = $this->searchWindow($request);
        $window = $search['window'];

        $query = Facility::query()
            ->active()
            ->with(['building', 'facilityType', 'coverImage']);

        if ($filters['q'] !== '') {
            $pattern = $this->likePattern($filters['q']);

            $query->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(code) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        if ($filters['type'] !== '') {
            $query->whereHas('facilityType', fn ($type) => $type->where('slug', $filters['type']));
        }

        if ($filters['building'] !== '') {
            $query->whereHas('building', fn ($building) => $building->where('code', $filters['building']));
        }

        if ($filters['capacity'] !== '' && is_numeric($filters['capacity'])) {
            $query->where('capacity', '>=', (int) $filters['capacity']);
        }

        foreach ($selectedAmenities as $amenity) {
            $query->whereJsonContains('amenities', $amenity);
        }

        $availabilityProps = null;

        if ($window === null) {
            $facilities = $query
                ->orderBy($sortColumn, $sortDirection)
                ->orderBy('name')
                ->paginate(9)
                ->withQueryString()
                ->through(fn (Facility $facility): array => $this->facilityCardPayload($facility));

            if ($search['attempted']) {
                $availabilityProps = ['invalid' => true];
            }
        } else {
            $candidates = $query
                ->where('capacity', '>=', $window['participants'])
                ->where('capacity', '<=', $window['participants'] * 5)
                ->orderBy('name')
                ->get();

            $result = $availability->searchAvailableFacilities(
                $candidates,
                $window['date'],
                $window['starts_at'],
                $window['ends_at'],
                $window['participants'],
                $request->user(),
            );

            $facilities = Facility::query()
                ->active()
                ->with(['building:id,code,name', 'facilityType:id,name,slug,requires_approval', 'coverImage'])
                ->whereIn('id', $result['available_ids'])
                ->orderBy($sortColumn, $sortDirection)
                ->orderBy('name')
                ->paginate(9)
                ->withQueryString()
                ->through(fn (Facility $facility): array => $this->facilityCardPayload($facility));

            $availabilityProps = [
                'date' => $window['date'],
                'starts_at' => $window['starts_at'],
                'ends_at' => $window['ends_at'],
                'participants' => $window['participants'],
                'total_candidates' => $result['total_candidates'],
                'available_count' => $result['available_count'],
            ];
        }

        return Inertia::render('Facilities/Index', [
            'facilities' => $facilities,
            'filters' => $filters,
            'availability' => $availabilityProps,
            'buildings' => $catalogCache->activeBuildings(),
            'types' => $catalogCache->activeFacilityTypes(),
            'amenityOptions' => FacilityAmenity::options(),
            'canteens' => $catalogCache->activeCanteenCatalog(),
        ]);
    }

    /**
     * Detail fasilitas untuk guest.
     */
    public function show(int $facility, BlackoutDateService $blackoutService): Response
    {
        $timezone = (string) config('app.timezone');

        $model = Facility::query()
            ->active()
            ->with(['building', 'facilityType', 'images', 'operatingHours'])
            ->findOrFail($facility);

        $hours = OperatingHour::weeklyRows($model);

        return Inertia::render('Facilities/Show', [
            'facility' => [
                'id' => $model->id,
                'code' => $model->code,
                'name' => $model->name,
                'description' => $model->description,
                'amenities' => $model->amenityItems(),
                'capacity' => $model->capacity,
                'building' => $model->building?->only(['code', 'name', 'address']),
                'type' => $model->facilityType?->only(['name', 'slug']),
                'rules' => $model->resolvedRules(),
                'timezone' => $timezone,
                'images' => $model->images
                    ->map(fn (FacilityImage $image): array => [
                        'id' => $image->id,
                        'url' => $image->publicUrl(),
                        'alt_text' => $image->alt_text ?? $model->name,
                        'is_cover' => $image->is_cover,
                    ])
                    ->values()
                    ->all(),
                'hours' => $hours,
                'upcoming_blackouts' => $blackoutService->upcomingPublicForFacility($model),
            ],
        ]);
    }

    /**
     * Payload kartu fasilitas pada katalog.
     *
     * @return array{
     *     id: int,
     *     code: string,
     *     name: string,
     *     description: string|null,
     *     amenities: array<int, array{value: string, label: string}>,
     *     capacity: int,
     *     requires_approval: bool,
     *     building: array{code: string, name: string}|null,
     *     type: array{name: string, slug: string}|null,
     *     cover_url: string|null
     * }
     */
    private function facilityCardPayload(Facility $facility): array
    {
        return [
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
        ];
    }

    /**
     * Parse dan validasi window pencarian dari query string.
     *
     * @return array{
     *     attempted: bool,
     *     window: array{date: string, starts_at: string, ends_at: string, participants: int}|null
     * }
     */
    private function searchWindow(Request $request): array
    {
        $attempted = $request->filled('date')
            || $request->filled('starts_at')
            || $request->filled('ends_at')
            || $request->filled('participants');

        if (! $attempted) {
            return ['attempted' => false, 'window' => null];
        }

        $date = $this->validDateFilter($request->input('date'));
        $startsAt = $this->validTimeFilter($request->input('starts_at'));
        $endsAt = $this->validTimeFilter($request->input('ends_at'));
        $participants = $this->validParticipantsFilter($request->input('participants'));

        if ($date === null || $startsAt === null || $endsAt === null || $participants === null
            || strcmp($endsAt, $startsAt) <= 0) {
            return ['attempted' => true, 'window' => null];
        }

        return [
            'attempted' => true,
            'window' => [
                'date' => $date,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'participants' => $participants,
            ],
        ];
    }

    /**
     * Filter tanggal YYYY-MM-DD yang sah atau null.
     */
    private function validDateFilter(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $parsed = CarbonImmutable::createFromFormat('Y-m-d', $value, self::LOCAL_TIMEZONE);

            return $parsed instanceof CarbonImmutable && $parsed->format('Y-m-d') === $value ? $value : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Filter jam lokal `H:i` yang sah atau null.
     */
    private function validTimeFilter(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value)) {
            return null;
        }

        return $value;
    }

    /**
     * Filter jumlah peserta integer 1-1000 yang sah atau null.
     */
    private function validParticipantsFilter(mixed $value): ?int
    {
        if (is_int($value)) {
            $parsed = $value;
        } elseif (is_string($value) && $value !== '' && ctype_digit($value)) {
            $parsed = (int) $value;
        } else {
            return null;
        }

        return $parsed >= 1 && $parsed <= 1000 ? $parsed : null;
    }

    /**
     * Parse dan saring filter amenitas (mendukung array atau string dipisah koma).
     *
     * @return array<int, string>
     */
    private function parseAmenitiesFilter(mixed $raw): array
    {
        if (is_string($raw)) {
            $items = explode(',', $raw);
        } elseif (is_array($raw)) {
            $items = $raw;
        } else {
            return [];
        }

        $allowed = array_flip(FacilityAmenity::values());
        $result = [];

        foreach ($items as $item) {
            if (! is_scalar($item)) {
                continue;
            }

            $value = trim((string) $item);

            if ($value !== '' && isset($allowed[$value]) && ! in_array($value, $result, true)) {
                $result[] = $value;
            }
        }

        return $result;
    }

    /**
     * Pola LIKE dengan wildcard pengguna di-escape memakai karakter '!'.
     */
    private function likePattern(string $term): string
    {
        $escaped = str_replace(
            ['!', '%', '_'],
            ['!!', '!%', '!_'],
            mb_strtolower(trim($term)),
        );

        return '%'.$escaped.'%';
    }
}
