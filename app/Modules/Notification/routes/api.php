<?php

use App\Modules\Notification\Http\Controllers\Api\NotificationController;
use Illuminate\Support\Facades\Route;

// Staff API, mounted by ModuleServiceProvider.
Route::prefix('notifications')->name('notifications.')->middleware(['auth:sanctum', 'audience:staff'])->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::get('unread-count', [NotificationController::class, 'unreadCount'])->name('unread-count');
    Route::patch('{id}/read', [NotificationController::class, 'markAsRead'])->name('read');
    Route::post('read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
    Route::delete('{id}', [NotificationController::class, 'destroy'])->name('destroy');
});
