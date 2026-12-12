<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFacilityTypeRequest;
use App\Http\Requests\Admin\UpdateFacilityTypeRequest;
use App\Models\FacilityType;
use App\Services\AuditLogService;
use App\Services\CatalogCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class FacilityTypeController extends Controller
{
    public function __construct(
        private readonly CatalogCacheService $catalogCache,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * Daftar tipe fasilitas untuk admin.
     */
    public function index(): Response
    {
        Gate::authorize('manage-system');

        $facilityTypes = FacilityType::query()
            ->withCount('facilities')
            ->orderBy('name')
            ->get()
            ->map(fn (FacilityType $facilityType): array => $this->summary($facilityType))
            ->all();

        return Inertia::render('Admin/FacilityTypes/Index', [
            'facilityTypes' => $facilityTypes,
        ]);
    }

    /**
     * Form pembuatan tipe fasilitas.
     */
    public function create(): Response
    {
        Gate::authorize('manage-system');

        return Inertia::render('Admin/FacilityTypes/Form', [
            'facilityType' => null,
            'defaults' => $this->defaults(),
        ]);
    }

    /**
     * Simpan tipe fasilitas baru.
     */
    public function store(StoreFacilityTypeRequest $request): RedirectResponse
    {
        $data = [
            ...$request->validated(),
            'booking_strategy' => FacilityType::STRATEGY_INTERVAL,
            'requires_approval' => $request->boolean('requires_approval'),
            'requires_attachment' => $request->boolean('requires_attachment'),
            'is_active' => $request->boolean('is_active', true),
        ];

        $facilityType = FacilityType::query()->create($data);

        $this->catalogCache->invalidateFacilityTypes();
        $this->audit->record('facility_type.created', $facilityType, $request->user(), [], $this->auditValues($facilityType));

        return redirect()
            ->route('admin.facility-types.edit', $facilityType)
            ->with('success', 'Tipe fasilitas berhasil dibuat.');
    }

    /**
     * Form edit tipe fasilitas.
     */
    public function edit(FacilityType $facilityType): Response
    {
        Gate::authorize('manage-system');

        return Inertia::render('Admin/FacilityTypes/Form', [
            'facilityType' => $this->summary($facilityType),
            'defaults' => $this->defaults(),
        ]);
    }

    /**
     * Perbarui data tipe fasilitas.
     */
    public function update(UpdateFacilityTypeRequest $request, FacilityType $facilityType): RedirectResponse
    {
        $oldValues = $this->auditValues($facilityType);

        $data = $request->validated();

        if (array_key_exists('requires_approval', $data)) {
            $data['requires_approval'] = $request->boolean('requires_approval');
        }

        if (array_key_exists('requires_attachment', $data)) {
            $data['requires_attachment'] = $request->boolean('requires_attachment');
        }

        if (array_key_exists('is_active', $data)) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $facilityType->fill($data);
        $facilityType->save();

        $this->catalogCache->invalidateFacilityTypes();
        $this->audit->record('facility_type.updated', $facilityType, $request->user(), $oldValues, $this->auditValues($facilityType));

        return redirect()
            ->route('admin.facility-types.edit', $facilityType)
            ->with('success', 'Tipe fasilitas berhasil diperbarui.');
    }

    /**
     * Arsipkan tipe fasilitas tanpa menghapus tipe maupun fasilitasnya.
     */
    public function archive(Request $request, FacilityType $facilityType): RedirectResponse
    {
        Gate::authorize('manage-system');

        $oldValues = $this->auditValues($facilityType);
        $name = $facilityType->name;

        $facilityType->forceFill(['is_active' => false])->save();

        $this->catalogCache->invalidateFacilityTypes();
        $this->audit->record('facility_type.archived', $facilityType, $request->user(), $oldValues, $this->auditValues($facilityType));

        return redirect()
            ->route('admin.facility-types.index')
            ->with('success', "Tipe fasilitas {$name} diarsipkan dan disembunyikan dari filter katalog publik.");
    }

    /**
     * Ringkasan tipe fasilitas untuk tabel dan form admin.
     *
     * @return array<string, mixed>
     */
    private function summary(FacilityType $facilityType): array
    {
        return [
            'id' => $facilityType->id,
            'name' => $facilityType->name,
            'slug' => $facilityType->slug,
            'booking_strategy' => $facilityType->booking_strategy,
            'default_buffer_minutes' => (int) $facilityType->default_buffer_minutes,
            'default_min_duration_minutes' => (int) $facilityType->default_min_duration_minutes,
            'default_max_duration_minutes' => (int) $facilityType->default_max_duration_minutes,
            'default_min_notice_hours' => (int) $facilityType->default_min_notice_hours,
            'default_max_advance_days' => (int) $facilityType->default_max_advance_days,
            'default_weekly_quota' => (int) $facilityType->default_weekly_quota,
            'requires_approval' => (bool) $facilityType->requires_approval,
            'requires_attachment' => (bool) $facilityType->requires_attachment,
            'is_active' => (bool) $facilityType->is_active,
            'facilities_count' => (int) $facilityType->getAttribute('facilities_count'),
        ];
    }

    /**
     * Nilai tipe fasilitas untuk catatan audit.
     *
     * @return array<string, mixed>
     */
    private function auditValues(FacilityType $facilityType): array
    {
        return [
            'name' => $facilityType->name,
            'slug' => $facilityType->slug,
            'booking_strategy' => $facilityType->booking_strategy,
            'default_buffer_minutes' => (int) $facilityType->default_buffer_minutes,
            'default_min_duration_minutes' => (int) $facilityType->default_min_duration_minutes,
            'default_max_duration_minutes' => (int) $facilityType->default_max_duration_minutes,
            'default_min_notice_hours' => (int) $facilityType->default_min_notice_hours,
            'default_max_advance_days' => (int) $facilityType->default_max_advance_days,
            'default_weekly_quota' => (int) $facilityType->default_weekly_quota,
            'requires_approval' => (bool) $facilityType->requires_approval,
            'requires_attachment' => (bool) $facilityType->requires_attachment,
            'is_active' => (bool) $facilityType->is_active,
        ];
    }

    /**
     * Nilai awal form tipe fasilitas.
     *
     * @return array<string, mixed>
     */
    private function defaults(): array
    {
        return [
            'default_buffer_minutes' => 15,
            'default_min_duration_minutes' => 30,
            'default_max_duration_minutes' => 240,
            'default_min_notice_hours' => 2,
            'default_max_advance_days' => 14,
            'default_weekly_quota' => 3,
            'requires_approval' => true,
            'requires_attachment' => false,
            'is_active' => true,
        ];
    }
}
