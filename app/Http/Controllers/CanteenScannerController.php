<?php

namespace App\Http\Controllers;

use App\Actions\Booking\CheckInReservationAction;
use App\Actions\Booking\VerifyCanteenBookingAction;
use App\Enums\ReservationStatus;
use App\Http\Requests\ConfirmCanteenCheckInRequest;
use App\Http\Requests\VerifyCanteenBookingRequest;
use App\Models\Canteen;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman scanner penjaga kantin: verifikasi QR/PIN dan konfirmasi check-in.
 *
 * Daftar kantin selalu dibatasi pada penugasan `canteen_user` (Admin melihat
 * semua kantin aktif) agar petugas tidak dapat memverifikasi kantin lain.
 */
class CanteenScannerController extends Controller
{
    private const LOCAL_TIMEZONE = 'Asia/Jakarta';

    /**
     * Tampilkan scanner beserta daftar booking meja hari ini.
     */
    public function index(Request $request, VerifyCanteenBookingAction $verifyAction): Response
    {
        /** @var User $user */
        $user = $request->user();

        $canteens = $this->accessibleCanteens($user);
        $selectedCanteen = $this->selectedCanteen($request, $canteens);
        $qrInput = $request->query('qr');

        $initialVerification = is_string($qrInput) && trim($qrInput) !== ''
            ? $verifyAction->execute(trim($qrInput), $selectedCanteen, $user)
            : null;

        return Inertia::render('Canteen/Scanner', [
            'canteens' => $canteens
                ->map(fn (Canteen $canteen): array => [
                    'id' => $canteen->getKey(),
                    'code' => $canteen->code,
                    'name' => $canteen->name,
                    'location' => $canteen->location,
                ])
                ->values()
                ->all(),
            'selectedCanteenId' => $selectedCanteen?->getKey(),
            'today' => CarbonImmutable::now(self::LOCAL_TIMEZONE)->toDateString(),
            'reservations' => $selectedCanteen instanceof Canteen
                ? $this->todayReservations($selectedCanteen, $user)
                : [],
            'initialVerification' => $initialVerification,
        ]);
    }

    /**
     * Verifikasi QR / kode reservasi / PIN tanpa memuat ulang halaman kamera.
     */
    public function verify(
        VerifyCanteenBookingRequest $request,
        VerifyCanteenBookingAction $verifyAction,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $canteen = $this->resolveRequestedCanteen($user, $request->validated('canteen_id'));
        $input = $request->filled('qr_payload')
            ? (string) $request->validated('qr_payload')
            : (string) $request->validated('manual_code');

        return response()->json($verifyAction->execute($input, $canteen, $user));
    }

    /**
     * Konfirmasi check-in reservasi kantin oleh petugas/kiosk.
     */
    public function checkIn(
        ConfirmCanteenCheckInRequest $request,
        CheckInReservationAction $checkInAction,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $reservation = $this->resolveReservation($request);
        Gate::authorize('checkIn', $reservation);

        $checkedIn = $checkInAction->execute(
            $reservation,
            $user,
            null,
            (string) $request->validated('method'),
        );

        return response()->json([
            'message' => 'Check-in '.$checkedIn->code.' berhasil dicatat.',
            'reservation' => [
                'id' => $checkedIn->getKey(),
                'code' => $checkedIn->code,
                'status' => $checkedIn->status->value,
                'status_label' => $checkedIn->status->label(),
                'checked_in_at_local' => $checkedIn->checked_in_at !== null
                    ? $checkedIn->checked_in_at->setTimezone(self::LOCAL_TIMEZONE)->format('d M Y, H:i').' WIB'
                    : null,
                'checked_in_by_name' => $checkedIn->checkedInBy?->name,
                'check_in_method' => $checkedIn->check_in_method,
            ],
        ]);
    }

    /**
     * Kantin aktif yang boleh diakses user.
     *
     * @return Collection<int, Canteen>
     */
    private function accessibleCanteens(User $user): Collection
    {
        $query = Canteen::query()
            ->active()
            ->select(['id', 'code', 'name', 'location'])
            ->orderBy('name');

        if (! $user->hasRole('Admin')) {
            $query->whereHas('staff', fn ($staff) => $staff->where('users.id', $user->getKey()));
        }

        return $query->get();
    }

    /**
     * Kantin terpilih dari query string, default kantin pertama yang dapat diakses.
     *
     * @param  Collection<int, Canteen>  $canteens
     */
    private function selectedCanteen(Request $request, Collection $canteens): ?Canteen
    {
        $requestedId = (int) $request->query('canteen_id', 0);

        if ($requestedId > 0) {
            $selected = $canteens->firstWhere('id', $requestedId);

            abort_unless(
                $selected instanceof Canteen,
                403,
                'Anda tidak ditugaskan pada kantin tersebut.',
            );

            return $selected;
        }

        $first = $canteens->first();

        return $first instanceof Canteen ? $first : null;
    }

    /**
     * Kantin yang diminta endpoint POST; null berarti tanpa konteks kantin.
     */
    private function resolveRequestedCanteen(User $user, mixed $canteenId): ?Canteen
    {
        if ($canteenId === null || $canteenId === '') {
            return null;
        }

        $canteen = Canteen::query()->whereKey((int) $canteenId)->first();

        abort_if($canteen === null, 404, 'Kantin tidak ditemukan.');

        $canAccess = $user->hasRole('Admin') || $canteen->isStaffedBy($user);

        abort_unless(
            $canAccess && $canteen->is_active,
            403,
            'Anda tidak ditugaskan pada kantin tersebut.',
        );

        return $canteen;
    }

    /**
     * Reservasi kantin hari ini pada satu kantin untuk tabel pemantauan.
     *
     * @return array<int, array<string, mixed>>
     */
    private function todayReservations(Canteen $canteen, User $user): array
    {
        return Reservation::query()
            ->whereNotNull('canteen_table_id')
            ->whereDate('service_date', CarbonImmutable::now(self::LOCAL_TIMEZONE)->toDateString())
            ->whereHas('canteenTable', fn ($table) => $table->where('canteen_id', $canteen->getKey()))
            ->with([
                'user:id,name,nim_nip',
                'canteenTable:id,canteen_id,code,zone,seat_count',
                'timeSlot:id,label,start_time,end_time',
                'checkedInBy:id,name',
            ])
            ->orderBy('starts_at')
            ->get()
            ->map(function (Reservation $reservation) use ($user): array {
                $startLocal = $reservation->starts_at?->setTimezone(self::LOCAL_TIMEZONE);
                $endLocal = $reservation->ends_at?->setTimezone(self::LOCAL_TIMEZONE);

                return [
                    'id' => $reservation->getKey(),
                    'code' => $reservation->code,
                    'status' => $reservation->status->value,
                    'status_label' => $reservation->status->label(),
                    'table_code' => $reservation->canteenTable?->code,
                    'zone' => $reservation->canteenTable?->zone,
                    'time_range_label' => $startLocal !== null && $endLocal !== null
                        ? $startLocal->format('H:i').' – '.$endLocal->format('H:i')
                        : ($reservation->timeSlot instanceof TimeSlot ? $reservation->timeSlot->label : '—'),
                    'student_name' => $reservation->user?->name,
                    'student_nim' => $reservation->user?->nim_nip,
                    'participant_count' => (int) $reservation->participant_count,
                    'checked_in_at_local' => $reservation->checked_in_at !== null
                        ? $reservation->checked_in_at->setTimezone(self::LOCAL_TIMEZONE)->format('H:i')
                        : null,
                    'checked_in_by_name' => $reservation->checkedInBy?->name,
                    'check_in_method' => $reservation->check_in_method,
                    'can_confirm_check_in' => $reservation->status === ReservationStatus::Approved,
                    'can_complete' => $reservation->status === ReservationStatus::CheckedIn
                        && $user->can('complete', $reservation),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Reservasi kantin yang dituju request check-in.
     */
    private function resolveReservation(ConfirmCanteenCheckInRequest $request): Reservation
    {
        $query = Reservation::query()->with(['canteenTable.canteen', 'checkedInBy:id,name']);

        $reservation = $request->filled('reservation_id')
            ? $query->whereKey((int) $request->validated('reservation_id'))->first()
            : $query->where('check_in_token', (string) $request->validated('check_in_token'))->first();

        abort_if($reservation === null, 404, 'Reservasi tidak ditemukan.');
        abort_if($reservation->canteen_table_id === null, 404, 'Reservasi ini bukan booking meja kantin.');

        return $reservation;
    }
}
