<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BlackoutDateRequest;
use App\Models\BlackoutDate;
use App\Models\Facility;
use App\Services\BlackoutDateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class BlackoutDateController extends Controller
{
    /**
     * Tambahkan blackout baru pada fasilitas.
     */
    public function store(
        BlackoutDateRequest $request,
        Facility $facility,
        BlackoutDateService $service,
    ): RedirectResponse {
        Gate::authorize('manageCalendar', $facility);

        $data = $request->validated();

        $service->create($facility, $request->user(), [
            'title' => (string) $data['title'],
            'starts_at' => (string) $data['starts_at'],
            'ends_at' => (string) $data['ends_at'],
            'reason' => isset($data['reason']) ? (string) $data['reason'] : null,
        ]);

        return back()->with('success', 'Blackout berhasil ditambahkan.');
    }

    /**
     * Hapus blackout fasilitas.
     */
    public function destroy(Facility $facility, BlackoutDate $blackout): RedirectResponse
    {
        Gate::authorize('manageCalendar', $facility);

        abort_unless($blackout->facility_id === $facility->id, 404);

        $blackout->delete();

        return back()->with('success', 'Blackout dihapus.');
    }
}
