<?php

use App\Http\Controllers\VuefinderController;
use Illuminate\Support\Facades\Route;

Route::prefix('files')->group(function () {
    Route::get('/', [VuefinderController::class, 'list']);
    Route::get('/subfolders', [VuefinderController::class, 'subfolders']);
    Route::post('/upload', [VuefinderController::class, 'upload']);
    Route::post('/delete', [VuefinderController::class, 'delete']);
    Route::post('/rename', [VuefinderController::class, 'rename']);
    Route::post('/copy', [VuefinderController::class, 'copy']);
    Route::post('/move', [VuefinderController::class, 'move']);
    Route::post('/archive', [VuefinderController::class, 'archive']);
    Route::post('/unarchive', [VuefinderController::class, 'unarchive']);
    Route::post('/create-file', [VuefinderController::class, 'createFile']);
    Route::post('/create-folder', [VuefinderController::class, 'createFolder']);
    Route::get('/preview', [VuefinderController::class, 'preview']);
    Route::get('/download', [VuefinderController::class, 'download']);
    Route::get('/search', [VuefinderController::class, 'search']);
    Route::post('/save', [VuefinderController::class, 'save']);
});
