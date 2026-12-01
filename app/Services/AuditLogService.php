<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Penulis audit trail terpusat dengan penyaringan data sensitif.
 */
class AuditLogService
{
    /**
     * Field yang tidak pernah disimpan ke audit.
     *
     * @var array<int, string>
     */
    private const REDACTED_KEYS = ['password', 'password_confirmation', 'token', 'remember_token', 'secret'];

    /**
     * Catat satu aksi audit.
     *
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function record(
        string $action,
        Model $subject,
        ?User $actor = null,
        array $oldValues = [],
        array $newValues = [],
    ): AuditLog {
        $request = app()->runningInConsole() ? null : request();

        return AuditLog::create([
            'user_id' => $actor?->getKey(),
            'action' => $action,
            'auditable_type' => $subject->getMorphClass(),
            'auditable_id' => $subject->getKey(),
            'old_values' => $this->sanitize($oldValues),
            'new_values' => $this->sanitize($newValues),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    /**
     * Hapus kunci sensitif dan nilai yang bukan skalar.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, scalar|null>
     */
    public function sanitize(array $values): array
    {
        $clean = [];

        foreach ($values as $key => $value) {
            if (in_array(strtolower((string) $key), self::REDACTED_KEYS, true)) {
                continue;
            }

            if (is_bool($value) || is_int($value) || is_float($value) || is_string($value) || $value === null) {
                $clean[(string) $key] = $value;
            }
        }

        return $clean;
    }
}
