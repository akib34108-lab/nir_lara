<?php

use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TeamMemberController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('public')->group(function () {
    Route::get('/projects', [ProjectController::class, 'publicIndex']);
    Route::get('/team-members', [TeamMemberController::class, 'index']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/projects', [ProjectController::class, 'index'])
        ->middleware('permission:projects-list');

    Route::get('/team-members', [TeamMemberController::class, 'index'])
        ->middleware('permission:users-list');
});