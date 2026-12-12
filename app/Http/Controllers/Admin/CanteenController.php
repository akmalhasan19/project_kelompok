<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCanteenRequest;
use App\Http\Requests\UpdateCanteenRequest;
use App\Models\Canteen;
use App\Models\CanteenBlackout;
use App\Models\CanteenTable;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\CanteenBlackoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CanteenController extends Controller
{
    /**
     * Daftar kantin untuk admin.
     */
    public function index(): Response
    {
        Gate::authorize('manage-system');

        $canteens = Canteen::query()
            ->withCount([
                'tables',
                'timeSlots',
                'tables as active_tables_count' => fn ($query) => $query->where('is_active', true),
                'timeSlots as active_slots_count' => fn ($query) => $query->where('is_active', true),
            ])
            ->orderBy('code')
            ->get()
            ->map(fn (Canteen $canteen): array => $this->summary($canteen))
            ->all();

        return Inertia::render('Admin/Canteens/Index', [
            'canteens' => $canteens,
        ]);
    }

    /**
     * Form pembuatan kantin.
     */
    public function create(): Response
    {
        Gate::authorize('manage-system');

        return Inertia::render('Admin/Canteens/Form', [
            'canteen' => null,
            'tables' => [],
            'slots' => [],
            'staff' => [],
            'staffOptions' => $this->canteenStaffOptions(),
            'defaults' => $this->defaults(),
        ]);
    }

    /**
     * Simpan kantin baru.
     */
    public function store(StoreCanteenRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $hasStaffInput = $request->has('staff_ids');
        $staffIds = (array) ($data['staff_ids'] ?? []);
        $isActive = $request->boolean('is_active', true);

        unset($data['staff_ids']);

        $canteen = DB::transaction(function () use ($data, $staffIds, $hasStaffInput, $isActive): Canteen {
            $canteen = Canteen::query()->create([
                ...$data,
                'is_active' => $isActive,
            ]);

            if ($hasStaffInput) {
                $this->syncStaff($canteen, $staffIds);
            }

            return $canteen;
        });

        return redirect()
            ->route('admin.canteens.edit', $canteen)
            ->with('success', 'Kantin berhasil dibuat. Tambahkan meja dan slot di bawah.');
    }

    /**
     * Form edit kantin beserta meja dan slot.
     */
    public function edit(Canteen $canteen, CanteenBlackoutService $blackouts): Response
    {
        Gate::authorize('manage-system');

        $canteen->load(['tables', 'timeSlots', 'staff:id,name,email']);

        return Inertia::render('Admin/Canteens/Form', [
            'canteen' => $this->summary($canteen),
            'tables' => $canteen->tables
                ->map(fn (CanteenTable $table): array => [
                    'id' => $table->id,
                    'code' => $table->code,
                    'seat_count' => $table->seat_count,
                    'zone' => $table->zone,
                    'is_active' => $table->is_active,
                    'has_active_reservations' => $table->hasActiveReservations(),
                ])
                ->values()
                ->all(),
            'slots' => $canteen->timeSlots
                ->map(fn (TimeSlot $slot): array => [
                    'id' => $slot->id,
                    'label' => $slot->label,
                    'start_time' => $slot->start_time?->format('H:i'),
                    'end_time' => $slot->end_time?->format('H:i'),
                    'sort_order' => $slot->sort_order,
                    'is_active' => $slot->is_active,
                    'has_active_reservations' => $slot->hasActiveReservations(),
                ])
                ->values()
                ->all(),
            'staff' => $canteen->staff
                ->map(fn (User $member): array => [
                    'id' => $member->getKey(),
                    'name' => $member->name,
                    'email' => $member->email,
                ])
                ->values()
                ->all(),
            'staffOptions' => $this->canteenStaffOptions(),
            'defaults' => $this->defaults(),
            'blackouts' => $this->blackoutRows($canteen, $blackouts),
        ]);
    }

    /**
     * Perbarui data kantin.
     */
    public function update(UpdateCanteenRequest $request, Canteen $canteen): RedirectResponse
    {
        DB::transaction(function () use ($request, $canteen): void {
            $data = $request->validated();
            $hasStaffInput = $request->has('staff_ids');
            $staffIds = (array) ($data['staff_ids'] ?? []);

            unset($data['staff_ids']);

            $canteen->fill($data);
            $canteen->save();

            if ($hasStaffInput) {
                $this->syncStaff($canteen, $staffIds);
            }
        });

        return redirect()
            ->route('admin.canteens.edit', $canteen)
            ->with('success', 'Kantin berhasil diperbarui.');
    }

    /**
     * Arsipkan kantin tanpa menghapus meja dan slotnya.
     */
    public function archive(Canteen $canteen): RedirectResponse
    {
        Gate::authorize('manage-system');

        $name = $canteen->name;
        $canteen->forceFill(['is_active' => false])->save();

        return redirect()
            ->route('admin.canteens.index')
            ->with('success', "Kantin {$name} diarsipkan dan disembunyikan dari katalog publik.");
    }

    /**
     * Jadwal tutup kantin lengkap dengan reservasi meja terdampak.
     *
     * @return array<int, array<string, mixed>>
     */
    private function blackoutRows(Canteen $canteen, CanteenBlackoutService $blackouts): array
    {
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');

        $models = $canteen->blackouts()
            ->with('creator:id,name')
            ->latest('starts_at')
            ->get();
        $affected = $blackouts->affectedReservationsByBlackout($models);

        return $models->map(fn (CanteenBlackout $blackout): array => [
            'id' => $blackout->getKey(),
            'title' => $blackout->title,
            'reason' => $blackout->reason,
            'starts_at_local' => $blackout->starts_at->setTimezone($timezone)->format('d M Y, H:i').' WIB',
            'ends_at_local' => $blackout->ends_at->setTimezone($timezone)->format('d M Y, H:i').' WIB',
            'created_by_name' => $blackout->creator->name ?? 'Sistem',
            'affected_reservations' => $blackouts->affectedReservationRows(
                $affected[$blackout->getKey()] ?? collect(),
            ),
        ])->values()->all();
    }

    /**
     * Ringkasan kantin untuk tabel admin.
     *
     * @return array<string, mixed>
     */
    private function summary(Canteen $canteen): array
    {
        return [
            'id' => $canteen->id,
            'code' => $canteen->code,
            'name' => $canteen->name,
            'location' => $canteen->location,
            'open_time' => $canteen->open_time?->format('H:i'),
            'close_time' => $canteen->close_time?->format('H:i'),
            'is_active' => $canteen->is_active,
            'no_show_grace_minutes' => $canteen->no_show_grace_minutes,
            'auto_release_before_minutes' => $canteen->auto_release_before_minutes,
            'tables_count' => (int) $canteen->getAttribute('tables_count'),
            'active_tables_count' => (int) $canteen->getAttribute('active_tables_count'),
            'slots_count' => (int) $canteen->getAttribute('time_slots_count'),
            'active_slots_count' => (int) $canteen->getAttribute('active_slots_count'),
        ];
    }

    /**
     * Nilai awal form kantin.
     *
     * @return array<string, mixed>
     */
    private function defaults(): array
    {
        return [
            'open_time' => '10:00',
            'close_time' => '15:00',
            'no_show_grace_minutes' => 15,
            'auto_release_before_minutes' => 0,
            'slot_duration' => 30,
        ];
    }

    /**
     * Akun ber-role CanteenStaff yang dapat ditugaskan ke kantin.
     *
     * @return array<int, array{id: int, name: string, email: string}>
     */
    private function canteenStaffOptions(): array
    {
        return User::query()
            ->role('CanteenStaff')
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $user): array => [
                'id' => (int) $user->getKey(),
                'name' => (string) $user->name,
                'email' => (string) $user->email,
            ])
            ->values()
            ->all();
    }

    /**
     * Sinkronkan penugasan penjaga kantin; hanya akun CanteenStaff yang dipakai.
     *
     * @param  array<int, mixed>  $staffIds
     */
    private function syncStaff(Canteen $canteen, array $staffIds): void
    {
        $ids = User::query()
            ->role('CanteenStaff')
            ->whereIn('id', array_map('intval', $staffIds))
            ->pluck('id')
            ->all();

        $canteen->staff()->sync($ids);
    }
}
