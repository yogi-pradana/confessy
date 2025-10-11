<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConfessionController;
use App\Http\Controllers\Api\ReplyController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// public endpoint: accept recipient_slug or recipient_id in body
Route::post('/confessions', [ConfessionController::class, 'storePublic']);

// return current authenticated user (sanctum)
Route::middleware('auth:sanctum')->get('/user', function (\Illuminate\Http\Request $request) {
    return $request->user();
});

// public (anonim) - create confession for a specific recipient
Route::post('/users/{id}/confessions', [ConfessionController::class, 'store']);

// protected
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/confessions', [ConfessionController::class, 'index']);
    Route::get('/confessions/{id}', [ConfessionController::class, 'show']);
    Route::delete('/confessions/{id}', [ConfessionController::class, 'destroy']);

    Route::post('/confessions/{id}/reply', [ReplyController::class, 'store']);
    Route::get('/confessions/{id}/replies', [ReplyController::class, 'index']);
    Route::delete('/replies/{id}', [ReplyController::class, 'destroy']);

    // favorites
    Route::get('/favorites', [\App\Http\Controllers\Api\FavoriteController::class, 'index']);
    Route::post('/confessions/{id}/favorite', [\App\Http\Controllers\Api\FavoriteController::class, 'store']);
    Route::delete('/confessions/{id}/favorite', [\App\Http\Controllers\Api\FavoriteController::class, 'destroy']);

    Route::post('/logout', [AuthController::class, 'logout']);
});
