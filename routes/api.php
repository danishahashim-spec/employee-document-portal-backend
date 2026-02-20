<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\AuthController;

Route::prefix('v1')->group(function () {

Route::get('/ping', fn () => response()->json(['message' => 'pong']));
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);

    Route::get('/departments', [DepartmentController::class, 'index']);
    Route::get('/categories',  [CategoryController::class, 'index']);

    // ✅ EXPLICIT middleware satu-satu
   Route::middleware('auth:sanctum')->group(function () {
    Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);
    Route::middleware('auth:sanctum')->get('/user',    [AuthController::class, 'me']);

    
        Route::get('/documents',              [DocumentController::class, 'index']);
        Route::post('/documents',             [DocumentController::class, 'store']);
        Route::get('/documents/{id}',         [DocumentController::class, 'show']);
        Route::patch('/documents/{id}',       [DocumentController::class, 'update']);
        Route::delete('/documents/{id}',      [DocumentController::class, 'destroy']);
        Route::get('/documents/{id}/download',[DocumentController::class, 'download']);
    });
});