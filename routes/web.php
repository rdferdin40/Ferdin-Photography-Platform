<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PhotoController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\PhotoServeController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes - Client Gallery
|--------------------------------------------------------------------------
*/

// Gallery landing page
Route::get('/', [GalleryController::class, 'landing'])->name('gallery.landing');

// Access code validation
Route::post('/access', [GalleryController::class, 'access'])->name('gallery.access');

// Gallery view with code
Route::get('/gallery/{code}', [GalleryController::class, 'show'])->name('gallery.show');

// Selection actions
Route::post('/gallery/{code}/toggle/{photo}', [GalleryController::class, 'toggleSelection'])->name('gallery.toggle');
Route::post('/gallery/{code}/submit', [GalleryController::class, 'submitSelections'])->name('gallery.submit');
Route::post('/gallery/{code}/clear', [GalleryController::class, 'clearSelections'])->name('gallery.clear');

// Downloads
Route::get('/gallery/{code}/download/{photo}/{resolution?}', [GalleryController::class, 'downloadSingle'])->name('gallery.download.single');
Route::get('/gallery/{code}/download-all/{resolution?}', [GalleryController::class, 'downloadZip'])->name('gallery.download.zip');

// Photo serving (with access control)
Route::get('/photos/{photo}/{version?}', [PhotoServeController::class, 'serve'])->name('photos.serve');
Route::get('/photos/{photo}/download', [PhotoServeController::class, 'download'])->name('photos.download');

/*
|--------------------------------------------------------------------------
| Admin Routes - Authentication Required
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Sessions CRUD
    Route::resource('sessions', SessionController::class);

    // Session actions
    Route::post('/sessions/{session}/archive', [SessionController::class, 'archive'])->name('sessions.archive');
    Route::post('/sessions/{session}/restore', [SessionController::class, 'restore'])->name('sessions.restore')->withTrashed();
    Route::post('/sessions/{session}/extend', [SessionController::class, 'extendExpiration'])->name('sessions.extend');
    Route::post('/sessions/{session}/resend-email', [SessionController::class, 'resendAccessEmail'])->name('sessions.resend-email');
    Route::get('/sessions/{session}/export-selections', [SessionController::class, 'exportSelections'])->name('sessions.export-selections');
    Route::post('/sessions/{session}/mark-all-selected', [SessionController::class, 'markAllSelected'])->name('sessions.mark-all-selected');

    // Bulk actions
    Route::post('/sessions/bulk-archive', [SessionController::class, 'bulkArchive'])->name('sessions.bulk-archive');
    Route::post('/sessions/bulk-delete', [SessionController::class, 'bulkDelete'])->name('sessions.bulk-delete');

    // Trashed sessions
    Route::get('/sessions-trashed', [SessionController::class, 'trashed'])->name('sessions.trashed');
    Route::delete('/sessions/{session}/force-delete', [SessionController::class, 'forceDelete'])->name('sessions.force-delete')->withTrashed();

    // Photo management
    Route::post('/sessions/{session}/upload-proofs', [PhotoController::class, 'uploadProofs'])->name('sessions.upload-proofs');
    Route::post('/sessions/{session}/upload-finals', [PhotoController::class, 'uploadFinals'])->name('sessions.upload-finals');
    Route::get('/sessions/{session}/processing-status', [PhotoController::class, 'processingStatus'])->name('sessions.processing-status');
    Route::delete('/photos/{photo}', [PhotoController::class, 'destroy'])->name('photos.destroy');
    Route::post('/sessions/{session}/reorder-photos', [PhotoController::class, 'reorder'])->name('sessions.reorder-photos');
    Route::post('/photos/{photo}/retry', [PhotoController::class, 'retryProcessing'])->name('photos.retry');

    // Settings
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/branding', [SettingsController::class, 'updateBranding'])->name('settings.branding');
    Route::delete('/settings/logo', [SettingsController::class, 'removeLogo'])->name('settings.remove-logo');
    Route::post('/settings/defaults', [SettingsController::class, 'updateDefaults'])->name('settings.defaults');
    Route::put('/settings/email-templates/{template}', [SettingsController::class, 'updateEmailTemplate'])->name('settings.email-template');
    Route::post('/settings/email-templates/{template}/test', [SettingsController::class, 'testEmail'])->name('settings.test-email');
    Route::post('/settings/account', [SettingsController::class, 'updateAccount'])->name('settings.account');
    Route::post('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
    Route::post('/settings/notifications', [SettingsController::class, 'updateNotificationPreferences'])->name('settings.notifications');
    Route::get('/settings/storage-info', [SettingsController::class, 'storageInfo'])->name('settings.storage-info');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread', [NotificationController::class, 'unread'])->name('notifications.unread');
    Route::post('/notifications/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Profile (from Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
