<?php

use App\Jobs\SendReservationEmailJob;
use App\Mail\ReservationNotificationMail;
use App\Models\Notification;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Notifications\NotificationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->travelTo(Carbon\Carbon::parse('2026-12-02 12:00', 'Asia/Jakarta'));

    $this->user = User::factory()->user()->create();
    $this->facility = makeAvailabilityFacility(['name' => 'Lab Pemrograman']);
    $this->otherFacility = makeAvailabilityFacility(['name' => 'Ruang Seminar FTI 2.3']);
});

test('send-reminders sends each horizon exactly once and is idempotent on rerun', function () {
    $userId = $this->user->id;
    $facilityId = $this->facility->id;

    /** @param  array<string, mixed>  $overrides */
    $makeApproved = function (array $overrides = []) use ($userId, $facilityId): Reservation {
        return Reservation::factory()->approved()->create(array_merge([
            'user_id' => $userId,
            'facility_id' => $facilityId,
            'canteen_table_id' => null,
            'time_slot_id' => null,
            'service_date' => '2026-12-03',
            'starts_at' => Carbon\Carbon::parse('2026-12-03 10:00', 'Asia/Jakarta')->utc(),
            'ends_at' => Carbon\Carbon::parse('2026-12-03 11:00', 'Asia/Jakarta')->utc(),
            'approved_at' => Carbon\Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta')->utc(),
            'purpose' => 'Rapat koordinasi organisasi',
        ], $overrides));
    };

    $reminderEventKeys = function () use ($userId): array {
        return Notification::query()
            ->where('user_id', $userId)
            ->where('type', 'reservation_reminder')
            ->orderBy('id')
            ->pluck('event_key')
            ->all();
    };

    $reservation = $makeApproved();

    Queue::fake();

    // Sisa 22 jam: horizon 1d due, 4h belum.
    $this->artisan('reservations:send-reminders')->assertSuccessful();

    expect($reminderEventKeys())->toBe([
        "reservation:{$reservation->id}:reminder-1d:user:{$userId}",
    ]);
    Queue::assertPushedTimes(SendReservationEmailJob::class, 1);
    Queue::assertPushed(SendReservationEmailJob::class, function (SendReservationEmailJob $job) use ($reservation, $userId): bool {
        return $job->template === 'reminder-1d'
            && $job->eventKey === "reservation:{$reservation->id}:reminder-1d:user:{$userId}";
    });

    // Re-run tanpa perpindahan waktu: tidak ada notifikasi/email ganda.
    $this->artisan('reservations:send-reminders')->assertSuccessful();

    expect($reminderEventKeys())->toHaveCount(1);
    Queue::assertPushedTimes(SendReservationEmailJob::class, 1);

    // Sisa tepat 4 jam: horizon 4h due.
    $this->travelTo(Carbon\Carbon::parse('2026-12-03 06:00', 'Asia/Jakarta'));

    $this->artisan('reservations:send-reminders')->assertSuccessful();

    expect($reminderEventKeys())->toBe([
        "reservation:{$reservation->id}:reminder-1d:user:{$userId}",
        "reservation:{$reservation->id}:reminder-4h:user:{$userId}",
    ]);
    Queue::assertPushedTimes(SendReservationEmailJob::class, 2);
    Queue::assertPushed(SendReservationEmailJob::class, function (SendReservationEmailJob $job) use ($reservation, $userId): bool {
        return $job->template === 'reminder-4h'
            && $job->eventKey === "reservation:{$reservation->id}:reminder-4h:user:{$userId}";
    });

    // Re-run lagi: total tetap 2.
    $this->artisan('reservations:send-reminders')->assertSuccessful();

    expect($reminderEventKeys())->toHaveCount(2);
    Queue::assertPushedTimes(SendReservationEmailJob::class, 2);
});

test('send-reminders skips the 1d horizon when approved less than 24 hours before start but sends the 4h reminder', function () {
    $userId = $this->user->id;

    $reservation = Reservation::factory()->approved()->create([
        'user_id' => $userId,
        'facility_id' => $this->facility->id,
        'canteen_table_id' => null,
        'time_slot_id' => null,
        'service_date' => '2026-12-03',
        'starts_at' => Carbon\Carbon::parse('2026-12-03 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-03 11:00', 'Asia/Jakarta')->utc(),
        // Disetujui 6 jam sebelum mulai: horizon 1d sudah lewat saat approval.
        'approved_at' => Carbon\Carbon::parse('2026-12-03 04:00', 'Asia/Jakarta')->utc(),
        'purpose' => 'Rapat koordinasi organisasi',
    ]);

    Queue::fake();

    // Sisa 5 jam: 1d berada dalam jendela sisa waktu, tetapi tidak layak
    // karena approval terjadi di dalam horizon 1d; 4h juga belum due.
    $this->travelTo(Carbon\Carbon::parse('2026-12-03 05:00', 'Asia/Jakarta'));

    $this->artisan('reservations:send-reminders')->assertSuccessful();

    expect(Notification::query()->where('user_id', $userId)->where('type', 'reservation_reminder')->count())->toBe(0);
    Queue::assertNothingPushed();

    // Sisa tepat 4 jam: hanya 4h yang terkirim.
    $this->travelTo(Carbon\Carbon::parse('2026-12-03 06:00', 'Asia/Jakarta'));

    $this->artisan('reservations:send-reminders')->assertSuccessful();

    expect(Notification::query()->where('user_id', $userId)->where('type', 'reservation_reminder')->pluck('event_key')->all())->toBe([
        "reservation:{$reservation->id}:reminder-4h:user:{$userId}",
    ]);
    Queue::assertPushedTimes(SendReservationEmailJob::class, 1);
    Queue::assertPushed(SendReservationEmailJob::class, function (SendReservationEmailJob $job): bool {
        return $job->template === 'reminder-4h';
    });
});

test('send-reminders sends no reminder when approved less than 4 hours before start', function () {
    $userId = $this->user->id;

    Reservation::factory()->approved()->create([
        'user_id' => $userId,
        'facility_id' => $this->facility->id,
        'canteen_table_id' => null,
        'time_slot_id' => null,
        'service_date' => '2026-12-03',
        'starts_at' => Carbon\Carbon::parse('2026-12-03 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-03 11:00', 'Asia/Jakarta')->utc(),
        // Disetujui 2 jam sebelum mulai: kedua horizon sudah lewat saat approval.
        'approved_at' => Carbon\Carbon::parse('2026-12-03 08:00', 'Asia/Jakarta')->utc(),
        'purpose' => 'Rapat koordinasi organisasi',
    ]);

    Queue::fake();

    // Sisa 1 jam.
    $this->travelTo(Carbon\Carbon::parse('2026-12-03 09:00', 'Asia/Jakarta'));

    $this->artisan('reservations:send-reminders')->assertSuccessful();

    expect(Notification::query()->where('user_id', $userId)->where('type', 'reservation_reminder')->count())->toBe(0);
    Queue::assertNothingPushed();
});

test('send-reminders sends no reminders for pending, checked-in, or cancelled reservations', function () {
    $userId = $this->user->id;
    $facilityId = $this->facility->id;

    $common = [
        'user_id' => $userId,
        'facility_id' => $facilityId,
        'canteen_table_id' => null,
        'time_slot_id' => null,
        'service_date' => '2026-12-03',
        'starts_at' => Carbon\Carbon::parse('2026-12-03 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-03 11:00', 'Asia/Jakarta')->utc(),
        'approved_at' => Carbon\Carbon::parse('2026-12-01 09:00', 'Asia/Jakarta')->utc(),
        'purpose' => 'Rapat koordinasi organisasi',
    ];

    Reservation::factory()->pending()->create($common);
    Reservation::factory()->checkedIn()->create($common);
    Reservation::factory()->cancelled()->create($common);

    Queue::fake();

    // Berada pada sisa 22 jam (waktu beforeEach) dan approved_at cukup lama,
    // sehingga satu-satunya alasan tidak terkirim adalah status.
    $this->artisan('reservations:send-reminders')->assertSuccessful();

    expect(Notification::query()->where('user_id', $userId)->where('type', 'reservation_reminder')->count())->toBe(0);
    Queue::assertNothingPushed();
});

test('send-reminders sends no reminder for a reservation that has already started', function () {
    $userId = $this->user->id;

    Reservation::factory()->approved()->create([
        'user_id' => $userId,
        'facility_id' => $this->facility->id,
        'canteen_table_id' => null,
        'time_slot_id' => null,
        'service_date' => '2026-12-02',
        'starts_at' => Carbon\Carbon::parse('2026-12-02 10:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-02 11:00', 'Asia/Jakarta')->utc(),
        'approved_at' => Carbon\Carbon::parse('2026-12-01 09:00', 'Asia/Jakarta')->utc(),
        'purpose' => 'Rapat koordinasi organisasi',
    ]);

    Queue::fake();

    // Waktu beforeEach 2026-12-02 12:00 WIB: jadwal sudah lewat 2 jam.
    $this->artisan('reservations:send-reminders')->assertSuccessful();

    expect(Notification::query()->where('user_id', $userId)->where('type', 'reservation_reminder')->count())->toBe(0);
    Queue::assertNothingPushed();
});

test('reminder emails are distinguishable by horizon, resource, and code across two bookings', function () {
    $userId = $this->user->id;

    $reservationA = Reservation::factory()->approved()->create([
        'user_id' => $userId,
        'facility_id' => $this->facility->id,
        'canteen_table_id' => null,
        'time_slot_id' => null,
        'service_date' => '2026-12-03',
        'starts_at' => Carbon\Carbon::parse('2026-12-03 09:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-03 10:00', 'Asia/Jakarta')->utc(),
        'approved_at' => Carbon\Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta')->utc(),
        'purpose' => 'Rapat koordinasi organisasi',
    ]);

    $reservationB = Reservation::factory()->approved()->create([
        'user_id' => $userId,
        'facility_id' => $this->otherFacility->id,
        'canteen_table_id' => null,
        'time_slot_id' => null,
        'service_date' => '2026-12-03',
        'starts_at' => Carbon\Carbon::parse('2026-12-03 13:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-03 14:00', 'Asia/Jakarta')->utc(),
        'approved_at' => Carbon\Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta')->utc(),
        'purpose' => 'Rapat koordinasi organisasi',
    ]);

    Queue::fake();

    $service = app(NotificationService::class);

    $cases = [
        [$reservationA, '1d', '[H-1 Hari]', 'Lab Pemrograman', $this->facility->building->name],
        [$reservationA, '4h', '[H-4 Jam]', 'Lab Pemrograman', $this->facility->building->name],
        [$reservationB, '1d', '[H-1 Hari]', 'Ruang Seminar FTI 2.3', $this->otherFacility->building->name],
        [$reservationB, '4h', '[H-4 Jam]', 'Ruang Seminar FTI 2.3', $this->otherFacility->building->name],
    ];

    $subjects = [];

    foreach ($cases as [$reservation, $horizon, $tag, $resourceName, $buildingName]) {
        $notification = $service->notifyReminder($reservation, $horizon);
        $mail = new ReservationNotificationMail($notification, $reservation, 'reminder-'.$horizon);
        $subject = $mail->envelope()->subject;
        $subjects[] = $subject;

        expect($subject)
            ->toContain($tag)
            ->toContain($resourceName)
            ->toContain((string) $reservation->code);

        expect($mail->render())
            ->toContain((string) $reservation->code)
            ->toContain($resourceName)
            ->toContain('Rapat koordinasi organisasi')
            ->toContain($buildingName);
    }

    expect($subjects)->toHaveCount(4)
        ->and(array_values(array_unique($subjects)))->toHaveCount(4);

    Queue::assertPushedTimes(SendReservationEmailJob::class, 4);

    // Purpose kosong: render tetap sukses tanpa baris Tujuan.
    $withoutPurpose = Reservation::factory()->approved()->create([
        'user_id' => $userId,
        'facility_id' => $this->facility->id,
        'canteen_table_id' => null,
        'time_slot_id' => null,
        'service_date' => '2026-12-03',
        'starts_at' => Carbon\Carbon::parse('2026-12-03 15:00', 'Asia/Jakarta')->utc(),
        'ends_at' => Carbon\Carbon::parse('2026-12-03 16:00', 'Asia/Jakarta')->utc(),
        'approved_at' => Carbon\Carbon::parse('2026-12-02 09:00', 'Asia/Jakarta')->utc(),
        'purpose' => null,
    ]);

    $notification = $service->notifyReminder($withoutPurpose, '1d');
    $html = (new ReservationNotificationMail($notification, $withoutPurpose, 'reminder-1d'))->render();

    expect($html)
        ->toContain((string) $withoutPurpose->code)
        ->and(str_contains($html, 'Tujuan'))->toBeFalse();
});
