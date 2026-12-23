<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\FacilityConfirmationController;
use App\Http\Controllers\Api\FacilityFeedbackController;
use App\Http\Controllers\Api\MapController;
use App\Http\Controllers\Api\NewsController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\MediaController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
  Route::post('auth/register', [AuthController::class, 'register']);
  Route::post('auth/login', [AuthController::class, 'login']);
  Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword']);
  Route::post('auth/reset-password', [AuthController::class, 'resetPassword']);
  Route::get('categories', [CategoryController::class, 'index']);
  Route::get('map', [MapController::class, 'index']);
  Route::get('map/{id}', [MapController::class, 'show']);
  Route::get('map/{id}/community', [FacilityConfirmationController::class, 'community']);
  Route::get('news', [NewsController::class, 'index'])->name('api.news.index');
  Route::get('news/{id}', [NewsController::class, 'show'])->name('api.news.show');
});

Route::prefix('v1')->middleware(['auth:sanctum', 'active'])->group(function () {
  Route::post('auth/logout', [AuthController::class, 'logout']);
  Route::get('profile', [ProfileController::class, 'show']);
  Route::put('profile', [ProfileController::class, 'update']);
  Route::put('profile/password', [ProfileController::class, 'updatePassword']);
  Route::get('reports/stats', [ReportController::class, 'stats']);
  Route::get('reports', [ReportController::class, 'index']);
  Route::post('reports', [ReportController::class, 'store']);
  Route::get('reports/{id}', [ReportController::class, 'show']);
  Route::get('media', [MediaController::class, 'index']);
  Route::post('media/upload', [MediaController::class, 'upload']);
  Route::delete('media/{id}', [MediaController::class, 'destroy']);
  Route::get('facility-feedback-categories', [FacilityFeedbackController::class, 'categories']);
  Route::get('facility-feedbacks', [FacilityFeedbackController::class, 'index']);
  Route::post('facility-feedbacks', [FacilityFeedbackController::class, 'store']);
  Route::post('facility-confirmations', [FacilityConfirmationController::class, 'store']);
  Route::get('notifications', [NotificationController::class, 'index']);
  Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead']);
  Route::post('notifications/device-token', [NotificationController::class, 'registerDeviceToken']);
  Route::delete('notifications/device-token', [NotificationController::class, 'removeDeviceToken']);
  Route::patch('notifications/{id}/read', [NotificationController::class, 'markAsRead']);
  Route::delete('notifications/{id}', [NotificationController::class, 'destroy']);
});
