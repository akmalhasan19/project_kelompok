<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\BlackoutDate;
use App\Models\Facility;
use App\Services\BlackoutDateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pengelolaan blackout fasilitas oleh Manager sesuai scope assignment dan Admin.
 */
class BlackoutDateController extends Controller
{
    private const LOCAL_TIMEZONE = 'Asia/Jakarta';

    public function index(Request $request): Response
    {
        $user = $request->user();

        $assignedFacilities = Facility::query()
            ->manageableBy($user)
            ->with('building:id,name')
            ->orderBy('name')
            ->get(['id', 'building_id', 'code', 'name']);

        $assignedIds = $assignedFacilities->pluck('id')->all();

        $blackouts = BlackoutDate::query()
            ->whereIn('facility_id', $assignedIds === [] ? [-1] : $assignedIds)
            ->with(['facility:id,building_id,code,name', 'facility.building:id,name', 'creator:id,name'])
            ->latest('starts_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (BlackoutDate $blackout): array => [
                'id' => $blackout->getKey(),
                'facility_id' => $blackout->facility_id,
                'facility_name' => $blackout->facility->name ?? 'Fasilitas',
                'building_name' => $blackout->facility?->building?->name,
                'title' => $blackout->title,
                'reason' => $blackout->reason,
                'starts_at_local' => $blackout->starts_at
                    ->setTimezone(self::LOCAL_TIMEZONE)
                    ->format('d M Y, H:i').' WIB',
                'ends_at_local' => $blackout->ends_at
                    ->setTimezone(self::LOCAL_TIMEZONE)
                    ->format('d M Y, H:i').' WIB',
                'created_by_name' => $blackout->creator->name ?? 'Sistem',
            ]);

        return Inertia::render('Manager/Blackouts', [
            'blackouts' => $blackouts,
            'assignedFacilities' => $assignedFacilities->map(fn (Facility $facility): array => [
                'id' => $facility->getKey(),
                'code' => $facility->code,
                'name' => $facility->name,
                'building' => $facility->building?->name,
            ])->values()->all(),
        ]);
    }

    public function store(Request $request, BlackoutDateService $service): RedirectResponse
    {
        $validated = $request->validate([
            'facility_id' => ['required', 'integer', 'exists:facilities,id'],
            'title' => ['required', 'string', 'max:120'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'reason' => ['nullable', 'string', 'max:255'],
        ], [
            'facility_id.required' => 'Fasilitas wajib dipilih.',
            'title.required' => 'Judul blackout wajib diisi.',
            'ends_at.after' => 'Waktu selesai blackout harus setelah waktu mulai.',
        ]);

        $facility = Facility::query()->findOrFail((int) $validated['facility_id']);
        Gate::authorize('manageCalendar', $facility);

        $blackout = $service->create($facility, $request->user(), [
            'title' => (string) $validated['title'],
            'starts_at' => (string) $validated['starts_at'],
            'ends_at' => (string) $validated['ends_at'],
            'reason' => isset($validated['reason']) ? (string) $validated['reason'] : null,
        ]);

        $affectedCount = $service->affectedReservations($blackout)->count();

        if ($affectedCount > 0) {
            return back()->with(
                'warning',
                "Blackout ditambahkan. Terdapat {$affectedCount} reservasi aktif yang beririsan dan perlu ditinjau.",
            );
        }

        return back()->with('success', 'Blackout berhasil ditambahkan.');
    }

    public function destroy(BlackoutDate $blackout): RedirectResponse
    {
        $blackout->loadMissing('facility');
        Gate::authorize('manageCalendar', $blackout->facility);

        $blackout->delete();

        return back()->with('success', 'Blackout berhasil dihapus.');
    }
}
