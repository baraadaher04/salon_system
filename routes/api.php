<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MobileController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/dashboard', [MobileController::class, 'dashboard']);
    Route::get('/appointments', [MobileController::class, 'appointments']);
    Route::get('/appointments/{appointment}', [MobileController::class, 'appointmentShow']);
});
