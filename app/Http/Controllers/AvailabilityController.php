<?php

namespace App\Http\Controllers;

use App\Http\Requests\AvailabilityRequest;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Facility;
use App\Models\Reservation;
use App\Services\Availability\AvailabilityService;
use Illuminate\Http\JsonResponse;

class AvailabilityController extends Controller
{
    /**
     * Ketersediaan ruangan, kantin, atau meja kantin dalam bentuk JSON.
     */
    public function show(AvailabilityRequest $request, AvailabilityService $availability): JsonResponse
    {
        $data = $request->validated();
        $participants = (int) ($data['participants'] ?? 1);
        $slotCount = (int) ($data['slot_count'] ?? 1);
        $user = $request->user();

        if ($data['resource_type'] === 'interval') {
            $facility = Facility::query()
                ->active()
                ->findOrFail((int) $data['resource_id']);

            $ignoreReservationId = null;
            $requestedIgnoreId = $data['ignore_reservation_id'] ?? null;

            if ($user !== null && $requestedIgnoreId !== null) {
                $owned = Reservation::query()
                    ->whereKey((int) $requestedIgnoreId)
                    ->value('user_id');

                if ($owned !== null && (int) $owned === (int) $user->getKey()) {
                    $ignoreReservationId = (int) $requestedIgnoreId;
                }
            }

            return response()->json(
                $availability->forFacility($facility, (string) $data['date'], $participants, $user, slotCount: $slotCount, ignoreReservationId: $ignoreReservationId),
            );
        }

        if ($data['resource_type'] === 'canteen') {
            $canteen = Canteen::query()
                ->active()
                ->findOrFail((int) $data['resource_id']);

            return response()->json(
                $availability->forCanteen($canteen, (string) $data['date'], $participants, $user, slotCount: $slotCount),
            );
        }

        $table = CanteenTable::query()
            ->active()
            ->with('canteen')
            ->findOrFail((int) $data['resource_id']);

        return response()->json(
            $availability->forCanteenTable($table, (string) $data['date'], $participants, $user, slotCount: $slotCount),
        );
    }
}
