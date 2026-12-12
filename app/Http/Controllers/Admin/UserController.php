<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetUserCooldownRequest;
use App\Http\Requests\Admin\UpdateUserRoleAssignmentRequest;
use App\Models\Facility;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\Booking\NoShowPolicyService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;

/**
 * Manajemen pengguna untuk Admin: role terbatas dan penugasan manager
 * ke fasilitas. Akun Admin bersifat read-only di halaman ini.
 */
class UserController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly NoShowPolicyService $noShowPolicy,
    ) {}

    /**
     * Daftar pengguna dengan pencarian nama/email/NIM.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('q', ''));

        $query = User::query()
            ->with('roles')
            ->withCount(['managedFacilities', 'assignedCanteens'])
            ->orderBy('name');

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('nim_nip', 'like', '%'.$search.'%');
            });
        }

        $paginator = $query->paginate(15)->withQueryString();

        $noShowSummaries = $this->noShowPolicy->summariesForUsers(
            $paginator->getCollection()
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->values()
                ->all(),
        );

        $users = $paginator->through(
            fn (User $user): array => $this->summary(
                $user,
                $noShowSummaries[(int) $user->getKey()] ?? null,
            ),
        );

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'filters' => [
                'q' => $search,
            ],
        ]);
    }

    /**
     * Form perubahan role dan penugasan fasilitas untuk satu pengguna.
     */
    public function edit(User $user): Response
    {
        $user->load(['roles', 'managedFacilities', 'assignedCanteens']);

        $isReadOnly = $user->hasRole('Admin');

        return Inertia::render('Admin/Users/Form', [
            'user' => $this->summary($user),
            'facilities' => Facility::query()
                ->with('building:id,name')
                ->orderBy('name')
                ->get(['id', 'building_id', 'code', 'name', 'is_active'])
                ->map(fn (Facility $facility): array => [
                    'id' => $facility->getKey(),
                    'code' => $facility->code,
                    'name' => $facility->name,
                    'building' => $facility->building?->name,
                    'is_active' => (bool) $facility->is_active,
                ])
                ->values()
                ->all(),
            'managedFacilityIds' => $user->managedFacilities
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->values()
                ->all(),
            'assignedCanteenIds' => $user->assignedCanteens
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->values()
                ->all(),
            'isReadOnly' => $isReadOnly,
            'noShowStatus' => $this->noShowPolicy->evaluate($user),
        ]);
    }

    /**
     * Perbarui role dan pivot penugasan secara transaksional, lalu catat audit.
     */
    public function update(UpdateUserRoleAssignmentRequest $request, User $user): RedirectResponse
    {
        if ($user->hasRole('Admin')) {
            abort(403, 'Akun Admin bersifat read-only dan tidak dapat diubah lewat halaman pengguna.');
        }

        $validated = $request->validated();
        $role = (string) $validated['role'];
        $facilityIds = $this->normalizeIds($validated['facility_ids'] ?? []);

        $oldFacilityIds = $user->managedFacilities()->pluck('facilities.id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
        $oldCanteenIds = $user->assignedCanteens()->pluck('canteens.id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
        $oldRole = $user->getRoleNames()->first();

        $newFacilityIds = $role === 'Manager' ? $facilityIds : [];
        $newCanteenIds = $role === 'CanteenStaff' ? $oldCanteenIds : [];

        $oldValues = [
            'role' => $oldRole,
            'facility_ids' => $oldFacilityIds,
            'canteen_ids' => $oldCanteenIds,
        ];
        $newValues = [
            'role' => $role,
            'facility_ids' => $newFacilityIds,
            'canteen_ids' => $newCanteenIds,
        ];

        DB::transaction(function () use ($request, $user, $role, $facilityIds, $oldValues, $newValues): void {
            $user->syncRoles([$role]);

            if ($role === 'Manager') {
                $user->managedFacilities()->sync($facilityIds);
            } else {
                $user->managedFacilities()->detach();
            }

            // Pivot kantin hanya dipertahankan untuk role pasangannya;
            // untuk CanteenStaff penugasan tetap dikelola form kantin.
            if ($role !== 'CanteenStaff') {
                $user->assignedCanteens()->detach();
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $this->audit->record(
                'user.role_updated',
                $user,
                $request->user(),
                $oldValues,
                $newValues,
            );
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Role dan penugasan pengguna berhasil diperbarui.');
    }

    /**
     * Bebaskan cooldown no-show pengguna dan catat audit trail.
     */
    public function resetCooldown(ResetUserCooldownRequest $request, User $user): RedirectResponse
    {
        if ($user->hasRole('Admin')) {
            abort(403, 'Cooldown akun Admin tidak dapat direset.');
        }

        $this->noShowPolicy->resetCooldown(
            $user,
            $request->user(),
            $request->validated('reason'),
        );

        return back()->with('success', 'Cooldown no-show pengguna berhasil direset. Hitungan no-show dimulai dari sekarang.');
    }

    /**
     * Ringkasan pengguna untuk tabel dan form admin.
     *
     * @param  array{recent_no_show_count: int, is_restricted: bool}|null  $noShowSummary
     * @return array<string, mixed>
     */
    private function summary(User $user, ?array $noShowSummary = null): array
    {
        $roles = $user->getRoleNames()->values()->all();
        $isAdmin = $user->hasRole('Admin');

        return [
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'nim_nip' => $user->nim_nip,
            'phone' => $user->phone,
            'role' => $roles[0] ?? null,
            'roles' => $roles,
            'is_admin' => $isAdmin,
            'recent_no_show_count' => $noShowSummary['recent_no_show_count'] ?? 0,
            'is_restricted' => ($noShowSummary['is_restricted'] ?? false) && ! $isAdmin,
            'managed_facilities_count' => (int) $user->getAttribute('managed_facilities_count'),
            'assigned_canteens_count' => (int) $user->getAttribute('assigned_canteens_count'),
        ];
    }

    /**
     * Normalkan daftar id dari input validator menjadi daftar int unik.
     *
     * @return array<int, int>
     */
    private function normalizeIds(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $ids = [];

        foreach ($value as $item) {
            $ids[] = (int) $item;
        }

        return array_values(array_unique($ids));
    }
}
