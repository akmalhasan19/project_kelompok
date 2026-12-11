<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AuditLogFilterRequest;
use App\Models\AuditLog;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman Audit Log Explorer untuk Admin.
 *
 * Kolom `audit_logs.created_at` disimpan memakai zona aplikasi (Asia/Jakarta),
 * sehingga batas hari filter `from`/`to` dihitung langsung pada zona tersebut.
 */
class AuditLogController extends Controller
{
    private const LOCAL_TIMEZONE = 'Asia/Jakarta';

    public function index(AuditLogFilterRequest $request): Response
    {
        Gate::authorize('audit.view');

        $validated = $request->validated();

        $action = $this->stringOrNull($validated['action'] ?? null);
        $auditableType = $this->stringOrNull($validated['auditable_type'] ?? null);
        $actor = $this->stringOrNull($validated['actor'] ?? null);
        $from = $this->stringOrNull($validated['from'] ?? null);
        $to = $this->stringOrNull($validated['to'] ?? null);
        $keyword = $this->stringOrNull($validated['q'] ?? null);

        /** @var Builder<AuditLog> $query */
        $query = AuditLog::query()
            ->with('user:id,name,email')
            ->latest('id');

        if ($action !== null) {
            $query->where('action', $action);
        }

        if ($auditableType !== null) {
            $query->where('auditable_type', 'App\\Models\\'.$auditableType);
        }

        if ($actor === 'system') {
            $query->whereNull('user_id');
        } elseif ($actor !== null) {
            $query->whereHas('user', function (Builder $builder) use ($actor): void {
                $builder->where(function (Builder $inner) use ($actor): void {
                    $inner->where('name', 'like', '%'.$actor.'%')
                        ->orWhere('email', 'like', '%'.$actor.'%');
                });
            });
        }

        if ($from !== null) {
            $query->where(
                'created_at',
                '>=',
                CarbonImmutable::parse($from, self::LOCAL_TIMEZONE)->startOfDay()->format('Y-m-d H:i:s'),
            );
        }

        if ($to !== null) {
            $query->where(
                'created_at',
                '<=',
                CarbonImmutable::parse($to, self::LOCAL_TIMEZONE)->endOfDay()->format('Y-m-d H:i:s'),
            );
        }

        if ($keyword !== null) {
            $query->where(function (Builder $builder) use ($keyword): void {
                $builder->where('ip_address', 'like', '%'.$keyword.'%')
                    ->orWhere('action', 'like', '%'.$keyword.'%');

                if (ctype_digit($keyword)) {
                    $builder->orWhere('auditable_id', (int) $keyword);
                }
            });
        }

        /** @var LengthAwarePaginator<int, array<string, mixed>> $logs */
        $logs = $query
            ->paginate(20)
            ->withQueryString()
            ->through(fn (AuditLog $log): array => $this->present($log));

        $actionOptions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action')
            ->map(fn (mixed $value): string => (string) $value)
            ->values()
            ->all();

        return Inertia::render('Admin/AuditLogs/Index', [
            'logs' => $logs,
            'filters' => [
                'action' => $action,
                'auditable_type' => $auditableType,
                'actor' => $actor,
                'from' => $from,
                'to' => $to,
                'q' => $keyword,
            ],
            'actionOptions' => $actionOptions,
            'auditableTypeOptions' => AuditLogFilterRequest::AUDITABLE_TYPES,
        ]);
    }

    /**
     * Bentuk satu baris audit log untuk tabel dan modal detail.
     *
     * @return array<string, mixed>
     */
    private function present(AuditLog $log): array
    {
        $actor = $log->user;

        return [
            'id' => $log->getKey(),
            'action' => $log->action,
            'actor' => $actor === null
                ? null
                : [
                    'name' => $actor->name,
                    'email' => $actor->email,
                ],
            'auditable_type' => class_basename($log->auditable_type),
            'auditable_id' => $log->auditable_id,
            'auditable_url' => $log->auditable_type === Reservation::class
                ? route('bookings.show', ['reservation' => $log->auditable_id])
                : null,
            'old_values' => $log->old_values,
            'new_values' => $log->new_values,
            'ip_address' => $log->ip_address,
            'user_agent' => $log->user_agent,
            'created_at_local' => $log->created_at?->format('d M Y, H:i'),
        ];
    }

    /**
     * Ambil nilai string yang tidak kosong dari input tervalidasi.
     */
    private function stringOrNull(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }
}
