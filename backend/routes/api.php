<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\PullPointController;
use App\Http\Controllers\Api\ContactLookupController;

Route::get('/pull-points', [PullPointController::class, 'index']);
Route::post('/pull-points', [PullPointController::class, 'store']);
Route::put('/pull-points/{id}', [PullPointController::class, 'update']);
Route::delete('/pull-points/{id}', [PullPointController::class, 'destroy']);
Route::post('/pull-points/{id}/restore', [PullPointController::class, 'restore']);

Route::get('/lookup/contacts', [ContactLookupController::class, 'index']);
Route::get('/lookup/contacts/{id}', [ContactLookupController::class, 'show']);


