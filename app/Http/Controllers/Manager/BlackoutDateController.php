<?php

namespace App\Http\Controllers\Manager;

use App\Actions\Booking\ResolveBlackoutReservationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResolveBlackoutReservationRequest;
use App\Http\Requests\StoreBulkBlackoutDateRequest;
use App\Models\BlackoutDate;
use App\Models\Building;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\User;
use App\Services\BlackoutDateService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pengelolaan blackout fasilitas oleh Manager sesuai scope assignment dan Admin.
 */
class BlackoutDateController extends Controller
{
    private const LOCAL_TIMEZONE = 'Asia/Jakarta';

    public function index(Request $request, BlackoutDateService $service): Response
    {
        $user = $request->user();

        $assignedFacilities = Facility::query()
            ->manageableBy($user)
            ->with('building:id,name')
            ->orderBy('name')
            ->get(['id', 'building_id', 'code', 'name']);

        $assignedIds = $assignedFacilities->pluck('id')->all();

        $blackouts = BlackoutDate::query()
            ->whereIn('facility_id', $assignedIds === [] ? [-1] : $assignedIds)
            ->with(['facility:id,building_id,code,name', 'facility.building:id,name', 'creator:id,name'])
            ->latest('starts_at')
            ->paginate(15)
            ->withQueryString();

        $affected = $service->affectedReservationsByBlackout($blackouts->getCollection());

        $blackouts->through(fn (BlackoutDate $blackout): array => [
            'id' => $blackout->getKey(),
            'facility_id' => $blackout->facility_id,
            'facility_name' => $blackout->facility->name ?? 'Fasilitas',
            'building_name' => $blackout->facility?->building?->name,
            'title' => $blackout->title,
            'reason' => $blackout->reason,
            'starts_at_local' => $blackout->starts_at
                ->setTimezone(self::LOCAL_TIMEZONE)
                ->format('d M Y, H:i').' WIB',
            'ends_at_local' => $blackout->ends_at
                ->setTimezone(self::LOCAL_TIMEZONE)
                ->format('d M Y, H:i').' WIB',
            'created_by_name' => $blackout->creator->name ?? 'Sistem',
            'affected_reservations' => $service->affectedReservationRows(
                $affected[$blackout->getKey()] ?? collect(),
            ),
        ]);

        $buildingIds = $assignedFacilities->pluck('building_id')->filter()->unique()->values()->all();

        $buildings = Building::query()
            ->whereIn('id', $buildingIds === [] ? [-1] : $buildingIds)
            ->orderBy('name')
            ->get(['id', 'code', 'name'])
            ->map(fn (Building $building): array => [
                'id' => $building->getKey(),
                'code' => $building->code,
                'name' => $building->name,
            ])
            ->values()
            ->all();

        return Inertia::render('Manager/Blackouts', [
            'blackouts' => $blackouts,
            'assignedFacilities' => $assignedFacilities->map(fn (Facility $facility): array => [
                'id' => $facility->getKey(),
                'code' => $facility->code,
                'name' => $facility->name,
                'building' => $facility->building?->name,
            ])->values()->all(),
            'buildings' => $buildings,
        ]);
    }

    /**
     * Buat blackout untuk satu, beberapa, satu gedung, atau seluruh scope Manager.
     */
    public function store(StoreBulkBlackoutDateRequest $request, BlackoutDateService $service): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();
        $scope = (string) $validated['scope'];

        $this->authorizeExplicitTargets($scope, $validated);

        $facilities = $this->resolveFacilities($scope, $validated, $user);

        if ($facilities->isEmpty()) {
            throw ValidationException::withMessages([
                'scope' => 'Tidak ada fasilitas dalam scope yang dapat diblokir.',
            ]);
        }

        $result = $service->createBulk($facilities, $user, [
            'title' => (string) $validated['title'],
            'starts_at' => (string) $validated['starts_at'],
            'ends_at' => (string) $validated['ends_at'],
            'reason' => isset($validated['reason']) ? (string) $validated['reason'] : null,
        ]);

        $affectedCount = (int) $result['total_affected_reservations'];
        $summary = 'Blackout berhasil ditambahkan ke '.$result['created_count'].' fasilitas.';

        if ($affectedCount > 0) {
            return back()->with(
                'warning',
                $summary." Terdapat {$affectedCount} reservasi aktif yang terdampak dan perlu ditinjau.",
            );
        }

        return back()->with('success', $summary);
    }

    /**
     * Tindak lanjuti satu reservasi yang terdampak blackout fasilitas.
     */
    public function resolve(
        ResolveBlackoutReservationRequest $request,
        BlackoutDate $blackout,
        Reservation $reservation,
        ResolveBlackoutReservationAction $action,
    ): JsonResponse|RedirectResponse {
        $blackout->loadMissing('facility');

        Gate::authorize('manageCalendar', $blackout->facility);

        $reservation->loadMissing('facility');

        Gate::authorize('resolveBlackoutImpact', $reservation);

        $resolved = $action->execute(
            $blackout,
            $reservation,
            $request->user(),
            $request->validated('reason'),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'reservation' => [
                    'id' => $resolved->getKey(),
                    'code' => $resolved->code,
                    'status' => $resolved->status->value,
                ],
            ]);
        }

        return back()->with(
            'success',
            'Reservasi '.$resolved->code.' ditindaklanjuti karena terdampak blackout.',
        );
    }

    public function destroy(BlackoutDate $blackout): RedirectResponse
    {
        $blackout->loadMissing('facility');
        Gate::authorize('manageCalendar', $blackout->facility);

        $blackout->delete();

        return back()->with('success', 'Blackout berhasil dihapus.');
    }

    /**
     * Tolak lebih awal bila payload eksplisit menyertakan fasilitas di luar scope.
     *
     * @param  array<string, mixed>  $validated
     */
    private function authorizeExplicitTargets(string $scope, array $validated): void
    {
        $explicitIds = match ($scope) {
            'single' => [(int) $validated['facility_id']],
            'selected' => array_map('intval', (array) $validated['facility_ids']),
            default => [],
        };

        Facility::query()
            ->whereIn('id', $explicitIds)
            ->each(function (Facility $facility): void {
                Gate::authorize('manageCalendar', $facility);
            });
    }

    /**
     * Resolve target blackout selalu dari fasilitas yang dapat dikelola user.
     *
     * @param  array<string, mixed>  $validated
     * @return Collection<int, Facility>
     */
    private function resolveFacilities(string $scope, array $validated, User $user): Collection
    {
        $manageable = Facility::query()->manageableBy($user);

        return match ($scope) {
            'single' => (clone $manageable)->whereKey((int) $validated['facility_id'])->orderBy('name')->get(),
            'selected' => (clone $manageable)
                ->whereIn('id', array_map('intval', (array) $validated['facility_ids']))
                ->orderBy('name')
                ->get(),
            'building' => (clone $manageable)
                ->where('building_id', (int) $validated['building_id'])
                ->orderBy('name')
                ->get(),
            default => $manageable->orderBy('name')->get(),
        };
    }
}
