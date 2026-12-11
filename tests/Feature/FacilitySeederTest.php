<?php

use App\Models\BlackoutDate;
use App\Models\Building;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Models\OperatingHour;
use Database\Seeders\FacilitySeeder;

test('the facility seeder seeds buildings, types, facilities, operating hours, and overrides', function () {
    $this->seed(FacilitySeeder::class);

    $lab1 = Facility::query()->where('code', 'FT-LAB1')->sole();
    $field = Facility::query()->where('code', 'OLR-01')->sole();
    $auditorium = Facility::query()->where('code', 'AUD-SUWARSONO')->sole();

    expect(Building::query()->count())->toBe(11)
        ->and(FacilityType::query()->count())->toBe(7)
        ->and(Facility::query()->count())->toBe(26)
        ->and(OperatingHour::query()->count())->toBe(182)
        ->and(BlackoutDate::query()->where('facility_id', $auditorium->id)->count())->toBe(1)
        ->and($lab1->buffer_minutes)->toBe(20)
        ->and($lab1->operatingHours()->where('day_of_week', 1)->sole()->closes_at->format('H:i'))->toBe('02:00')
        ->and($field->requires_approval)->toBeFalse();
});

test('the facility seeder is idempotent', function () {
    $this->seed(FacilitySeeder::class);
    $this->seed(FacilitySeeder::class);

    expect(Building::query()->count())->toBe(11)
        ->and(FacilityType::query()->count())->toBe(7)
        ->and(Facility::query()->count())->toBe(26)
        ->and(OperatingHour::query()->count())->toBe(182);
});
