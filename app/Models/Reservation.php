<?php

namespace App\Models;

use App\Casts\UtcDateTime;
use App\Enums\ReservationStatus;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * @property ReservationStatus $status
 * @property string|null $code
 * @property int|null $facility_id
 * @property int|null $canteen_table_id
 * @property int|null $time_slot_id
 * @property int $slot_count
 * @property Carbon|null $service_date
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property CarbonImmutable|null $approved_at
 * @property CarbonImmutable|null $checked_in_at
 * @property string|null $check_in_token
 * @property string|null $check_in_pin
 * @property int|null $checked_in_by
 * @property string|null $check_in_method
 * @property CarbonImmutable|null $cancelled_at
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable|null $completed_at
 * @property string|null $attachment_path
 * @property string|null $attachment_original_name
 * @property string|null $attachment_mime_type
 * @property int|null $attachment_size
 */
class Reservation extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'code',
        'user_id',
        'facility_id',
        'canteen_table_id',
        'time_slot_id',
        'slot_count',
        'service_date',
        'starts_at',
        'ends_at',
        'status',
        'participant_count',
        'purpose',
        'attachment_path',
        'attachment_original_name',
        'attachment_mime_type',
        'attachment_size',
        'contact_name',
        'contact_phone',
        'buffer_before_minutes',
        'buffer_after_minutes',
        'cancellation_reason',
        'rejection_reason',
        'approved_by',
        'approved_at',
        'checked_in_at',
        'check_in_token',
        'check_in_pin',
        'checked_in_by',
        'check_in_method',
        'cancelled_at',
        'expires_at',
        'completed_at',
    ];

    /** @use HasFactory<ReservationFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'slot_count' => 1,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReservationStatus::class,
            'service_date' => 'date',
            'starts_at' => UtcDateTime::class,
            'ends_at' => UtcDateTime::class,
            'participant_count' => 'integer',
            'slot_count' => 'integer',
            'buffer_before_minutes' => 'integer',
            'buffer_after_minutes' => 'integer',
            'attachment_size' => 'integer',
            'approved_at' => UtcDateTime::class,
            'checked_in_at' => UtcDateTime::class,
            'cancelled_at' => UtcDateTime::class,
            'expires_at' => UtcDateTime::class,
            'completed_at' => UtcDateTime::class,
        ];
    }

    /**
     * Aturan integritas dasar reservasi.
     *
     * Constraint berlaku saat membuat maupun mengubah baris sehingga
     * reservasi tidak dapat Holds dua tipe resource sekaligus atau memiliki
     * interval waktu yang terbalik (F05.T01.S06).
     */
    protected static function booted(): void
    {
        static::creating(function (self $reservation): void {
            if ($reservation->code === null || $reservation->code === '') {
                $reservation->code = self::generateCode();
            }

            if ($reservation->canteen_table_id !== null) {
                if ($reservation->check_in_token === null || $reservation->check_in_token === '') {
                    $reservation->check_in_token = self::generateCheckInToken();
                }

                if ($reservation->check_in_pin === null || $reservation->check_in_pin === '') {
                    $reservation->check_in_pin = self::generateCheckInPin();
                }
            }
        });

        static::saving(function (self $reservation): void {
            if ($reservation->ends_at !== null && $reservation->starts_at !== null
                && $reservation->ends_at <= $reservation->starts_at) {
                throw new InvalidArgumentException('Waktu selesai reservasi harus setelah waktu mulai.');
            }

            $hasFacility = $reservation->facility_id !== null;
            $hasTable = $reservation->canteen_table_id !== null;

            if ($hasFacility === $hasTable) {
                throw new InvalidArgumentException('Reservasi harus memiliki tepat satu resource: fasilitas atau meja kantin.');
            }

            if ($hasTable && $reservation->time_slot_id === null) {
                throw new InvalidArgumentException('Reservasi meja kantin wajib menyertakan slot waktu.');
            }
        });
    }

    /**
     * Kode reservasi yang mudah dibaca, mis. `RSV-261204-A1B2C`.
     */
    public static function generateCode(): string
    {
        return 'RSV-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
    }

    /**
     * Token verifikasi check-in kantin (64 karakter hex) untuk payload QR.
     */
    public static function generateCheckInToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * PIN check-in manual 6 karakter tanpa karakter ambigu (`0/O/1/I`).
     */
    public static function generateCheckInPin(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $pin = '';

        for ($i = 0; $i < 6; $i++) {
            $pin .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $pin;
    }

    /**
     * Pemilik reservasi.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Fasilitas yang dipesan (untuk booking interval).
     *
     * @return BelongsTo<Facility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    /**
     * Meja kantin yang dipesan.
     *
     * @return BelongsTo<CanteenTable, $this>
     */
    public function canteenTable(): BelongsTo
    {
        return $this->belongsTo(CanteenTable::class);
    }

    /**
     * Slot waktu kantin yang dipesan.
     *
     * @return BelongsTo<TimeSlot, $this>
     */
    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }

    /**
     * Manager/admin yang menyetujui reservasi.
     *
     * @return BelongsTo<User, $this>
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Petugas/kiosk yang memverifikasi check-in reservasi kantin.
     *
     * @return BelongsTo<User, $this>
     */
    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    /**
     * Riwayat perubahan status.
     *
     * @return HasMany<ReservationStatusHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(ReservationStatusHistory::class)->orderBy('created_at');
    }

    /**
     * Klaim slot aktif (khusus reservasi kantin).
     *
     * @return HasOne<SlotClaim, $this>
     */
    public function slotClaim(): HasOne
    {
        return $this->hasOne(SlotClaim::class);
    }

    /**
     * Seluruh klaim slot yang masih atau pernah menahan reservasi ini.
     *
     * @return HasMany<SlotClaim, $this>
     */
    public function slotClaims(): HasMany
    {
        return $this->hasMany(SlotClaim::class);
    }

    /**
     * Audit trail reservasi.
     *
     * @return MorphMany<AuditLog, $this>
     */
    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable')->latest('id');
    }

    /**
     * Reservasi yang masih menahan slot.
     *
     * @param  Builder<static>  $query
     */
    public function scopeHolding(Builder $query): void
    {
        $query->whereIn('status', [
            ReservationStatus::Pending,
            ReservationStatus::Approved,
            ReservationStatus::CheckedIn,
        ]);
    }

    /**
     * Apakah reservasi masih menahan slot.
     */
    public function isHolding(): bool
    {
        return $this->status->isHolding();
    }

    /**
     * Apakah reservasi memiliki lampiran dokumen pendukung.
     */
    public function hasAttachment(): bool
    {
        return $this->attachment_path !== null && $this->attachment_path !== '';
    }
}
