<?php

namespace App\Http\Controllers;

use App\Actions\Booking\CancelReservationAction;
use App\Actions\Booking\CheckInReservationAction;
use App\Actions\Booking\CompleteReservationAction;
use App\Actions\Booking\CreateIntervalReservationAction;
use App\Actions\Booking\CreateTableSlotReservationAction;
use App\Actions\Booking\RescheduleReservationAction;
use App\Enums\ReservationStatus;
use App\Http\Requests\CancelReservationRequest;
use App\Http\Requests\CreateReservationRequest;
use App\Http\Requests\RescheduleReservationRequest;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\ReservationStatusHistory;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Availability\AvailabilityService;
use App\Services\Availability\BookingRulesDto;
use App\Services\Availability\RuleResolver;
use App\Services\Booking\CanteenQrPayloadService;
use App\Services\Booking\ConsecutiveSlotResolver;
use App\Services\Booking\NoShowPolicyService;
use App\Services\Booking\ReservationAttachmentService;
use App\Services\Booking\RoomApprovalPassService;
use App\Services\Booking\UserBookingSummaryService;
use App\Services\Calendar\ReservationCalendarService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Controller tipis untuk alur booking user: katalog wizard, riwayat, detail, dan pembatalan.
 *
 * Seluruh penulisan status dan transaksi berjalan di Action/Service.
 */
class BookingController extends Controller
{
    private const LOCAL_TIMEZONE = 'Asia/Jakarta';

    /**
     * Daftar riwayat reservasi milik pengguna yang sedang login.
     */
    public function index(
        Request $request,
        CancelReservationAction $cancelAction,
        CheckInReservationAction $checkInAction,
        CompleteReservationAction $completeAction,
        RescheduleReservationAction $rescheduleAction,
        UserBookingSummaryService $summaryService,
        NoShowPolicyService $noShowPolicy,
    ): Response {
        $user = $request->user();
        $statusFilter = $this->validStatusFilter($request->query('status'));
        $fromFilter = $this->validDateFilter($request->query('from'));
        $toFilter = $this->validDateFilter($request->query('to'));

        $baseRelations = [
            'facility:id,building_id,code,name,capacity',
            'facility.building:id,name',
            'facility.coverImage',
            'canteenTable:id,canteen_id,code,seat_count,zone',
            'canteenTable.canteen:id,code,name,location,no_show_grace_minutes',
            'timeSlot:id,label,start_time,end_time',
        ];

        $query = Reservation::query()
            ->where('user_id', $user->getKey())
            ->with($baseRelations)
            ->latest('starts_at');

        if ($statusFilter !== null) {
            $query->where('status', $statusFilter);
        }

        if ($fromFilter !== null) {
            $query->whereDate('service_date', '>=', $fromFilter);
        }

        if ($toFilter !== null) {
            $query->whereDate('service_date', '<=', $toFilter);
        }

        $reservations = $query
            ->paginate(15)
            ->withQueryString()
            ->through(function (Reservation $reservation) use ($user, $cancelAction, $checkInAction, $completeAction, $rescheduleAction): array {
                $payload = $this->summaryPayload($reservation);
                $cancelCheck = $cancelAction->canCancel($reservation, $user);
                $checkInCheck = $checkInAction->canCheckIn($reservation);
                $completeCheck = $completeAction->canComplete($reservation);
                $rescheduleCheck = $rescheduleAction->canReschedule($reservation);

                return array_merge($payload, [
                    'can_cancel' => $user->can('cancel', $reservation) && $cancelCheck['allowed'],
                    'can_check_in' => $user->can('checkIn', $reservation) && $checkInCheck['allowed'],
                    'can_complete' => $user->can('complete', $reservation) && $completeCheck['allowed'],
                    'can_reschedule' => $user->can('reschedule', $reservation) && $rescheduleCheck['allowed'],
                    'has_qr_pass' => $this->hasQrPass($reservation),
                ]);
            });

        $rawCounts = $summaryService->statusCounts($user);

        $statusCounts = [
            'all' => array_sum($rawCounts),
            ReservationStatus::Pending->value => $rawCounts[ReservationStatus::Pending->value] ?? 0,
            ReservationStatus::Approved->value => $rawCounts[ReservationStatus::Approved->value] ?? 0,
            ReservationStatus::CheckedIn->value => $rawCounts[ReservationStatus::CheckedIn->value] ?? 0,
            ReservationStatus::Completed->value => $rawCounts[ReservationStatus::Completed->value] ?? 0,
            ReservationStatus::Cancelled->value => $rawCounts[ReservationStatus::Cancelled->value] ?? 0,
            ReservationStatus::Rejected->value => $rawCounts[ReservationStatus::Rejected->value] ?? 0,
            ReservationStatus::Expired->value => $rawCounts[ReservationStatus::Expired->value] ?? 0,
            ReservationStatus::NoShow->value => $rawCounts[ReservationStatus::NoShow->value] ?? 0,
        ];

        $summary = $summaryService->forUser($user);

        return Inertia::render('Bookings/Index', [
            'reservations' => $reservations,
            'filters' => [
                'status' => $statusFilter ?? '',
                'from' => $fromFilter ?? '',
                'to' => $toFilter ?? '',
            ],
            'statusOptions' => collect(ReservationStatus::cases())
                ->map(fn (ReservationStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ])
                ->values()
                ->all(),
            'summary' => [
                'status_counts' => $statusCounts,
                'active_count' => $summary['weekly_active_count'],
                'weekly_quota_limit' => $summary['weekly_quota_limit'],
                'pending_count' => $statusCounts[ReservationStatus::Pending->value],
                'approved_count' => $summary['approved_count'],
                'checked_in_count' => $summary['checked_in_count'],
                'nearest_reservation' => $summary['nearest_reservation'],
            ],
            'noShowStatus' => $noShowPolicy->evaluate($user),
        ]);
    }

    /**
     * Wizard booking ruangan (`interval`) atau kantin (`table_slot`).
     */
    public function create(
        Request $request,
        AvailabilityService $availability,
        RuleResolver $ruleResolver,
        NoShowPolicyService $noShowPolicy,
    ): Response {
        $resourceType = (string) $request->query('resource_type', 'interval');
        $defaultDate = CarbonImmutable::now(self::LOCAL_TIMEZONE)->addDay()->toDateString();
        $serviceDate = $this->validDateFilter($request->query('date')) ?? $defaultDate;

        if ($resourceType === 'table_slot') {
            return $this->createCanteen($request, $availability, $serviceDate, $noShowPolicy);
        }

        $facilities = Facility::query()
            ->active()
            ->with(['building:id,name,address', 'facilityType'])
            ->orderBy('name')
            ->get();

        $requestedId = (int) ($request->query('facility_id') ?? $request->query('resource_id') ?? 0);
        /** @var Facility|null $selected */
        $selected = $facilities->firstWhere('id', $requestedId) ?? $facilities->first();

        $initialStartsAt = $this->validTimeFilter($request->query('starts_at'));
        $initialEndsAt = $this->validTimeFilter($request->query('ends_at'));
        $initialParticipants = $this->validParticipantsFilter($request->query('participants'));

        $initialAvailability = $selected instanceof Facility
            ? $availability->forFacility(
                $selected,
                $serviceDate,
                $initialParticipants ?? BookingRulesDto::minParticipantsForCapacity((int) $selected->capacity),
                $request->user(),
            )
            : null;

        return Inertia::render('Bookings/CreateRoom', [
            'facilities' => $facilities
                ->map(fn (Facility $facility): array => $this->facilityOptionPayload($facility, $ruleResolver))
                ->values()
                ->all(),
            'selectedFacilityId' => $selected?->getKey(),
            'initialDate' => $serviceDate,
            'initialStartsAt' => $initialStartsAt,
            'initialEndsAt' => $initialEndsAt,
            'initialParticipants' => $initialParticipants,
            'initialAvailability' => $initialAvailability,
            'defaultContact' => [
                'name' => $request->user()->name,
                'phone' => $request->user()->phone ?? '',
            ],
            'noShowStatus' => $noShowPolicy->evaluate($request->user()),
        ]);
    }

    /**
     * Buat reservasi baru melalui action transaksional.
     */
    public function store(
        CreateReservationRequest $request,
        CreateIntervalReservationAction $intervalAction,
        CreateTableSlotReservationAction $tableAction,
    ): JsonResponse|RedirectResponse {
        $data = $request->validated();
        $user = $request->user();

        $reservation = $data['resource_type'] === 'interval'
            ? $intervalAction->execute($user, $this->facility($data), [
                ...$data,
                'attachment' => $request->file('attachment'),
            ])
            : $tableAction->execute(
                $user,
                $this->table($data),
                $this->slot($data),
                $data,
            );

        if ($request->expectsJson()) {
            return response()->json([
                'reservation' => $this->payload($reservation),
            ], 201);
        }

        return to_route('bookings.show', $reservation)
            ->with('success', 'Reservasi '.$reservation->code.' berhasil dibuat.');
    }

    /**
     * Detail reservasi lengkap dengan riwayat status dan flag izin aksi.
     */
    public function show(
        Request $request,
        Reservation $reservation,
        CancelReservationAction $cancelAction,
        CheckInReservationAction $checkInAction,
        CompleteReservationAction $completeAction,
        RescheduleReservationAction $rescheduleAction,
        CanteenQrPayloadService $qrPayloads,
        ReservationCalendarService $calendarService,
        RoomApprovalPassService $passService,
        ReservationAttachmentService $attachments,
    ): Response {
        Gate::authorize('view', $reservation);

        $reservation->load([
            'user:id,name,email,phone',
            'facility:id,building_id,facility_type_id,code,name,capacity,buffer_minutes,requires_approval',
            'facility.building:id,name,address',
            'facility.facilityType:id,name',
            'facility.coverImage',
            'canteenTable:id,canteen_id,code,seat_count,zone',
            'canteenTable.canteen:id,code,name,location,no_show_grace_minutes',
            'timeSlot:id,label,start_time,end_time',
            'approvedBy:id,name',
            'checkedInBy:id,name',
            'slotClaim:id,reservation_id,released_at',
            'histories.actor:id,name',
        ]);

        $user = $request->user();
        $cancelCheck = $cancelAction->canCancel($reservation, $user);
        $canCancel = $user->can('cancel', $reservation) && $cancelCheck['allowed'];
        $checkInCheck = $checkInAction->canCheckIn($reservation);
        $canCheckIn = $user->can('checkIn', $reservation) && $checkInCheck['allowed'];
        $completeCheck = $completeAction->canComplete($reservation);
        $canComplete = $user->can('complete', $reservation) && $completeCheck['allowed'];
        $rescheduleCheck = $rescheduleAction->canReschedule($reservation);
        $canReschedule = $user->can('reschedule', $reservation) && $rescheduleCheck['allowed'];

        $cancelBlockedReason = null;

        if (! $canCancel && ! $reservation->status->isTerminal()) {
            $cancelBlockedReason = $cancelCheck['reason'] ?? 'Anda tidak memiliki izin membatalkan reservasi ini.';
        }

        $checkInBlockedReason = null;

        if (! $canCheckIn && $reservation->status === ReservationStatus::Approved) {
            $checkInBlockedReason = $checkInCheck['reason'];
        }

        $completeBlockedReason = null;

        if (! $canComplete && $reservation->status === ReservationStatus::CheckedIn) {
            $completeBlockedReason = $completeCheck['reason'] ?? 'Anda tidak memiliki izin menyelesaikan reservasi ini.';
        }

        // Booking meja kantin tidak boleh di-check-in sendiri dari jarak jauh:
        // mahasiswa wajib menunjukkan QR Pass ke petugas/kiosk di kantin.
        if ($reservation->canteen_table_id !== null
            && $reservation->status === ReservationStatus::Approved
            && ! $this->isCanteenOperator($user, $reservation)) {
            $canCheckIn = false;
            $checkInBlockedReason = 'Check-in meja kantin dilakukan dengan menunjukkan QR Pass ke penjaga kantin atau alat scanner di kantin. Window check-in dibuka 30 menit sebelum jadwal.';
        }

        return Inertia::render('Bookings/Show', [
            'reservation' => $this->detailPayload($reservation, $user, $qrPayloads, $attachments),
            'histories' => $reservation->histories
                ->map(fn (ReservationStatusHistory $history): array => [
                    'id' => $history->getKey(),
                    'from_status' => $history->from_status,
                    'from_label' => $history->from_status !== null
                        ? ReservationStatus::tryFrom($history->from_status)?->label()
                        : null,
                    'to_status' => $history->to_status,
                    'to_label' => ReservationStatus::tryFrom($history->to_status)?->label() ?? $history->to_status,
                    'actor_name' => $history->actor->name ?? 'Sistem',
                    'reason' => $history->reason,
                    'created_at_local' => $history->created_at
                        ?->setTimezone(self::LOCAL_TIMEZONE)
                        ->format('d M Y, H:i').' WIB',
                ])
                ->values()
                ->all(),
            'permissions' => [
                'can_cancel' => $canCancel,
                'cancel_blocked_reason' => $cancelBlockedReason,
                'is_force_cancel' => $cancelCheck['is_force_cancel'],
                'cutoff_hours' => CancelReservationAction::CUTOFF_HOURS,
                'can_check_in' => $canCheckIn,
                'check_in_blocked_reason' => $checkInBlockedReason,
                'can_complete' => $canComplete,
                'complete_blocked_reason' => $completeBlockedReason,
                'can_reschedule' => $canReschedule,
                'can_download_calendar' => $calendarService->canDownload($reservation),
                'can_print_pass' => $passService->canPrint($reservation),
            ],
        ]);
    }

    /**
     * Halaman Bukti Persetujuan Peminjaman Ruangan siap cetak (A4).
     *
     * Hanya untuk reservasi ruangan berstatus `approved` atau `checked_in`;
     * otorisasi memakai policy `view` yang sama dengan halaman detail.
     */
    public function pass(
        Request $request,
        Reservation $reservation,
        RoomApprovalPassService $passService,
    ): Response {
        Gate::authorize('view', $reservation);

        abort_unless($passService->canPrint($reservation), 403);

        $reservation->load([
            'user:id,name,nim_nip,phone',
            'facility:id,building_id,facility_type_id,code,name,capacity,requires_approval',
            'facility.building:id,code,name,address',
            'facility.facilityType:id,name',
            'approvedBy:id,name',
        ]);

        return Inertia::render('Bookings/PrintPass', [
            'pass' => $passService->payload($reservation),
        ]);
    }

    /**
     * Check-in reservasi yang telah disetujui dalam window operasional.
     */
    public function checkIn(
        Request $request,
        Reservation $reservation,
        CheckInReservationAction $checkInAction,
    ): JsonResponse|RedirectResponse {
        $reservation->loadMissing('facility');
        Gate::authorize('checkIn', $reservation);

        $checkedIn = $checkInAction->execute($reservation, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'reservation' => $this->payload($checkedIn),
            ]);
        }

        return to_route('bookings.show', $checkedIn)
            ->with('success', 'Check-in reservasi '.$checkedIn->code.' berhasil dicatat.');
    }

    /**
     * Selesaikan reservasi yang sedang digunakan sebelum jadwal berakhir.
     */
    public function complete(
        Request $request,
        Reservation $reservation,
        CompleteReservationAction $completeAction,
    ): JsonResponse|RedirectResponse {
        $reservation->loadMissing('facility');
        Gate::authorize('complete', $reservation);

        $completed = $completeAction->execute($reservation, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'reservation' => $this->payload($completed),
            ]);
        }

        return to_route('bookings.show', $completed)
            ->with('success', 'Reservasi '.$completed->code.' berhasil diselesaikan.');
    }

    /**
     * Unduh file kalender (.ics) untuk reservasi yang disetujui atau sedang check-in.
     */
    public function calendar(
        Request $request,
        Reservation $reservation,
        ReservationCalendarService $calendar,
    ): StreamedResponse {
        Gate::authorize('view', $reservation);

        $reservation->loadMissing(['facility.building', 'canteenTable.canteen']);

        if (! $calendar->canDownload($reservation)) {
            abort(403);
        }

        $filename = 'reservasi-'.$reservation->code.'.ics';

        return response()->streamDownload(function () use ($calendar, $reservation): void {
            echo $calendar->toICalendar($reservation);
        }, $filename, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Tampilkan atau unduh lampiran dokumen pendukung reservasi.
     *
     * Akses mengikuti policy `view` reservasi; berkas hanya di-stream dari
     * disk privat, tidak pernah lewat URL publik.
     */
    public function attachment(Request $request, Reservation $reservation, ReservationAttachmentService $attachments): StreamedResponse
    {
        Gate::authorize('view', $reservation);

        abort_unless($reservation->hasAttachment(), 404);

        return $attachments->streamResponse($reservation, $request->boolean('download'));
    }

    /**
     * Batalkan reservasi dengan alasan wajib dan pemeriksaan cutoff.
     */
    public function cancel(
        CancelReservationRequest $request,
        Reservation $reservation,
        CancelReservationAction $cancelAction,
    ): JsonResponse|RedirectResponse {
        Gate::authorize('cancel', $reservation);

        $cancelled = $cancelAction->execute(
            $reservation,
            $request->user(),
            (string) $request->validated('reason'),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'reservation' => $this->payload($cancelled),
            ]);
        }

        return to_route('bookings.show', $cancelled)
            ->with('success', 'Reservasi '.$cancelled->code.' berhasil dibatalkan.');
    }

    /**
     * Halaman form perubahan jadwal reservasi yang masih pending.
     */
    public function rescheduleForm(
        Request $request,
        Reservation $reservation,
        RescheduleReservationAction $rescheduleAction,
        RuleResolver $ruleResolver,
        ReservationAttachmentService $attachments,
    ): Response {
        Gate::authorize('reschedule', $reservation);

        $reservation->loadMissing(['facility.building', 'facility.facilityType']);
        $facility = $reservation->facility;

        $startLocal = $reservation->starts_at?->setTimezone(self::LOCAL_TIMEZONE);
        $endLocal = $reservation->ends_at?->setTimezone(self::LOCAL_TIMEZONE);

        return Inertia::render('Bookings/Reschedule', [
            'reservation' => [
                'id' => $reservation->getKey(),
                'code' => $reservation->code,
                'facility_id' => $facility?->getKey(),
                'facility_name' => $facility?->name,
                'facility_code' => $facility?->code,
                'capacity' => $facility?->capacity,
                'service_date' => $reservation->service_date?->toDateString(),
                'starts_at' => $startLocal?->format('H:i'),
                'ends_at' => $endLocal?->format('H:i'),
                'participant_count' => $reservation->participant_count,
                'purpose' => $reservation->purpose,
                'contact_name' => $reservation->contact_name ?? $request->user()->name,
                'contact_phone' => $reservation->contact_phone ?? $request->user()->phone ?? '',
                'status' => $reservation->status->value,
                'expires_at' => $reservation->expires_at?->toIso8601String(),
                'attachment' => $attachments->metadataPayload($reservation),
            ],
            'facilityRules' => $facility !== null ? [
                'buffer_minutes' => $ruleResolver->forFacility($facility)->bufferMinutes,
                'min_duration_minutes' => $ruleResolver->forFacility($facility)->minDurationMinutes,
                'max_duration_minutes' => $ruleResolver->forFacility($facility)->maxDurationMinutes,
                'min_notice_hours' => $ruleResolver->forFacility($facility)->minNoticeHours,
                'max_advance_days' => $ruleResolver->forFacility($facility)->maxAdvanceDays,
                'weekly_quota' => $ruleResolver->forFacility($facility)->weeklyQuota,
                'min_participants' => $ruleResolver->forFacility($facility)->minParticipants(),
                'requires_approval' => $ruleResolver->forFacility($facility)->requiresApproval,
                'requires_attachment' => $ruleResolver->forFacility($facility)->requiresAttachment,
                'timezone' => $ruleResolver->forFacility($facility)->timezone,
            ] : null,
            'canReschedule' => $rescheduleAction->canReschedule($reservation)['allowed'],
        ]);
    }

    /**
     * Ubah jadwal reservasi yang masih pending.
     */
    public function reschedule(
        RescheduleReservationRequest $request,
        Reservation $reservation,
        RescheduleReservationAction $rescheduleAction,
    ): JsonResponse|RedirectResponse {
        Gate::authorize('reschedule', $reservation);

        $updated = $rescheduleAction->execute(
            $reservation,
            $request->user(),
            [
                ...$request->validated(),
                'attachment' => $request->file('attachment'),
                'remove_attachment' => $request->boolean('remove_attachment'),
            ],
        );

        if ($request->expectsJson()) {
            return response()->json([
                'reservation' => $this->payload($updated),
            ]);
        }

        return to_route('bookings.show', $updated)
            ->with('success', 'Jadwal reservasi '.$updated->code.' berhasil diubah.');
    }

    /**
     * Render halaman booking kantin berbasis slot.
     */
    private function createCanteen(
        Request $request,
        AvailabilityService $availability,
        string $serviceDate,
        NoShowPolicyService $noShowPolicy,
    ): Response {
        $canteens = Canteen::query()
            ->active()
            ->with([
                'tables' => fn ($query) => $query->active()->orderBy('seat_count')->orderBy('code'),
            ])
            ->orderBy('name')
            ->get();

        $requestedId = (int) ($request->query('canteen_id') ?? $request->query('resource_id') ?? 0);
        /** @var Canteen|null $selected */
        $selected = $canteens->firstWhere('id', $requestedId) ?? $canteens->first();
        $participants = max(1, min(20, (int) $request->query('participants', 2)));
        $slotCount = max(1, min(
            ConsecutiveSlotResolver::MAX_SLOT_COUNT,
            (int) $request->query('slot_count', 1),
        ));

        $initialAvailability = $selected instanceof Canteen
            ? $availability->forCanteen(
                $selected,
                $serviceDate,
                $participants,
                $request->user(),
                slotCount: $slotCount,
            )
            : null;

        $requestedTimeSlotId = (int) $request->query('time_slot_id', 0);
        $requestedTableId = (int) $request->query('table_id', 0);

        $initialTimeSlotId = null;
        $initialTableId = null;

        if ($initialAvailability !== null && $requestedTimeSlotId > 0 && $requestedTableId > 0) {
            foreach ($initialAvailability['slots'] as $slot) {
                if ((int) $slot['time_slot_id'] !== $requestedTimeSlotId || $slot['available'] !== true) {
                    continue;
                }

                foreach ($slot['tables'] as $table) {
                    if ((int) $table['id'] === $requestedTableId && $table['available'] === true) {
                        $initialTimeSlotId = $requestedTimeSlotId;
                        $initialTableId = $requestedTableId;

                        break 2;
                    }
                }
            }
        }

        return Inertia::render('Bookings/CreateCanteen', [
            'canteens' => $canteens
                ->map(fn (Canteen $canteen): array => [
                    'id' => $canteen->getKey(),
                    'code' => $canteen->code,
                    'name' => $canteen->name,
                    'location' => $canteen->location,
                    'open_time' => $canteen->open_time?->format('H:i'),
                    'close_time' => $canteen->close_time?->format('H:i'),
                    'no_show_grace_minutes' => (int) ($canteen->no_show_grace_minutes ?? 15),
                    'auto_release_before_minutes' => (int) ($canteen->auto_release_before_minutes ?? 0),
                    'max_seats' => (int) ($canteen->tables->max('seat_count') ?? 0),
                    'tables_count' => $canteen->tables->count(),
                ])
                ->values()
                ->all(),
            'selectedCanteenId' => $selected?->getKey(),
            'initialDate' => $serviceDate,
            'initialParticipants' => $participants,
            'initialSlotCount' => $slotCount,
            'initialAvailability' => $initialAvailability,
            'initialTimeSlotId' => $initialTimeSlotId,
            'initialTableId' => $initialTableId,
            'defaultContact' => [
                'name' => $request->user()->name,
                'phone' => $request->user()->phone ?? '',
            ],
            'noShowStatus' => $noShowPolicy->evaluate($request->user()),
        ]);
    }

    /**
     * Payload opsi fasilitas beserta aturan booking untuk wizard ruangan.
     *
     * @return array<string, mixed>
     */
    private function facilityOptionPayload(Facility $facility, RuleResolver $ruleResolver): array
    {
        $rules = $ruleResolver->forFacility($facility);

        return [
            'id' => $facility->getKey(),
            'code' => $facility->code,
            'name' => $facility->name,
            'capacity' => (int) $facility->capacity,
            'building' => $facility->building?->name,
            'type' => $facility->facilityType?->name,
            'rules' => [
                'buffer_minutes' => $rules->bufferMinutes,
                'min_duration_minutes' => $rules->minDurationMinutes,
                'max_duration_minutes' => $rules->maxDurationMinutes,
                'min_notice_hours' => $rules->minNoticeHours,
                'max_advance_days' => $rules->maxAdvanceDays,
                'weekly_quota' => $rules->weeklyQuota,
                'min_participants' => $rules->minParticipants(),
                'requires_approval' => $rules->requiresApproval,
                'requires_attachment' => $rules->requiresAttachment,
                'timezone' => $rules->timezone,
            ],
        ];
    }

    /**
     * Ringkasan satu reservasi untuk daftar riwayat.
     *
     * @return array<string, mixed>
     */
    private function summaryPayload(Reservation $reservation): array
    {
        $isRoom = $reservation->facility_id !== null;
        $startLocal = $reservation->starts_at?->setTimezone(self::LOCAL_TIMEZONE);
        $endLocal = $reservation->ends_at?->setTimezone(self::LOCAL_TIMEZONE);

        $durationMinutes = $startLocal && $endLocal
            ? (int) $startLocal->diffInMinutes($endLocal)
            : null;
        $durationLabel = null;
        if ($durationMinutes !== null && $durationMinutes > 0) {
            $hours = intdiv($durationMinutes, 60);
            $mins = $durationMinutes % 60;
            $durationLabel = $hours > 0 && $mins === 0
                ? "{$hours} Jam"
                : ($hours > 0 ? "{$hours} Jam {$mins} Menit" : "{$mins} Menit");
        }

        return [
            'id' => $reservation->getKey(),
            'code' => $reservation->code,
            'resource_type' => $isRoom ? 'interval' : 'table_slot',
            'resource_name' => $isRoom
                ? ($reservation->facility->name ?? 'Fasilitas')
                : sprintf(
                    '%s · Meja %s',
                    $reservation->canteenTable->canteen->name ?? 'Kantin',
                    $reservation->canteenTable->code ?? '-',
                ),
            'location' => $isRoom
                ? $reservation->facility?->building?->name
                : $reservation->canteenTable?->canteen?->location,
            'cover_url' => $isRoom ? $reservation->facility?->coverImage?->publicUrl() : null,
            'service_date' => $reservation->service_date?->toDateString(),
            'service_date_label' => $startLocal?->format('d M Y') ?? $reservation->service_date?->format('d M Y'),
            'service_date_full_label' => $startLocal?->locale('id')->translatedFormat('l, j M Y')
                ?? $reservation->service_date?->locale('id')->translatedFormat('l, j M Y'),
            'time_range_label' => $startLocal && $endLocal
                ? $startLocal->format('H:i').' – '.$endLocal->format('H:i').' WIB'
                : ($reservation->timeSlot->label ?? '—'),
            'duration_label' => $durationLabel,
            'participant_count' => $reservation->participant_count,
            'slot_count' => (int) $reservation->slot_count,
            'status' => $reservation->status->value,
            'status_label' => $reservation->status->label(),
            'purpose' => $reservation->purpose,
        ];
    }

    /**
     * Detail lengkap satu reservasi untuk halaman `Bookings/Show`.
     *
     * @return array<string, mixed>
     */
    private function detailPayload(
        Reservation $reservation,
        User $viewer,
        CanteenQrPayloadService $qrPayloads,
        ReservationAttachmentService $attachments,
    ): array {
        $summary = $this->summaryPayload($reservation);
        $isRoom = $reservation->facility_id !== null;

        return array_merge($summary, [
            'starts_at' => $reservation->starts_at?->toIso8601String(),
            'ends_at' => $reservation->ends_at?->toIso8601String(),
            'contact_name' => $reservation->contact_name ?? $reservation->user?->name,
            'contact_phone' => $reservation->contact_phone ?? $reservation->user?->phone,
            'cancellation_reason' => $reservation->cancellation_reason,
            'rejection_reason' => $reservation->rejection_reason,
            'approved_by_name' => $reservation->approvedBy?->name,
            'approved_at_local' => $reservation->approved_at
                ?->setTimezone(self::LOCAL_TIMEZONE)
                ->format('d M Y, H:i').' WIB',
            'expires_at_local' => $reservation->expires_at !== null
                ? $reservation->expires_at->setTimezone(self::LOCAL_TIMEZONE)->format('d M Y, H:i').' WIB'
                : null,
            'cancelled_at_local' => $reservation->cancelled_at !== null
                ? $reservation->cancelled_at->setTimezone(self::LOCAL_TIMEZONE)->format('d M Y, H:i').' WIB'
                : null,
            'checked_in_at_local' => $reservation->checked_in_at !== null
                ? $reservation->checked_in_at->setTimezone(self::LOCAL_TIMEZONE)->format('d M Y, H:i').' WIB'
                : null,
            'facility' => $isRoom && $reservation->facility ? [
                'id' => $reservation->facility->getKey(),
                'code' => $reservation->facility->code,
                'name' => $reservation->facility->name,
                'capacity' => $reservation->facility->capacity,
                'building' => $reservation->facility->building?->name,
                'type' => $reservation->facility->facilityType?->name,
                'buffer_minutes' => $reservation->facility->buffer_minutes,
            ] : null,
            'canteen' => ! $isRoom && $reservation->canteenTable ? [
                'id' => $reservation->canteenTable->canteen?->getKey(),
                'name' => $reservation->canteenTable->canteen?->name,
                'location' => $reservation->canteenTable->canteen?->location,
                'table_code' => $reservation->canteenTable->code,
                'seat_count' => $reservation->canteenTable->seat_count,
                'zone' => $reservation->canteenTable->zone,
                'slot_label' => $reservation->timeSlot?->label,
                'no_show_grace_minutes' => $reservation->canteenTable->canteen->no_show_grace_minutes ?? 15,
                'has_active_claim' => $reservation->slotClaims()->whereNull('released_at')->exists(),
            ] : null,
            'qr_pass' => ! $isRoom && $this->canViewQrPass($viewer, $reservation)
                ? $this->qrPassPayload($reservation, $qrPayloads)
                : null,
            'attachment' => $attachments->metadataPayload($reservation),
        ]);
    }

    /**
     * QR Pass hanya untuk pemilik reservasi, Admin, atau petugas kantin terkait.
     */
    private function canViewQrPass(User $viewer, Reservation $reservation): bool
    {
        return (int) $viewer->getKey() === (int) $reservation->user_id
            || $viewer->hasRole('Admin')
            || $this->isCanteenOperator($viewer, $reservation);
    }

    /**
     * Bukti booking kantin: payload QR, PIN fallback, dan status hak meja.
     *
     * @return array<string, mixed>
     */
    private function qrPassPayload(Reservation $reservation, CanteenQrPayloadService $qrPayloads): array
    {
        $startLocal = $reservation->starts_at?->setTimezone(self::LOCAL_TIMEZONE);
        $canteen = $reservation->canteenTable?->canteen;
        $graceMinutes = $canteen instanceof Canteen ? (int) $canteen->no_show_grace_minutes : 15;
        $token = (string) $reservation->check_in_token;

        return [
            'payload' => $token !== '' ? $qrPayloads->buildPayload($reservation) : null,
            'pin' => $reservation->check_in_pin,
            'code' => $reservation->code,
            'checked_in_by_name' => $reservation->checkedInBy?->name,
            'check_in_method' => $reservation->check_in_method,
            'window_start_local' => $startLocal
                ?->subMinutes(CheckInReservationAction::EARLY_WINDOW_MINUTES)
                ->format('H:i'),
            'window_end_local' => $startLocal?->addMinutes($graceMinutes)->format('H:i'),
            'is_active_table_claim' => $reservation->status === ReservationStatus::CheckedIn
                && $reservation->ends_at !== null
                && $reservation->ends_at->greaterThan(CarbonImmutable::now('UTC')),
        ];
    }

    /**
     * Apakah user adalah Admin atau penjaga yang ditugaskan pada kantin reservasi.
     */
    private function isCanteenOperator(User $user, Reservation $reservation): bool
    {
        if ($user->hasRole('Admin')) {
            return true;
        }

        $canteen = $reservation->canteenTable?->canteen;

        return $canteen instanceof Canteen
            && $user->can('canteen.checkin')
            && $canteen->isStaffedBy($user);
    }

    /**
     * Apakah reservasi kantin masih berhak menampilkan QR Pass.
     */
    private function hasQrPass(Reservation $reservation): bool
    {
        return $reservation->canteen_table_id !== null
            && in_array($reservation->status, [ReservationStatus::Approved, ReservationStatus::CheckedIn], true)
            && $reservation->ends_at !== null
            && $reservation->ends_at->greaterThanOrEqualTo(CarbonImmutable::now('UTC'));
    }

    /**
     * Filter status yang sah atau null.
     */
    private function validStatusFilter(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        return ReservationStatus::tryFrom($value)?->value;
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
     * Filter jumlah peserta 1-1000 yang sah atau null.
     */
    private function validParticipantsFilter(mixed $value): ?int
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_INT);

        if ($parsed === false || $parsed < 1 || $parsed > 1000) {
            return null;
        }

        return (int) $parsed;
    }

    /**
     * Fasilitas aktif yang diminta.
     *
     * @param  array<string, mixed>  $data
     */
    private function facility(array $data): Facility
    {
        return Facility::query()->active()->findOrFail($data['resource_id']);
    }

    /**
     * Meja aktif yang diminta.
     *
     * @param  array<string, mixed>  $data
     */
    private function table(array $data): CanteenTable
    {
        return CanteenTable::query()->active()->findOrFail($data['resource_id']);
    }

    /**
     * Slot waktu yang diminta.
     *
     * @param  array<string, mixed>  $data
     */
    private function slot(array $data): TimeSlot
    {
        return TimeSlot::query()->findOrFail($data['time_slot_id'] ?? 0);
    }

    /**
     * Bentuk payload reservasi untuk klien JSON.
     *
     * @return array<string, mixed>
     */
    private function payload(Reservation $reservation): array
    {
        return [
            'id' => $reservation->getKey(),
            'code' => $reservation->code,
            'status' => $reservation->status->value,
            'slot_count' => (int) $reservation->slot_count,
            'requires_approval' => $reservation->status->value === 'pending',
            'starts_at' => $reservation->starts_at?->toIso8601String(),
            'ends_at' => $reservation->ends_at?->toIso8601String(),
        ];
    }
}
