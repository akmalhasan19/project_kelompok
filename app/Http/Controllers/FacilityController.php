<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\FacilityImage;
use App\Models\OperatingHour;
use App\Services\CatalogCacheService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FacilityController extends Controller
{
    /**
     * Katalog fasilitas publik.
     */
    public function index(Request $request, CatalogCacheService $catalogCache): Response
    {
        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'type' => (string) $request->input('type', ''),
            'building' => (string) $request->input('building', ''),
            'capacity' => (string) $request->input('capacity', ''),
        ];

        $query = Facility::query()
            ->active()
            ->with(['building', 'facilityType', 'coverImage']);

        if ($filters['q'] !== '') {
            $query->where(function (Builder $builder) use ($filters): void {
                $builder->where('name', 'like', '%'.$filters['q'].'%')
                    ->orWhere('code', 'like', '%'.$filters['q'].'%')
                    ->orWhere('description', 'like', '%'.$filters['q'].'%');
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

        $facilities = $query
            ->orderBy('name')
            ->paginate(9)
            ->withQueryString()
            ->through(fn (Facility $facility): array => [
                'id' => $facility->id,
                'code' => $facility->code,
                'name' => $facility->name,
                'description' => $facility->description,
                'capacity' => $facility->capacity,
                'requires_approval' => (bool) ($facility->requires_approval ?? $facility->facilityType?->requires_approval ?? true),
                'building' => $facility->building?->only(['code', 'name']),
                'type' => $facility->facilityType?->only(['name', 'slug']),
                'cover_url' => $facility->coverImage?->publicUrl(),
            ]);

        return Inertia::render('Facilities/Index', [
            'facilities' => $facilities,
            'filters' => $filters,
            'buildings' => $catalogCache->activeBuildings(),
            'types' => $catalogCache->activeFacilityTypes(),
            'canteens' => $catalogCache->activeCanteenCatalog(),
        ]);
    }

    /**
     * Detail fasilitas untuk guest.
     */
    public function show(int $facility): Response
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
            ],
        ]);
    }
}
