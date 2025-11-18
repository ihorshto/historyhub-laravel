<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TopicController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:api')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function () {
        return auth()->user();
    });

    Route::post('/subscribe/{topic}', [TopicController::class, 'subscribeForTopic'])->name('subscribe.topic');
});
