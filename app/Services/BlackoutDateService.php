<?php

namespace App\Services;

use App\Events\BlackoutImpactDetected;
use App\Models\BlackoutDate;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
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
}
