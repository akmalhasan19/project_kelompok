<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FacilityAmenity;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFacilityRequest;
use App\Http\Requests\UpdateFacilityRequest;
use App\Models\Building;
use App\Models\Facility;
use App\Models\FacilityImage;
use App\Models\FacilityType;
use App\Models\OperatingHour;
use App\Services\BlackoutDateService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class FacilityController extends Controller
{
    /**
     * Daftar fasilitas untuk admin.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Facility::class);

        $filters = [
            'q' => mb_substr(trim((string) $request->input('q', '')), 0, 60),
            'type' => (string) $request->input('type', ''),
            'building' => (string) $request->input('building', ''),
            'status' => (string) $request->input('status', ''),
        ];

        $query = Facility::query()->with(['building', 'facilityType', 'coverImage']);

        if ($filters['q'] !== '') {
            $pattern = $this->likePattern($filters['q']);

            $query->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(code) LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        if ($filters['type'] !== '') {
            $query->whereHas('facilityType', fn ($type) => $type->where('slug', $filters['type']));
        }

        if ($filters['building'] !== '') {
            $query->whereHas('building', fn ($building) => $building->where('code', $filters['building']));
        }

        if ($filters['status'] === 'active') {
            $query->where('is_active', true);
        } elseif ($filters['status'] === 'archived') {
            $query->where('is_active', false);
        }

        $facilities = $query
            ->orderBy('building_id')
            ->orderBy('code')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Facility $facility): array => $this->summary($facility));

        return Inertia::render('Admin/Facilities/Index', [
            'facilities' => $facilities,
            'filters' => $filters,
            'buildings' => $this->buildingOptions(),
            'types' => $this->typeOptions(),
        ]);
    }

    /**
     * Form pembuatan fasilitas.
     */
    public function create(): Response
    {
        Gate::authorize('create', Facility::class);

        return Inertia::render('Admin/Facilities/Form', [
            'facility' => null,
            'buildings' => $this->buildingOptions(),
            'types' => $this->typeOptions(),
            'hours' => [],
            'blackouts' => [],
            'images' => [],
            'amenityOptions' => FacilityAmenity::options(),
        ]);
    }

    /**
     * Simpan fasilitas baru.
     */
    public function store(StoreFacilityRequest $request): RedirectResponse
    {
        $facility = Facility::query()->create([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.facilities.edit', $facility)
            ->with('success', 'Fasilitas berhasil dibuat. Lengkapi jam operasional dan gambar di bawah.');
    }

    /**
     * Form edit fasilitas beserta jam, blackout, dan gambar.
     */
    public function edit(Facility $facility, BlackoutDateService $blackouts): Response
    {
        Gate::authorize('update', $facility);

        $facility->loadMissing(['building', 'facilityType', 'images', 'operatingHours', 'blackouts']);

        return Inertia::render('Admin/Facilities/Form', [
            'facility' => $this->detail($facility),
            'buildings' => $this->buildingOptions(),
            'types' => $this->typeOptions(),
            'hours' => $this->hourRows($facility),
            'blackouts' => $this->blackoutRows($facility, $blackouts),
            'images' => $this->imageRows($facility),
            'amenityOptions' => FacilityAmenity::options(),
        ]);
    }

    /**
     * Perbarui data dasar fasilitas.
     */
    public function update(UpdateFacilityRequest $request, Facility $facility): RedirectResponse
    {
        $facility->fill($request->validated());
        $facility->save();

        return redirect()
            ->route('admin.facilities.edit', $facility)
            ->with('success', 'Fasilitas berhasil diperbarui.');
    }

    /**
     * Arsipkan fasilitas tanpa menghapus riwayat relasinya.
     */
    public function archive(Facility $facility): RedirectResponse
    {
        Gate::authorize('delete', $facility);

        $name = $facility->name;
        $facility->forceFill(['is_active' => false])->save();

        return redirect()
            ->route('admin.facilities.index')
            ->with('success', "Fasilitas {$name} diarsipkan dan disembunyikan dari katalog publik.");
    }

    /**
     * Ringkasan fasilitas untuk tabel admin.
     *
     * @return array<string, mixed>
     */
    private function summary(Facility $facility): array
    {
        return [
            'id' => $facility->id,
            'code' => $facility->code,
            'name' => $facility->name,
            'capacity' => $facility->capacity,
            'is_active' => $facility->is_active,
            'requires_attachment' => $facility->requires_attachment,
            'building' => $facility->building?->only(['code', 'name']),
            'type' => $facility->facilityType?->only(['name', 'slug']),
            'cover_url' => $facility->coverImage?->publicUrl(),
        ];
    }

    /**
     * Detail fasilitas untuk form edit.
     *
     * @return array<string, mixed>
     */
    private function detail(Facility $facility): array
    {
        return [
            'id' => $facility->id,
            'building_id' => $facility->building_id,
            'facility_type_id' => $facility->facility_type_id,
            'code' => $facility->code,
            'name' => $facility->name,
            'description' => $facility->description,
            'amenities' => $facility->amenities ?? [],
            'capacity' => $facility->capacity,
            'buffer_minutes' => $facility->buffer_minutes,
            'min_duration_minutes' => $facility->min_duration_minutes,
            'max_duration_minutes' => $facility->max_duration_minutes,
            'min_notice_hours' => $facility->min_notice_hours,
            'max_advance_days' => $facility->max_advance_days,
            'weekly_quota' => $facility->weekly_quota,
            'requires_approval' => $facility->requires_approval,
            'requires_attachment' => $facility->requires_attachment,
            'is_active' => $facility->is_active,
            'rules' => $facility->resolvedRules(),
            'building' => $facility->building?->only(['code', 'name']),
            'type' => $facility->facilityType
                ? [
                    ...$facility->facilityType->only(['name', 'slug']),
                    'requires_approval' => $facility->facilityType->requires_approval,
                    'requires_attachment' => $facility->facilityType->requires_attachment,
                ]
                : null,
        ];
    }

    /**
     * Baris jam operasional (selalu tujuh hari).
     *
     * @return array<int, array<string, mixed>>
     */
    private function hourRows(Facility $facility): array
    {
        return OperatingHour::weeklyRows($facility);
    }

    /**
     * Baris blackout fasilitas.
     *
     * @return array<int, array<string, mixed>>
     */
    private function blackoutRows(Facility $facility, BlackoutDateService $service): array
    {
        $timezone = (string) config('app.timezone');
        $affected = $service->affectedReservationsByBlackout($facility->blackouts);
        $rows = [];

        foreach ($facility->blackouts as $blackout) {
            $rows[] = [
                'id' => $blackout->id,
                'title' => $blackout->title,
                'reason' => $blackout->reason,
                'starts_at' => $blackout->starts_at->toIso8601String(),
                'ends_at' => $blackout->ends_at->toIso8601String(),
                'starts_at_local' => $blackout->starts_at->copy()->timezone($timezone)->format('d M Y H:i'),
                'ends_at_local' => $blackout->ends_at->copy()->timezone($timezone)->format('d M Y H:i'),
                'affected_reservations' => $service->affectedReservationRows(
                    $affected[$blackout->getKey()] ?? collect(),
                ),
            ];
        }

        return $rows;
    }

    /**
     * Baris gambar fasilitas.
     *
     * @return array<int, array<string, mixed>>
     */
    private function imageRows(Facility $facility): array
    {
        return $facility->images
            ->map(fn (FacilityImage $image): array => [
                'id' => $image->id,
                'url' => $image->publicUrl(),
                'alt_text' => $image->alt_text,
                'sort_order' => $image->sort_order,
                'is_cover' => $image->is_cover,
            ])
            ->values()
            ->all();
    }

    /**
     * Pilihan gedung aktif.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildingOptions(): array
    {
        return Building::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'code', 'name'])
            ->map(fn (Building $building): array => $building->only(['id', 'code', 'name']))
            ->all();
    }

    /**
     * Pilihan tipe fasilitas beserta aturan default.
     *
     * @return array<int, array<string, mixed>>
     */
    private function typeOptions(): array
    {
        return FacilityType::query()
            ->active()
            ->orderBy('name')
            ->get()
            ->map(fn (FacilityType $type): array => [
                ...$type->only(['id', 'name', 'slug']),
                'default_buffer_minutes' => $type->default_buffer_minutes,
                'default_min_duration_minutes' => $type->default_min_duration_minutes,
                'default_max_duration_minutes' => $type->default_max_duration_minutes,
                'default_min_notice_hours' => $type->default_min_notice_hours,
                'default_max_advance_days' => $type->default_max_advance_days,
                'default_weekly_quota' => $type->default_weekly_quota,
                'requires_approval' => $type->requires_approval,
                'requires_attachment' => $type->requires_attachment,
            ])
            ->all();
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
