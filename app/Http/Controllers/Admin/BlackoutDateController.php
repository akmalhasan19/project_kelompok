<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Booking\ResolveBlackoutReservationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\BlackoutDateRequest;
use App\Http\Requests\ResolveBlackoutReservationRequest;
use App\Models\BlackoutDate;
use App\Models\Facility;
use App\Models\Reservation;
use App\Services\BlackoutDateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class BlackoutDateController extends Controller
{
    /**
     * Tambahkan blackout baru pada fasilitas.
     */
    public function store(
        BlackoutDateRequest $request,
        Facility $facility,
        BlackoutDateService $service,
    ): RedirectResponse {
        Gate::authorize('manageCalendar', $facility);

        $data = $request->validated();

        $blackout = $service->create($facility, $request->user(), [
            'title' => (string) $data['title'],
            'starts_at' => (string) $data['starts_at'],
            'ends_at' => (string) $data['ends_at'],
            'reason' => isset($data['reason']) ? (string) $data['reason'] : null,
        ]);

        $affectedCount = $service->affectedReservations($blackout)->count();

        if ($affectedCount > 0) {
            return back()->with(
                'warning',
                "Blackout ditambahkan. Terdapat {$affectedCount} reservasi aktif yang beririsan dan perlu ditinjau.",
            );
        }

        return back()->with('success', 'Blackout berhasil ditambahkan.');
    }

    /**
     * Tindak lanjuti satu reservasi yang terdampak blackout fasilitas.
     */
    public function resolve(
        ResolveBlackoutReservationRequest $request,
        Facility $facility,
        BlackoutDate $blackout,
        Reservation $reservation,
        ResolveBlackoutReservationAction $action,
    ): JsonResponse|RedirectResponse {
        abort_unless((int) $blackout->facility_id === (int) $facility->getKey(), 404);

        Gate::authorize('manageCalendar', $facility);

        $blackout->loadMissing('facility');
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

    /**
     * Hapus blackout fasilitas.
     */
    public function destroy(Facility $facility, BlackoutDate $blackout): RedirectResponse
    {
        Gate::authorize('manageCalendar', $facility);

        abort_unless($blackout->facility_id === $facility->id, 404);

        $blackout->delete();

        return back()->with('success', 'Blackout dihapus.');
    }
}
