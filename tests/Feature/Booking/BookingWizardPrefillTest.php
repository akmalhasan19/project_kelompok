<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->user = User::factory()->create();
    $this->facility = makeAvailabilityFacility(['capacity' => 40]);
});

test('the wizard prefills time and participants from valid query parameters', function () {
    $this->actingAs($this->user)
        ->get(route('bookings.create', [
            'resource_type' => 'interval',
            'facility_id' => $this->facility->id,
            'date' => '2026-12-03',
            'starts_at' => '09:00',
            'ends_at' => '11:00',
            'participants' => 20,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/CreateRoom')
            ->where('selectedFacilityId', $this->facility->id)
            ->where('initialDate', '2026-12-03')
            ->where('initialStartsAt', '09:00')
            ->where('initialEndsAt', '11:00')
            ->where('initialParticipants', 20)
            ->has('initialAvailability.slots')
        );
});

test('the wizard ignores invalid prefill query parameters', function () {
    $this->actingAs($this->user)
        ->get(route('bookings.create', [
            'resource_type' => 'interval',
            'facility_id' => $this->facility->id,
            'date' => '2026-12-03',
            'starts_at' => 'pagi',
            'ends_at' => '25:00',
            'participants' => 0,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/CreateRoom')
            ->where('initialStartsAt', null)
            ->where('initialEndsAt', null)
            ->where('initialParticipants', null)
        );

    $this->actingAs($this->user)
        ->get(route('bookings.create', [
            'resource_type' => 'interval',
            'facility_id' => $this->facility->id,
            'date' => '2026-12-03',
            'participants' => 'dua puluh',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/CreateRoom')
            ->where('initialStartsAt', null)
            ->where('initialEndsAt', null)
            ->where('initialParticipants', null)
        );
});

test('the wizard keeps its old defaults without prefill parameters', function () {
    $this->actingAs($this->user)
        ->get(route('bookings.create', [
            'resource_type' => 'interval',
            'facility_id' => $this->facility->id,
            'date' => '2026-12-03',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/CreateRoom')
            ->where('initialDate', '2026-12-03')
            ->where('initialStartsAt', null)
            ->where('initialEndsAt', null)
            ->where('initialParticipants', null)
        );
});
