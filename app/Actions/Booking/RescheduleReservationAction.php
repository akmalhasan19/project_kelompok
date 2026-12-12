<?php

namespace App\Actions\Booking;

use App\Enums\ReservationStatus;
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
use App\Services\Booking\StateTransitionService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

/**
 * Mengubah jadwal reservasi ruangan yang masih pending.
 *
 * Fasilitas terkunci pada fasilitas asal; jadwal baru divalidasi penuh oleh
 * {@see IntervalBookingStrategy} dengan pengecualian diri sendiri, sehingga
 * aturan yang berlaku sama persis dengan booking baru. Status tidak berubah;
 * `expires_at` di-reset 24 jam meniru `CreateIntervalReservationAction`.
 */
class RescheduleReservationAction
{
    public function __construct(
        private readonly RuleResolver $rules,
        private readonly IntervalBookingStrategy $strategy,
        private readonly StateTransitionService $transitions,
        private readonly ReservationAttachmentService $attachments,
    ) {}

    /**
     * Periksa apakah reservasi dapat diubah jadwalnya saat ini.
     *
     * @return array{allowed: bool, reason: string|null}
     */
    public function canReschedule(Reservation $reservation, ?CarbonInterface $now = null): array
    {
        if ($reservation->status !== ReservationStatus::Pending) {
            return [
                'allowed' => false,
                'reason' => 'Perubahan jadwal hanya dapat dilakukan pada reservasi menunggu persetujuan.',
            ];
        }

        $nowUtc = ($now !== null ? CarbonImmutable::instance($now) : CarbonImmutable::now())->utc();

        if ($reservation->expires_at !== null && ! $reservation->expires_at->greaterThan($nowUtc)) {
            return [
                'allowed' => false,
                'reason' => 'Reservasi ini sudah melewati batas waktu persetujuan.',
            ];
        }

        if ($reservation->starts_at !== null) {
            $cutoffAt = $reservation->starts_at->subHours(CancelReservationAction::CUTOFF_HOURS);

            if ($nowUtc->greaterThan($cutoffAt)) {
                return [
                    'allowed' => false,
                    'reason' => sprintf(
                        'Batas perubahan jadwal (%d jam sebelum waktu mulai) telah terlewati.',
                        CancelReservationAction::CUTOFF_HOURS,
                    ),
                ];
            }
        }

        return [
            'allowed' => true,
            'reason' => null,
        ];
    }

    /**
     * Ubah jadwal reservasi pending secara transaksional.
     *
     * @param  array{
     *     service_date: string,
     *     starts_at: string,
     *     ends_at: string,
     *     participant_count: int|string,
     *     purpose?: string|null,
     *     contact_name?: string|null,
     *     contact_phone?: string|null,
     *     attachment?: UploadedFile|null,
     *     remove_attachment?: bool
     * }  $data
     */
    public function execute(Reservation $reservation, User $actor, array $data): Reservation
    {
        try {
            /** @var Reservation $updated */
            $updated = Cache::lock('booking:facility:'.$reservation->facility_id, 15)
                ->block(10, fn (): Reservation => $this->rescheduleLocked($reservation, $actor, $data));
        } catch (LockTimeoutException) {
            throw BookingConflictException::concurrent();
        }

        return $updated;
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
     *     attachment?: UploadedFile|null,
     *     remove_attachment?: bool
     * }  $data
     */
    private function rescheduleLocked(Reservation $reservation, User $actor, array $data): Reservation
    {
        return DB::transaction(function () use ($reservation, $actor, $data): Reservation {
            /** @var Reservation $current */
            $current = Reservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $check = $this->canReschedule($current);

            if (! $check['allowed']) {
                throw BookingConflictException::forReason(
                    $check['reason'] ?? 'Reservasi tidak dapat diubah jadwalnya saat ini.',
                );
            }

            /** @var Facility $facility */
            $facility = Facility::query()
                ->whereKey($current->facility_id)
                ->lockForUpdate()
                ->firstOrFail();

            $facility->loadMissing(['facilityType', 'operatingHours']);

            $rules = $this->rules->forFacility($facility);
            $context = $this->contextFor($current, $facility, $data, $rules, $actor);

            if (! $this->strategy->isAvailable($context)) {
                throw BookingConflictException::forReason(
                    $this->strategy->explainUnavailable($context) ?? 'Slot ruangan tidak tersedia.',
                );
            }

            $oldValues = $this->scheduleSnapshot($current);
            $oldAttachmentPath = $current->attachment_path;

            $uploadedFile = $data['attachment'] ?? null;
            $storedAttachment = $uploadedFile instanceof UploadedFile
                ? $this->attachments->storeUploadedFile($uploadedFile)
                : null;
            $removeAttachment = (bool) ($data['remove_attachment'] ?? false);

            if ($storedAttachment !== null) {
                $attachmentValues = $storedAttachment;
            } elseif ($removeAttachment) {
                $attachmentValues = [
                    'attachment_path' => null,
                    'attachment_original_name' => null,
                    'attachment_mime_type' => null,
                    'attachment_size' => null,
                ];
            } else {
                $attachmentValues = [
                    'attachment_path' => $current->attachment_path,
                    'attachment_original_name' => $current->attachment_original_name,
                    'attachment_mime_type' => $current->attachment_mime_type,
                    'attachment_size' => $current->attachment_size,
                ];
            }

            $newValues = [
                'service_date' => $context->serviceDateString(),
                'starts_at' => $context->startsAt?->toIso8601String(),
                'ends_at' => $context->endsAt?->toIso8601String(),
                'participant_count' => max(1, (int) $data['participant_count']),
                'purpose' => $data['purpose'] ?? null,
                'contact_name' => $data['contact_name'] ?? null,
                'contact_phone' => $data['contact_phone'] ?? null,
                'attachment_name' => $attachmentValues['attachment_original_name'],
            ];

            try {
                $current->forceFill([
                    'service_date' => $context->serviceDateString(),
                    'starts_at' => $context->startsAt,
                    'ends_at' => $context->endsAt,
                    'participant_count' => max(1, (int) $data['participant_count']),
                    'purpose' => $data['purpose'] ?? null,
                    'contact_name' => $data['contact_name'] ?? null,
                    'contact_phone' => $data['contact_phone'] ?? null,
                    'attachment_path' => $attachmentValues['attachment_path'],
                    'attachment_original_name' => $attachmentValues['attachment_original_name'],
                    'attachment_mime_type' => $attachmentValues['attachment_mime_type'],
                    'attachment_size' => $attachmentValues['attachment_size'],
                    'buffer_before_minutes' => $rules->bufferMinutes,
                    'buffer_after_minutes' => $rules->bufferMinutes,
                    'expires_at' => now()->addHours(24),
                ])->save();

                $this->transitions->recordReschedule($current, $actor, $oldValues, $newValues);
            } catch (Throwable $exception) {
                if ($storedAttachment !== null) {
                    $this->attachments->deleteFile($storedAttachment['attachment_path']);
                }

                throw $exception;
            }

            if ($oldAttachmentPath !== null && $oldAttachmentPath !== $attachmentValues['attachment_path']) {
                DB::afterCommit(fn () => $this->attachments->deleteFile($oldAttachmentPath));
            }

            return $current->refresh();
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
     *     attachment?: UploadedFile|null,
     *     remove_attachment?: bool
     * }  $data
     */
    private function contextFor(
        Reservation $reservation,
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

        $context = new AvailabilityContext(
            resourceType: 'interval',
            resource: $facility,
            serviceDate: AvailabilityContext::normalizeDate($schedule->serviceDate, $rules->timezone !== '' ? $rules->timezone : 'Asia/Jakarta'),
            rules: $rules,
            participantCount: max(1, (int) $data['participant_count']),
            user: $user,
            ignoreReservationId: (int) $reservation->getKey(),
        );

        return $context->withSchedule($schedule->startsAt, $schedule->endsAt);
    }

    /**
     * @return array<string, mixed>
     */
    private function scheduleSnapshot(Reservation $reservation): array
    {
        return [
            'service_date' => $reservation->service_date,
            'starts_at' => $reservation->starts_at?->toIso8601String(),
            'ends_at' => $reservation->ends_at?->toIso8601String(),
            'participant_count' => $reservation->participant_count,
            'purpose' => $reservation->purpose,
            'contact_name' => $reservation->contact_name,
            'contact_phone' => $reservation->contact_phone,
            'attachment_name' => $reservation->attachment_original_name,
        ];
    }
}
