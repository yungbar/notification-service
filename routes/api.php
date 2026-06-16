<?php

use App\Http\Controllers\BatchController;
use App\Http\Controllers\DeliveryReceiptController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SubscriberNotificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes (prefixed with /api/v1)
|--------------------------------------------------------------------------
*/

Route::get('/health', HealthController::class)->name('health');

// Mass dispatch + single notification lookup.
Route::post('/notifications', [NotificationController::class, 'store'])->name('notifications.store');
Route::get('/notifications/{notification}', [NotificationController::class, 'show'])->name('notifications.show');

// Delivery history / current status for a given subscriber.
Route::get('/subscribers/{subscriber}/notifications', SubscriberNotificationController::class)
    ->name('subscribers.notifications');

// Batch summary (counts per status).
Route::get('/batches/{batch}', BatchController::class)->name('batches.show');

// Inbound provider delivery receipts (DLR webhook). The mock provider calls this,
// and a real SMS/Email gateway would call the same endpoint.
Route::post('/providers/delivery-receipts', DeliveryReceiptController::class)
    ->name('providers.delivery-receipts');
