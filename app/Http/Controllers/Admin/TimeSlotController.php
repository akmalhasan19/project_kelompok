<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Canteen\GenerateTimeSlotsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateTimeSlotsRequest;
use App\Models\Canteen;
use App\Models\TimeSlot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class TimeSlotController extends Controller
{
    /**
     * Generate slot tetap berdasarkan jam operasional kantin.
     */
    public function generate(
        GenerateTimeSlotsRequest $request,
        Canteen $canteen,
        GenerateTimeSlotsAction $action,
    ): RedirectResponse {
        Gate::authorize('manage-system');

        $data = $request->validated();

        $result = $action->handle(
            $canteen,
            Carbon::parse((string) $data['from']),
            Carbon::parse((string) $data['to']),
            (int) ($data['duration'] ?? GenerateTimeSlotsAction::DEFAULT_DURATION_MINUTES),
        );

        return back()->with(
            'success',
            "Slot diproses: {$result['created']} baru, {$result['existing']} sudah ada.",
        );
    }

    /**
     * Aktifkan atau nonaktifkan slot.
     */
    public function update(Request $request, Canteen $canteen, TimeSlot $slot): RedirectResponse
    {
        Gate::authorize('manage-system');

        $this->ensureOwned($canteen, $slot);

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        if ($slot->hasActiveReservations()) {
            return back()->with('error', 'Slot masih dipakai reservasi aktif dan tidak dapat diubah.');
        }

        $slot->forceFill(['is_active' => (bool) $data['is_active']])->save();

        return back()->with('success', 'Status slot diperbarui.');
    }

    /**
     * Hapus slot yang belum dipakai reservasi aktif.
     */
    public function destroy(Canteen $canteen, TimeSlot $slot): RedirectResponse
    {
        Gate::authorize('manage-system');

        $this->ensureOwned($canteen, $slot);

        if ($slot->hasActiveReservations()) {
            return back()->with('error', 'Slot masih dipakai reservasi aktif dan tidak dapat dihapus.');
        }

        $slot->delete();

        return back()->with('success', 'Slot dihapus.');
    }

    /**
     * Pastikan slot memang milik kantin pada route.
     */
    private function ensureOwned(Canteen $canteen, TimeSlot $slot): void
    {
        abort_unless($slot->canteen_id === $canteen->id, 404);
    }
}
