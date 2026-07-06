<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\StoreController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

// Public Auth route
Route::post('/auth/login', [AuthController::class, 'login']);

// Protected API routes
Route::middleware('auth:sanctum')->group(function () {
    
    // Auth Profile & Logout
    Route::get('/auth/profile', [AuthController::class, 'profile']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Companies (Super Admin Only for mutations, viewable by admins)
    Route::apiResource('companies', CompanyController::class);

    // Stores
    Route::apiResource('stores', StoreController::class);

    // Rooms
    Route::apiResource('rooms', RoomController::class);

    // Services
    Route::apiResource('services', ServiceController::class);

    // Employees / Doctors
    Route::apiResource('employees', EmployeeController::class);

    // Customers
    Route::apiResource('customers', CustomerController::class);

    // Appointments (List, Book, Reschedule, Info)
    Route::apiResource('appointments', AppointmentController::class);
    Route::patch('appointments/{id}/status', [AppointmentController::class, 'updateStatus']);

    // Reports / Dashboard Stats
    Route::get('reports/dashboard', [ReportController::class, 'dashboard']);
});
