<?php

namespace App\Http\Controllers;

use App\Http\Requests\AvailabilityRequest;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Facility;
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

            return response()->json(
                $availability->forFacility($facility, (string) $data['date'], $participants, $user, slotCount: $slotCount),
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
