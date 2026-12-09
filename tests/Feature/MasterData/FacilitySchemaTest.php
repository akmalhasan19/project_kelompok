<?php

use App\Models\BlackoutDate;
use App\Models\Building;
use App\Models\Facility;
use App\Models\FacilityImage;
use App\Models\FacilityType;
use App\Models\OperatingHour;
use Carbon\Carbon;
use Database\Seeders\FacilitySeeder;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\mock;

test('facility code is unique within a building', function () {
    $building = Building::factory()->create();

    Facility::factory()->for($building)->create(['code' => 'LAB-01']);

    expect(fn () => Facility::factory()->for($building)->create(['code' => 'LAB-01']))
        ->toThrow(QueryException::class);

    expect(Facility::query()->where('code', 'LAB-01')->count())->toBe(1);
});

test('the same facility code may exist in different buildings', function () {
    $first = Facility::factory()->create(['code' => 'A-101']);
    $second = Facility::factory()->create(['code' => 'A-101']);

    expect($first->building_id)->not->toBe($second->building_id)
        ->and(Facility::query()->where('code', 'A-101')->count())->toBe(2);
});

test('facility exposes building, type, image, hours, and blackout relations', function () {
    $facility = Facility::factory()->classroom()->create();

    $facility->images()->create([
        'path' => 'facilities/demo/cover.png',
        'alt_text' => 'Ruang kelas',
        'sort_order' => 0,
        'is_cover' => true,
    ]);

    $facility->operatingHours()->create([
        'day_of_week' => 1,
        'opens_at' => '07:00',
        'closes_at' => '21:00',
    ]);

    $facility->blackouts()->create([
        'title' => 'Perawatan',
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addHours(2),
    ]);

    expect($facility->building)->toBeInstanceOf(Building::class)
        ->and($facility->facilityType)->toBeInstanceOf(FacilityType::class)
        ->and($facility->images)->toHaveCount(1)
        ->and($facility->coverImage?->is_cover)->toBeTrue()
        ->and($facility->operatingHours->first())->toBeInstanceOf(OperatingHour::class)
        ->and($facility->blackouts->first())->toBeInstanceOf(BlackoutDate::class);
});

test('active scope excludes archived facilities and buildings', function () {
    $active = Facility::factory()->create();
    $archived = Facility::factory()->inactive()->create();

    $activeBuilding = Building::factory()->create();
    $archivedBuilding = Building::factory()->inactive()->create();

    expect(Facility::query()->active()->pluck('id')->all())->toContain($active->id)
        ->and(Facility::query()->active()->pluck('id')->all())->not->toContain($archived->id)
        ->and(Building::query()->active()->pluck('id')->all())->toContain($activeBuilding->id)
        ->and(Building::query()->active()->pluck('id')->all())->not->toContain($archivedBuilding->id);
});

test('facility rule values fall back to the facility type and can be overridden', function () {
    $type = FacilityType::factory()->classroom()->create();

    $inherited = Facility::factory()->create(['facility_type_id' => $type->id]);
    $overridden = Facility::factory()->create([
        'facility_type_id' => $type->id,
        'buffer_minutes' => 25,
        'weekly_quota' => 1,
        'requires_approval' => false,
    ]);

    expect($inherited->resolvedRules())
        ->toMatchArray([
            'buffer_minutes' => 15,
            'min_duration_minutes' => 60,
            'max_duration_minutes' => 180,
            'min_notice_hours' => 2,
            'max_advance_days' => 14,
            'weekly_quota' => 3,
            'requires_approval' => true,
        ])
        ->and($overridden->resolvedRules())
        ->toMatchArray([
            'buffer_minutes' => 25,
            'min_duration_minutes' => 60,
            'weekly_quota' => 1,
            'requires_approval' => false,
        ]);
});

test('operating hours cast times to Carbon and detect overnight ranges', function () {
    $facility = Facility::factory()->create();

    $normal = $facility->operatingHours()->create([
        'day_of_week' => 1,
        'opens_at' => '07:00',
        'closes_at' => '21:00',
    ]);

    $overnight = $facility->operatingHours()->create([
        'day_of_week' => 2,
        'opens_at' => '22:00',
        'closes_at' => '02:00',
    ]);

    expect($normal->opens_at)->toBeInstanceOf(Carbon::class)
        ->and($normal->opens_at->format('H:i'))->toBe('07:00')
        ->and($normal->isOvernight())->toBeFalse()
        ->and($overnight->closes_at->format('H:i'))->toBe('02:00')
        ->and($overnight->isOvernight())->toBeTrue()
        ->and($overnight->dayLabel())->toBe('Selasa');
});

test('the facility seeder creates Universitas Tidar data with default rules and sample assets', function () {
    $this->seed(FacilitySeeder::class);

    $classroomType = FacilityType::query()->where('slug', 'ruang-kelas')->sole();

    expect(Facility::query()->count())->toBe(26)
        ->and(Building::query()->where('code', 'SID-REK')->sole()->name)->toBe('Gedung Rektorat Pakuning Ilmu Tanah Jawi')
        ->and($classroomType->default_buffer_minutes)->toBe(15)
        ->and($classroomType->default_min_notice_hours)->toBe(2)
        ->and($classroomType->default_max_advance_days)->toBe(14)
        ->and(OperatingHour::query()->count())->toBeGreaterThan(30)
        ->and(Facility::query()->where('code', 'AUD-SUWARSONO')->sole()->images()->count())->toBe(3)
        ->and(BlackoutDate::query()->count())->toBe(1)
        ->and(OperatingHour::query()->where('is_closed', false)->whereColumn('closes_at', '<=', 'opens_at')->count())->toBeGreaterThan(0);
});

test('the facility seeder is idempotent', function () {
    $this->seed(FacilitySeeder::class);

    $facilityCount = Facility::query()->count();
    $imageCount = Facility::query()->where('code', 'AUD-SUWARSONO')->sole()->images()->count();

    $this->seed(FacilitySeeder::class);

    expect(Facility::query()->count())->toBe($facilityCount)
        ->and(Facility::query()->where('code', 'AUD-SUWARSONO')->sole()->images()->count())->toBe($imageCount);
});

test('the facility seeder keeps the catalog when image storage is unavailable', function () {
    $disk = mock(Filesystem::class);
    $disk->shouldReceive('exists')->andReturn(false);
    $disk->shouldReceive('put')->andThrow(new RuntimeException('storage unavailable'));

    Storage::shouldReceive('disk')->with('public')->andReturn($disk);

    $this->seed(FacilitySeeder::class);

    expect(Facility::query()->count())->toBe(26)
        ->and(FacilityImage::query()->count())->toBe(0);
});

test('the facility seeder skips placeholders on the production s3 disk', function () {
    config()->set('filesystems.disks.public.driver', 's3');

    Storage::shouldReceive('disk')->never();

    $this->seed(FacilitySeeder::class);

    expect(Facility::query()->count())->toBe(26)
        ->and(FacilityImage::query()->count())->toBe(0);
});
