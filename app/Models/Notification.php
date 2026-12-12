<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

/**
 * Notifikasi in-app idempotent per `event_key`.
 *
 * @property Carbon|null $read_at
 * @property Carbon|null $emailed_at
 */
class Notification extends Model
{
    private const UNREAD_COUNT_CACHE_TTL_SECONDS = 60;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'reservation_id',
        'event_key',
        'type',
        'title',
        'body',
        'url',
        'read_at',
        'emailed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'emailed_at' => 'datetime',
        ];
    }

    /**
     * Penerima notifikasi.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Reservasi terkait (opsional).
     *
     * @return BelongsTo<Reservation, $this>
     */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /**
     * Hanya notifikasi yang belum dibaca.
     *
     * @param  Builder<static>  $query
     */
    public function scopeUnread(Builder $query): void
    {
        $query->whereNull('read_at');
    }

    /**
     * Kunci cache jumlah notifikasi belum dibaca milik satu pengguna.
     */
    public static function unreadCountCacheKey(int|string $userId): string
    {
        return sprintf('campusspace:user:%s:unread_notifications_count', $userId);
    }

    /**
     * Jumlah notifikasi belum dibaca dari cache ber-TTL pendek (60 detik).
     */
    public static function cachedUnreadCountFor(int|string $userId): int
    {
        $count = Cache::remember(
            self::unreadCountCacheKey($userId),
            self::UNREAD_COUNT_CACHE_TTL_SECONDS,
            static fn (): int => static::query()->where('user_id', $userId)->unread()->count(),
        );

        return (int) $count;
    }

    /**
     * Lepas cache jumlah notifikasi belum dibaca milik satu pengguna.
     */
    public static function forgetUnreadCountCache(int|string|null $userId): void
    {
        if ($userId === null || $userId === '') {
            return;
        }

        Cache::forget(self::unreadCountCacheKey($userId));
    }

    /**
     * Tandai notifikasi sebagai sudah dibaca.
     */
    public function markAsRead(): void
    {
        if ($this->read_at === null) {
            $this->forceFill(['read_at' => now()])->save();
        }
    }
}
