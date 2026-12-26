<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\WorkerController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('sites', [SiteController::class, 'index']);
    Route::post('sites', [SiteController::class, 'store']);
    Route::post('sites/{id}/verify', [SiteController::class, 'verify'])->middleware('throttle:5,1');
    Route::post('sites/{id}/scans', [ScanController::class, 'store'])->middleware('throttle:5,1');
    Route::get('sites/{id}/scans/latest', [ScanController::class, 'show']);
    Route::post('sites/{id}/approve-scripts', [ScanController::class, 'approve']);
});

// Used by the Python worker, protected by WORKER_TOKEN.
Route::post('worker/claim', [WorkerController::class, 'claim']);
Route::post('worker/scans/{id}/result', [WorkerController::class, 'result']);
