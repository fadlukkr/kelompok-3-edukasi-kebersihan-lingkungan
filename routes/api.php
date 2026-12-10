<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EdukasiController;
use Illuminate\Support\Facades\Route;

// Public Auth API
Route::post('/register', [AuthController::class, 'register'])->middleware(['throttle:10,1', 'prevent.duplicate']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
// Public Read Edukasi
Route::get('/edukasi', [EdukasiController::class, 'index']);
Route::get('/edukasi/{edukasi}', [EdukasiController::class, 'show']);
// Protected API (Wajib Bearer Token Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/edukasi', [EdukasiController::class, 'store'])->middleware('prevent.duplicate');
    Route::put('/edukasi/{edukasi}', [EdukasiController::class, 'update']);
    Route::patch('/edukasi/{edukasi}', [EdukasiController::class, 'update']);
    Route::delete('/edukasi/{edukasi}', [EdukasiController::class, 'destroy']);
});
