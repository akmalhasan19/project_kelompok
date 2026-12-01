<?php

namespace App\Actions\Booking;

use App\Enums\ReservationStatus;
use App\Events\ReservationCreated;
use App\Exceptions\BookingConflictException;
use App\Models\CanteenTable;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Availability\AvailabilityContext;
use App\Services\Availability\RuleResolver;
use App\Services\Availability\Strategies\TableSlotBookingStrategy;
use App\Services\Booking\SlotClaimService;
use App\Services\Booking\StateTransitionService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Membuat reservasi meja kantin auto-approve beserta klaim slot unik.
 */
class CreateTableSlotReservationAction
{
    public function __construct(
        private readonly RuleResolver $rules,
        private readonly TableSlotBookingStrategy $strategy,
        private readonly SlotClaimService $slotClaims,
        private readonly StateTransitionService $transitions,
    ) {}

    /**
     * @param  array{
     *     service_date: string,
     *     participant_count: int|string,
     *     purpose?: string|null,
     *     contact_name?: string|null,
     *     contact_phone?: string|null
     * }  $data
     */
    public function execute(User $user, CanteenTable $table, TimeSlot $slot, array $data): Reservation
    {
        try {
            /** @var Reservation $reservation */
            $reservation = Cache::lock('booking:table:'.$table->getKey(), 15)
                ->block(10, fn (): Reservation => $this->createLocked($user, $table, $slot, $data));
        } catch (LockTimeoutException) {
            throw BookingConflictException::concurrent();
        } catch (QueryException $exception) {
            if (SlotClaimService::isUniqueViolation($exception) || SlotClaimService::isConcurrencyViolation($exception)) {
                throw BookingConflictException::concurrent();
            }

            throw $exception;
        }

        ReservationCreated::dispatch($reservation);

        return $reservation;
    }

    /**
     * @param  array{
     *     service_date: string,
     *     participant_count: int|string,
     *     purpose?: string|null,
     *     contact_name?: string|null,
     *     contact_phone?: string|null
     * }  $data
     */
    private function createLocked(User $user, CanteenTable $table, TimeSlot $slot, array $data): Reservation
    {
        return DB::transaction(function () use ($user, $table, $slot, $data): Reservation {
            /** @var CanteenTable $lockedTable */
            $lockedTable = CanteenTable::query()
                ->whereKey($table->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            /** @var TimeSlot $lockedSlot */
            $lockedSlot = TimeSlot::query()
                ->whereKey($slot->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedTable->loadMissing('canteen');

            $rules = $this->rules->forCanteenTable($lockedTable);
            $base = AvailabilityContext::make(
                'table_slot',
                $lockedTable,
                $data['service_date'],
                $rules,
                max(1, (int) $data['participant_count']),
                $user,
            );
            $context = $base->withTimeSlot($lockedSlot);

            if ($context->serviceDate->isBefore(CarbonImmutable::now($base->timezone())->startOfDay())) {
                throw BookingConflictException::forReason('Tanggal layanan tidak boleh berada di masa lalu.');
            }

            if (! $this->strategy->isAvailable($context)) {
                throw BookingConflictException::forReason(
                    $this->strategy->explainUnavailable($context) ?? 'Slot meja tidak tersedia.',
                );
            }

            $startsAt = $context->atLocalTime($lockedSlot->start_time);
            $endsAt = $context->atLocalTime($lockedSlot->end_time);

            if ($endsAt->lessThanOrEqualTo($startsAt)) {
                $endsAt = $endsAt->addDay();
            }

            /** @var Reservation $reservation */
            $reservation = Reservation::query()->create([
                'user_id' => $user->getKey(),
                'canteen_table_id' => $lockedTable->getKey(),
                'time_slot_id' => $lockedSlot->getKey(),
                'service_date' => $context->serviceDateString(),
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => ReservationStatus::Approved,
                'participant_count' => max(1, (int) $data['participant_count']),
                'purpose' => $data['purpose'] ?? null,
                'contact_name' => $data['contact_name'] ?? null,
                'contact_phone' => $data['contact_phone'] ?? null,
                'approved_at' => now(),
                'approved_by' => $user->getKey(),
            ]);

            $this->slotClaims->claim($reservation);
            $this->transitions->recordCreation($reservation, $user, ['resource_type' => 'table_slot']);

            return $reservation;
        });
    }
}
