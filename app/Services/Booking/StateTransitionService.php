<?php

namespace App\Services\Booking;

use App\Enums\ReservationStatus;
use App\Exceptions\ReservationTransitionException;
use App\Models\Reservation;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya pintu perubahan status reservasi.
 *
 * Setiap transisi berjalan dalam transaksi, mengunci baris reservasi, menulis
 * history dan audit, lalu melepas klaim slot bila status menjadi terminal.
 */
class StateTransitionService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly SlotClaimService $slotClaims,
    ) {}

    /**
     * Ubah status reservasi sesuai state machine.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function transition(
        Reservation $reservation,
        ReservationStatus $target,
        ?User $actor = null,
        ?string $reason = null,
        array $metadata = [],
    ): Reservation {
        return DB::transaction(function () use ($reservation, $target, $actor, $reason, $metadata): Reservation {
            /** @var Reservation $current */
            $current = Reservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            return $this->apply($current, $target, $actor, $reason, $metadata);
        });
    }

    /**
     * Terapkan transisi pada reservasi yang sudah terkunci.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function apply(
        Reservation $reservation,
        ReservationStatus $target,
        ?User $actor = null,
        ?string $reason = null,
        array $metadata = [],
    ): Reservation {
        $from = $reservation->status;

        if (! $from->canTransitionTo($target)) {
            throw new ReservationTransitionException($from, $target);
        }

        $attributes = ['status' => $target];

        match ($target) {
            ReservationStatus::Approved => $attributes += [
                'approved_at' => now(),
                'approved_by' => $actor?->getKey(),
            ],
            ReservationStatus::CheckedIn => $attributes += [
                'checked_in_at' => now(),
                'checked_in_by' => $actor?->getKey(),
                'check_in_method' => (string) ($metadata['check_in_method'] ?? 'self'),
            ],
            ReservationStatus::Cancelled => $attributes += [
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ],
            ReservationStatus::Rejected => $attributes += ['rejection_reason' => $reason],
            ReservationStatus::Completed => $attributes += ['completed_at' => now()],
            default => null,
        };

        $reservation->forceFill($attributes)->save();

        $this->writeHistory($reservation, $from, $target, $actor, $reason, $metadata);

        if (in_array($target, $this->releasingStatuses(), true)) {
            $this->slotClaims->release($reservation);
        }

        return $reservation->refresh();
    }

    /**
     * Catat pembuatan reservasi sebagai history dan audit awal.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function recordCreation(Reservation $reservation, ?User $actor = null, array $metadata = []): void
    {
        $this->writeHistory($reservation, null, $reservation->status, $actor, 'Reservasi dibuat.', $metadata);
    }

    /**
     * Catat perubahan jadwal reservasi tanpa mengubah status.
     *
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function recordReschedule(Reservation $reservation, User $actor, array $oldValues, array $newValues): void
    {
        $status = $reservation->status;
        $metadata = ['old' => $oldValues, 'new' => $newValues];

        $reservation->histories()->create([
            'from_status' => $status->value,
            'to_status' => $status->value,
            'changed_by' => $actor->getKey(),
            'reason' => 'Jadwal reservasi diubah.',
            'metadata' => $metadata,
        ]);

        $this->audit->record('reservation.rescheduled', $reservation, $actor, $oldValues, $newValues);
    }

    /**
     * Status yang melepaskan klaim slot.
     *
     * @return array<int, ReservationStatus>
     */
    private function releasingStatuses(): array
    {
        return [
            ReservationStatus::Cancelled,
            ReservationStatus::Rejected,
            ReservationStatus::Expired,
            ReservationStatus::NoShow,
            ReservationStatus::Completed,
        ];
    }

    /**
     * Tulis history dan audit untuk satu perubahan status.
     *
     * @param  array<string, mixed>  $metadata
     */
    private function writeHistory(
        Reservation $reservation,
        ?ReservationStatus $from,
        ReservationStatus $to,
        ?User $actor,
        ?string $reason,
        array $metadata,
    ): void {
        $metadata = array_merge($metadata, $reason === null || $reason === '' ? [] : ['reason' => $reason]);

        $reservation->histories()->create([
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'changed_by' => $actor?->getKey(),
            'reason' => $reason,
            'metadata' => $metadata === [] ? null : $metadata,
        ]);

        $this->audit->record(
            'reservation.'.$to->value,
            $reservation,
            $actor,
            ['status' => $from?->value],
            ['status' => $to->value] + $metadata,
        );
    }
}
