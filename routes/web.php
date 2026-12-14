<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OtpController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\ShipmentExportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:30,1');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendOtp'])->name('password.email');
    Route::get('/reset-password', [PasswordResetController::class, 'showResetForm'])->name('password.reset.form');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/otp/verify', [OtpController::class, 'show'])->name('otp.verify.show');
    Route::post('/otp/verify', [OtpController::class, 'verify'])->name('otp.verify');
    Route::post('/otp/resend', [OtpController::class, 'resend'])->name('otp.resend');
});

Route::middleware(['auth', 'otp'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    Route::resource('shipments', ShipmentController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/shipments-export', [ShipmentExportController::class, 'download'])->name('shipments.export');

    Route::get('/attachments/{attachment}', [AttachmentController::class, 'show'])->withTrashed()->name('attachments.show');
    Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');

    Route::post('/shipments/{shipment}/ship', [ShipmentController::class, 'markShipped'])->name('shipments.ship');
    Route::post('/shipments/{shipment}/dispatch-proof', [ShipmentController::class, 'uploadDispatchProof'])->name('shipments.dispatch-proof');

    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
});


Route::middleware(['auth', 'otp', 'role:admin,super_admin'])->group(function () {
    Route::post('/shipments/{shipment}/approve', [ShipmentController::class, 'approve'])->name('shipments.approve');
    Route::post('/shipments/{shipment}/reject', [ShipmentController::class, 'reject'])->name('shipments.reject');
    Route::post('/shipments/{shipment}/complete', [ShipmentController::class, 'complete'])->name('shipments.complete');
    Route::get('/activity-log', [ActivityLogController::class, 'index'])->name('activity-log.index');
    Route::post('/shipments/{shipment}/spp', [ShipmentController::class, 'uploadSpp'])->name('shipments.spp');
});

// Surat jalan: Admin & Pabrik (wajib sebelum barang bisa dikirim)
Route::middleware(['auth', 'otp', 'role:admin,pabrik,super_admin'])->group(function () {
    Route::post('/shipments/{shipment}/surat-jalan', [ShipmentController::class, 'uploadSuratJalan'])->name('shipments.surat-jalan');
});

Route::middleware(['auth', 'otp', 'role:gudang,pabrik,super_admin'])->group(function () {
    Route::post('/shipments/{shipment}/ready', [ShipmentController::class, 'markReadyByFactory'])->name('shipments.ready');
});

Route::middleware(['auth', 'otp', 'role:sales,super_admin'])->group(function () {
    Route::get('/shipments/{shipment}/edit', [ShipmentController::class, 'edit'])->name('shipments.edit');
    Route::put('/shipments/{shipment}', [ShipmentController::class, 'update'])->name('shipments.update');

    Route::get('/clients/search', [ClientController::class, 'search'])
        ->middleware('throttle:60,1')
        ->name('clients.search');
});

// Halaman daftar Client (proyek & no. telp) — Sales hanya melihat client miliknya
Route::middleware(['auth', 'otp', 'role:sales,admin,super_admin'])->group(function () {
    Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
});

Route::middleware(['auth', 'otp', 'role:sales,admin,super_admin,gudang,pabrik'])->group(function () {
    Route::post('/shipments/{shipment}/cancel', [ShipmentController::class, 'cancel'])->name('shipments.cancel');
    Route::post('/shipments/{shipment}/cancel-delivery', [ShipmentController::class, 'cancelDelivery'])->name('shipments.cancel-delivery');
});


Route::middleware(['auth', 'otp', 'role:super_admin'])->group(function () {
    Route::resource('users', UserController::class)->except(['show']);
    Route::delete('/users/{user}/force', [UserController::class, 'forceDestroy'])->name('users.force-destroy');
});

Route::middleware(['auth', 'otp', 'role:pabrik,super_admin'])->group(function () {
    Route::post('/shipments/{shipment}/production', [ShipmentController::class, 'updateProduction'])->name('shipments.production');
});