<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Services\Booking\RoomApprovalPassService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Verifikasi publik Bukti Persetujuan Ruangan melalui signed URL.
 *
 * Endpoint ini read-only, dapat diakses tanpa login oleh petugas gedung,
 * satpam, atau laboran yang memindai QR Code pada lembar cetak. Reservasi
 * meja kantin ditolak karena memakai alur QR Pass kantin yang terpisah.
 */
class RoomPassVerificationController extends Controller
{
    public function show(Reservation $reservation, RoomApprovalPassService $passService): Response
    {
        abort_if($reservation->facility_id === null, 404);

        $reservation->load([
            'user:id,name',
            'facility:id,building_id,facility_type_id,code,name',
            'facility.building:id,code,name,address',
            'facility.facilityType:id,name',
            'approvedBy:id,name',
        ]);

        return Inertia::render('Bookings/VerifyRoomPass', [
            'verification' => $passService->verificationPayload($reservation),
        ]);
    }
}
