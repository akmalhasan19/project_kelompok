<?php

use App\Models\Facility;
use App\Models\FacilityImage;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('public');

    $this->admin = User::factory()->admin()->create();
    $this->facility = Facility::factory()->create();
});

test('an admin can upload a valid image and it becomes the cover', function () {
    $response = $this->actingAs($this->admin)->post(
        route('admin.facilities.images.store', $this->facility),
        [
            'image' => UploadedFile::fake()->image('ruang kelas.jpg', 800, 600),
            'alt_text' => 'Ruang kelas dari depan',
        ],
    );

    $response->assertSessionHasNoErrors();

    $image = $this->facility->images()->sole();

    expect($image->is_cover)->toBeTrue()
        ->and($image->alt_text)->toBe('Ruang kelas dari depan')
        ->and($image->path)->not->toContain('ruang kelas')
        ->and($image->path)->toStartWith('facilities/'.$this->facility->id.'/');

    Storage::disk('public')->assertExists($image->path);
});

test('a dangerous file type is rejected and no file is stored', function () {
    $this->actingAs($this->admin)->post(
        route('admin.facilities.images.store', $this->facility),
        ['image' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php')],
    )->assertSessionHasErrors('image');

    expect(FacilityImage::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('an image larger than two megabytes is rejected', function () {
    $this->actingAs($this->admin)->post(
        route('admin.facilities.images.store', $this->facility),
        ['image' => UploadedFile::fake()->image('besar.jpg', 1200, 800)->size(3000)],
    )->assertSessionHasErrors('image');

    expect(FacilityImage::query()->count())->toBe(0);
});

test('an image below the minimum dimensions is rejected', function () {
    $this->actingAs($this->admin)->post(
        route('admin.facilities.images.store', $this->facility),
        ['image' => UploadedFile::fake()->image('kecil.jpg', 200, 150)],
    )->assertSessionHasErrors('image');

    expect(FacilityImage::query()->count())->toBe(0);
});

test('setting a new cover unsets the previous cover without deleting its file', function () {
    $first = $this->facility->images()->create([
        'path' => 'facilities/existing-first.png',
        'alt_text' => 'Pertama',
        'sort_order' => 0,
        'is_cover' => true,
    ]);

    Storage::disk('public')->put($first->path, 'dummy');

    $this->actingAs($this->admin)->post(
        route('admin.facilities.images.store', $this->facility),
        [
            'image' => UploadedFile::fake()->image('kedua.jpg', 900, 600),
            'is_cover' => true,
        ],
    )->assertSessionHasNoErrors();

    expect($first->refresh()->is_cover)->toBeFalse()
        ->and($this->facility->images()->where('is_cover', true)->count())->toBe(1)
        ->and(Storage::disk('public')->exists($first->path))->toBeTrue();
});

test('deleting the cover promotes the next image and removes the file', function () {
    $cover = $this->facility->images()->create([
        'path' => 'facilities/cover.png',
        'sort_order' => 0,
        'is_cover' => true,
    ]);

    $next = $this->facility->images()->create([
        'path' => 'facilities/next.png',
        'sort_order' => 1,
        'is_cover' => false,
    ]);

    Storage::disk('public')->put($cover->path, 'dummy');
    Storage::disk('public')->put($next->path, 'dummy');

    $this->actingAs($this->admin)
        ->delete(route('admin.facilities.images.destroy', [
            'facility' => $this->facility,
            'image' => $cover,
        ]))
        ->assertSessionHasNoErrors();

    expect($this->facility->images()->count())->toBe(1)
        ->and($next->refresh()->is_cover)->toBeTrue()
        ->and(Storage::disk('public')->exists($cover->path))->toBeFalse()
        ->and(Storage::disk('public')->exists($next->path))->toBeTrue();
});

test('non admin users cannot upload facility images', function () {
    $user = User::factory()->user()->create();
    $manager = User::factory()->manager()->create();

    $this->actingAs($user)->post(
        route('admin.facilities.images.store', $this->facility),
        ['image' => UploadedFile::fake()->image('foto.jpg', 800, 600)],
    )->assertForbidden();

    $this->actingAs($manager)->post(
        route('admin.facilities.images.store', $this->facility),
        ['image' => UploadedFile::fake()->image('foto.jpg', 800, 600)],
    )->assertForbidden();

    expect(FacilityImage::query()->count())->toBe(0);
});
