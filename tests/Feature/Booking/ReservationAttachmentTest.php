<?php

use App\Models\Building;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Booking\RoomApprovalPassService;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('attachments');
    $this->travelTo(Carbon\Carbon::parse('2026-12-01 08:00', 'Asia/Jakarta'));

    $this->facility = makeAvailabilityFacility();
    $this->otherFacility = makeAvailabilityFacility(['name' => 'Ruang Gedung B']);

    $this->owner = User::factory()->user()->create();
    $this->otherUser = User::factory()->user()->create();
    $this->admin = User::factory()->admin()->create();
    $this->manager = User::factory()->manager()->create();
    $this->manager->managedFacilities()->attach($this->facility->id);
    $this->unassignedManager = User::factory()->manager()->create();
    $this->unassignedManager->managedFacilities()->attach($this->otherFacility->id);

    $this->roomPayload = [
        'resource_type' => 'interval',
        'resource_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => '10:00',
        'ends_at' => '11:00',
        'participant_count' => 10,
        'purpose' => 'Rapat organisasi',
        'contact_phone' => '081234567890',
    ];

    $this->reschedulePayload = [
        'service_date' => '2026-12-02',
        'starts_at' => '13:00',
        'ends_at' => '14:00',
        'participant_count' => 6,
        'purpose' => 'Rapat koordinasi',
        'contact_name' => $this->owner->name,
        'contact_phone' => '0812000111222',
    ];

    $this->postBooking = function (array $payload, ?UploadedFile $file = null, ?User $actor = null) {
        $data = $payload;

        if ($file !== null) {
            $data['attachment'] = $file;
        }

        $request = $this->actingAs($actor ?? $this->owner);

        return $file !== null
            ? $request->withHeaders(['Accept' => 'application/json'])->post('/bookings', $data)
            : $request->postJson('/bookings', $data);
    };

    $this->postReschedule = function (Reservation $reservation, array $payload, ?UploadedFile $file = null, ?User $actor = null) {
        $data = $payload;

        if ($file !== null) {
            $data['attachment'] = $file;
        }

        $request = $this->actingAs($actor ?? $this->owner);

        return $file !== null
            ? $request->withHeaders(['Accept' => 'application/json'])
                ->post(route('bookings.reschedule.store', $reservation), $data)
            : $request->postJson(route('bookings.reschedule.store', $reservation), $data);
    };
});

/**
 * Fasilitas dengan jam operasional Senin–Jumat 07:00–21:00 dan kebijakan
 * lampiran tertentu pada tipe maupun override fasilitas.
 */
function attachmentFeatureFacility(bool $typeRequiresAttachment, ?bool $facilityRequiresAttachment): Facility
{
    $type = FacilityType::factory()->classroom()->create([
        'requires_attachment' => $typeRequiresAttachment,
    ]);

    $facility = Facility::factory()->create([
        'facility_type_id' => $type->id,
        'capacity' => 20,
        'buffer_minutes' => 15,
        'min_duration_minutes' => 30,
        'max_duration_minutes' => 240,
        'min_notice_hours' => 2,
        'max_advance_days' => 14,
        'weekly_quota' => 3,
        'requires_approval' => true,
        'requires_attachment' => $facilityRequiresAttachment,
    ]);

    foreach (range(1, 5) as $day) {
        $facility->operatingHours()->create([
            'day_of_week' => $day,
            'opens_at' => '07:00',
            'closes_at' => '21:00',
        ]);
    }

    return $facility->refresh();
}

/**
 * Reservasi pabrikan dengan berkas lampiran sungguhan di disk privat.
 *
 * @param  array<string, mixed>  $overrides
 */
function attachmentFeatureReservation(User $owner, Facility $facility, string $state, array $overrides = []): Reservation
{
    $content = "%PDF-1.4\nlampiran dokumen pendukung\n";
    $path = $overrides['attachment_path'] ?? 'reservation-attachments/2026-12/01ARZ3NDEKTSV4RRFFQ69G5FAV.pdf';

    $reservation = Reservation::factory()->{$state}()->create(array_merge([
        'user_id' => $owner->id,
        'facility_id' => $facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'participant_count' => 6,
        'purpose' => 'Rapat organisasi',
        'contact_phone' => '081234567890',
        'attachment_path' => $path,
        'attachment_original_name' => 'surat pengantar.pdf',
        'attachment_mime_type' => 'application/pdf',
        'attachment_size' => strlen($content),
    ], $overrides));

    if (is_string($path) && $path !== '') {
        Storage::disk('attachments')->put($path, $content);
    }

    return $reservation;
}

/**
 * Payload tipe fasilitas lengkap untuk pengujian admin lampiran.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function attachmentFeatureTypePayload(array $overrides = []): array
{
    return [
        'name' => 'Tipe Wajib Lampiran',
        'slug' => '',
        'default_buffer_minutes' => 15,
        'default_min_duration_minutes' => 30,
        'default_max_duration_minutes' => 240,
        'default_min_notice_hours' => 2,
        'default_max_advance_days' => 14,
        'default_weekly_quota' => 3,
        'requires_approval' => true,
        'requires_attachment' => true,
        'is_active' => true,
        ...$overrides,
    ];
}

/**
 * Payload fasilitas lengkap untuk pengujian admin lampiran.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function attachmentFeatureFacilityPayload(Building $building, FacilityType $type, array $overrides = []): array
{
    return [
        'building_id' => $building->id,
        'facility_type_id' => $type->id,
        'code' => 'LAB-LAMPIRAN',
        'name' => 'Lab Lampiran',
        'description' => 'Laboratorium dengan kebijakan lampiran.',
        'capacity' => 30,
        'buffer_minutes' => null,
        'min_duration_minutes' => null,
        'max_duration_minutes' => null,
        'min_notice_hours' => null,
        'max_advance_days' => null,
        'weekly_quota' => null,
        'requires_approval' => null,
        'requires_attachment' => null,
        'is_active' => true,
        ...$overrides,
    ];
}

test('a room booking without an attachment succeeds when the attachment is optional', function () {
    ($this->postBooking)($this->roomPayload)->assertCreated();

    $reservation = Reservation::query()->sole();

    expect($reservation->hasAttachment())->toBeFalse()
        ->and($reservation->attachment_path)->toBeNull()
        ->and($reservation->attachment_original_name)->toBeNull()
        ->and(Storage::disk('attachments')->allFiles())->toBeEmpty();
});

test('a room booking accepts pdf jpg and png attachments', function (string $kind) {
    [$file, $expectedMime, $expectedExtension] = match ($kind) {
        'pdf' => [UploadedFile::fake()->create('surat pengantar.pdf', 100, 'application/pdf'), 'application/pdf', 'pdf'],
        'jpg' => [UploadedFile::fake()->image('scan pengantar.jpg', 800, 600), 'image/jpeg', 'jpg'],
        'png' => [UploadedFile::fake()->image('scan pengantar.png', 800, 600), 'image/png', 'png'],
        default => throw new InvalidArgumentException("Jenis lampiran tidak dikenal: {$kind}"),
    };

    ($this->postBooking)($this->roomPayload, $file)->assertCreated();

    $reservation = Reservation::query()->sole();

    expect($reservation->hasAttachment())->toBeTrue()
        ->and($reservation->attachment_original_name)->toBe($file->getClientOriginalName())
        ->and($reservation->attachment_mime_type)->toBe($expectedMime)
        ->and($reservation->attachment_path)->toStartWith('reservation-attachments/')
        ->and($reservation->attachment_path)->toEndWith('.'.$expectedExtension)
        ->and($reservation->attachment_size)->toBeGreaterThan(0);

    Storage::disk('attachments')->assertExists($reservation->attachment_path);
})->with([
    'pdf' => ['pdf'],
    'jpg' => ['jpg'],
    'png' => ['png'],
]);

test('an attachment is required when the facility type requires it', function () {
    $facility = attachmentFeatureFacility(typeRequiresAttachment: true, facilityRequiresAttachment: null);
    $payload = [...$this->roomPayload, 'resource_id' => $facility->id];

    ($this->postBooking)($payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors('attachment');

    expect(Reservation::query()->count())->toBe(0);

    $file = UploadedFile::fake()->create('surat pengantar.pdf', 100, 'application/pdf');

    ($this->postBooking)($payload, $file)->assertCreated();

    expect(Reservation::query()->sole()->hasAttachment())->toBeTrue();
});

test('an attachment is required when the facility overrides the type to require it', function () {
    $facility = attachmentFeatureFacility(typeRequiresAttachment: false, facilityRequiresAttachment: true);
    $payload = [...$this->roomPayload, 'resource_id' => $facility->id];

    ($this->postBooking)($payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors('attachment');

    expect(Reservation::query()->count())->toBe(0);
});

test('a facility override can disable a type level attachment requirement', function () {
    $facility = attachmentFeatureFacility(typeRequiresAttachment: true, facilityRequiresAttachment: false);
    $payload = [...$this->roomPayload, 'resource_id' => $facility->id];

    ($this->postBooking)($payload)->assertCreated();

    expect(Reservation::query()->sole()->hasAttachment())->toBeFalse();
});

test('attachments larger than the configured maximum are rejected', function () {
    $file = UploadedFile::fake()->create('proposal besar.pdf', 6000, 'application/pdf');

    ($this->postBooking)($this->roomPayload, $file)
        ->assertStatus(422)
        ->assertJsonValidationErrors('attachment');

    expect(Reservation::query()->count())->toBe(0)
        ->and(Storage::disk('attachments')->allFiles())->toBeEmpty();
});

test('dangerous or unsupported attachment types are rejected', function (string $kind) {
    $file = match ($kind) {
        'php' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
        'html' => UploadedFile::fake()->create('halaman.html', 10, 'text/html'),
        'docx' => UploadedFile::fake()->create('proposal.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        default => throw new InvalidArgumentException("Jenis lampiran tidak dikenal: {$kind}"),
    };

    ($this->postBooking)($this->roomPayload, $file)
        ->assertStatus(422)
        ->assertJsonValidationErrors('attachment');

    expect(Reservation::query()->count())->toBe(0)
        ->and(Storage::disk('attachments')->allFiles())->toBeEmpty();
})->with([
    'php' => ['php'],
    'html' => ['html'],
    'docx' => ['docx'],
]);

test('an attachment cannot be uploaded for a canteen table booking', function () {
    $set = regressionCanteenSet();

    $this->actingAs($this->owner)
        ->withHeaders(['Accept' => 'application/json'])
        ->post('/bookings', [
            'resource_type' => 'table_slot',
            'resource_id' => $set['table']->id,
            'time_slot_id' => $set['slot']->id,
            'service_date' => '2026-12-02',
            'participant_count' => 4,
            'purpose' => 'Makan siang',
            'contact_phone' => '081234567890',
            'attachment' => UploadedFile::fake()->create('surat pengantar.pdf', 100, 'application/pdf'),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('attachment');

    expect(Reservation::query()->count())->toBe(0)
        ->and(Storage::disk('attachments')->allFiles())->toBeEmpty();
});

test('no file is left behind when a booking conflicts with an existing reservation', function () {
    Reservation::factory()->pending()->create([
        'user_id' => $this->otherUser->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $payload = [...$this->roomPayload, 'starts_at' => '10:30', 'ends_at' => '11:30'];
    $file = UploadedFile::fake()->create('surat pengantar.pdf', 100, 'application/pdf');

    ($this->postBooking)($payload, $file)->assertStatus(409);

    expect(Reservation::query()->count())->toBe(1)
        ->and(Storage::disk('attachments')->allFiles())->toBeEmpty();
});

test('the owner streams the attachment inline with strict security headers', function () {
    $reservation = attachmentFeatureReservation($this->owner, $this->facility, 'pending');

    $response = $this->actingAs($this->owner)
        ->get(route('bookings.attachment', $reservation))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Security-Policy', 'sandbox')
        ->assertHeader('Content-Type', 'application/pdf');

    expect($response->headers->get('Cache-Control'))
        ->toContain('private')
        ->toContain('no-store')
        ->toContain('max-age=0');
    expect($response->headers->get('Content-Disposition'))
        ->toContain('inline')
        ->toContain('surat pengantar.pdf')
        ->and($response->streamedContent())->toContain('%PDF-1.4');
});

test('the download flag switches the attachment disposition to attachment', function () {
    $reservation = attachmentFeatureReservation($this->owner, $this->facility, 'pending');

    $response = $this->actingAs($this->owner)
        ->get(route('bookings.attachment', ['reservation' => $reservation, 'download' => 1]))
        ->assertOk();

    expect($response->headers->get('Content-Disposition'))
        ->toContain('attachment')
        ->toContain('surat pengantar.pdf');
});

test('only the owner admin and the assigned manager can stream the attachment', function () {
    $reservation = attachmentFeatureReservation($this->owner, $this->facility, 'pending');

    $this->actingAs($this->admin)
        ->get(route('bookings.attachment', $reservation))
        ->assertOk();

    $this->actingAs($this->manager)
        ->get(route('bookings.attachment', $reservation))
        ->assertOk();

    $this->actingAs($this->unassignedManager)
        ->get(route('bookings.attachment', $reservation))
        ->assertForbidden();

    $this->actingAs($this->otherUser)
        ->get(route('bookings.attachment', $reservation))
        ->assertForbidden();
});

test('guests are redirected to login when requesting an attachment', function () {
    $reservation = attachmentFeatureReservation($this->owner, $this->facility, 'pending');

    $this->get(route('bookings.attachment', $reservation))
        ->assertRedirect('/login');
});

test('an attachment request returns 404 without a file or with a missing stored file', function () {
    $withoutAttachment = Reservation::factory()->pending()->create([
        'user_id' => $this->owner->id,
        'facility_id' => $this->facility->id,
        'service_date' => '2026-12-02',
        'starts_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => CarbonImmutable::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
    ]);

    $this->actingAs($this->owner)
        ->get(route('bookings.attachment', $withoutAttachment))
        ->assertNotFound();

    $missingFile = attachmentFeatureReservation($this->owner, $this->facility, 'pending');
    Storage::disk('attachments')->delete($missingFile->attachment_path);

    $this->actingAs($this->owner)
        ->get(route('bookings.attachment', $missingFile))
        ->assertNotFound();
});

test('rescheduling a pending reservation replaces the attachment and deletes the old file', function () {
    $reservation = attachmentFeatureReservation($this->owner, $this->facility, 'pending');
    $oldPath = $reservation->attachment_path;
    $file = UploadedFile::fake()->create('proposal revisi.pdf', 100, 'application/pdf');

    ($this->postReschedule)($reservation, $this->reschedulePayload, $file)->assertOk();

    $fresh = $reservation->fresh();

    expect($fresh->attachment_original_name)->toBe('proposal revisi.pdf')
        ->and($fresh->attachment_path)->not->toBe($oldPath)
        ->and($fresh->attachment_path)->toEndWith('.pdf');

    Storage::disk('attachments')->assertMissing($oldPath);
    Storage::disk('attachments')->assertExists($fresh->attachment_path);
});

test('the attachment can be removed on reschedule when it is optional', function () {
    $reservation = attachmentFeatureReservation($this->owner, $this->facility, 'pending');
    $oldPath = $reservation->attachment_path;

    ($this->postReschedule)($reservation, [...$this->reschedulePayload, 'remove_attachment' => true])
        ->assertOk();

    $fresh = $reservation->fresh();

    expect($fresh->hasAttachment())->toBeFalse()
        ->and($fresh->attachment_path)->toBeNull()
        ->and($fresh->attachment_original_name)->toBeNull()
        ->and($fresh->attachment_mime_type)->toBeNull()
        ->and($fresh->attachment_size)->toBeNull();

    Storage::disk('attachments')->assertMissing($oldPath);
});

test('removing the attachment is rejected when it is required', function () {
    $facility = attachmentFeatureFacility(typeRequiresAttachment: false, facilityRequiresAttachment: true);
    $reservation = attachmentFeatureReservation($this->owner, $facility, 'pending');

    ($this->postReschedule)($reservation, [...$this->reschedulePayload, 'remove_attachment' => true])
        ->assertStatus(422)
        ->assertJsonValidationErrors('remove_attachment');

    Storage::disk('attachments')->assertExists($reservation->attachment_path);

    expect($reservation->fresh()->attachment_path)->toBe($reservation->attachment_path);
});

test('removing with a replacement file is allowed when the attachment is required', function () {
    $facility = attachmentFeatureFacility(typeRequiresAttachment: false, facilityRequiresAttachment: true);
    $reservation = attachmentFeatureReservation($this->owner, $facility, 'pending');
    $oldPath = $reservation->attachment_path;
    $file = UploadedFile::fake()->create('pengganti wajib.pdf', 100, 'application/pdf');

    ($this->postReschedule)($reservation, [...$this->reschedulePayload, 'remove_attachment' => true], $file)
        ->assertOk();

    $fresh = $reservation->fresh();

    expect($fresh->attachment_original_name)->toBe('pengganti wajib.pdf')
        ->and($fresh->attachment_path)->not->toBe($oldPath);

    Storage::disk('attachments')->assertMissing($oldPath);
    Storage::disk('attachments')->assertExists($fresh->attachment_path);
});

test('the attachment of an approved reservation cannot be changed through reschedule', function () {
    $reservation = attachmentFeatureReservation($this->owner, $this->facility, 'approved');
    $oldPath = $reservation->attachment_path;
    $file = UploadedFile::fake()->create('proposal terlarang.pdf', 100, 'application/pdf');

    ($this->postReschedule)($reservation, $this->reschedulePayload, $file)->assertStatus(409);

    $fresh = $reservation->fresh();

    expect($fresh->attachment_path)->toBe($oldPath)
        ->and($fresh->attachment_original_name)->toBe('surat pengantar.pdf')
        ->and(Storage::disk('attachments')->allFiles())->toBe([$oldPath]);
});

test('the public room pass verification never exposes attachment data', function () {
    $reservation = attachmentFeatureReservation($this->owner, $this->facility, 'approved', [
        'attachment_path' => 'reservation-attachments/2026-12/01ARZ3NDEKTSV4RRFFQ69G5FAV.pdf',
        'attachment_original_name' => 'surat-rahasia-pemohon.pdf',
    ]);
    $signedUrl = app(RoomApprovalPassService::class)->verificationUrl($reservation);

    $response = $this->get($signedUrl)->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->component('Bookings/VerifyRoomPass')
        ->where('verification', fn ($verification) => collect($verification)
            ->keys()
            ->intersect(['attachment', 'attachment_path', 'attachment_original_name', 'attachment_mime_type', 'attachment_size', 'preview_url', 'download_url'])
            ->isEmpty())
        ->etc());

    $response->assertDontSee('surat-rahasia-pemohon.pdf', false)
        ->assertDontSee('reservation-attachments/', false)
        ->assertDontSee('/bookings/'.$reservation->id.'/attachment', false);
});

test('an admin can store and update requires_attachment on a facility type', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.facility-types.store'), attachmentFeatureTypePayload())
        ->assertSessionHasNoErrors();

    $facilityType = FacilityType::query()
        ->where('slug', 'tipe-wajib-lampiran')
        ->sole();

    expect($facilityType->requires_attachment)->toBeTrue();

    $this->actingAs($this->admin)
        ->patch(route('admin.facility-types.update', $facilityType), attachmentFeatureTypePayload([
            'requires_attachment' => false,
        ]))
        ->assertSessionHasNoErrors();

    expect($facilityType->fresh()->requires_attachment)->toBeFalse();
});

test('an admin can store update and clear requires_attachment on a facility', function () {
    $building = Building::factory()->create(['code' => 'GDG-LAMPIRAN']);
    $type = FacilityType::factory()->classroom()->requiresAttachment()->create();

    $this->actingAs($this->admin)
        ->post(route('admin.facilities.store'), attachmentFeatureFacilityPayload($building, $type, [
            'requires_attachment' => false,
        ]))
        ->assertSessionHasNoErrors();

    $facility = Facility::query()->where('code', 'LAB-LAMPIRAN')->sole();

    expect($facility->requires_attachment)->toBeFalse()
        ->and($facility->resolvedRules()['requires_attachment'])->toBeFalse();

    $this->actingAs($this->admin)
        ->patch(route('admin.facilities.update', $facility), attachmentFeatureFacilityPayload($building, $type, [
            'requires_attachment' => true,
        ]))
        ->assertSessionHasNoErrors();

    expect($facility->fresh()->requires_attachment)->toBeTrue()
        ->and($facility->fresh()->resolvedRules()['requires_attachment'])->toBeTrue();

    $this->actingAs($this->admin)
        ->patch(route('admin.facilities.update', $facility), attachmentFeatureFacilityPayload($building, $type, [
            'requires_attachment' => null,
        ]))
        ->assertSessionHasNoErrors();

    expect($facility->fresh()->requires_attachment)->toBeNull()
        ->and($facility->fresh()->resolvedRules()['requires_attachment'])->toBeTrue();
});
