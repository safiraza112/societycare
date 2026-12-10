<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\ComplaintCommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Resident;
use App\Http\Controllers\Staff;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/track', [TrackingController::class, 'public'])->middleware('throttle:60,1')->name('track');
Route::get('/notices', [HomeController::class, 'notices'])->name('notices');
Route::post('/language', [LanguageController::class, 'switch'])->name('language.switch');

require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Authenticated (all roles)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/portal/track', [TrackingController::class, 'portal'])->name('portal.track');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{id}/open', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    Route::post('/complaints/{complaint}/comments', [ComplaintCommentController::class, 'store'])
        ->middleware('throttle:30,1')->name('complaints.comments.store');

    /*
    |----------------------------------------------------------------------
    | Resident portal
    |----------------------------------------------------------------------
    */
    Route::middleware('role:resident')->prefix('resident')->name('resident.')->group(function () {
        Route::get('/dashboard', Resident\DashboardController::class)->name('dashboard');

        Route::middleware('approved')->group(function () {
            Route::get('/complaints/create', [Resident\ComplaintController::class, 'create'])->name('complaints.create');
            Route::post('/complaints', [Resident\ComplaintController::class, 'store'])->middleware('throttle:20,1')->name('complaints.store');
            Route::get('/complaints/duplicate-check', [Resident\ComplaintController::class, 'duplicateCheck'])->name('complaints.duplicate-check');
        });

        Route::get('/complaints', [Resident\ComplaintController::class, 'index'])->name('complaints.index');
        Route::get('/complaints/{complaint}', [Resident\ComplaintController::class, 'show'])->name('complaints.show');
        Route::get('/complaints/{complaint}/edit', [Resident\ComplaintController::class, 'edit'])->name('complaints.edit');
        Route::put('/complaints/{complaint}', [Resident\ComplaintController::class, 'update'])->name('complaints.update');
        Route::delete('/complaints/{complaint}', [Resident\ComplaintController::class, 'destroy'])->name('complaints.destroy');
        Route::post('/complaints/{complaint}/feedback', [Resident\ComplaintResolutionController::class, 'feedback'])->name('complaints.feedback');
        Route::post('/complaints/{complaint}/reopen', [Resident\ComplaintResolutionController::class, 'reopen'])->name('complaints.reopen');
    });

    /*
    |----------------------------------------------------------------------
    | Maintenance staff portal
    |----------------------------------------------------------------------
    */
    Route::middleware('role:staff')->prefix('staff')->name('staff.')->group(function () {
        Route::get('/dashboard', Staff\DashboardController::class)->name('dashboard');
        Route::get('/tasks', [Staff\TaskController::class, 'index'])->name('tasks.index');
        Route::get('/tasks/{complaint}', [Staff\TaskController::class, 'show'])->name('tasks.show');
        Route::patch('/tasks/{complaint}/status', [Staff\TaskController::class, 'updateStatus'])->name('tasks.status');
    });

    /*
    |----------------------------------------------------------------------
    | Admin (Society Secretary / Management) portal
    |----------------------------------------------------------------------
    */
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', Admin\DashboardController::class)->name('dashboard');

        Route::get('/complaints', [Admin\ComplaintController::class, 'index'])->name('complaints.index');
        Route::get('/complaints/{complaint}', [Admin\ComplaintController::class, 'show'])->name('complaints.show');
        Route::post('/complaints/{complaint}/assign', [Admin\ComplaintController::class, 'assign'])->name('complaints.assign');
        Route::patch('/complaints/{complaint}/status', [Admin\ComplaintController::class, 'updateStatus'])->name('complaints.status');
        Route::post('/complaints/{complaint}/link', [Admin\ComplaintController::class, 'link'])->name('complaints.link');
        Route::delete('/complaints/{complaint}/link', [Admin\ComplaintController::class, 'unlink'])->name('complaints.unlink');
        Route::delete('/complaints/{complaint}', [Admin\ComplaintController::class, 'destroy'])->name('complaints.destroy');

        Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [Admin\UserController::class, 'create'])->name('users.create');
        Route::post('/users', [Admin\UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [Admin\UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/approve', [Admin\UserController::class, 'approve'])->name('users.approve');
        Route::delete('/users/{user}/reject', [Admin\UserController::class, 'reject'])->name('users.reject');
        Route::patch('/users/{user}/duplicates', [Admin\UserController::class, 'toggleDuplicates'])->name('users.duplicates');
        Route::patch('/users/{user}/active', [Admin\UserController::class, 'toggleActive'])->name('users.active');

        Route::resource('categories', Admin\CategoryController::class)->except(['show', 'create']);
        Route::resource('locations', Admin\LocationController::class)->except(['show', 'create']);
        Route::resource('announcements', Admin\AnnouncementController::class)->except(['show']);

        Route::get('/settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
    });
});
