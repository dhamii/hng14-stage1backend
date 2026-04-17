<?php

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Route;

// Profile routes
Route::post('/profiles', [ApiController::class, 'storeDetails']);           // POST /api/profiles - Create profile
Route::get('/profiles', [ApiController::class, 'getAllProfiles']);         // GET /api/profiles - Get all profiles with optional filters
Route::get('/profiles/{id}', [ApiController::class, 'getProfile']);        // GET /api/profiles/{id} - Get single profile
Route::delete('/profiles/{id}', [ApiController::class, 'deleteProfile']);  // DELETE /api/profiles/{id} - Delete profile