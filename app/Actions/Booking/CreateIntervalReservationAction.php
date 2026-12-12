<?php

namespace App\Actions\Booking;

use App\Enums\ReservationStatus;
use App\Events\ReservationCreated;
use App\Exceptions\BookingConflictException;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Availability\AvailabilityContext;
use App\Services\Availability\BookingRulesDto;
use App\Services\Availability\RuleResolver;
use App\Services\Availability\Strategies\IntervalBookingStrategy;
use App\Services\Booking\BookingSchedule;
use App\Services\Booking\ReservationAttachmentService;
use App\Services\Booking\SlotClaimService;
use App\Services\Booking\StateTransitionService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

/**
 * Membuat reservasi ruangan berbasis interval dalam transaksi.
 */
class CreateIntervalReservationAction
{
    public function __construct(
        private readonly RuleResolver $rules,
        private readonly IntervalBookingStrategy $strategy,
        private readonly StateTransitionService $transitions,
        private readonly ReservationAttachmentService $attachments,
    ) {}

    /**
     * @param  array{
     *     service_date: string,
     *     starts_at: string,
     *     ends_at: string,
     *     participant_count: int|string,
     *     purpose?: string|null,
     *     contact_name?: string|null,
     *     contact_phone?: string|null,
     *     attachment?: UploadedFile|null
     * }  $data
     */
    public function execute(User $user, Facility $facility, array $data): Reservation
    {
        try {
            /** @var Reservation $reservation */
            $reservation = Cache::lock('booking:facility:'.$facility->getKey(), 15)
                ->block(10, fn (): Reservation => $this->createLocked($user, $facility, $data));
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
     *     starts_at: string,
     *     ends_at: string,
     *     participant_count: int|string,
     *     purpose?: string|null,
     *     contact_name?: string|null,
     *     contact_phone?: string|null,
     *     attachment?: UploadedFile|null
     * }  $data
     */
    private function createLocked(User $user, Facility $facility, array $data): Reservation
    {
        return DB::transaction(function () use ($user, $facility, $data): Reservation {
            /** @var Facility $locked */
            $locked = Facility::query()
                ->whereKey($facility->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $locked->loadMissing(['facilityType', 'operatingHours']);

            $rules = $this->rules->forFacility($locked);
            $context = $this->contextFor($locked, $data, $rules, $user);

            if (! $this->strategy->isAvailable($context)) {
                throw BookingConflictException::forReason(
                    $this->strategy->explainUnavailable($context) ?? 'Slot ruangan tidak tersedia.',
                );
            }

            $status = $rules->requiresApproval ? ReservationStatus::Pending : ReservationStatus::Approved;
            $approved = $status === ReservationStatus::Approved;

            $uploadedFile = $data['attachment'] ?? null;
            $storedAttachment = $uploadedFile instanceof UploadedFile
                ? $this->attachments->storeUploadedFile($uploadedFile)
                : null;

            try {
                /** @var Reservation $reservation */
                $reservation = Reservation::query()->create([
                    'user_id' => $user->getKey(),
                    'facility_id' => $locked->getKey(),
                    'service_date' => $context->serviceDateString(),
                    'starts_at' => $context->startsAt,
                    'ends_at' => $context->endsAt,
                    'status' => $status,
                    'participant_count' => max(1, (int) $data['participant_count']),
                    'purpose' => $data['purpose'] ?? null,
                    'contact_name' => $data['contact_name'] ?? null,
                    'contact_phone' => $data['contact_phone'] ?? null,
                    'attachment_path' => $storedAttachment['attachment_path'] ?? null,
                    'attachment_original_name' => $storedAttachment['attachment_original_name'] ?? null,
                    'attachment_mime_type' => $storedAttachment['attachment_mime_type'] ?? null,
                    'attachment_size' => $storedAttachment['attachment_size'] ?? null,
                    'buffer_before_minutes' => $rules->bufferMinutes,
                    'buffer_after_minutes' => $rules->bufferMinutes,
                    'approved_at' => $approved ? now() : null,
                    'approved_by' => $approved ? $user->getKey() : null,
                    'expires_at' => $approved ? null : now()->addHours(24),
                ]);

                $this->transitions->recordCreation($reservation, $user, [
                    'resource_type' => 'interval',
                    'has_attachment' => $storedAttachment !== null,
                    'attachment_name' => $storedAttachment['attachment_original_name'] ?? null,
                ]);
            } catch (Throwable $exception) {
                if ($storedAttachment !== null) {
                    $this->attachments->deleteFile($storedAttachment['attachment_path']);
                }

                throw $exception;
            }

            return $reservation;
        });
    }

    /**
     * @param  array{
     *     service_date: string,
     *     starts_at: string,
     *     ends_at: string,
     *     participant_count: int|string,
     *     purpose?: string|null,
     *     contact_name?: string|null,
     *     contact_phone?: string|null,
     *     attachment?: UploadedFile|null
     * }  $data
     */
    private function contextFor(
        Facility $facility,
        array $data,
        BookingRulesDto $rules,
        User $user,
    ): AvailabilityContext {
        try {
            $schedule = BookingSchedule::fromInput(
                (string) $data['service_date'],
                (string) $data['starts_at'],
                (string) $data['ends_at'],
            );
        } catch (InvalidArgumentException $exception) {
            throw BookingConflictException::forReason($exception->getMessage());
        }

        $context = AvailabilityContext::make(
            'interval',
            $facility,
            $schedule->serviceDate,
            $rules,
            max(1, (int) $data['participant_count']),
            $user,
        );

        return $context->withSchedule($schedule->startsAt, $schedule->endsAt);
    }
}
