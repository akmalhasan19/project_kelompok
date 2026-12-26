<?php

namespace App\Models;

use App\Casts\UtcDateTime;
use App\Notifications\VerifyEmailNotification;
use App\Services\UserAvatarService;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property CarbonImmutable|null $booking_cooldown_reset_at
 */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @var list<string> */
    protected $fillable = ['name', 'email', 'password', 'phone', 'nim_nip', 'avatar_path', 'theme_preference'];

    /** @var list<string> */
    protected $hidden = ['password', 'remember_token'];

    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'booking_cooldown_reset_at' => UtcDateTime::class,
        ];
    }

    /**
     * URL publik foto profil pada disk yang dipakai UserAvatarService.
     */
    public function avatarUrl(): ?string
    {
        return $this->avatar_path
            ? Storage::disk(UserAvatarService::DISK)->url($this->avatar_path)
            : null;
    }

    /**
     * Fasilitas yang ditugaskan ke user ini (untuk role Manager).
     *
     * @return BelongsToMany<Facility, $this>
     */
    public function managedFacilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'facility_user')->withTimestamps();
    }

    /**
     * Kantin yang ditugaskan ke user ini (untuk role CanteenStaff).
     *
     * @return BelongsToMany<Canteen, $this>
     */
    public function assignedCanteens(): BelongsToMany
    {
        return $this->belongsToMany(Canteen::class, 'canteen_user')->withTimestamps();
    }

    /**
     * The role names assigned to the user.
     *
     * @return array<int, string>
     */
    public function roleNames(): array
    {
        return $this->getRoleNames()->all();
    }

    /**
     * The permission names granted to the user through its roles.
     *
     * @return array<int, string>
     */
    public function permissionNames(): array
    {
        return $this->getAllPermissions()->pluck('name')->all();
    }

    /**
     * Send the email verification notification.
     *
     * Memakai notifikasi CampusSpace berbahasa Indonesia, bukan template
     * bawaan Laravel.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification);
    }
}
