<?php

use App\Models\CanteenTable;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Services\Availability\AvailabilityContext;
use App\Services\Availability\RuleResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('it falls back to facility type defaults', function () {
    $type = FacilityType::factory()->classroom()->create();
    $facility = Facility::factory()->create([
        'facility_type_id' => $type->id,
        'capacity' => 40,
    ]);

    $rules = app(RuleResolver::class)->forFacility($facility);

    expect($rules->bufferMinutes)->toBe(15)
        ->and($rules->minDurationMinutes)->toBe(60)
        ->and($rules->maxDurationMinutes)->toBe(180)
        ->and($rules->minNoticeHours)->toBe(2)
        ->and($rules->maxAdvanceDays)->toBe(14)
        ->and($rules->weeklyQuota)->toBe(3)
        ->and($rules->capacity)->toBe(40)
        ->and($rules->requiresApproval)->toBeTrue()
        ->and($rules->timezone)->toBe('Asia/Jakarta');
});

test('facility overrides win over type defaults', function () {
    $type = FacilityType::factory()->classroom()->create();
    $facility = Facility::factory()->create([
        'facility_type_id' => $type->id,
        'capacity' => 12,
        'buffer_minutes' => 5,
        'min_duration_minutes' => 30,
        'max_duration_minutes' => 90,
        'min_notice_hours' => 1,
        'max_advance_days' => 7,
        'weekly_quota' => 2,
        'requires_approval' => false,
    ]);

    $rules = app(RuleResolver::class)->forFacility($facility);

    expect($rules->bufferMinutes)->toBe(5)
        ->and($rules->minDurationMinutes)->toBe(30)
        ->and($rules->maxDurationMinutes)->toBe(90)
        ->and($rules->minNoticeHours)->toBe(1)
        ->and($rules->maxAdvanceDays)->toBe(7)
        ->and($rules->weeklyQuota)->toBe(2)
        ->and($rules->capacity)->toBe(12)
        ->and($rules->requiresApproval)->toBeFalse();
});

test('negative rule values are normalized to zero', function () {
    $type = FacilityType::factory()->classroom()->create();
    $facility = Facility::factory()->create([
        'facility_type_id' => $type->id,
        'buffer_minutes' => -5,
        'min_notice_hours' => -1,
    ]);

    $rules = app(RuleResolver::class)->forFacility($facility);

    expect($rules->bufferMinutes)->toBe(0)
        ->and($rules->minNoticeHours)->toBe(0);
});

test('canteen table rules are auto-approved and bounded by seats', function () {
    $table = CanteenTable::factory()->fourSeats()->create();

    $rules = app(RuleResolver::class)->forCanteenTable($table);

    expect($rules->requiresApproval)->toBeFalse()
        ->and($rules->requiresAttachment)->toBeFalse()
        ->and($rules->capacity)->toBe(4)
        ->and($rules->weeklyQuota)->toBe(0)
        ->and($rules->timezone)->toBe('Asia/Jakarta');
});

test('it normalizes a local service date and converts local times to utc', function () {
    $facility = Facility::factory()->create([
        'capacity' => 20,
        'buffer_minutes' => 0,
        'min_duration_minutes' => 30,
        'max_duration_minutes' => 240,
        'min_notice_hours' => 0,
        'max_advance_days' => 14,
        'weekly_quota' => 3,
    ]);
    $rules = app(RuleResolver::class)->forFacility($facility);

    $context = AvailabilityContext::make('interval', $facility, '2026-12-10', $rules);

    expect($context->serviceDateString())->toBe('2026-12-10')
        ->and($context->timezone())->toBe('Asia/Jakarta')
        ->and($context->atLocalTime('23:30')->utc()->format('Y-m-d H:i'))->toBe('2026-12-10 16:30');
});

test('it derives the local service date from a datetime input', function () {
    $facility = Facility::factory()->create(['capacity' => 20]);
    $rules = app(RuleResolver::class)->forFacility($facility);

    $withOffset = AvailabilityContext::make('interval', $facility, '2026-12-10T00:30:00+07:00', $rules);
    $withUtc = AvailabilityContext::make('interval', $facility, '2026-12-09T17:30:00Z', $rules);

    expect($withOffset->serviceDateString())->toBe('2026-12-10')
        ->and($withUtc->serviceDateString())->toBe('2026-12-10')
        ->and($withOffset->atLocalTime('00:30')->utc()->format('Y-m-d H:i'))->toBe('2026-12-09 17:30');
});

test('requires_attachment falls back to the facility type default', function () {
    $type = FacilityType::factory()->classroom()->requiresAttachment()->create();
    $facility = Facility::factory()->create([
        'facility_type_id' => $type->id,
        'requires_attachment' => null,
    ]);

    $rules = app(RuleResolver::class)->forFacility($facility);

    expect($rules->requiresAttachment)->toBeTrue()
        ->and($facility->resolvedRules()['requires_attachment'])->toBeTrue();
});

test('requires_attachment defaults to false when the type does not require it', function () {
    $type = FacilityType::factory()->classroom()->create([
        'requires_attachment' => false,
    ]);
    $facility = Facility::factory()->create([
        'facility_type_id' => $type->id,
        'requires_attachment' => null,
    ]);

    $rules = app(RuleResolver::class)->forFacility($facility);

    expect($rules->requiresAttachment)->toBeFalse()
        ->and($facility->resolvedRules()['requires_attachment'])->toBeFalse();
});

test('facility requires_attachment override true wins over the type default', function () {
    $type = FacilityType::factory()->classroom()->create([
        'requires_attachment' => false,
    ]);
    $facility = Facility::factory()->create([
        'facility_type_id' => $type->id,
        'requires_attachment' => true,
    ]);

    $rules = app(RuleResolver::class)->forFacility($facility);

    expect($rules->requiresAttachment)->toBeTrue()
        ->and($facility->resolvedRules()['requires_attachment'])->toBeTrue();
});

test('facility requires_attachment override false wins over a type that requires it', function () {
    $type = FacilityType::factory()->classroom()->requiresAttachment()->create();
    $facility = Facility::factory()->create([
        'facility_type_id' => $type->id,
        'requires_attachment' => false,
    ]);

    $rules = app(RuleResolver::class)->forFacility($facility);

    expect($rules->requiresAttachment)->toBeFalse()
        ->and($facility->resolvedRules()['requires_attachment'])->toBeFalse();
});
