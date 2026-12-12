<?php

use App\Http\Middleware\EnsureFacilityScope;
use App\Mail\ReservationNotificationMail;
use App\Models\Building;
use App\Models\Canteen;
use App\Models\CanteenTable;
use App\Models\Facility;
use App\Models\FacilityImage;
use App\Models\FacilityType;
use App\Models\Notification;
use App\Models\Reservation;
use App\Models\User;
use App\Policies\FacilityPolicy;
use App\Policies\ReportPolicy;
use App\Policies\ReservationPolicy;
use App\Services\AuditLogService;
use App\Services\Availability\RuleResolver;
use App\Services\CatalogCacheService;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Jakarta'));
});

test('login endpoint enforces rate limit and returns 429', function () {
    config()->set('booking.rate_limits.login', 2);

    $payload = [
        'email' => 'rate-limit@campus.test',
        'password' => 'wrong-password',
    ];

    $this->post('/login', $payload)->assertStatus(302);
    $this->post('/login', $payload)->assertStatus(302);
    $this->post('/login', $payload)->assertStatus(429);
});

test('availability endpoint enforces rate limit and returns 429', function () {
    config()->set('booking.rate_limits.availability', 2);
    $facility = makeAvailabilityFacility();

    $url = route('availability.show', [
        'resource_type' => 'interval',
        'resource_id' => $facility->id,
        'date' => '2026-12-02',
    ]);

    $this->getJson($url)->assertOk();
    $this->getJson($url)->assertOk();
    $this->getJson($url)->assertStatus(429);
});

test('booking store endpoint enforces rate limit and returns 429', function () {
    config()->set('booking.rate_limits.bookings', 2);
    $user = User::factory()->user()->create();
    $facility = makeAvailabilityFacility();

    $payload = [
        'resource_type' => 'interval',
        'resource_id' => $facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => '09:00',
        'ends_at' => '10:00',
        'participant_count' => 5,
        'purpose' => 'Rate limit test',
    ];

    $this->actingAs($user)->postJson(route('bookings.store'), $payload)->assertCreated();
    $this->actingAs($user)->postJson(route('bookings.store'), $payload)->assertStatus(409);
    $this->actingAs($user)->postJson(route('bookings.store'), $payload)->assertStatus(429);
});

test('check-in endpoint enforces rate limit and returns 429', function () {
    config()->set('booking.rate_limits.check_in', 2);
    $user = User::factory()->user()->create();
    $facility = makeAvailabilityFacility();

    $start = CarbonImmutable::parse('2026-12-01 08:15', 'Asia/Jakarta')->utc();
    $reservation = Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => $facility->id,
        'service_date' => '2026-12-01',
        'starts_at' => $start,
        'ends_at' => $start->addHour(),
    ]);

    $url = route('bookings.check-in', $reservation);

    $this->actingAs($user)->postJson($url)->assertOk();
    $this->actingAs($user)->postJson($url)->assertStatus(409);
    $this->actingAs($user)->postJson($url)->assertStatus(429);
});

test('policies and facility scope middleware enforce strict role boundaries', function () {
    $admin = User::factory()->admin()->create();
    $manager = User::factory()->manager()->create();
    $user = User::factory()->user()->create();
    $facility = makeAvailabilityFacility();
    $reservation = Reservation::factory()->pending()->create([
        'user_id' => $user->id,
        'facility_id' => $facility->id,
    ]);

    $facilityPolicy = new FacilityPolicy;
    expect($facilityPolicy->viewAny(null))->toBeTrue()
        ->and($facilityPolicy->view(null, $facility))->toBeTrue()
        ->and($facilityPolicy->delete($admin, $facility))->toBeTrue()
        ->and($facilityPolicy->delete($user, $facility))->toBeFalse();

    $reportPolicy = new ReportPolicy;
    expect($reportPolicy->viewGlobal($admin))->toBeTrue()
        ->and($reportPolicy->viewGlobal($manager))->toBeFalse()
        ->and($reportPolicy->viewFacility($admin))->toBeTrue()
        ->and($reportPolicy->viewFacility($manager))->toBeTrue()
        ->and($reportPolicy->viewFacility($user))->toBeFalse();

    $reservationPolicy = new ReservationPolicy;
    expect($reservationPolicy->viewAny($user))->toBeTrue()
        ->and($reservationPolicy->create($user))->toBeTrue()
        ->and($reservationPolicy->forceCancel($admin, $reservation))->toBeTrue()
        ->and($reservationPolicy->forceCancel($manager, $reservation))->toBeFalse()
        ->and($reservationPolicy->forceCancel($user, $reservation))->toBeFalse();

    $middleware = new EnsureFacilityScope;
    $adminRequest = Request::create('/admin/facilities', 'GET');
    $adminRequest->setUserResolver(fn () => $admin);
    $passed = false;
    $middleware->handle($adminRequest, function () use (&$passed) {
        $passed = true;

        return response('ok');
    });
    expect($passed)->toBeTrue();

    $userRequest = Request::create('/admin/facilities', 'GET');
    $userRequest->setUserResolver(fn () => $user);

    expect(fn () => $middleware->handle($userRequest, fn () => response('ok')))
        ->toThrow(HttpException::class);
});

test('audit logs and reservation emails never leak sensitive credentials', function () {
    $user = User::factory()->user()->create([
        'password' => 'SuperSecretPass123!',
    ]);
    $facility = makeAvailabilityFacility();
    $reservation = Reservation::factory()->approved()->create([
        'user_id' => $user->id,
        'facility_id' => $facility->id,
    ]);

    $audit = app(AuditLogService::class)->record(
        'hardening.check',
        $reservation,
        $user,
        ['password' => 'leaked', 'token' => 'tok-123', 'status' => 'pending'],
        ['remember_token' => 'rem-123', 'api_key' => 'key-123', 'status' => 'approved'],
    );

    expect($audit->old_values)->toBe(['status' => 'pending'])
        ->and($audit->new_values)->toBe(['status' => 'approved']);

    $notification = Notification::create([
        'user_id' => $user->id,
        'reservation_id' => $reservation->id,
        'event_key' => 'hardening-email-check:'.$reservation->id,
        'type' => 'reservation_approved',
        'title' => 'Reservasi Disetujui',
        'body' => 'Reservasi Anda telah disetujui.',
        'url' => '/bookings/'.$reservation->id,
    ]);

    $rendered = (new ReservationNotificationMail($notification, $reservation, 'approved'))->render();

    expect($rendered)->toContain($reservation->code);
    expect(str_contains($rendered, 'SuperSecretPass123!'))->toBeFalse();
    expect(str_contains($rendered, (string) $user->password))->toBeFalse();
    expect(str_contains($rendered, 'remember_token'))->toBeFalse();
});

test('catalog and rule cache populates and automatically invalidates on master data changes', function () {
    Cache::flush();

    $building = Building::factory()->create(['name' => 'Gedung Lama']);
    $type = FacilityType::factory()->classroom()->create(['default_buffer_minutes' => 15]);
    $facility = Facility::factory()->create([
        'building_id' => $building->id,
        'facility_type_id' => $type->id,
        'buffer_minutes' => null,
        'capacity' => 30,
    ]);
    $canteen = Canteen::factory()->create(['name' => 'Kantin Awal']);
    CanteenTable::factory()->fourSeats()->create(['canteen_id' => $canteen->id]);

    $cache = app(CatalogCacheService::class);
    $resolver = app(RuleResolver::class);

    // Populate caches
    expect(collect($cache->activeBuildings())->pluck('name')->all())->toContain('Gedung Lama');
    expect(collect($cache->activeCanteenCatalog())->pluck('name')->all())->toContain('Kantin Awal');
    expect($resolver->forFacility($facility)->bufferMinutes)->toBe(15);

    // Update building -> building cache invalidated automatically
    $building->update(['name' => 'Gedung Baru']);
    $buildingNames = collect($cache->activeBuildings())->pluck('name')->all();
    expect($buildingNames)->toContain('Gedung Baru');
    expect(in_array('Gedung Lama', $buildingNames, true))->toBeFalse();

    // Update facility override -> rule cache invalidated automatically
    $facility->update(['buffer_minutes' => 25]);
    expect($resolver->forFacility($facility->fresh())->bufferMinutes)->toBe(25);

    // Update facility type default -> version bumped, rule cache invalidated
    $facility->update(['buffer_minutes' => null]);
    $type->update(['default_buffer_minutes' => 30]);
    expect($resolver->forFacility($facility->fresh())->bufferMinutes)->toBe(30);

    // Update canteen -> canteen catalog cache invalidated automatically
    $canteen->update(['name' => 'Kantin Diperbarui']);
    $canteenNames = collect($cache->activeCanteenCatalog())->pluck('name')->all();
    expect($canteenNames)->toContain('Kantin Diperbarui');
    expect(in_array('Kantin Awal', $canteenNames, true))->toBeFalse();
});

test('featured facilities cache populates and invalidates on facility master data and cover image changes', function () {
    Cache::flush();

    $building = Building::factory()->create(['name' => 'Gedung Featured Lama']);
    $type = FacilityType::factory()->classroom()->create(['name' => 'Tipe Featured Lama']);
    $facility = Facility::factory()->create([
        'building_id' => $building->id,
        'facility_type_id' => $type->id,
        'name' => 'Ruang Featured',
        'capacity' => 99,
    ]);

    $cache = app(CatalogCacheService::class);
    $featuredFor = fn (int $id): ?array => collect($cache->featuredFacilities())->firstWhere('id', $id);

    $featured = $featuredFor((int) $facility->id);

    expect($featured)->not->toBeNull()
        ->and($featured['building']['name'])->toBe('Gedung Featured Lama')
        ->and($featured['type']['name'])->toBe('Tipe Featured Lama')
        ->and(Cache::has(CatalogCacheService::KEY_FEATURED_FACILITIES))->toBeTrue();

    DB::table('buildings')->where('id', $building->id)->update(['name' => 'Gedung Featured Baru']);

    expect($featuredFor((int) $facility->id)['building']['name'])->toBe('Gedung Featured Lama');

    $building->update(['name' => 'Gedung Featured Baru']);

    expect($featuredFor((int) $facility->id)['building']['name'])->toBe('Gedung Featured Baru');

    DB::table('facility_types')->where('id', $type->id)->update(['name' => 'Tipe Featured Baru']);

    expect($featuredFor((int) $facility->id)['type']['name'])->toBe('Tipe Featured Lama');

    $type->update(['name' => 'Tipe Featured Baru']);

    expect($featuredFor((int) $facility->id)['type']['name'])->toBe('Tipe Featured Baru');

    $image = FacilityImage::factory()->cover()->create([
        'facility_id' => $facility->id,
        'path' => 'facilities/cover-lama.jpg',
    ]);

    expect($featuredFor((int) $facility->id)['cover_url'])->toContain('cover-lama.jpg');

    $image->update(['path' => 'facilities/cover-baru.jpg']);

    expect($featuredFor((int) $facility->id)['cover_url'])->toContain('cover-baru.jpg');

    $newFacility = Facility::factory()->create([
        'building_id' => $building->id,
        'facility_type_id' => $type->id,
        'name' => 'Ruang Featured Baru',
        'capacity' => 100,
    ]);

    expect($featuredFor((int) $newFacility->id))->not->toBeNull();
});

test('availability, admin dashboard, and manager approval queue avoid N+1 queries', function () {
    $admin = User::factory()->admin()->create();
    $manager = User::factory()->manager()->create();
    $user = User::factory()->user()->create();
    $facility = makeAvailabilityFacility();
    $manager->managedFacilities()->attach($facility->id);

    $seedBatch = function (int $count, int $dayOffset) use ($user, $facility): void {
        for ($i = 0; $i < $count; $i++) {
            $start = CarbonImmutable::parse('2026-12-02 08:00', 'Asia/Jakarta')
                ->addDays($dayOffset + $i)
                ->utc();

            Reservation::factory()->pending()->create([
                'user_id' => $user->id,
                'facility_id' => $facility->id,
                'service_date' => $start->setTimezone('Asia/Jakarta')->toDateString(),
                'starts_at' => $start,
                'ends_at' => $start->addHour(),
            ]);
        }
    };

    $countQueries = function (callable $callback): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $callback();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    $seedBatch(2, 0);

    // Warm up permission/cache before measuring
    $this->actingAs($admin)->get(route('admin.index'))->assertOk();
    $this->actingAs($manager)->get(route('manager.reservations.index'))->assertOk();
    $this->getJson(route('availability.show', [
        'resource_type' => 'interval',
        'resource_id' => $facility->id,
        'date' => '2026-12-02',
    ]))->assertOk();

    $availSmall = $countQueries(fn () => $this->getJson(route('availability.show', [
        'resource_type' => 'interval',
        'resource_id' => $facility->id,
        'date' => '2026-12-02',
    ]))->assertOk());

    $dashboardSmall = $countQueries(fn () => $this->actingAs($admin)->get(route('admin.index'))->assertOk());
    $queueSmall = $countQueries(fn () => $this->actingAs($manager)->get(route('manager.reservations.index'))->assertOk());

    $seedBatch(8, 2);

    $availLarge = $countQueries(fn () => $this->getJson(route('availability.show', [
        'resource_type' => 'interval',
        'resource_id' => $facility->id,
        'date' => '2026-12-02',
    ]))->assertOk());

    $dashboardLarge = $countQueries(fn () => $this->actingAs($admin)->get(route('admin.index'))->assertOk());
    $queueLarge = $countQueries(fn () => $this->actingAs($manager)->get(route('manager.reservations.index'))->assertOk());

    expect($availLarge)->toBeLessThanOrEqual($availSmall)
        ->and($dashboardLarge)->toBeLessThanOrEqual($dashboardSmall)
        ->and($queueLarge)->toBeLessThanOrEqual($queueSmall);
});
