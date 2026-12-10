<?php

use App\Enums\ReservationStatus;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Reservation;
use App\Models\TimeSlot;
use App\Models\User;
use Database\Seeders\CanteenSeeder;
use Database\Seeders\CanteenStaffSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Mail::fake();
});

/**
 * Reservasi meja kantin berstatus approved milik user tertentu.
 *
 * @param  array<string, mixed>  $overrides
 */
function canteenAuthorizationBooking(User $owner, Canteen $canteen, array $overrides = []): Reservation
{
    $table = CanteenTable::factory()->create(['canteen_id' => $canteen->id]);
    $slot = TimeSlot::factory()->create(['canteen_id' => $canteen->id]);

    return Reservation::factory()->canteen()->approved()->create([
        'user_id' => $owner->getKey(),
        'canteen_table_id' => $table->getKey(),
        'time_slot_id' => $slot->getKey(),
        ...$overrides,
    ]);
}

test('canteen staff seeder creates a verified demo account assigned to an active canteen', function () {
    $this->seed(CanteenSeeder::class);
    $this->seed(CanteenStaffSeeder::class);

    $staff = User::query()->where('email', CanteenStaffSeeder::DEMO_EMAIL)->firstOrFail();
    $canteen = Canteen::query()->where('code', 'KNT-BERKAH')->firstOrFail();

    expect($staff->hasRole('CanteenStaff'))->toBeTrue()
        ->and($staff->can('canteen.verify'))->toBeTrue()
        ->and($staff->can('canteen.checkin'))->toBeTrue()
        ->and($staff->email_verified_at)->not->toBeNull()
        ->and($canteen->isStaffedBy($staff))->toBeTrue();
});

test('canteen staff seeder is idempotent', function () {
    $this->seed(CanteenSeeder::class);
    $this->seed(CanteenStaffSeeder::class);
    $this->seed(CanteenStaffSeeder::class);

    $staff = User::query()->where('email', CanteenStaffSeeder::DEMO_EMAIL)->firstOrFail();

    expect(User::query()->where('email', CanteenStaffSeeder::DEMO_EMAIL)->count())->toBe(1)
        ->and($staff->assignedCanteens()->count())->toBe(1);
});

test('the owner of a canteen table booking cannot self check-in', function () {
    $owner = User::factory()->user()->create();
    $reservation = canteenAuthorizationBooking($owner, Canteen::factory()->create());

    expect(Gate::forUser($owner)->allows('checkIn', $reservation))->toBeFalse();

    $this->actingAs($owner)
        ->postJson(route('bookings.check-in', $reservation))
        ->assertForbidden();

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Approved);
});

test('admin may check in any canteen table booking', function () {
    $admin = User::factory()->admin()->create();
    $reservation = canteenAuthorizationBooking(User::factory()->user()->create(), Canteen::factory()->create());

    expect(Gate::forUser($admin)->allows('checkIn', $reservation))->toBeTrue();
});

test('canteen staff may only check in bookings of the canteen they are assigned to', function () {
    $canteen = Canteen::factory()->create();
    $otherCanteen = Canteen::factory()->create();
    $owner = User::factory()->user()->create();
    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($canteen);

    $assignedBooking = canteenAuthorizationBooking($owner, $canteen);
    $foreignBooking = canteenAuthorizationBooking($owner, $otherCanteen);

    expect(Gate::forUser($staff)->allows('checkIn', $assignedBooking))->toBeTrue()
        ->and(Gate::forUser($staff)->allows('checkIn', $foreignBooking))->toBeFalse();
});

test('assigned canteen staff can check in through the booking endpoint', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 09:50', 'Asia/Jakarta'));

    $canteen = Canteen::factory()->create(['no_show_grace_minutes' => 15]);
    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($canteen);

    $reservation = canteenAuthorizationBooking(User::factory()->user()->create(), $canteen, [
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 10:30', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($staff)
        ->postJson(route('bookings.check-in', $reservation))
        ->assertOk()
        ->assertJsonPath('reservation.status', ReservationStatus::CheckedIn->value);

    expect($reservation->fresh()->status)->toBe(ReservationStatus::CheckedIn);
});

test('managers and regular users cannot check in a canteen table booking', function () {
    $reservation = canteenAuthorizationBooking(User::factory()->user()->create(), Canteen::factory()->create());

    expect(Gate::forUser(User::factory()->manager()->create())->allows('checkIn', $reservation))->toBeFalse()
        ->and(Gate::forUser(User::factory()->user()->create())->allows('checkIn', $reservation))->toBeFalse();
});

test('room reservations keep the self check-in rule', function () {
    $user = User::factory()->user()->create();
    $reservation = Reservation::factory()->approved()->create([
        'user_id' => $user->getKey(),
        'facility_id' => makeAvailabilityFacility()->getKey(),
    ]);

    expect(Gate::forUser($user)->allows('checkIn', $reservation))->toBeTrue()
        ->and(Gate::forUser(User::factory()->user()->create())->allows('checkIn', $reservation))->toBeFalse();
});

test('the verify-canteen gate only passes for canteen staff and admins', function () {
    expect(Gate::forUser(User::factory()->canteenStaff()->create())->allows('verify-canteen'))->toBeTrue()
        ->and(Gate::forUser(User::factory()->admin()->create())->allows('verify-canteen'))->toBeTrue()
        ->and(Gate::forUser(User::factory()->user()->create())->allows('verify-canteen'))->toBeFalse()
        ->and(Gate::forUser(User::factory()->manager()->create())->allows('verify-canteen'))->toBeFalse();
});

test('the verifyCanteen policy respects canteen assignment', function () {
    $canteen = Canteen::factory()->create();
    $otherCanteen = Canteen::factory()->create();
    $staff = User::factory()->canteenStaff()->create();
    $staff->assignedCanteens()->attach($canteen);

    $assignedBooking = canteenAuthorizationBooking(User::factory()->user()->create(), $canteen);
    $foreignBooking = canteenAuthorizationBooking(User::factory()->user()->create(), $otherCanteen);

    expect(Gate::forUser($staff)->allows('verifyCanteen', $assignedBooking))->toBeTrue()
        ->and(Gate::forUser($staff)->allows('verifyCanteen', $foreignBooking))->toBeFalse()
        ->and(Gate::forUser(User::factory()->user()->create())->allows('verifyCanteen', $assignedBooking))->toBeFalse();
});
