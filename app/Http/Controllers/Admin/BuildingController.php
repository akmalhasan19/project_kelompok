<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBuildingRequest;
use App\Http\Requests\Admin\UpdateBuildingRequest;
use App\Models\Building;
use App\Services\AuditLogService;
use App\Services\CatalogCacheService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BuildingController extends Controller
{
    public function __construct(
        private readonly CatalogCacheService $catalogCache,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * Daftar gedung untuk admin.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('manage-system');

        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'status' => (string) $request->input('status', ''),
        ];

        $query = Building::query()
            ->withCount([
                'facilities',
                'facilities as active_facilities_count' => fn ($query) => $query->where('is_active', true),
            ]);

        if ($filters['q'] !== '') {
            $query->where(function (Builder $builder) use ($filters): void {
                $builder->where('code', 'like', '%'.$filters['q'].'%')
                    ->orWhere('name', 'like', '%'.$filters['q'].'%')
                    ->orWhere('address', 'like', '%'.$filters['q'].'%');
            });
        }

        if ($filters['status'] === 'active') {
            $query->where('is_active', true);
        } elseif ($filters['status'] === 'archived') {
            $query->where('is_active', false);
        }

        $buildings = $query
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Building $building): array => $this->summary($building));

        return Inertia::render('Admin/Buildings/Index', [
            'buildings' => $buildings,
            'filters' => $filters,
        ]);
    }

    /**
     * Form pembuatan gedung.
     */
    public function create(): Response
    {
        Gate::authorize('manage-system');

        return Inertia::render('Admin/Buildings/Form', [
            'building' => null,
        ]);
    }

    /**
     * Simpan gedung baru.
     */
    public function store(StoreBuildingRequest $request): RedirectResponse
    {
        $data = [
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
        ];

        $building = Building::query()->create($data);

        $this->catalogCache->invalidateBuildings();
        $this->audit->record('building.created', $building, $request->user(), [], $this->auditValues($building));

        return redirect()
            ->route('admin.buildings.edit', $building)
            ->with('success', 'Gedung berhasil dibuat.');
    }

    /**
     * Form edit gedung.
     */
    public function edit(Building $building): Response
    {
        Gate::authorize('manage-system');

        return Inertia::render('Admin/Buildings/Form', [
            'building' => $this->summary($building),
        ]);
    }

    /**
     * Perbarui data gedung.
     */
    public function update(UpdateBuildingRequest $request, Building $building): RedirectResponse
    {
        $oldValues = $this->auditValues($building);

        $data = $request->validated();

        if (array_key_exists('is_active', $data)) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $building->fill($data);
        $building->save();

        $this->catalogCache->invalidateBuildings();
        $this->audit->record('building.updated', $building, $request->user(), $oldValues, $this->auditValues($building));

        return redirect()
            ->route('admin.buildings.edit', $building)
            ->with('success', 'Gedung berhasil diperbarui.');
    }

    /**
     * Arsipkan gedung tanpa menghapus gedung maupun fasilitasnya.
     */
    public function archive(Request $request, Building $building): RedirectResponse
    {
        Gate::authorize('manage-system');

        $oldValues = $this->auditValues($building);
        $name = $building->name;

        $building->forceFill(['is_active' => false])->save();

        $this->catalogCache->invalidateBuildings();
        $this->audit->record('building.archived', $building, $request->user(), $oldValues, $this->auditValues($building));

        return redirect()
            ->route('admin.buildings.index')
            ->with('success', "Gedung {$name} diarsipkan dan disembunyikan dari filter katalog publik.");
    }

    /**
     * Ringkasan gedung untuk tabel dan form admin.
     *
     * @return array<string, mixed>
     */
    private function summary(Building $building): array
    {
        return [
            'id' => $building->id,
            'code' => $building->code,
            'name' => $building->name,
            'address' => $building->address,
            'is_active' => (bool) $building->is_active,
            'facilities_count' => (int) $building->getAttribute('facilities_count'),
            'active_facilities_count' => (int) $building->getAttribute('active_facilities_count'),
        ];
    }

    /**
     * Nilai gedung untuk catatan audit.
     *
     * @return array<string, mixed>
     */
    private function auditValues(Building $building): array
    {
        return [
            'code' => $building->code,
            'name' => $building->name,
            'address' => $building->address,
            'is_active' => (bool) $building->is_active,
        ];
    }
}
