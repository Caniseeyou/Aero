<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\BroadcastController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

// Halaman Utama -> Redirect ke Dashboard
Route::get('/', function () {
    return redirect()->route('dashboard');
});

// ROUTE DENGAN PROTEKSI LOGIN (AUTH)
Route::middleware(['auth', 'verified', 'active'])->group(function () {
    // Dashboard Utama
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Perangkat WhatsApp
    Route::get('/devices', [DeviceController::class, 'index'])->name('devices.index');
    Route::post('/devices', [DeviceController::class, 'store'])->name('devices.store');
    Route::put('/devices/{device}', [DeviceController::class, 'update'])->name('devices.update');
    Route::post('/devices/{device}/connect', [DeviceController::class, 'connect'])->name('devices.connect');
    Route::post('/devices/{device}/refresh-qr', [DeviceController::class, 'refreshQr'])->name('devices.refreshQr');
    Route::post('/devices/{device}/check-status', [DeviceController::class, 'checkStatus'])->name('devices.checkStatus');
    Route::get('/devices/{device}/live-status', [DeviceController::class, 'liveStatus'])->name('devices.liveStatus');
    Route::post('/devices/{device}/disconnect', [DeviceController::class, 'disconnect'])->name('devices.disconnect');
    Route::delete('/devices/{device}', [DeviceController::class, 'destroy'])->name('devices.destroy');

    // Data Kontak & Grup
    Route::get('/contacts', [ContactController::class, 'index'])->name('contacts.index');
    Route::post('/contacts', [ContactController::class, 'store'])->name('contacts.store');
    Route::put('/contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');
    Route::post('/contacts/{contact}/verify-wa', [ContactController::class, 'verifyWa'])->name('contacts.verifyWa');
    Route::delete('/contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');
    Route::post('/contacts/import', [ContactController::class, 'import'])->name('contacts.import');
    Route::post('/groups', [ContactController::class, 'storeGroup'])->name('groups.store');
    Route::delete('/groups/all', [ContactController::class, 'destroyAllGroups'])->name('groups.destroyAll');
    Route::delete('/groups/{group}', [ContactController::class, 'destroyGroup'])->name('groups.destroy');

    // Broadcast Campaign
    Route::get('/broadcasts', [BroadcastController::class, 'index'])->name('broadcasts.index');
    Route::get('/broadcasts/live-status', [BroadcastController::class, 'liveStatus'])->name('broadcasts.liveStatus');
    Route::get('/broadcasts/create', [BroadcastController::class, 'create'])->name('broadcasts.create');
    Route::get('/broadcasts/{broadcast}/duplicate', [BroadcastController::class, 'duplicate'])->name('broadcasts.duplicate');
    Route::post('/broadcasts', [BroadcastController::class, 'store'])->name('broadcasts.store');
    Route::post('/broadcasts/{broadcast}/send', [BroadcastController::class, 'sendDraft'])->name('broadcasts.send');
    Route::delete('/broadcasts/{broadcast}', [BroadcastController::class, 'destroy'])->name('broadcasts.destroy');

    // Kelola User (Admin & Developer)
    Route::middleware('role:dev,admin')->group(function () {
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}/toggle-status', [UserManagementController::class, 'toggleStatus'])->name('users.toggleStatus');
        Route::patch('/users/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('users.resetPassword');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    });

    // Ubah Role User (Khusus Developer)
    Route::middleware('role:dev')->group(function () {
        Route::patch('/users/{user}/role', [UserManagementController::class, 'updateRole'])->name('users.updateRole');
    });

    // Profil User (Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';
