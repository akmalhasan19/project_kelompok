<?php

namespace App\Http\Controllers;

use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\TimeSlot;
use App\Services\Availability\AvailabilityService;
use App\Services\CanteenBlackoutService;
use App\Services\CatalogCacheService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CanteenPublicController extends Controller
{
    /**
     * Katalog kantin aktif untuk guest, dengan filter pencarian GET 'q'.
     */
    public function index(Request $request, CatalogCacheService $catalogCache): Response
    {
        $q = mb_substr(trim((string) $request->input('q', '')), 0, 60);
        $canteens = $catalogCache->activeCanteenCatalog();

        if ($q !== '') {
            $needle = mb_strtolower($q);

            $canteens = array_values(array_filter(
                $canteens,
                static function (array $canteen) use ($needle): bool {
                    $haystack = mb_strtolower(implode(' ', array_filter([
                        $canteen['name'] ?? '',
                        $canteen['code'] ?? '',
                        $canteen['location'] ?? '',
                    ])));

                    return str_contains($haystack, $needle);
                }
            ));
        }

        return Inertia::render('Canteens/Index', [
            'canteens' => $canteens,
            'filters' => ['q' => $q],
        ]);
    }

    /**
     * Detail kantin: meja, slot, dan aturan kantin.
     */
    public function show(Request $request, int $canteen, AvailabilityService $availability, CanteenBlackoutService $canteenBlackoutService): Response
    {
        $model = Canteen::query()
            ->active()
            ->with([
                'tables' => fn ($query) => $query->where('is_active', true)->orderBy('code'),
                'timeSlots' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order'),
            ])
            ->findOrFail($canteen);

        $today = CarbonImmutable::now('Asia/Jakarta')->toDateString();
        $initialAvailability = $availability->forCanteen($model, $today, 2, $request->user(), slotCount: 1);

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
                'upcoming_blackouts' => $canteenBlackoutService->upcomingPublicForCanteen($model),
            ],
            'initialDate' => $today,
            'initialParticipants' => 2,
            'initialAvailability' => $initialAvailability,
        ]);
    }
}
