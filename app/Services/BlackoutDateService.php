<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Events\BlackoutImpactDetected;
use App\Models\BlackoutDate;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class BlackoutDateService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    /**
     * Buat blackout dari input waktu lokal (Asia/Jakarta) dan simpan sebagai UTC.
     *
     * Jika blackout baru beririsan dengan reservasi yang sudah ada (pending/approved/checked_in),
     * reservasi tetap tercatat namun dicatat pada audit dan memicu event BlackoutImpactDetected (EC-09).
     *
     * @param  array{title: string, starts_at: string, ends_at: string, reason?: string|null}  $data
     */
    public function create(Facility $facility, ?User $user, array $data): BlackoutDate
    {
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');

        $startsAt = Carbon::parse($data['starts_at'], $timezone)->utc();
        $endsAt = Carbon::parse($data['ends_at'], $timezone)->utc();

        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages([
                'ends_at' => 'Waktu selesai blackout harus setelah waktu mulai.',
            ]);
        }

        return DB::transaction(function () use ($facility, $user, $data, $startsAt, $endsAt): BlackoutDate {
            /** @var BlackoutDate $blackout */
            $blackout = $facility->blackouts()->create([
                'title' => $data['title'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'reason' => $data['reason'] ?? null,
                'created_by' => $user?->getKey(),
            ]);

            $affected = $this->affectedReservations($blackout);

            $this->audit->record(
                'blackout.created',
                $blackout,
                $user,
                [],
                [
                    'facility_id' => $facility->getKey(),
                    'title' => $blackout->title,
                    'starts_at' => $startsAt->toIso8601String(),
                    'ends_at' => $endsAt->toIso8601String(),
                    'affected_reservation_ids' => $affected->pluck('id')->all(),
                ],
            );

            if ($affected->isNotEmpty()) {
                DB::afterCommit(static function () use ($blackout, $affected): void {
                    BlackoutImpactDetected::dispatch($blackout, $affected);
                });
            }

            return $blackout;
        });
    }

    /**
     * Buat blackout untuk beberapa fasilitas dalam satu transaksi.
     *
     * Setiap fasilitas tetap memperoleh baris blackout, audit, dan event
     * dampaknya sendiri agar blackout per ruangan dapat dikelola terpisah.
     *
     * @param  Collection<int, Facility>  $facilities
     * @param  array{title: string, starts_at: string, ends_at: string, reason?: string|null}  $data
     * @return array{created_count: int, total_affected_reservations: int, blackouts: Collection<int, BlackoutDate>}
     */
    public function createBulk(Collection $facilities, ?User $user, array $data): array
    {
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');

        $startsAt = Carbon::parse($data['starts_at'], $timezone)->utc();
        $endsAt = Carbon::parse($data['ends_at'], $timezone)->utc();

        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages([
                'ends_at' => 'Waktu selesai blackout harus setelah waktu mulai.',
            ]);
        }

        return DB::transaction(function () use ($facilities, $user, $data): array {
            /** @var Collection<int, BlackoutDate> $blackouts */
            $blackouts = collect();
            $totalAffectedReservations = 0;

            foreach ($facilities as $facility) {
                $blackout = $this->create($facility, $user, $data);
                $blackouts->push($blackout);
                $totalAffectedReservations += $this->affectedReservations($blackout)->count();
            }

            return [
                'created_count' => $blackouts->count(),
                'total_affected_reservations' => $totalAffectedReservations,
                'blackouts' => $blackouts,
            ];
        });
    }

    /**
     * Apakah reservasi beririsan dengan blackout pada fasilitas yang sama.
     *
     * Pembandingan memakai instan UTC dari kolom mentah blackout agar tidak
     * terpengaruh cast `datetime` yang membaca nilai UTC sebagai waktu lokal.
     */
    public function overlapsReservation(BlackoutDate $blackout, Reservation $reservation): bool
    {
        if ((int) $blackout->facility_id !== (int) $reservation->facility_id) {
            return false;
        }

        $blackoutStarts = $this->blackoutBoundaryUtc($blackout, 'starts_at');
        $blackoutEnds = $this->blackoutBoundaryUtc($blackout, 'ends_at');
        $reservationStarts = $reservation->starts_at;
        $reservationEnds = $reservation->ends_at;

        if ($blackoutStarts === null || $blackoutEnds === null
            || $reservationStarts === null || $reservationEnds === null) {
            return false;
        }

        return $reservationStarts->lessThan($blackoutEnds)
            && $reservationEnds->greaterThan($blackoutStarts);
    }

    /**
     * Reservasi aktif yang beririsan dengan setiap blackout dalam satu query.
     *
     * @param  Collection<int, BlackoutDate>  $blackouts
     * @return array<int|string, Collection<int, Reservation>>
     */
    public function affectedReservationsByBlackout(Collection $blackouts): array
    {
        if ($blackouts->isEmpty() || ! Schema::hasTable('reservations')) {
            return [];
        }

        $minStarts = null;
        $maxEnds = null;

        foreach ($blackouts as $blackout) {
            $starts = $this->blackoutBoundaryUtc($blackout, 'starts_at');
            $ends = $this->blackoutBoundaryUtc($blackout, 'ends_at');

            if ($starts === null || $ends === null) {
                continue;
            }

            $minStarts = $minStarts === null || $starts->lessThan($minStarts) ? $starts : $minStarts;
            $maxEnds = $maxEnds === null || $ends->greaterThan($maxEnds) ? $ends : $maxEnds;
        }

        if (! $minStarts instanceof CarbonImmutable || ! $maxEnds instanceof CarbonImmutable) {
            return [];
        }

        $reservations = Reservation::query()
            ->holding()
            ->whereIn('facility_id', $blackouts->pluck('facility_id')->unique()->values()->all())
            ->where('starts_at', '<', $maxEnds->toDateTimeString())
            ->where('ends_at', '>', $minStarts->toDateTimeString())
            ->with('user:id,name,email,nim_nip')
            ->orderBy('starts_at')
            ->get();

        $grouped = [];

        foreach ($blackouts as $blackout) {
            $grouped[$blackout->getKey()] = $reservations
                ->filter(fn (Reservation $reservation): bool => $this->overlapsReservation($blackout, $reservation))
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
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');

        return $reservations->map(function (Reservation $reservation) use ($timezone): array {
            $starts = $reservation->starts_at?->setTimezone($timezone);
            $ends = $reservation->ends_at?->setTimezone($timezone);
            $status = $reservation->status;

            return [
                'id' => $reservation->getKey(),
                'code' => $reservation->code,
                'user_name' => $reservation->user->name,
                'user_email' => $reservation->user->email,
                'time_range_label' => $starts !== null && $ends !== null
                    ? $starts->format('H:i').'–'.$ends->format('H:i').' WIB'
                    : '—',
                'status' => $status->value,
                'status_label' => $status->label(),
                'can_resolve' => in_array($status, [ReservationStatus::Pending, ReservationStatus::Approved], true),
                'resolve_action_label' => match ($status) {
                    ReservationStatus::Pending => 'Tolak',
                    ReservationStatus::Approved => 'Batalkan',
                    default => null,
                },
            ];
        })->values()->all();
    }

    /**
     * Daftar reservasi aktif yang beririsan dengan periode blackout.
     *
     * @return Collection<int, Reservation>
     */
    public function affectedReservations(BlackoutDate $blackout): Collection
    {
        if (! Schema::hasTable('reservations')) {
            return collect();
        }

        $startsUtc = $blackout->getRawOriginal('starts_at')
            ? Carbon::parse((string) $blackout->getRawOriginal('starts_at'), 'UTC')->toDateTimeString()
            : $blackout->starts_at->copy()->utc()->toDateTimeString();

        $endsUtc = $blackout->getRawOriginal('ends_at')
            ? Carbon::parse((string) $blackout->getRawOriginal('ends_at'), 'UTC')->toDateTimeString()
            : $blackout->ends_at->copy()->utc()->toDateTimeString();

        return Reservation::query()
            ->where('facility_id', $blackout->facility_id)
            ->holding()
            ->where('starts_at', '<', $endsUtc)
            ->where('ends_at', '>', $startsUtc)
            ->get();
    }

    /**
     * Blackout fasilitas yang sedang berlangsung dan mendatang untuk halaman publik.
     *
     * Jendela waktu memakai instan UTC dari kolom mentah (cast `datetime`
     * membaca nilai UTC sebagai waktu lokal), lalu label diformat dalam WIB.
     * Payload publik sengaja tidak menyertakan `created_by` / data staf internal.
     *
     * @return array<int, array{id: int, title: string, reason: string|null, date_range_label: string, is_ongoing: bool}>
     */
    public function upcomingPublicForFacility(Facility $facility, int $days = 30, int $limit = 5, ?CarbonInterface $now = null): array
    {
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');
        $nowUtc = $now !== null
            ? CarbonImmutable::instance($now)->utc()
            : CarbonImmutable::now('UTC');
        $horizonUtc = $nowUtc->addDays($days);

        $blackouts = $facility->blackouts()
            ->where('ends_at', '>=', $nowUtc->toDateTimeString())
            ->where('starts_at', '<=', $horizonUtc->toDateTimeString())
            ->orderBy('starts_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $rows = [];

        foreach ($blackouts as $blackout) {
            $startsUtc = $this->blackoutBoundaryUtc($blackout, 'starts_at');
            $endsUtc = $this->blackoutBoundaryUtc($blackout, 'ends_at');

            if ($startsUtc === null || $endsUtc === null) {
                continue;
            }

            $rows[] = [
                'id' => (int) $blackout->getKey(),
                'title' => (string) $blackout->title,
                'reason' => $blackout->reason !== null ? (string) $blackout->reason : null,
                'date_range_label' => $this->publicDateRangeLabel($startsUtc, $endsUtc, $timezone),
                'is_ongoing' => $startsUtc->lessThanOrEqualTo($nowUtc)
                    && $endsUtc->greaterThanOrEqualTo($nowUtc),
            ];
        }

        return $rows;
    }

    /**
     * Label rentang blackout dalam WIB, ringkas bila mulai dan selesai di hari yang sama.
     */
    private function publicDateRangeLabel(CarbonImmutable $startsUtc, CarbonImmutable $endsUtc, string $timezone): string
    {
        $startsLocal = $startsUtc->setTimezone($timezone);
        $endsLocal = $endsUtc->setTimezone($timezone);

        if ($startsLocal->toDateString() === $endsLocal->toDateString()) {
            return $startsLocal->locale('id')->translatedFormat('d M Y, H:i')
                .' – '.$endsLocal->format('H:i').' WIB';
        }

        return $startsLocal->locale('id')->translatedFormat('d M Y, H:i')
            .' – '.$endsLocal->locale('id')->translatedFormat('d M Y, H:i').' WIB';
    }

    /**
     * Batas waktu blackout sebagai instan UTC dari nilai mentah kolom.
     */
    private function blackoutBoundaryUtc(BlackoutDate $blackout, string $attribute): ?CarbonImmutable
    {
        $raw = $blackout->getRawOriginal($attribute);

        if ($raw === null || $raw === '') {
            return null;
        }

        return CarbonImmutable::parse((string) $raw, 'UTC');
    }
}
