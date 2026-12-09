<?php

use App\Models\FacilityImage;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use Tests\TestCase;

uses(TestCase::class);

test('publicUrl memakai URL disk yang dikonfigurasi', function () {
    config()->set('filesystems.disks.public.url', 'https://cdn.example.test/storage');

    $image = new FacilityImage(['path' => 'facilities/1/cover.jpg']);

    expect($image->publicUrl())->toBe('https://cdn.example.test/storage/facilities/1/cover.jpg');
});

test('disk publik produksi memakai adapter S3 yang terpasang', function () {
    Storage::forgetDisk('public');

    config()->set('filesystems.disks.public', [
        'driver' => 's3',
        'key' => 'test-key',
        'secret' => 'test-secret',
        'region' => 'us-east-1',
        'bucket' => 'test-bucket',
        'url' => 'https://cdn.example.test/storage/v1/object/public/test-bucket',
        'endpoint' => 'https://example.test/storage/v1/s3',
        'use_path_style_endpoint' => true,
        'visibility' => 'private',
        'throw' => true,
    ]);

    $image = new FacilityImage(['path' => 'facilities/1/cover.jpg']);

    expect(Storage::disk('public')->getAdapter())->toBeInstanceOf(AwsS3V3Adapter::class)
        ->and($image->publicUrl())->toBe('https://cdn.example.test/storage/v1/object/public/test-bucket/facilities/1/cover.jpg');
});
