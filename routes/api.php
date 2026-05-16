<?php

use App\Http\Controllers\Api\AnalysisController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BillingController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\ResultController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Lab Management System
|--------------------------------------------------------------------------
*/

// Public routes
Route::post('/auth/login', [AuthController::class, 'login']);

// File download routes (token validated inside controller via ?api_token=)
Route::get('/results/export/excel',             [ResultController::class, 'exportExcel']);
Route::get('/patients/{patient}/results/pdf',   [ResultController::class, 'exportPdf']);
Route::get('/billing/export',                   [BillingController::class, 'export']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Dashboard stats
    Route::get('/dashboard/stats', [DashboardController::class, 'stats']);

    // Patients
    Route::apiResource('patients', PatientController::class);

    // Analyses
    Route::apiResource('analyses', AnalysisController::class);
    Route::get('/analyses-categories', [AnalysisController::class, 'categories']);

    // Results
    Route::apiResource('results', ResultController::class);
    Route::get('/results/stats', [ResultController::class, 'stats']);

    // Billing
    Route::get('/billing', [BillingController::class, 'index']);
});
