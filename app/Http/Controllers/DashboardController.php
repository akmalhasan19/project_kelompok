<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Models\AuditLog;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Booking\NoShowPolicyService;
use App\Services\Booking\UserBookingSummaryService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman pendaratan `/dashboard` yang hidup dan sadar peran.
 *
 * Ringkasan booking selalu dihitung; ringkasan operasional hanya dihitung
 * bila pengguna memegang hak akses terkait, sehingga pengguna biasa tidak
 * menanggung query tambahan.
 */
class DashboardController extends Controller
{
    private const LOCAL_TIMEZONE = 'Asia/Jakarta';

    public function __construct(
        private readonly UserBookingSummaryService $bookingSummary,
        private readonly NoShowPolicyService $noShowPolicy,
    ) {}

    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $todayLocal = CarbonImmutable::now(self::LOCAL_TIMEZONE)->toDateString();

        return Inertia::render('Dashboard', [
            'bookingSummary' => $this->bookingSummary->forUser($user),
            'canteenSummary' => $user->can('canteen.verify')
                ? $this->canteenSummary($user, $todayLocal)
                : null,
            'managerSummary' => $user->can('reservation.approve')
                ? $this->managerSummary($user, $todayLocal)
                : null,
            'adminSummary' => $user->hasRole('Admin')
                ? $this->adminSummary($todayLocal)
                : null,
            'todayLabel' => CarbonImmutable::now(self::LOCAL_TIMEZONE)->format('d M Y').' (WIB)',
            'noShowStatus' => $this->noShowPolicy->evaluate($user),
        ]);
    }

    /**
     * Ringkasan operasional kantin dalam scope petugas.
     *
     * @return array<string, int>
     */
    private function canteenSummary(User $user, string $todayLocal): array
    {
        $canteenIds = $user->hasRole('Admin')
            ? Canteen::query()->active()->pluck('id')->all()
            : $user->assignedCanteens()
                ->where('canteens.is_active', true)
                ->pluck('canteens.id')
                ->all();

        $tableIds = $canteenIds === []
            ? []
            : CanteenTable::query()
                ->whereIn('canteen_id', $canteenIds)
                ->pluck('id')
                ->all();

        $scoped = fn () => Reservation::query()
            ->whereDate('service_date', $todayLocal)
            ->when(
                $tableIds === [],
                fn ($query) => $query->whereRaw('1 = 0'),
                fn ($query) => $query->whereIn('canteen_table_id', $tableIds),
            );

        return [
            'assigned_canteens_count' => count($canteenIds),
            'approved_today' => $scoped()
                ->where('status', ReservationStatus::Approved)
                ->count(),
            'checked_in_today' => $scoped()
                ->where('status', ReservationStatus::CheckedIn)
                ->count(),
        ];
    }

    /**
     * Ringkasan operasional fasilitas dalam scope manager.
     *
     * @return array<string, int>
     */
    private function managerSummary(User $user, string $todayLocal): array
    {
        $facilityIds = Facility::query()
            ->manageableBy($user)
            ->pluck('id')
            ->all();

        $scoped = fn () => Reservation::query()
            ->when(
                $facilityIds === [],
                fn ($query) => $query->whereRaw('1 = 0'),
                fn ($query) => $query->whereIn('facility_id', $facilityIds),
            );

        return [
            'assigned_facilities_count' => count($facilityIds),
            'pending_count' => $scoped()
                ->where('status', ReservationStatus::Pending)
                ->count(),
            'approved_today' => $scoped()
                ->where('status', ReservationStatus::Approved)
                ->whereDate('service_date', $todayLocal)
                ->count(),
        ];
    }

    /**
     * Ringkasan aktivitas global untuk Admin.
     *
     * @return array<string, int>
     */
    private function adminSummary(string $todayLocal): array
    {
        return [
            'active_today' => Reservation::query()
                ->holding()
                ->whereDate('service_date', $todayLocal)
                ->count(),
            'audit_logs_today' => AuditLog::query()
                ->whereDate('created_at', $todayLocal)
                ->count(),
        ];
    }
}
