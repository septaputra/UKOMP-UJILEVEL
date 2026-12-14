<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BannerApiController;
use App\Http\Controllers\BimbelApiController;
use App\Http\Controllers\BimbelRegionApiController;
use App\Http\Controllers\MobileAuthApiController;
use App\Http\Controllers\PublicContentApiController;

Route::prefix('auth')->group(function () {
    Route::get('/captcha/config', [MobileAuthApiController::class, 'captchaConfig']);
    Route::post('/register/request-otp', [MobileAuthApiController::class, 'requestRegistrationOtp'])
        ->middleware('mobile.throttle:10,60');
    Route::post('/register/verify-otp', [MobileAuthApiController::class, 'verifyRegistrationOtp'])
        ->middleware('mobile.throttle:10,60');
    Route::post('/login', [MobileAuthApiController::class, 'login'])
        ->middleware('mobile.throttle:5,60');
    Route::post('/google', [MobileAuthApiController::class, 'googleLogin'])
        ->middleware('mobile.throttle:5,60');
    Route::post('/facebook', [MobileAuthApiController::class, 'facebookLogin'])
        ->middleware('mobile.throttle:5,60');
    Route::post('/password/request-otp', [MobileAuthApiController::class, 'requestPasswordResetOtp'])
        ->middleware('mobile.throttle:5,60');
    Route::post('/password/verify-otp', [MobileAuthApiController::class, 'verifyPasswordResetOtp'])
        ->middleware('mobile.throttle:10,60');
    Route::post('/password/reset', [MobileAuthApiController::class, 'resetPassword'])
        ->middleware('mobile.throttle:10,60');

    Route::middleware(['mobile.auth', 'mobile.throttle:60,60'])->group(function () {
        Route::get('/me', [MobileAuthApiController::class, 'me']);
        Route::post('/logout', [MobileAuthApiController::class, 'logout']);
    });
});

Route::get('/banners', [BannerApiController::class, 'index']);
Route::post('/banner-clicks', [BannerApiController::class, 'recordClick']);
Route::get('/news', [PublicContentApiController::class, 'news']);
Route::get('/videos', [PublicContentApiController::class, 'videos']);
Route::get('/bimbels', [BimbelApiController::class, 'index']);
Route::get('/bimbel-regions/provinces', [BimbelRegionApiController::class, 'provinces']);
Route::get('/bimbel-regions/provinces/{provinceCode}/regencies', [BimbelRegionApiController::class, 'regencies'])
    ->where('provinceCode', '[0-9]{2}');

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within the "api" middleware
| group. Public content routes use their controllers and database models.
|
*/

// GET /api/schedules
// This endpoint returns an array of schedule items as JSON.
// Requirements satisfied: no DB, no auth, accessible at /api/schedules
Route::get('/schedules', function (Request $request) {
    // Static (dummy) data for schedules. Keep this simple and explicit
    // so the Android app can parse the JSON without any DB dependency.
    $schedules = [
        [
            'subject' => 'Matematika',
            'day' => 'Senin',
            'time' => '08:00 - 09:30',
            'note' => 'Bab 1-2',
        ],
        // You can add more static entries here for testing purposes.
    ];

    // Return a JSON response with the schedules array and 200 HTTP status.
    return response()->json($schedules, 200);
});

// GET /api/notes
// This endpoint returns an array of note items as JSON.
// It uses static dummy data (no database, no models) so the Android
// app can fetch notes without any backend persistence setup.
Route::get('/notes', function (Request $request) {
    // Static (dummy) notes array. Fields must match the required JSON
    // structure exactly so the Android `Note` data class can map fields.
    $notes = [
        [
            'id' => 1,
            'title' => 'Rumus Trigonometri',
            'content' => 'Sin, Cos, Tan dasar',
            'subject' => 'Matematika',
            'created_at' => '2026-02-01',
        ],
        [
            'id' => 2,
            'title' => 'Hukum Newton',
            'content' => 'Hukum I, II, III',
            'subject' => 'Fisika',
            'created_at' => '2026-02-02',
        ],
    ];

    // Return the notes array as JSON with HTTP 200 status.
    return response()->json($notes, 200);
});
