<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResolveCanteenBlackoutReservationRequest;
use App\Http\Requests\StoreCanteenBlackoutRequest;
use App\Models\Canteen;
use App\Models\CanteenBlackout;
use App\Models\Reservation;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\CanteenBlackoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CanteenBlackoutController extends Controller
{
    public function __construct(
        private readonly CanteenBlackoutService $blackouts,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * Jadwalkan tutup kantin dan beri tahu reservasi yang terdampak.
     */
    public function store(StoreCanteenBlackoutRequest $request, Canteen $canteen): RedirectResponse
    {
        Gate::authorize('manage-system');

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $blackout = $this->blackouts->create($canteen, $actor, [
            'title' => (string) $data['title'],
            'starts_at' => (string) $data['starts_at'],
            'ends_at' => (string) $data['ends_at'],
            'reason' => isset($data['reason']) ? (string) $data['reason'] : null,
        ]);

        $affectedCount = $this->blackouts->affectedReservations($blackout)->count();
        $summary = 'Jadwal tutup kantin berhasil ditambahkan.';

        if ($affectedCount > 0) {
            return back()->with(
                'warning',
                $summary." Terdapat {$affectedCount} reservasi meja aktif yang terdampak dan perlu ditinjau.",
            );
        }

        return back()->with('success', $summary);
    }

    /**
     * Hapus jadwal tutup kantin tanpa menghapus reservasi historis.
     */
    public function destroy(Request $request, Canteen $canteen, CanteenBlackout $blackout): RedirectResponse
    {
        Gate::authorize('manage-system');

        $this->assertBelongsToCanteen($canteen, $blackout);

        /** @var User $actor */
        $actor = $request->user();

        $this->audit->record('canteen_blackout.deleted', $blackout, $actor, [
            'title' => $blackout->title,
            'starts_at' => $blackout->getRawOriginal('starts_at'),
            'ends_at' => $blackout->getRawOriginal('ends_at'),
        ]);

        $blackout->delete();

        return back()->with('success', 'Jadwal tutup kantin berhasil dihapus.');
    }

    /**
     * Batalkan reservasi meja approved yang terdampak jadwal tutup.
     */
    public function resolve(
        ResolveCanteenBlackoutReservationRequest $request,
        Canteen $canteen,
        CanteenBlackout $blackout,
        Reservation $reservation,
    ): JsonResponse|RedirectResponse {
        Gate::authorize('manage-system');

        $this->assertBelongsToCanteen($canteen, $blackout);

        /** @var User $actor */
        $actor = $request->user();

        $resolved = $this->blackouts->resolveReservation(
            $blackout,
            $reservation,
            $actor,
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
            'Reservasi '.$resolved->code.' dibatalkan karena jadwal tutup kantin.',
        );
    }

    /**
     * Cegah akses lintas kantin lewat ID blackout pada URL.
     */
    private function assertBelongsToCanteen(Canteen $canteen, CanteenBlackout $blackout): void
    {
        abort_unless((int) $blackout->canteen_id === (int) $canteen->getKey(), 404);
    }
}
