<?php

use App\Actions\Booking\CreateTableSlotReservationAction;
use App\Enums\ReservationStatus;
use App\Models\AuditLog;
use App\Models\Canteen;
use App\Models\CanteenBlackout;
use App\Models\CanteenTable;
use App\Models\Notification;
use App\Models\Reservation;
use App\Models\SlotClaim;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\CanteenBlackoutService;
use App\Services\Notifications\NotificationService;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));
    Mail::fake();

    $this->admin = User::factory()->admin()->create();
    $this->applicant = User::factory()->create();

    $this->canteen = Canteen::factory()->create([
        'open_time' => '10:00:00',
        'close_time' => '15:00:00',
    ]);
    $this->table = CanteenTable::factory()->fourSeats()->create(['canteen_id' => $this->canteen->id]);
    $this->slot = TimeSlot::factory()->create([
        'canteen_id' => $this->canteen->id,
        'start_time' => '11:00:00',
        'end_time' => '11:30:00',
    ]);

    $this->payload = [
        'title' => 'Libur kantin',
        'starts_at' => '2026-12-02 10:00',
        'ends_at' => '2026-12-02 12:00',
        'reason' => 'Kegiatan kampus.',
    ];
});

test('creating a canteen blackout stores UTC bounds and records audit', function () {
    $blackout = app(CanteenBlackoutService::class)->create($this->canteen, $this->admin, $this->payload);

    expect($blackout->getRawOriginal('starts_at'))->toBe('2026-12-02 03:00:00')
        ->and($blackout->getRawOriginal('ends_at'))->toBe('2026-12-02 05:00:00')
        ->and($blackout->canteen->getKey())->toBe($this->canteen->getKey())
        ->and(AuditLog::query()->where('action', 'canteen_blackout.created')->count())->toBe(1);
});

test('canteen blackout notifies an affected approved reservation idempotently', function () {
    $reservation = Reservation::factory()->canteen()->approved()->create([
        'user_id' => $this->applicant->id,
        'canteen_table_id' => $this->table->id,
        'time_slot_id' => $this->slot->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:30', 'Asia/Jakarta')->utc(),
    ]);

    $blackout = app(CanteenBlackoutService::class)->create($this->canteen, $this->admin, $this->payload);

    app(NotificationService::class)
        ->notifyCanteenBlackoutImpact($blackout, collect([$reservation]));

    $notification = Notification::query()
        ->where('type', 'canteen_blackout_impact')
        ->where('user_id', $this->applicant->id)
        ->first();

    expect($notification)->not->toBeNull()
        ->and($notification->event_key)->toBe("canteen_blackout:{$blackout->id}:reservation:{$reservation->id}")
        ->and(Notification::query()->where('type', 'canteen_blackout_impact')->count())->toBe(1);
});

test('blackoutsForDay returns only overlapping schedules and hasOverlap detects the interval', function () {
    $service = app(CanteenBlackoutService::class);
    $service->create($this->canteen, $this->admin, $this->payload);
    $service->create($this->canteen, $this->admin, [
        ...$this->payload,
        'title' => 'Libur besok',
        'starts_at' => '2026-12-03 10:00',
        'ends_at' => '2026-12-03 12:00',
    ]);

    $dayBlackouts = $service->blackoutsForDay($this->canteen, '2026-12-02');

    expect($dayBlackouts)->toHaveCount(1)
        ->and($dayBlackouts->first()->title)->toBe('Libur kantin');

    $startsUtc = CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc();
    $endsUtc = CarbonImmutable::parse('2026-12-02 11:30', 'Asia/Jakarta')->utc();

    expect($service->hasOverlap($this->canteen, $startsUtc, $endsUtc))->toBeTrue()
        ->and($service->hasOverlap(
            $this->canteen,
            CarbonImmutable::parse('2026-12-02 13:00', 'Asia/Jakarta')->utc(),
            CarbonImmutable::parse('2026-12-02 13:30', 'Asia/Jakarta')->utc(),
        ))->toBeFalse();
});

test('resolving a canteen blackout cancels the reservation and releases its slot claim', function () {
    $reservation = app(CreateTableSlotReservationAction::class)->execute(
        $this->applicant,
        $this->table,
        $this->slot,
        [
            'service_date' => '2026-12-02',
            'participant_count' => 2,
            'purpose' => 'Makan siang',
            'contact_phone' => '081234567890',
        ],
    );

    expect(SlotClaim::query()->where('reservation_id', $reservation->id)->count())->toBe(1);

    $blackout = app(CanteenBlackoutService::class)->create($this->canteen, $this->admin, $this->payload);

    $resolved = app(CanteenBlackoutService::class)->resolveReservation(
        $blackout,
        $reservation,
        $this->admin,
        'Kantin tutup untuk acara kampus.',
    );

    expect($resolved->status)->toBe(ReservationStatus::Cancelled)
        ->and(SlotClaim::query()->where('reservation_id', $reservation->id)->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'canteen_blackout.resolved')->count())->toBe(1)
        ->and(Notification::query()->where('type', 'reservation_cancelled')->count())->toBe(1);
});

test('an invalid canteen blackout range creates no record', function () {
    expect(fn () => app(CanteenBlackoutService::class)->create($this->canteen, $this->admin, [
        ...$this->payload,
        'ends_at' => '2026-12-02 09:00',
    ]))->toThrow(ValidationException::class);

    expect(CanteenBlackout::query()->count())->toBe(0);
});

test('an admin creates and deletes a canteen blackout through admin routes', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.canteens.blackouts.store', $this->canteen), $this->payload)
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $blackout = CanteenBlackout::query()->first();

    expect($blackout)->not->toBeNull()
        ->and($blackout->title)->toBe('Libur kantin')
        ->and((int) $blackout->created_by)->toBe($this->admin->id)
        ->and(AuditLog::query()->where('action', 'canteen_blackout.created')->count())->toBe(1);

    $this->actingAs($this->admin)
        ->delete(route('admin.canteens.blackouts.destroy', [
            'canteen' => $this->canteen->id,
            'blackout' => $blackout->id,
        ]))
        ->assertSessionHasNoErrors();

    expect(CanteenBlackout::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'canteen_blackout.deleted')->count())->toBe(1);
});

test('non-admin users are forbidden from managing canteen blackouts', function () {
    $blackout = app(CanteenBlackoutService::class)->create($this->canteen, $this->admin, $this->payload);
    $reservation = Reservation::factory()->canteen()->approved()->create([
        'user_id' => $this->applicant->id,
        'canteen_table_id' => $this->table->id,
        'time_slot_id' => $this->slot->id,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:30', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->applicant)
        ->post(route('admin.canteens.blackouts.store', $this->canteen), $this->payload)
        ->assertForbidden();

    $this->actingAs($this->applicant)
        ->delete(route('admin.canteens.blackouts.destroy', [
            'canteen' => $this->canteen->id,
            'blackout' => $blackout->id,
        ]))
        ->assertForbidden();

    $this->actingAs($this->applicant)
        ->postJson(route('admin.canteens.blackouts.resolve', [
            'canteen' => $this->canteen->id,
            'blackout' => $blackout->id,
            'reservation' => $reservation->id,
        ]), [])
        ->assertForbidden();
});

test('availability and booking endpoints reject a slot during a canteen blackout', function () {
    app(CanteenBlackoutService::class)->create($this->canteen, $this->admin, $this->payload);

    $this->actingAs($this->applicant)
        ->getJson(route('availability.show', [
            'resource_type' => 'canteen',
            'resource_id' => $this->canteen->id,
            'date' => '2026-12-02',
            'participants' => 2,
        ]))
        ->assertOk()
        ->assertJsonPath('slots.0.available', false)
        ->assertJsonPath('slots.0.reason', 'Kantin tutup sementara (blackout) pada jadwal tersebut.');

    $this->actingAs($this->applicant)
        ->postJson(route('bookings.store'), [
            'resource_type' => 'table_slot',
            'resource_id' => $this->table->id,
            'time_slot_id' => $this->slot->id,
            'service_date' => '2026-12-02',
            'participant_count' => 2,
            'purpose' => 'Makan siang',
            'contact_phone' => '081234567890',
        ])
        ->assertStatus(409)
        ->assertJsonPath('message', 'Kantin tutup sementara (blackout) pada jadwal tersebut.');

    expect(Reservation::query()->count())->toBe(0)
        ->and(SlotClaim::query()->count())->toBe(0);
});

test('the admin canteen edit page exposes blackouts with affected reservations', function () {
    $reservation = app(CreateTableSlotReservationAction::class)->execute(
        $this->applicant,
        $this->table,
        $this->slot,
        [
            'service_date' => '2026-12-02',
            'participant_count' => 2,
            'purpose' => 'Makan siang',
            'contact_phone' => '081234567890',
        ],
    );

    app(CanteenBlackoutService::class)->create($this->canteen, $this->admin, $this->payload);

    $this->actingAs($this->admin)
        ->get(route('admin.canteens.edit', $this->canteen))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Canteens/Form')
            ->has('blackouts', 1)
            ->where('blackouts.0.title', 'Libur kantin')
            ->where('blackouts.0.affected_reservations.0.code', $reservation->code)
        );
});

test('the admin resolve endpoint cancels an affected reservation and releases its claim', function () {
    $reservation = app(CreateTableSlotReservationAction::class)->execute(
        $this->applicant,
        $this->table,
        $this->slot,
        [
            'service_date' => '2026-12-02',
            'participant_count' => 2,
            'purpose' => 'Makan siang',
            'contact_phone' => '081234567890',
        ],
    );

    $blackout = app(CanteenBlackoutService::class)->create($this->canteen, $this->admin, $this->payload);

    $this->actingAs($this->admin)
        ->postJson(route('admin.canteens.blackouts.resolve', [
            'canteen' => $this->canteen->id,
            'blackout' => $blackout->id,
            'reservation' => $reservation->id,
        ]), ['reason' => 'Dibatalkan karena kantin tutup.'])
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::Cancelled->value);

    expect(SlotClaim::query()->where('reservation_id', $reservation->id)->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'canteen_blackout.resolved')->count())->toBe(1);
});
