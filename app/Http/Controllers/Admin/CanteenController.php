<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCanteenRequest;
use App\Http\Requests\UpdateCanteenRequest;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\TimeSlot;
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
            'defaults' => $this->defaults(),
        ]);
    }

    /**
     * Simpan kantin baru.
     */
    public function store(StoreCanteenRequest $request): RedirectResponse
    {
        $canteen = DB::transaction(fn (): Canteen => Canteen::query()->create([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
        ]));

        return redirect()
            ->route('admin.canteens.edit', $canteen)
            ->with('success', 'Kantin berhasil dibuat. Tambahkan meja dan slot di bawah.');
    }

    /**
     * Form edit kantin beserta meja dan slot.
     */
    public function edit(Canteen $canteen): Response
    {
        Gate::authorize('manage-system');

        $canteen->load(['tables', 'timeSlots']);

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
            'defaults' => $this->defaults(),
        ]);
    }

    /**
     * Perbarui data kantin.
     */
    public function update(UpdateCanteenRequest $request, Canteen $canteen): RedirectResponse
    {
        DB::transaction(function () use ($request, $canteen): void {
            $canteen->fill($request->validated());
            $canteen->save();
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
}
