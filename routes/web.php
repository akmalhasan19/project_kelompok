<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BlackoutDateController;
use App\Http\Controllers\Admin\BuildingController as AdminBuildingController;
use App\Http\Controllers\Admin\CanteenBlackoutController;
use App\Http\Controllers\Admin\CanteenController as AdminCanteenController;
use App\Http\Controllers\Admin\CanteenTableController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FacilityController as AdminFacilityController;
use App\Http\Controllers\Admin\FacilityImageController;
use App\Http\Controllers\Admin\FacilityTypeController as AdminFacilityTypeController;
use App\Http\Controllers\Admin\OperatingHourController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\TimeSlotController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CanteenPublicController;
use App\Http\Controllers\CanteenScannerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\Manager\BlackoutDateController as ManagerBlackoutDateController;
use App\Http\Controllers\Manager\DashboardController as ManagerDashboardController;
use App\Http\Controllers\Manager\FacilityCalendarController as ManagerFacilityCalendarController;
use App\Http\Controllers\Manager\ReportController as ManagerReportController;
use App\Http\Controllers\Manager\ReservationController as ManagerReservationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Pertemuan10Controller;
use App\Http\Controllers\PreferenceControllers;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoomPassVerificationController;
use App\Services\CatalogCacheService;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function (CatalogCacheService $catalogCache) {
    return Inertia::render('Home', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'facilities' => $catalogCache->featuredFacilities(),
        'types' => $catalogCache->activeFacilityTypes(),
        'buildings' => $catalogCache->activeBuildings(),
        'canteens' => $catalogCache->activeCanteenCatalog(),
    ]);
})->name('home');

Route::get('/facilities', [FacilityController::class, 'index'])
    ->middleware('facility-search.throttle')
    ->name('facilities.index');
Route::get('/facilities/{facility}', [FacilityController::class, 'show'])
    ->whereNumber('facility')
    ->name('facilities.show');

Route::prefix('pertemuan10')->name('pertemuan10.')->group(function () {
    Route::get('/', [Pertemuan10Controller::class, 'katalog'])->name('katalog');
    Route::get('/login', [Pertemuan10Controller::class, 'tampilLogin'])->name('login');
    Route::post('/login', [Pertemuan10Controller::class, 'prosesLogin'])->name('login.proses');
    Route::post('/logout', [Pertemuan10Controller::class, 'logout'])->name('logout');
    Route::get('/tambah', [Pertemuan10Controller::class, 'tampilTambah'])->name('tambah');
    Route::post('/tambah', [Pertemuan10Controller::class, 'simpanTambah'])->name('tambah.simpan');
    Route::post('/preferensi', [Pertemuan10Controller::class, 'simpanPreferensi'])->name('preferensi');
    Route::post('/reset', [Pertemuan10Controller::class, 'resetData'])->name('reset');
});

Route::get('/availability', [AvailabilityController::class, 'show'])
    ->middleware('throttle:availability')
    ->name('availability.show');

Route::get('/canteens', [CanteenPublicController::class, 'index'])->name('canteens.index');
Route::get('/canteens/{canteen}', [CanteenPublicController::class, 'show'])
    ->whereNumber('canteen')
    ->name('canteens.show');

Route::get('/verify/room-pass/{reservation}', [RoomPassVerificationController::class, 'show'])
    ->whereNumber('reservation')
    ->middleware(['signed', 'throttle:room-pass-verify'])
    ->name('room-pass.verify');

// Preferensi tema: di luar middleware auth agar tamu tidak dialihkan ke login.
Route::post('/preferensi/tema', [PreferenceController::class, 'updateTheme'])
    ->name('preferences.theme');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/bookings', [BookingController::class, 'index'])
        ->name('bookings.index');
    Route::get('/bookings/create', [BookingController::class, 'create'])
        ->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])
        ->middleware('throttle:bookings')
        ->name('bookings.store');
    Route::get('/bookings/{reservation}', [BookingController::class, 'show'])
        ->whereNumber('reservation')
        ->name('bookings.show');
    Route::post('/bookings/{reservation}/cancel', [BookingController::class, 'cancel'])
        ->whereNumber('reservation')
        ->name('bookings.cancel');
    Route::get('/bookings/{reservation}/reschedule', [BookingController::class, 'rescheduleForm'])
        ->whereNumber('reservation')
        ->name('bookings.reschedule');
    Route::post('/bookings/{reservation}/reschedule', [BookingController::class, 'reschedule'])
        ->middleware('throttle:bookings')
        ->whereNumber('reservation')
        ->name('bookings.reschedule.store');
    Route::post('/bookings/{reservation}/check-in', [BookingController::class, 'checkIn'])
        ->middleware('throttle:check-in')
        ->whereNumber('reservation')
        ->name('bookings.check-in');
    Route::post('/bookings/{reservation}/complete', [BookingController::class, 'complete'])
        ->middleware('throttle:check-in')
        ->whereNumber('reservation')
        ->name('bookings.complete');
    Route::get('/bookings/{reservation}/calendar.ics', [BookingController::class, 'calendar'])
        ->whereNumber('reservation')
        ->name('bookings.calendar');
    Route::get('/bookings/{reservation}/pass', [BookingController::class, 'pass'])
        ->whereNumber('reservation')
        ->name('bookings.pass');
    Route::get('/bookings/{reservation}/attachment', [BookingController::class, 'attachment'])
        ->middleware('throttle:60,1')
        ->whereNumber('reservation')
        ->name('bookings.attachment');

    Route::middleware('permission:canteen.verify')
        ->prefix('canteen/scanner')
        ->name('canteen.scanner.')
        ->group(function () {
            Route::get('/', [CanteenScannerController::class, 'index'])
                ->name('index');
            Route::post('/verify', [CanteenScannerController::class, 'verify'])
                ->middleware('throttle:canteen-verify')
                ->name('verify');
            Route::post('/check-in', [CanteenScannerController::class, 'checkIn'])
                ->middleware('throttle:check-in')
                ->name('check-in');
        });

    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->whereNumber('notification')
        ->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->name('notifications.read-all');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])
        ->middleware('throttle:10,1')
        ->name('profile.avatar.update');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::middleware(['role:Admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('index');

        Route::resource('facilities', AdminFacilityController::class)->except(['show', 'destroy']);
        Route::post('facilities/{facility}/archive', [AdminFacilityController::class, 'archive'])
            ->name('facilities.archive');

        Route::resource('buildings', AdminBuildingController::class)->except(['show', 'destroy']);
        Route::post('buildings/{building}/archive', [AdminBuildingController::class, 'archive'])
            ->name('buildings.archive');

        Route::resource('facility-types', AdminFacilityTypeController::class)
            ->except(['show', 'destroy'])
            ->parameters(['facility-types' => 'facilityType']);
        Route::post('facility-types/{facilityType}/archive', [AdminFacilityTypeController::class, 'archive'])
            ->name('facility-types.archive');

        Route::patch('facilities/{facility}/hours/{day}', [OperatingHourController::class, 'update'])
            ->where('day', '[0-6]')
            ->name('facilities.hours.update');

        Route::post('facilities/{facility}/blackouts', [BlackoutDateController::class, 'store'])
            ->name('facilities.blackouts.store');
        Route::delete('facilities/{facility}/blackouts/{blackout}', [BlackoutDateController::class, 'destroy'])
            ->name('facilities.blackouts.destroy');
        Route::post('facilities/{facility}/blackouts/{blackout}/reservations/{reservation}/resolve', [BlackoutDateController::class, 'resolve'])
            ->whereNumber(['facility', 'blackout', 'reservation'])
            ->name('facilities.blackouts.resolve');

        Route::post('facilities/{facility}/images', [FacilityImageController::class, 'store'])
            ->name('facilities.images.store');
        Route::patch('facilities/{facility}/images/order', [FacilityImageController::class, 'order'])
            ->name('facilities.images.order');
        Route::patch('facilities/{facility}/images/{image}/cover', [FacilityImageController::class, 'cover'])
            ->name('facilities.images.cover');
        Route::patch('facilities/{facility}/images/{image}', [FacilityImageController::class, 'update'])
            ->name('facilities.images.update');
        Route::delete('facilities/{facility}/images/{image}', [FacilityImageController::class, 'destroy'])
            ->name('facilities.images.destroy');

        Route::resource('canteens', AdminCanteenController::class)->except(['show', 'destroy']);
        Route::post('canteens/{canteen}/archive', [AdminCanteenController::class, 'archive'])
            ->name('canteens.archive');

        Route::post('canteens/{canteen}/blackouts', [CanteenBlackoutController::class, 'store'])
            ->whereNumber('canteen')
            ->name('canteens.blackouts.store');
        Route::delete('canteens/{canteen}/blackouts/{blackout}', [CanteenBlackoutController::class, 'destroy'])
            ->whereNumber(['canteen', 'blackout'])
            ->name('canteens.blackouts.destroy');
        Route::post('canteens/{canteen}/blackouts/{blackout}/reservations/{reservation}/resolve', [CanteenBlackoutController::class, 'resolve'])
            ->whereNumber(['canteen', 'blackout', 'reservation'])
            ->name('canteens.blackouts.resolve');

        Route::post('canteens/{canteen}/tables', [CanteenTableController::class, 'store'])
            ->name('canteens.tables.store');
        Route::patch('canteens/{canteen}/tables/{table}', [CanteenTableController::class, 'update'])
            ->name('canteens.tables.update');
        Route::post('canteens/{canteen}/tables/{table}/archive', [CanteenTableController::class, 'archive'])
            ->name('canteens.tables.archive');
        Route::delete('canteens/{canteen}/tables/{table}', [CanteenTableController::class, 'destroy'])
            ->name('canteens.tables.destroy');

        Route::post('canteens/{canteen}/slots/generate', [TimeSlotController::class, 'generate'])
            ->name('canteens.slots.generate');
        Route::patch('canteens/{canteen}/slots/{slot}', [TimeSlotController::class, 'update'])
            ->name('canteens.slots.update');
        Route::delete('canteens/{canteen}/slots/{slot}', [TimeSlotController::class, 'destroy'])
            ->name('canteens.slots.destroy');

        Route::get('audit-logs', [AuditLogController::class, 'index'])
            ->name('audit-logs.index');

        Route::get('reports', [AdminReportController::class, 'index'])
            ->name('reports.index');
        Route::get('reports/export', [AdminReportController::class, 'export'])
            ->name('reports.export');

        Route::get('users', [AdminUserController::class, 'index'])
            ->name('users.index');
        Route::get('users/{user}/edit', [AdminUserController::class, 'edit'])
            ->whereNumber('user')
            ->name('users.edit');
        Route::patch('users/{user}', [AdminUserController::class, 'update'])
            ->whereNumber('user')
            ->name('users.update');
        Route::post('users/{user}/reset-cooldown', [AdminUserController::class, 'resetCooldown'])
            ->whereNumber('user')
            ->name('users.reset-cooldown');
    });

    Route::middleware(['permission:reservation.approve'])->prefix('manager')->name('manager.')->group(function () {
        Route::get('/', ManagerDashboardController::class)->name('index');
        Route::get('/reservations', [ManagerReservationController::class, 'index'])
            ->name('reservations.index');
        Route::post('/reservations/{reservation}/approve', [ManagerReservationController::class, 'approve'])
            ->whereNumber('reservation')
            ->name('reservations.approve');
        Route::post('/reservations/{reservation}/reject', [ManagerReservationController::class, 'reject'])
            ->whereNumber('reservation')
            ->name('reservations.reject');
        Route::get('/calendar', [ManagerFacilityCalendarController::class, 'index'])
            ->name('calendar.index');
        Route::get('/facilities/{facility}/calendar', [ManagerFacilityCalendarController::class, 'show'])
            ->whereNumber('facility')
            ->name('calendar');
        Route::get('/reports', [ManagerReportController::class, 'index'])
            ->name('reports.index');
        Route::get('/reports/export', [ManagerReportController::class, 'export'])
            ->name('reports.export');
        Route::get('/blackouts', [ManagerBlackoutDateController::class, 'index'])
            ->name('blackouts.index');
        Route::post('/blackouts', [ManagerBlackoutDateController::class, 'store'])
            ->name('blackouts.store');
        Route::post('/blackouts/{blackout}/reservations/{reservation}/resolve', [ManagerBlackoutDateController::class, 'resolve'])
            ->whereNumber(['blackout', 'reservation'])
            ->name('blackouts.resolve');
        Route::delete('/blackouts/{blackout}', [ManagerBlackoutDateController::class, 'destroy'])
            ->whereNumber('blackout')
            ->name('blackouts.destroy');
    });
});

require __DIR__.'/auth.php';
