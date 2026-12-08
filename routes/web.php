<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminBookingController;
use App\Http\Controllers\AdminContactController;
use App\Http\Controllers\AdminContentController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\RoomsController;
use App\Http\Controllers\SitePageController;
use App\Http\Middleware\SiteMaintenance;
use Illuminate\Support\Facades\Route;

Route::middleware(SiteMaintenance::class)->group(function (): void {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/rooms', RoomsController::class)->name('rooms.index');
    Route::get('/booking/{room}', [BookingController::class, 'create'])->name('booking.create');
    Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
    Route::get('/booking-confirmation/{reference}', [BookingController::class, 'confirmation'])->name('booking.confirmation');
    Route::get('/about', [SitePageController::class, 'about'])->name('pages.about');
    Route::get('/contact', [SitePageController::class, 'contact'])->name('pages.contact');
    Route::get('/gallery', [SitePageController::class, 'gallery'])->name('pages.gallery');
    Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/admin/login', [AdminAuthController::class, 'create'])->name('login');
    Route::post('/admin/login', [AdminAuthController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('admin.login.store');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function (): void {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::get('/homepage', [AdminContentController::class, 'edit'])->name('content.edit');
        Route::put('/homepage', [AdminContentController::class, 'update'])->name('content.update');
        Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/{booking}/edit', [AdminBookingController::class, 'edit'])->name('bookings.edit');
        Route::put('/bookings/{booking}', [AdminBookingController::class, 'update'])->name('bookings.update');
        Route::patch('/bookings/{booking}/confirm', [AdminBookingController::class, 'confirm'])->name('bookings.confirm');
        Route::patch('/bookings/{booking}/reject', [AdminBookingController::class, 'reject'])->name('bookings.reject');
        Route::patch('/bookings/{booking}/cancel', [AdminBookingController::class, 'cancel'])->name('bookings.cancel');
        Route::delete('/bookings/{booking}', [AdminBookingController::class, 'destroy'])->name('bookings.destroy');
        Route::get('/bookings/{booking}/print', [AdminBookingController::class, 'print'])->name('bookings.print');
        Route::get('/contacts', [AdminContactController::class, 'index'])->name('contacts.index');
        Route::post('/contacts/{contactMessage}/read', [AdminContactController::class, 'markRead'])->name('contacts.read');
        Route::get('/settings', [AdminSettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings/password', [AdminSettingsController::class, 'updatePassword'])->name('settings.password.update');
        Route::put('/settings/{section}', [AdminSettingsController::class, 'updateSection'])->name('settings.section.update');
        Route::post('/settings/cache/clear', [AdminSettingsController::class, 'clearCache'])->name('settings.cache.clear');
        Route::post('/logout', [AdminAuthController::class, 'destroy'])->name('logout');
    });
