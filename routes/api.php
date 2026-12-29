<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CreatorStudioController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::apiResource('media', MediaController::class)
    ->only(['index', 'show'])
    ->parameters(['media' => 'media']);

// Protected routes (JWT authenticated)
Route::middleware('jwt.auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Koleksi media milik user (Modul 4)
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::get('/users/{user}/collection', [UserController::class, 'collection']);
    Route::post('/users/{user}/collection', [UserController::class, 'addToCollection']);
    Route::delete('/users/{user}/collection/{media}', [UserController::class, 'removeFromCollection']);

    // Quiz: hanya member (user) dan creator
    Route::prefix('quiz')
        ->name('quiz.')
        ->middleware('role:user,creator')
        ->group(function () {
            Route::post('/questions', [QuizController::class, 'createQuestion']);
            Route::post('/questions/{question}/answer', [QuizController::class, 'answer']);
            Route::get('/score', [QuizController::class, 'score']);
        });

    // Creator Studio: hanya role creator
    Route::prefix('creator-studio')
        ->name('creator-studio.')
        ->middleware('role:creator')
        ->group(function () {
            Route::apiResource('media', CreatorStudioController::class)
                ->parameters(['media' => 'media']);
            Route::post('/media/{media}/thumbnail', [CreatorStudioController::class, 'uploadThumbnail']);
        });
});
