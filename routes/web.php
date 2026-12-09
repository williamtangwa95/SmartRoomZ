<?php

use App\Http\Controllers\AjaxController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DailyHandoverController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\HotelController;
use App\Http\Controllers\InhouseController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Middleware\EnsureManagementRole;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureTenantUser;
use Illuminate\Support\Facades\Route;

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');

// Protected Application Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/logout', [AuthController::class, 'logout']);

    // Profile & Password Management
    Route::post('/profile/update', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/password', [ProfileController::class, 'changePassword'])->name('profile.password');

    // Super Admin Platform Routes (Role 5 Only)
    Route::prefix('super-admin')->name('super-admin.')->middleware(EnsureSuperAdmin::class)->group(function () {
        Route::get('/', [SuperAdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/properties/create', [SuperAdminController::class, 'createProperty'])->name('properties.create');
        Route::post('/properties', [SuperAdminController::class, 'storeProperty'])->name('properties.store');
        Route::get('/properties/{hotel}/edit', [SuperAdminController::class, 'editProperty'])->name('properties.edit');
        Route::put('/properties/{hotel}', [SuperAdminController::class, 'updateProperty'])->name('properties.update');
        Route::post('/properties/{hotel}/toggle-status', [SuperAdminController::class, 'toggleStatus'])->name('properties.toggle-status');
        Route::post('/properties/{hotel}/reset-owner-password', [SuperAdminController::class, 'resetOwnerPassword'])->name('properties.reset-owner-password');
    });

    // Multi-Tenant Property Routes (Hotel / Lodge / Guest House Staff & Owners)
    Route::middleware(EnsureTenantUser::class)->group(function () {
    // Dashboard & Lodge Status
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::post('/cash-receive', [DashboardController::class, 'submitCashReceived'])->name('cash.submit');
    Route::match(['get', 'post'], '/lodge-status', [DashboardController::class, 'lodgeStatus'])->name('lodge.status');

    // Guest Registration
    Route::match(['get', 'post'], '/guests/register', [GuestController::class, 'create'])->name('guests.create');
    Route::get('/guests/search', [GuestController::class, 'search'])->name('guests.search');
    Route::post('/guests/store', [GuestController::class, 'store'])->name('guests.store');

    // Pending Bookings & Confirmation
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::get('/bookings/{booking}/availability', [BookingController::class, 'availability'])->name('bookings.availability');
    Route::post('/bookings/{booking}/confirm-and-pay', [BookingController::class, 'confirmAndPay'])->name('bookings.confirm-and-pay');
    Route::match(['get', 'post'], '/bookings/{booking}/confirm', [BookingController::class, 'showConfirm'])->name('bookings.confirm.show');
    Route::post('/bookings/{booking}/complete-confirm', [BookingController::class, 'confirm'])->name('bookings.confirm.store');
    Route::get('/bookings/{booking}/invoice', [BookingController::class, 'invoice'])->name('bookings.invoice');

    // Payments
    Route::get('/payments/confirm', [PaymentController::class, 'waitingList'])->name('payments.confirm');
    Route::get('/payments/{payment}/full', [PaymentController::class, 'showFull'])->name('payments.full.show');
    Route::post('/payments/{payment}/full', [PaymentController::class, 'storeFull'])->name('payments.full.store');
    Route::get('/payments/{payment}/advance', [PaymentController::class, 'showAdvance'])->name('payments.advance.show');
    Route::post('/payments/{payment}/advance', [PaymentController::class, 'storeAdvance'])->name('payments.advance.store');
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/{booking}/details', [PaymentController::class, 'details'])->name('payments.details');

    // Daily Cash Handovers (Owner & Manager see all; Receptionist sees own)
    Route::get('/daily-handover', [DailyHandoverController::class, 'index'])->name('handovers.index');
    Route::post('/daily-handover', [DailyHandoverController::class, 'store'])->name('handovers.store');
    Route::post('/daily-handover/{handover}/approve', [DailyHandoverController::class, 'approve'])->name('handovers.approve');

    // In-House Guests
    Route::get('/inhouse', [InhouseController::class, 'index'])->name('inhouse.index');
    Route::get('/coming-inhouse', [InhouseController::class, 'coming'])->name('inhouse.coming');
    Route::get('/coming-inhouse/{booking}/availability', [InhouseController::class, 'rescheduleAvailability'])->name('inhouse.reschedule-availability');
    Route::post('/coming-inhouse/{booking}/reschedule', [InhouseController::class, 'reschedule'])->name('inhouse.reschedule');
    Route::get('/bookings/{booking}/swap-rooms', [InhouseController::class, 'swapAvailableRooms'])->name('inhouse.swap-rooms');
    Route::post('/bookings/{booking}/swap', [InhouseController::class, 'swapRoom'])->name('inhouse.swap');
    Route::get('/inhouse/{booking}', [InhouseController::class, 'show'])->name('inhouse.show');
    Route::post('/inhouse/{booking}/release', [InhouseController::class, 'release'])->name('inhouse.release');

    // Expenses Management
    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::get('/expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::get('/expenses/{expense}/edit', [ExpenseController::class, 'edit'])->name('expenses.edit');
    Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
    Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

    // Reports Center (Owner & Manager) + Quick Exports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::post('/reports/handovers/{handover}/approve', [ReportController::class, 'approveHandover'])->name('reports.handovers.approve');
    Route::post('/reports/inhouse/pdf', [ReportController::class, 'downloadInhousePdf'])->name('reports.inhouse.pdf');
    Route::get('/reports/inhouse/excel', [ReportController::class, 'downloadInhouseExcel'])->name('reports.inhouse.excel');
    Route::post('/reports/payments/pdf', [ReportController::class, 'downloadPaymentPdf'])->name('reports.payments.pdf');

    // Management Routes (Owner & Manager Only)
    Route::middleware(EnsureManagementRole::class)->group(function () {
        // Lodge Profile
        Route::get('/lodge', [HotelController::class, 'show'])->name('lodge.show');
        Route::get('/lodge/{hotel}/edit', [HotelController::class, 'edit'])->name('lodge.edit');
        Route::put('/lodge/{hotel}', [HotelController::class, 'update'])->name('lodge.update');

        // Staff Management
        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::get('/staff/{staff}/edit', [StaffController::class, 'edit'])->name('staff.edit');
        Route::put('/staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
        Route::post('/staff/{staff}/reset-password', [StaffController::class, 'resetPassword'])->name('staff.reset-password');
        Route::delete('/staff/{staff}', [StaffController::class, 'destroy'])->name('staff.destroy');

        // Room Categories
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        // Rooms
        Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
        Route::get('/rooms/create', [RoomController::class, 'create'])->name('rooms.create');
        Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
        Route::get('/rooms/{room}/edit', [RoomController::class, 'edit'])->name('rooms.edit');
        Route::put('/rooms/{room}', [RoomController::class, 'update'])->name('rooms.update');
        Route::delete('/rooms/{room}', [RoomController::class, 'destroy'])->name('rooms.destroy');
    });

    // AJAX Endpoints
    Route::prefix('ajax')->name('ajax.')->group(function () {
        Route::post('/countries', [AjaxController::class, 'countries'])->name('countries');
        Route::post('/room-rates', [AjaxController::class, 'roomRates'])->name('roomRates');
        Route::post('/default-room', [AjaxController::class, 'defaultRoom'])->name('defaultRoom');
        Route::post('/upgrade-rooms', [AjaxController::class, 'upgradeRooms'])->name('upgradeRooms');
        Route::post('/check-rooms', [AjaxController::class, 'checkRooms'])->name('checkRooms');
    });
    });
});
