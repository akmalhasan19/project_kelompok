<?php

namespace App\Http\Controllers\Manager;

use App\Actions\Booking\ApproveReservationAction;
use App\Actions\Booking\RejectReservationAction;
use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ApproveReservationRequest;
use App\Http\Requests\RejectReservationRequest;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\ReservationStatusHistory;
use App\Services\Booking\NoShowPolicyService;
use App\Services\Booking\ReservationAttachmentService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Antrean approval/moderasi reservasi untuk Manager (sesuai scope fasilitas) dan Admin.
 */
class ReservationController extends Controller
{
    private const LOCAL_TIMEZONE = 'Asia/Jakarta';

    public function index(Request $request, NoShowPolicyService $noShowPolicy, ReservationAttachmentService $attachments): Response
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('Admin');

        $assignedFacilities = Facility::query()
            ->manageableBy($user)
            ->with('building:id,name')
            ->orderBy('name')
            ->get(['id', 'building_id', 'code', 'name', 'capacity']);

        $assignedIds = $assignedFacilities->pluck('id')->all();

        $rawStatus = $request->query('status', ReservationStatus::Pending->value);
        $statusFilter = is_string($rawStatus) && $rawStatus === 'all'
            ? 'all'
            : (is_string($rawStatus) && ReservationStatus::tryFrom($rawStatus) !== null
                ? $rawStatus
                : ReservationStatus::Pending->value);

        $facilityFilter = (int) $request->query('facility_id', 0);

        if ($facilityFilter > 0 && ! $isAdmin && ! in_array($facilityFilter, $assignedIds, true)) {
            abort(403, 'Anda tidak memiliki akses ke fasilitas tersebut.');
        }

        $dateFilter = $this->validDate($request->query('date'));

        $search = trim((string) $request->query('q', ''));

        $query = Reservation::query()
            ->with([
                'user:id,name,email,phone,nim_nip',
                'facility:id,building_id,code,name,capacity',
                'facility.building:id,name',
                'canteenTable:id,canteen_id,code,seat_count',
                'canteenTable.canteen:id,name',
                'timeSlot:id,label,start_time,end_time',
                'histories.actor:id,name',
            ])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderBy('starts_at');

        if (! $isAdmin) {
            $query->whereIn('facility_id', $assignedIds === [] ? [-1] : $assignedIds);
        }

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        if ($facilityFilter > 0) {
            $query->where('facility_id', $facilityFilter);
        }

        if ($dateFilter !== null) {
            $query->whereDate('service_date', $dateFilter);
        }

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('reservations.code', 'like', '%'.$search.'%')
                    ->orWhere('reservations.purpose', 'like', '%'.$search.'%')
                    ->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                        $userQuery->where('name', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%')
                            ->orWhere('nim_nip', 'like', '%'.$search.'%');
                    });
            });
        }

        $paginator = $query->paginate(15)->withQueryString();

        $recentCounts = $noShowPolicy->recentCountsForUsers(
            $paginator->getCollection()
                ->pluck('user_id')
                ->map(fn (mixed $id): int => (int) $id)
                ->values()
                ->all(),
        );

        $reservations = $paginator->through(
            fn (Reservation $reservation): array => $this->queueItemPayload(
                $reservation,
                $recentCounts[(int) $reservation->user_id] ?? 0,
                $attachments,
            ),
        );

        return Inertia::render('Manager/ReservationQueue', [
            'reservations' => $reservations,
            'assignedFacilities' => $assignedFacilities->map(fn (Facility $facility): array => [
                'id' => $facility->getKey(),
                'code' => $facility->code,
                'name' => $facility->name,
                'building' => $facility->building?->name,
            ])->values()->all(),
            'filters' => [
                'status' => $statusFilter,
                'facility_id' => $facilityFilter > 0 ? (string) $facilityFilter : '',
                'date' => $dateFilter ?? '',
                'q' => $search,
            ],
            'statusOptions' => array_merge(
                [['value' => 'all', 'label' => 'Semua status']],
                collect(ReservationStatus::cases())
                    ->map(fn (ReservationStatus $status): array => [
                        'value' => $status->value,
                        'label' => $status->label(),
                    ])
                    ->values()
                    ->all(),
            ),
        ]);
    }

    public function approve(
        ApproveReservationRequest $request,
        Reservation $reservation,
        ApproveReservationAction $action,
    ): JsonResponse|RedirectResponse {
        $reservation->loadMissing('facility');
        Gate::authorize('approve', $reservation);

        $approved = $action->execute(
            $reservation,
            $request->user(),
            $request->validated('notes'),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'reservation' => [
                    'id' => $approved->getKey(),
                    'code' => $approved->code,
                    'status' => $approved->status->value,
                ],
            ]);
        }

        return to_route('manager.reservations.index')
            ->with('success', 'Reservasi '.$approved->code.' berhasil disetujui.');
    }

    public function reject(
        RejectReservationRequest $request,
        Reservation $reservation,
        RejectReservationAction $action,
    ): JsonResponse|RedirectResponse {
        $reservation->loadMissing('facility');
        Gate::authorize('reject', $reservation);

        $rejected = $action->execute(
            $reservation,
            $request->user(),
            (string) $request->validated('reason'),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'reservation' => [
                    'id' => $rejected->getKey(),
                    'code' => $rejected->code,
                    'status' => $rejected->status->value,
                ],
            ]);
        }

        return to_route('manager.reservations.index')
            ->with('success', 'Reservasi '.$rejected->code.' telah ditolak.');
    }

    /**
     * @return array<string, mixed>
     */
    private function queueItemPayload(Reservation $reservation, int $recentNoShowCount, ReservationAttachmentService $attachments): array
    {
        $isRoom = $reservation->facility_id !== null;
        $startLocal = $reservation->starts_at?->setTimezone(self::LOCAL_TIMEZONE);
        $endLocal = $reservation->ends_at?->setTimezone(self::LOCAL_TIMEZONE);

        return [
            'id' => $reservation->getKey(),
            'code' => $reservation->code,
            'resource_type' => $isRoom ? 'interval' : 'table_slot',
            'resource_name' => $isRoom
                ? ($reservation->facility->name ?? 'Fasilitas')
                : sprintf(
                    '%s — Meja %s',
                    $reservation->canteenTable->canteen->name ?? 'Kantin',
                    $reservation->canteenTable->code ?? '-',
                ),
            'facility_capacity' => $isRoom ? $reservation->facility?->capacity : $reservation->canteenTable?->seat_count,
            'building' => $isRoom ? $reservation->facility?->building?->name : null,
            'user' => [
                'name' => $reservation->user->name ?? 'Pengguna',
                'email' => $reservation->user->email ?? '',
                'phone' => $reservation->contact_phone ?? $reservation->user?->phone,
                'nim_nip' => $reservation->user?->nim_nip,
                'recent_no_show_count' => $recentNoShowCount,
            ],
            'service_date_label' => $startLocal?->format('d M Y') ?? '—',
            'time_range_label' => $startLocal && $endLocal
                ? $startLocal->format('H:i').'–'.$endLocal->format('H:i').' WIB'
                : '—',
            'participant_count' => $reservation->participant_count,
            'purpose' => $reservation->purpose,
            'attachment' => $attachments->metadataPayload($reservation),
            'status' => $reservation->status->value,
            'status_label' => $reservation->status->label(),
            'expires_at_local' => $reservation->expires_at !== null
                ? $reservation->expires_at->setTimezone(self::LOCAL_TIMEZONE)->format('d M Y, H:i').' WIB'
                : null,
            'rejection_reason' => $reservation->rejection_reason,
            'histories_count' => $reservation->histories->count(),
            'latest_history' => $reservation->histories->last() instanceof ReservationStatusHistory
                ? [
                    'actor_name' => $reservation->histories->last()->actor->name ?? 'Sistem',
                    'reason' => $reservation->histories->last()->reason,
                ]
                : null,
        ];
    }

    private function validDate(mixed $value): ?string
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
}
