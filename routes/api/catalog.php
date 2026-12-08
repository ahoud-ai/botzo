<?php

use App\Http\Controllers\CatalogApiController;
use App\Http\Controllers\KnowledgeApiController;
use Illuminate\Support\Facades\Route;

// Catalog and knowledge API: the listings and documents the assistant answers from.
Route::prefix('v1/catalog')->group(function () {
    Route::get('/items', [CatalogApiController::class, 'index']);
    Route::post('/items/bulk', [CatalogApiController::class, 'bulk']);
    Route::get('/items/{item}', [CatalogApiController::class, 'show']);
    Route::put('/items/{item}', [CatalogApiController::class, 'update']);
    Route::delete('/items/{item}', [CatalogApiController::class, 'destroy']);
});

Route::prefix('v1/knowledge')->group(function () {
    Route::get('/documents', [KnowledgeApiController::class, 'index']);
    Route::put('/documents', [KnowledgeApiController::class, 'save']);
    Route::delete('/documents/{document}', [KnowledgeApiController::class, 'destroy']);
});
