<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BaleController;
use Illuminate\Support\Facades\Route;

// Bale Bot Webhook
Route::post('/webhook/bale/' . env('BALE_BOT_TOKEN'), [BaleController::class, 'webhook'])->name('bale.webhook');

// Admin API Routes
Route::prefix('api/admin')->group(function () {
    // Excel Management
    Route::post('/upload-excel', [AdminController::class, 'uploadExcel']);
    
    // User Management
    Route::get('/user/{id}', [AdminController::class, 'getUserById']);
    Route::post('/change-role', [AdminController::class, 'changeUserRole']);
    Route::post('/get-user-by-phone-or-national', [AdminController::class, 'getUserByPhoneOrNational']);
    
    // Statistics
    Route::get('/stats', [AdminController::class, 'getSystemStats']);
    Route::get('/admins', [AdminController::class, 'getAdminUsers']);
    
    // Attendance Verification
    Route::post('/verify-attendance', [AdminController::class, 'verifyAttendance']);
});

// Health Check
Route::get('/health', function () {
    return response()->json(['status' => 'ok', 'timestamp' => now()]);
});

// Default route
Route::get('/', function () {
    return response()->json([
        'message' => 'EventAccessManager Bot API',
        'version' => '1.0.0',
        'endpoints' => [
            'webhook' => '/webhook/bale',
            'admin_api' => '/api/admin/*',
            'health' => '/health'
        ]
    ]);
});
