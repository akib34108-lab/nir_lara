<?php

use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TeamMemberController;
use App\Http\Controllers\Api\InstallmentDashboardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ChatbotController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\ContactInquiryController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('public')->group(function () {
    Route::get('/projects', [ProjectController::class, 'publicIndex']);
    Route::get('/projects/{project}', [ProjectController::class, 'publicShow']);
    Route::get('/team-members', [TeamMemberController::class, 'index']);
    Route::post('/contact-inquiries', [ContactInquiryController::class, 'publicStore'])
        ->middleware('throttle:12,1');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/installments/dashboard', [InstallmentDashboardController::class, 'show']);
    Route::post('/chatbot/chat', [ChatbotController::class, 'chat'])
        ->middleware('throttle:12,1');

    Route::get('/projects', [ProjectController::class, 'index'])
        ->middleware('permission:projects-list');

    Route::get('/team-members', [TeamMemberController::class, 'index'])
        ->middleware('permission:users-list');
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);