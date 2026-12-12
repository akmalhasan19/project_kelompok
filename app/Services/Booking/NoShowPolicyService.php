<?php

namespace App\Services\Booking;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\User;
use App\Services\AuditLogService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Kebijakan akuntabilitas no-show & cooldown.
 *
 * Status cooldown dihitung dinamis dari reservasi berstatus `no_show`
 * dalam jendela waktu tertentu sesudah reset terakhir pengguna
 * (`users.booking_cooldown_reset_at`); tidak ada boolean tersimpan yang
 * bisa basi. Bila jumlah no-show mencapai ambang, pengguna dibatasi
 * membuat reservasi baru selama `cooldown_days` sejak no-show terakhir.
 * Akun Admin dikecualikan dari pembatasan.
 */
class NoShowPolicyService
{
    private const LOCAL_TIMEZONE = 'Asia/Jakarta';

    /**
     * Memo hasil evaluate() per instance agar grid ketersediaan (banyak slot
     * per request) tidak menembak query agregasi berulang. Kunci memuat
     * stempel reset sehingga hasil selalu segar sesudah reset cooldown.
     *
     * @var array<string, array{
     *     recent_no_show_count: int,
     *     threshold: int,
     *     window_days: int,
     *     cooldown_days: int,
     *     is_restricted: bool,
     *     restricted_until: CarbonImmutable|null,
     *     restricted_until_local: string|null,
     *     restriction_reason: string|null
     * }>
     */
    private array $evaluationCache = [];

    public function __construct(private readonly AuditLogService $auditLogs) {}

    /**
     * Evaluasi status no-show & cooldown satu pengguna.
     *
     * @return array{
     *     recent_no_show_count: int,
     *     threshold: int,
     *     window_days: int,
     *     cooldown_days: int,
     *     is_restricted: bool,
     *     restricted_until: CarbonImmutable|null,
     *     restricted_until_local: string|null,
     *     restriction_reason: string|null
     * }
     */
    public function evaluate(User $user, ?CarbonInterface $now = null): array
    {
        $nowUtc = $this->nowUtc($now);
        $windowDays = $this->windowDays();
        $threshold = $this->threshold();
        $cooldownDays = $this->cooldownDays();

        $windowStart = $nowUtc->subDays($windowDays);
        $effectiveStart = $windowStart;
        $resetAt = $user->booking_cooldown_reset_at;

        if ($resetAt instanceof CarbonInterface) {
            $resetUtc = CarbonImmutable::instance($resetAt)->utc();

            if ($resetUtc->greaterThan($windowStart)) {
                $effectiveStart = $resetUtc;
            }
        }

        $cacheKey = $user->getKey().'|'.$nowUtc->toIso8601String().'|'.(
            $resetAt instanceof CarbonInterface
                ? CarbonImmutable::instance($resetAt)->utc()->toIso8601String()
                : 'null'
        );

        if (isset($this->evaluationCache[$cacheKey])) {
            return $this->evaluationCache[$cacheKey];
        }

        $row = Reservation::query()
            ->where('user_id', $user->getKey())
            ->where('status', ReservationStatus::NoShow->value)
            ->where('starts_at', '>=', $effectiveStart)
            ->selectRaw('COUNT(*) AS total, MAX(starts_at) AS latest_starts_at')
            ->first();

        $count = (int) ($row?->getAttribute('total') ?? 0);
        $latestRaw = $row?->getAttribute('latest_starts_at');
        $latestStartsAt = is_string($latestRaw) && $latestRaw !== ''
            ? CarbonImmutable::parse($latestRaw, 'UTC')
            : null;

        $isRestricted = false;
        $restrictedUntil = null;

        if ($this->enabled()
            && ! $user->hasRole('Admin')
            && $count >= $threshold
            && $latestStartsAt !== null) {
            $candidate = $latestStartsAt->addDays($cooldownDays);

            if ($candidate->greaterThan($nowUtc)) {
                $isRestricted = true;
                $restrictedUntil = $candidate;
            }
        }

        $restrictedUntilLocal = $restrictedUntil !== null
            ? $restrictedUntil->setTimezone(self::LOCAL_TIMEZONE)->format('d M Y, H:i').' WIB'
            : null;

        $result = [
            'recent_no_show_count' => $count,
            'threshold' => $threshold,
            'window_days' => $windowDays,
            'cooldown_days' => $cooldownDays,
            'is_restricted' => $isRestricted,
            'restricted_until' => $restrictedUntil,
            'restricted_until_local' => $restrictedUntilLocal,
            'restriction_reason' => $isRestricted && $restrictedUntilLocal !== null
                ? sprintf(
                    'Anda dibatasi membuat reservasi baru sampai %s karena tercatat %d kali tidak hadir (no-show) dalam %d hari terakhir.',
                    $restrictedUntilLocal,
                    $count,
                    $windowDays,
                )
                : null,
        ];

        $this->evaluationCache[$cacheKey] = $result;

        return $result;
    }

    /**
     * Jumlah no-show recent untuk banyak pengguna dalam satu query agregasi.
     *
     * Setiap id yang diminta selalu hadir pada hasil (0 bila tidak ada).
     *
     * @param  array<int, int|string>  $userIds
     * @return array<int, int>
     */
    public function recentCountsForUsers(array $userIds, ?CarbonInterface $now = null): array
    {
        $aggregates = $this->batchAggregates($userIds, $this->nowUtc($now));

        $counts = [];

        foreach ($aggregates as $userId => $aggregate) {
            $counts[$userId] = $aggregate['count'];
        }

        return $counts;
    }

    /**
     * Ringkasan hitungan & status dibatasi untuk banyak pengguna (1 query).
     *
     * Perhitungan `is_restricted` di sini tidak mempertimbangkan role;
     * pengecualian Admin diterapkan pemanggil (model User sudah termuat).
     *
     * @param  array<int, int|string>  $userIds
     * @return array<int, array{recent_no_show_count: int, is_restricted: bool}>
     */
    public function summariesForUsers(array $userIds, ?CarbonInterface $now = null): array
    {
        $nowUtc = $this->nowUtc($now);
        $aggregates = $this->batchAggregates($userIds, $nowUtc);
        $threshold = $this->threshold();
        $cooldownDays = $this->cooldownDays();

        $summaries = [];

        foreach ($aggregates as $userId => $aggregate) {
            $isRestricted = $this->enabled()
                && $aggregate['count'] >= $threshold
                && $aggregate['latest'] !== null
                && $aggregate['latest']->addDays($cooldownDays)->greaterThan($nowUtc);

            $summaries[$userId] = [
                'recent_no_show_count' => $aggregate['count'],
                'is_restricted' => $isRestricted,
            ];
        }

        return $summaries;
    }

    /**
     * Bebaskan cooldown pengguna: catat stempel reset & audit trail.
     */
    public function resetCooldown(User $target, User $admin, ?string $reason = null): void
    {
        DB::transaction(function () use ($target, $admin, $reason): void {
            $oldResetAt = $target->booking_cooldown_reset_at;
            $nowUtc = CarbonImmutable::now('UTC');

            $target->booking_cooldown_reset_at = $nowUtc;
            $target->save();

            foreach (array_keys($this->evaluationCache) as $cacheKey) {
                if (str_starts_with($cacheKey, $target->getKey().'|')) {
                    unset($this->evaluationCache[$cacheKey]);
                }
            }

            $this->auditLogs->record(
                'user.cooldown_reset',
                $target,
                $admin,
                [
                    'booking_cooldown_reset_at' => $oldResetAt instanceof CarbonInterface
                        ? CarbonImmutable::instance($oldResetAt)->utc()->toIso8601String()
                        : null,
                ],
                [
                    'booking_cooldown_reset_at' => $nowUtc->toIso8601String(),
                    'reason' => $reason,
                ],
            );
        });
    }

    /**
     * Agregasi count & no-show terakhir per pengguna dalam satu query.
     *
     * Batas bawah efektif per pengguna adalah yang lebih baru antara awal
     * jendela (`now - window_days`) dan `booking_cooldown_reset_at`, lewat
     * `starts_at >= COALESCE(reset_at, window_start)` yang portabel lintas
     * SQLite/MySQL/PostgreSQL.
     *
     * @param  array<int, int|string>  $userIds
     * @return array<int, array{count: int, latest: CarbonImmutable|null}>
     */
    private function batchAggregates(array $userIds, CarbonImmutable $nowUtc): array
    {
        $result = [];

        foreach ($userIds as $userId) {
            $result[(int) $userId] = ['count' => 0, 'latest' => null];
        }

        if ($userIds === []) {
            return $result;
        }

        $windowStart = $nowUtc->subDays($this->windowDays())->format('Y-m-d H:i:s');

        $rows = DB::table('reservations')
            ->join('users', 'users.id', '=', 'reservations.user_id')
            ->whereIn('reservations.user_id', $userIds)
            ->where('reservations.status', ReservationStatus::NoShow->value)
            ->whereNull('reservations.deleted_at')
            ->where('reservations.starts_at', '>=', $windowStart)
            ->whereRaw(
                'reservations.starts_at >= COALESCE(users.booking_cooldown_reset_at, ?)',
                [$windowStart],
            )
            ->selectRaw('reservations.user_id AS user_id, COUNT(*) AS total, MAX(reservations.starts_at) AS latest_starts_at')
            ->groupBy('reservations.user_id')
            ->get();

        foreach ($rows as $row) {
            $latestRaw = $row->latest_starts_at;

            $result[(int) $row->user_id] = [
                'count' => (int) $row->total,
                'latest' => is_string($latestRaw) && $latestRaw !== ''
                    ? CarbonImmutable::parse($latestRaw, 'UTC')
                    : null,
            ];
        }

        return $result;
    }

    private function nowUtc(?CarbonInterface $now): CarbonImmutable
    {
        return $now !== null
            ? CarbonImmutable::instance($now)->utc()
            : CarbonImmutable::now('UTC');
    }

    private function enabled(): bool
    {
        return (bool) config('booking.no_show_policy.enabled', true);
    }

    private function windowDays(): int
    {
        return (int) config('booking.no_show_policy.window_days', 30);
    }

    private function threshold(): int
    {
        return (int) config('booking.no_show_policy.threshold', 3);
    }

    private function cooldownDays(): int
    {
        return (int) config('booking.no_show_policy.cooldown_days', 7);
    }
}
