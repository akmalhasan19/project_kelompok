<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\OperatingHourRequest;
use App\Models\Facility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class OperatingHourController extends Controller
{
    /**
     * Simpan atau perbarui jam operasional satu hari.
     */
    public function update(OperatingHourRequest $request, Facility $facility, int $day): RedirectResponse
    {
        Gate::authorize('update', $facility);

        abort_unless($day >= 0 && $day <= 6, 404);

        $isClosed = $request->boolean('is_closed');

        $facility->operatingHours()->updateOrCreate(
            ['day_of_week' => $day],
            [
                'opens_at' => $isClosed ? '00:00' : (string) $request->input('opens_at'),
                'closes_at' => $isClosed ? '00:00' : (string) $request->input('closes_at'),
                'is_closed' => $isClosed,
            ],
        );

        return back()->with('success', 'Jam operasional berhasil disimpan.');
    }
}
