<?php

namespace App\Actions\Booking;

use App\Enums\ReservationStatus;
use App\Events\ReservationApproved;
use App\Exceptions\BookingConflictException;
use App\Models\CanteenTable;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Availability\RuleResolver;
use App\Services\Availability\Strategies\RoomAvailabilityQuery;
use App\Services\Availability\Strategies\SlotAvailabilityQuery;
use App\Services\Booking\StateTransitionService;
use App\Services\Notifications\NotificationService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Persetujuan reservasi oleh Manager/Admin dengan revalidasi penuh dalam transaksi.
 *
 * Aturan BR-14 & EC-05/EC-07:
 * - Mengunci baris reservasi dan resource (facility/table) sebelum mengubah status.
 * - Mengulang pemeriksaan kapasitas, blackout, dan konflik dengan reservasi lain
 *   (mengabaikan reservasi ini sendiri).
 * - Melempar BookingConflictException (HTTP 409) bila konflik ditemukan.
 * - Event notifikasi hanya dikirim setelah transaksi committed.
 */
class ApproveReservationAction
{
    public function __construct(
        private readonly RuleResolver $ruleResolver,
        private readonly RoomAvailabilityQuery $roomQueries,
        private readonly SlotAvailabilityQuery $slotQueries,
        private readonly StateTransitionService $transitions,
        private readonly NotificationService $notifications,
    ) {}

    public function execute(
        Reservation $reservation,
        User $actor,
        ?string $notes = null,
        ?CarbonInterface $now = null,
    ): Reservation {
        $nowUtc = ($now ? CarbonImmutable::instance($now) : CarbonImmutable::now('UTC'))->utc();

        try {
            return DB::transaction(function () use ($reservation, $actor, $notes, $nowUtc): Reservation {
                /** @var Reservation $current */
                $current = Reservation::query()
                    ->whereKey($reservation->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($current->status !== ReservationStatus::Pending) {
                    throw BookingConflictException::forReason(
                        'Reservasi tidak lagi berstatus menunggu persetujuan. Silakan segarkan antrean.',
                    );
                }

                if ($current->expires_at !== null && $nowUtc->greaterThan($current->expires_at)) {
                    throw BookingConflictException::forReason(
                        'Reservasi telah melewati batas waktu persetujuan (kedaluwarsa). Silakan segarkan antrean.',
                    );
                }

                if ($current->facility_id !== null) {
                    $this->revalidateFacility($current);
                } else {
                    $this->revalidateCanteenSlot($current);
                }

                $metadata = $notes !== null && $notes !== '' ? ['notes' => $notes] : [];

                $approved = $this->transitions->apply(
                    $current,
                    ReservationStatus::Approved,
                    $actor,
                    $notes,
                    $metadata,
                );

                DB::afterCommit(static function () use ($approved, $actor, $notes): void {
                    ReservationApproved::dispatch($approved, $actor, $notes);
                });

                return $approved;
            });
        } catch (BookingConflictException $exception) {
            // Notifikasi ditulis setelah rollback agar tidak hilang bersama transaksi.
            $this->notifications->notifyApprovalBlocked($reservation, $exception->getMessage());

            throw $exception;
        }
    }

    /**
     * Revalidasi kapasitas, blackout, dan bentrok interval untuk reservasi ruangan.
     */
    private function revalidateFacility(Reservation $reservation): void
    {
        /** @var Facility|null $facility */
        $facility = Facility::query()
            ->whereKey($reservation->facility_id)
            ->lockForUpdate()
            ->first();

        if (! $facility instanceof Facility || ! $facility->is_active || $facility->trashed()) {
            throw BookingConflictException::forReason(
                'Fasilitas tidak lagi aktif. Silakan segarkan antrean.',
            );
        }

        $facility->loadMissing(['facilityType']);
        $rules = $this->ruleResolver->forFacility($facility);

        if ($reservation->participant_count > $rules->capacity) {
            throw BookingConflictException::forReason(sprintf(
                'Konflik kapasitas: peserta (%d) melebihi kapasitas fasilitas (%d orang). Silakan segarkan antrean.',
                $reservation->participant_count,
                $rules->capacity,
            ));
        }

        $minParticipants = $rules->minParticipants();

        if ($reservation->participant_count < $minParticipants) {
            throw BookingConflictException::forReason(sprintf(
                'Konflik kapasitas minimal: peserta (%d) kurang dari minimal %d orang (20%% dari kapasitas fasilitas %d orang). Silakan segarkan antrean.',
                $reservation->participant_count,
                $minParticipants,
                $rules->capacity,
            ));
        }

        if ($reservation->starts_at === null || $reservation->ends_at === null) {
            throw BookingConflictException::forReason('Jadwal reservasi tidak lengkap.');
        }

        if ($this->roomQueries->blackoutCount($facility, $reservation->starts_at, $reservation->ends_at) > 0) {
            throw BookingConflictException::forReason(
                'Konflik blackout: fasilitas diblokir pada jadwal tersebut. Silakan segarkan antrean.',
            );
        }

        if ($this->roomQueries->conflictCount(
            $facility,
            $reservation->starts_at,
            $reservation->ends_at,
            $rules->bufferMinutes,
            (int) $reservation->getKey(),
        ) > 0) {
            throw BookingConflictException::forReason(
                'Konflik jadwal: slot sudah dipakai reservasi lain. Silakan segarkan antrean.',
            );
        }
    }

    /**
     * Revalidasi meja, slot, kapasitas kursi, dan klaim untuk reservasi kantin.
     */
    private function revalidateCanteenSlot(Reservation $reservation): void
    {
        /** @var CanteenTable|null $table */
        $table = CanteenTable::query()
            ->whereKey($reservation->canteen_table_id)
            ->lockForUpdate()
            ->first();

        /** @var TimeSlot|null $slot */
        $slot = TimeSlot::query()
            ->whereKey($reservation->time_slot_id)
            ->lockForUpdate()
            ->first();

        if (! $table instanceof CanteenTable || ! $table->is_active || $table->trashed()) {
            throw BookingConflictException::forReason(
                'Meja kantin tidak lagi aktif. Silakan segarkan antrean.',
            );
        }

        if (! $slot instanceof TimeSlot || ! $slot->is_active) {
            throw BookingConflictException::forReason(
                'Slot waktu kantin tidak lagi aktif. Silakan segarkan antrean.',
            );
        }

        if ($reservation->participant_count > $table->seat_count) {
            throw BookingConflictException::forReason(sprintf(
                'Konflik kapasitas: peserta (%d) melebihi kursi meja (%d kursi). Silakan segarkan antrean.',
                $reservation->participant_count,
                $table->seat_count,
            ));
        }

        $serviceDate = $reservation->service_date?->toDateString() ?? '';

        if ($this->slotQueries->isSlotTaken($table, $slot, $serviceDate, (int) $reservation->getKey())) {
            throw BookingConflictException::forReason(
                'Konflik slot kantin: meja sudah diklaim reservasi lain. Silakan segarkan antrean.',
            );
        }
    }
}
