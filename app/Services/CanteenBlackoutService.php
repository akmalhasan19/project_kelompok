<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Events\ReservationCancelled;
use App\Exceptions\BookingConflictException;
use App\Models\Canteen;
use App\Models\CanteenBlackout;
use App\Models\CanteenTable;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Booking\StateTransitionService;
use App\Services\Notifications\NotificationService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class CanteenBlackoutService
{
    private const LOCAL_TIMEZONE = 'Asia/Jakarta';

    public function __construct(
        private readonly AuditLogService $audit,
        private readonly NotificationService $notifications,
        private readonly StateTransitionService $transitions,
    ) {}

    /**
     * Simpan jadwal tutup kantin dari waktu lokal (WIB) sebagai UTC.
     *
     * @param  array{title: string, starts_at: string, ends_at: string, reason?: string|null}  $data
     */
    public function create(Canteen $canteen, ?User $actor, array $data): CanteenBlackout
    {
        $startsUtc = CarbonImmutable::parse($data['starts_at'], self::LOCAL_TIMEZONE)->utc();
        $endsUtc = CarbonImmutable::parse($data['ends_at'], self::LOCAL_TIMEZONE)->utc();

        if ($endsUtc->lessThanOrEqualTo($startsUtc)) {
            throw ValidationException::withMessages([
                'ends_at' => 'Waktu selesai blackout harus setelah waktu mulai.',
            ]);
        }

        return DB::transaction(function () use ($canteen, $actor, $data, $startsUtc, $endsUtc): CanteenBlackout {
            /** @var CanteenBlackout $blackout */
            $blackout = $canteen->blackouts()->create([
                'title' => $data['title'],
                'starts_at' => $startsUtc,
                'ends_at' => $endsUtc,
                'reason' => $data['reason'] ?? null,
                'created_by' => $actor?->getKey(),
            ]);

            $affected = $this->affectedReservations($blackout);

            $this->audit->record(
                'canteen_blackout.created',
                $blackout,
                $actor,
                [],
                [
                    'canteen_id' => $canteen->getKey(),
                    'title' => $blackout->title,
                    'starts_at' => $startsUtc->toIso8601String(),
                    'ends_at' => $endsUtc->toIso8601String(),
                    'affected_reservation_ids' => $affected->pluck('id')->all(),
                ],
            );

            if ($affected->isNotEmpty()) {
                DB::afterCommit(function () use ($blackout, $affected): void {
                    $this->notifications->notifyCanteenBlackoutImpact($blackout, $affected);
                });
            }

            return $blackout;
        });
    }

    /**
     * Apakah interval UTC beririsan dengan blackout kantin.
     *
     * Bila relasi `blackouts` sudah dimuat (jalur batch), koleksi itu dipakai
     * agar tidak menimbulkan N+1 query per slot.
     */
    public function hasOverlap(Canteen $canteen, CarbonImmutable $startsUtc, CarbonImmutable $endsUtc): bool
    {
        $startsUtc = $startsUtc->utc();
        $endsUtc = $endsUtc->utc();

        $blackouts = $canteen->relationLoaded('blackouts')
            ? $canteen->blackouts
            : CanteenBlackout::query()
                ->where('canteen_id', $canteen->getKey())
                ->where('starts_at', '<', $endsUtc->toDateTimeString())
                ->where('ends_at', '>', $startsUtc->toDateTimeString())
                ->get();

        return $blackouts->contains(
            fn (CanteenBlackout $blackout): bool => $this->overlaps($blackout, $startsUtc, $endsUtc),
        );
    }

    /**
     * Blackout yang beririsan dengan satu hari layanan (1 query).
     *
     * @return Collection<int, CanteenBlackout>
     */
    public function blackoutsForDay(Canteen $canteen, string $date): Collection
    {
        $dayStart = CarbonImmutable::createFromFormat('Y-m-d', $date, self::LOCAL_TIMEZONE);

        if (! $dayStart instanceof CarbonImmutable) {
            return collect();
        }

        $dayStart = $dayStart->startOfDay();

        return CanteenBlackout::query()
            ->where('canteen_id', $canteen->getKey())
            ->where('starts_at', '<', $dayStart->addDay()->utc()->toDateTimeString())
            ->where('ends_at', '>', $dayStart->utc()->toDateTimeString())
            ->orderBy('starts_at')
            ->get();
    }

    /**
     * Reservasi meja aktif yang beririsan dengan satu blackout kantin.
     *
     * @return Collection<int, Reservation>
     */
    public function affectedReservations(CanteenBlackout $blackout): Collection
    {
        if (! Schema::hasTable('reservations')) {
            return collect();
        }

        $startsUtc = $this->boundaryUtc($blackout, 'starts_at');
        $endsUtc = $this->boundaryUtc($blackout, 'ends_at');

        if ($startsUtc === null || $endsUtc === null) {
            return collect();
        }

        $blackout->loadMissing('canteen');
        $tableIds = $blackout->canteen?->tables()->pluck('id')->all() ?? [];

        if ($tableIds === []) {
            return collect();
        }

        return Reservation::query()
            ->holding()
            ->whereIn('canteen_table_id', $tableIds)
            ->where('starts_at', '<', $endsUtc->toDateTimeString())
            ->where('ends_at', '>', $startsUtc->toDateTimeString())
            ->with('user:id,name,email,nim_nip')
            ->orderBy('starts_at')
            ->get();
    }

    /**
     * Daftar reservasi terdampak untuk banyak blackout dalam satu query batch.
     *
     * @param  Collection<int, CanteenBlackout>  $blackouts
     * @return array<int|string, Collection<int, Reservation>>
     */
    public function affectedReservationsByBlackout(Collection $blackouts): array
    {
        $blackouts = $blackouts->values();
        $grouped = [];

        foreach ($blackouts as $blackout) {
            $grouped[$blackout->getKey()] = collect();
        }

        if ($blackouts->isEmpty() || ! Schema::hasTable('reservations')) {
            return $grouped;
        }

        $canteenIds = $blackouts->pluck('canteen_id')->filter()->unique()->values()->all();
        $tables = CanteenTable::query()
            ->whereIn('canteen_id', $canteenIds === [] ? [-1] : $canteenIds)
            ->get(['id', 'canteen_id']);
        $tablesByCanteen = $tables->groupBy('canteen_id');

        $minStarts = null;
        $maxEnds = null;

        foreach ($blackouts as $blackout) {
            $starts = $this->boundaryUtc($blackout, 'starts_at');
            $ends = $this->boundaryUtc($blackout, 'ends_at');

            if ($starts === null || $ends === null) {
                continue;
            }

            $minStarts = $minStarts === null || $starts->lessThan($minStarts) ? $starts : $minStarts;
            $maxEnds = $maxEnds === null || $ends->greaterThan($maxEnds) ? $ends : $maxEnds;
        }

        if (! $minStarts instanceof CarbonImmutable || ! $maxEnds instanceof CarbonImmutable) {
            return $grouped;
        }

        $reservations = Reservation::query()
            ->holding()
            ->whereIn('canteen_table_id', $tables->pluck('id')->all())
            ->where('starts_at', '<', $maxEnds->toDateTimeString())
            ->where('ends_at', '>', $minStarts->toDateTimeString())
            ->with('user:id,name,email,nim_nip')
            ->orderBy('starts_at')
            ->get();

        foreach ($blackouts as $blackout) {
            $tableIds = $tablesByCanteen
                ->get($blackout->canteen_id, collect())
                ->pluck('id')
                ->all();

            $grouped[$blackout->getKey()] = $reservations
                ->filter(fn (Reservation $reservation): bool => in_array($reservation->canteen_table_id, $tableIds, true)
                    && $this->overlaps($blackout, $reservation->starts_at, $reservation->ends_at))
                ->values();
        }

        return $grouped;
    }

    /**
     * Baris reservasi terdampak yang aman dikirim ke UI.
     *
     * @param  Collection<int, Reservation>  $reservations
     * @return array<int, array<string, mixed>>
     */
    public function affectedReservationRows(Collection $reservations): array
    {
        return $reservations->map(function (Reservation $reservation): array {
            $starts = $reservation->starts_at?->setTimezone(self::LOCAL_TIMEZONE);
            $ends = $reservation->ends_at?->setTimezone(self::LOCAL_TIMEZONE);
            $status = $reservation->status;

            return [
                'id' => $reservation->getKey(),
                'code' => $reservation->code,
                'user_name' => $reservation->user->name ?? '-',
                'user_email' => $reservation->user->email ?? '-',
                'time_range_label' => $starts !== null && $ends !== null
                    ? $starts->format('H:i').'–'.$ends->format('H:i').' WIB'
                    : '—',
                'status' => $status->value,
                'status_label' => $status->label(),
                'can_resolve' => $status === ReservationStatus::Approved,
                'resolve_action_label' => $status === ReservationStatus::Approved ? 'Batalkan' : null,
            ];
        })->values()->all();
    }

    /**
     * Batalkan reservasi approved yang terdampak dan lepaskan klaim slotnya.
     */
    public function resolveReservation(
        CanteenBlackout $blackout,
        Reservation $reservation,
        User $admin,
        ?string $reason = null,
    ): Reservation {
        $trimmedReason = $reason !== null ? trim($reason) : '';

        return DB::transaction(function () use ($blackout, $reservation, $admin, $trimmedReason): Reservation {
            /** @var Reservation $current */
            $current = Reservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            /** @var CanteenBlackout|null $lockedBlackout */
            $lockedBlackout = CanteenBlackout::query()
                ->whereKey($blackout->getKey())
                ->first();

            if (! $lockedBlackout instanceof CanteenBlackout
                || $current->canteen_table_id === null
                || ! CanteenTable::query()
                    ->whereKey($current->canteen_table_id)
                    ->where('canteen_id', $lockedBlackout->canteen_id)
                    ->exists()) {
                throw BookingConflictException::forReason(
                    'Blackout tidak lagi berlaku untuk reservasi ini. Silakan segarkan halaman.',
                );
            }

            if (! $this->overlaps($lockedBlackout, $current->starts_at, $current->ends_at)) {
                throw BookingConflictException::forReason(
                    'Reservasi tidak lagi beririsan dengan jadwal tutup kantin. Silakan segarkan halaman.',
                );
            }

            if ($current->status !== ReservationStatus::Approved) {
                throw BookingConflictException::forReason(
                    'Hanya reservasi approved yang dapat dibatalkan lewat jalur blackout kantin.',
                );
            }

            $resolvedReason = $trimmedReason !== ''
                ? $trimmedReason
                : "Dibatalkan karena jadwal tutup kantin: {$lockedBlackout->title}.";

            $cancelled = $this->transitions->apply(
                $current,
                ReservationStatus::Cancelled,
                $admin,
                $resolvedReason,
                [
                    'canteen_blackout_id' => $lockedBlackout->getKey(),
                    'triggered_by' => 'canteen_blackout:resolve',
                ],
            );

            $this->audit->record(
                'canteen_blackout.resolved',
                $lockedBlackout,
                $admin,
                [],
                [
                    'reservation_id' => $cancelled->getKey(),
                    'code' => $cancelled->code,
                    'status' => ReservationStatus::Cancelled->value,
                    'reason' => $resolvedReason,
                ],
            );

            DB::afterCommit(static function () use ($cancelled, $admin, $resolvedReason): void {
                ReservationCancelled::dispatch($cancelled, $admin, $resolvedReason);
            });

            return $cancelled;
        });
    }

    /**
     * Blackout kantin yang sedang berlangsung dan mendatang untuk halaman publik.
     *
     * Payload publik sengaja tidak menyertakan `created_by` / data staf internal.
     *
     * @return array<int, array{id: int, title: string, reason: string|null, date_range_label: string, is_ongoing: bool}>
     */
    public function upcomingPublicForCanteen(Canteen $canteen, int $days = 30, int $limit = 5, ?CarbonInterface $now = null): array
    {
        $nowUtc = $now !== null
            ? CarbonImmutable::instance($now)->utc()
            : CarbonImmutable::now('UTC');
        $horizonUtc = $nowUtc->addDays($days);

        $blackouts = $canteen->blackouts()
            ->where('ends_at', '>=', $nowUtc->toDateTimeString())
            ->where('starts_at', '<=', $horizonUtc->toDateTimeString())
            ->orderBy('starts_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $rows = [];

        foreach ($blackouts as $blackout) {
            $startsUtc = $this->boundaryUtc($blackout, 'starts_at');
            $endsUtc = $this->boundaryUtc($blackout, 'ends_at');

            if ($startsUtc === null || $endsUtc === null) {
                continue;
            }

            $rows[] = [
                'id' => (int) $blackout->getKey(),
                'title' => (string) $blackout->title,
                'reason' => $blackout->reason !== null ? (string) $blackout->reason : null,
                'date_range_label' => $this->publicDateRangeLabel($startsUtc, $endsUtc),
                'is_ongoing' => $startsUtc->lessThanOrEqualTo($nowUtc)
                    && $endsUtc->greaterThanOrEqualTo($nowUtc),
            ];
        }

        return $rows;
    }

    /**
     * Label rentang blackout dalam WIB, ringkas bila mulai dan selesai di hari yang sama.
     */
    private function publicDateRangeLabel(CarbonImmutable $startsUtc, CarbonImmutable $endsUtc): string
    {
        $startsLocal = $startsUtc->setTimezone(self::LOCAL_TIMEZONE);
        $endsLocal = $endsUtc->setTimezone(self::LOCAL_TIMEZONE);

        if ($startsLocal->toDateString() === $endsLocal->toDateString()) {
            return $startsLocal->locale('id')->translatedFormat('d M Y, H:i')
                .' – '.$endsLocal->format('H:i').' WIB';
        }

        return $startsLocal->locale('id')->translatedFormat('d M Y, H:i')
            .' – '.$endsLocal->locale('id')->translatedFormat('d M Y, H:i').' WIB';
    }

    /**
     * Apakah dua interval saling beririsan.
     */
    private function overlaps(CanteenBlackout $blackout, ?CarbonImmutable $startsUtc, ?CarbonImmutable $endsUtc): bool
    {
        $blackoutStarts = $this->boundaryUtc($blackout, 'starts_at');
        $blackoutEnds = $this->boundaryUtc($blackout, 'ends_at');

        if ($blackoutStarts === null || $blackoutEnds === null
            || $startsUtc === null || $endsUtc === null) {
            return false;
        }

        return $startsUtc->lessThan($blackoutEnds)
            && $endsUtc->greaterThan($blackoutStarts);
    }

    /**
     * Batas waktu blackout sebagai instan UTC dari nilai mentah kolom.
     */
    private function boundaryUtc(CanteenBlackout $blackout, string $attribute): ?CarbonImmutable
    {
        $raw = $blackout->getRawOriginal($attribute);

        if ($raw === null || $raw === '') {
            return null;
        }

        return CarbonImmutable::parse((string) $raw, 'UTC');
    }
}
