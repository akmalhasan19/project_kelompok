<?php

use App\Models\FacilityImage;
use Tests\TestCase;

uses(TestCase::class);

test('publicUrl memakai URL disk yang dikonfigurasi', function () {
    config()->set('filesystems.disks.public.url', 'https://cdn.example.test/storage');

    $image = new FacilityImage(['path' => 'facilities/1/cover.jpg']);

    expect($image->publicUrl())->toBe('https://cdn.example.test/storage/facilities/1/cover.jpg');
});
