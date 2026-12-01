<?php

namespace App\Http\Controllers;

use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\TimeSlot;
use Inertia\Inertia;
use Inertia\Response;

class CanteenPublicController extends Controller
{
    /**
     * Katalog kantin aktif untuk guest.
     */
    public function index(): Response
    {
        $canteens = Canteen::query()
            ->active()
            ->withCount([
                'tables as active_tables_count' => fn ($query) => $query->where('is_active', true),
                'timeSlots as active_slots_count' => fn ($query) => $query->where('is_active', true),
            ])
            ->with(['tables' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('name')
            ->get()
            ->map(fn (Canteen $canteen): array => [
                'id' => $canteen->id,
                'code' => $canteen->code,
                'name' => $canteen->name,
                'location' => $canteen->location,
                'open_time' => $canteen->open_time?->format('H:i'),
                'close_time' => $canteen->close_time?->format('H:i'),
                'tables_count' => (int) $canteen->getAttribute('active_tables_count'),
                'slots_count' => (int) $canteen->getAttribute('active_slots_count'),
                'min_seats' => $canteen->tables->min('seat_count'),
                'max_seats' => $canteen->tables->max('seat_count'),
            ])
            ->all();

        return Inertia::render('Canteens/Index', [
            'canteens' => $canteens,
        ]);
    }

    /**
     * Detail kantin: meja, slot, dan aturan kantin.
     */
    public function show(int $canteen): Response
    {
        $model = Canteen::query()
            ->active()
            ->with([
                'tables' => fn ($query) => $query->where('is_active', true)->orderBy('code'),
                'timeSlots' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order'),
            ])
            ->findOrFail($canteen);

        return Inertia::render('Canteens/Show', [
            'canteen' => [
                'id' => $model->id,
                'code' => $model->code,
                'name' => $model->name,
                'location' => $model->location,
                'open_time' => $model->open_time?->format('H:i'),
                'close_time' => $model->close_time?->format('H:i'),
                'no_show_grace_minutes' => $model->no_show_grace_minutes,
                'auto_release_before_minutes' => $model->auto_release_before_minutes,
                'tables' => $model->tables
                    ->map(fn (CanteenTable $table): array => [
                        'id' => $table->id,
                        'code' => $table->code,
                        'seat_count' => $table->seat_count,
                        'zone' => $table->zone,
                    ])
                    ->values()
                    ->all(),
                'slots' => $model->timeSlots
                    ->map(fn (TimeSlot $slot): array => [
                        'id' => $slot->id,
                        'label' => $slot->label,
                        'start_time' => $slot->start_time?->format('H:i'),
                        'end_time' => $slot->end_time?->format('H:i'),
                        'sort_order' => $slot->sort_order,
                    ])
                    ->values()
                    ->all(),
                'total_seats' => $model->tables->sum('seat_count'),
                'max_seats' => $model->tables->max('seat_count'),
            ],
        ]);
    }
}
