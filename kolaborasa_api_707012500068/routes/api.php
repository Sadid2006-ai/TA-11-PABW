<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\IdeaController;
use Illuminate\Support\Facades\Route;

// ===== PUBLIK =====
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/ideas', [IdeaController::class, 'index']);
Route::get('/ideas/{idea}', [IdeaController::class, 'show']);
Route::get('/ideas/{idea}/gambar', [IdeaController::class, 'gambar']);
Route::get('/ideas/{idea}/dokumen', [IdeaController::class, 'dokumen']);
Route::get('/ideas/{idea}/comments', [CommentController::class, 'index']);

// ===== WAJIB LOGIN (token) =====
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/ideas', [IdeaController::class, 'store']);
    Route::put('/ideas/{idea}', [IdeaController::class, 'update']);
    Route::delete('/ideas/{idea}', [IdeaController::class, 'destroy']);
    Route::patch('/ideas/{idea}/status', [IdeaController::class, 'updateStatus']);

    Route::post('/ideas/{idea}/comments', [CommentController::class, 'store']);
    Route::put('/comments/{comment}', [CommentController::class, 'update']);
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);
});