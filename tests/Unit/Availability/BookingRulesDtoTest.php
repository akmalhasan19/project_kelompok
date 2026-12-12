<?php

use App\Services\Availability\BookingRulesDto;
use Tests\TestCase;

uses(TestCase::class);

test('minimum participants is 20 percent of capacity rounded up', function (int $capacity, int $expected) {
    expect(BookingRulesDto::minParticipantsForCapacity($capacity))->toBe($expected);
})->with([
    'capacity 20 needs 4' => [20, 4],
    'capacity 25 needs 5' => [25, 5],
    'capacity 22 rounds up to 5' => [22, 5],
    'capacity 40 needs 8' => [40, 8],
    'capacity 500 needs 100' => [500, 100],
    'capacity 1 needs 1' => [1, 1],
    'capacity 0 needs 1' => [0, 1],
]);

test('the dto exposes the minimum participants for its capacity', function () {
    $rules = BookingRulesDto::fromArray(['capacity' => 30]);

    expect($rules->minParticipants())->toBe(6)
        ->and($rules->toArray()['min_participants'])->toBe(6);
});

test('requires attachment defaults to false when absent from the rules array', function () {
    $rules = BookingRulesDto::fromArray(['capacity' => 20]);

    expect($rules->requiresAttachment)->toBeFalse()
        ->and($rules->toArray()['requires_attachment'])->toBeFalse();
});

test('requires attachment is read from the rules array and exposed in the payload', function () {
    $rules = BookingRulesDto::fromArray(['capacity' => 20, 'requires_attachment' => true]);

    expect($rules->requiresAttachment)->toBeTrue()
        ->and($rules->toArray()['requires_attachment'])->toBeTrue();
});

test('requires attachment defaults to false for a directly constructed dto', function () {
    $rules = new BookingRulesDto(0, 30, 240, 2, 14, 3, 20, true, 'Asia/Jakarta');

    expect($rules->requiresAttachment)->toBeFalse();
});
