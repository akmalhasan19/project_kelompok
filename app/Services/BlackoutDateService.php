<?php

namespace App\Services;

use App\Models\BlackoutDate;
use App\Models\Facility;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class BlackoutDateService
{
    /**
     * Buat blackout dari input waktu lokal (Asia/Jakarta) dan simpan sebagai UTC.
     *
     * @param  array{title: string, starts_at: string, ends_at: string, reason?: string|null}  $data
     */
    public function create(Facility $facility, ?User $user, array $data): BlackoutDate
    {
        $timezone = (string) config('app.timezone');

        $startsAt = Carbon::parse($data['starts_at'], $timezone)->utc();
        $endsAt = Carbon::parse($data['ends_at'], $timezone)->utc();

        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages([
                'ends_at' => 'Waktu selesai blackout harus setelah waktu mulai.',
            ]);
        }

        return $facility->blackouts()->create([
            'title' => $data['title'],
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'reason' => $data['reason'] ?? null,
            'created_by' => $user?->getKey(),
        ]);
    }
}
