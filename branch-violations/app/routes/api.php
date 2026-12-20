<?php

use App\Http\Controllers\Api\IntakeController;
use Illuminate\Support\Facades\Route;

// Machine-to-machine: bearer token from /admin/intake. Stateless, no CSRF.
Route::post('/intake/detections', [IntakeController::class, 'store'])->middleware('throttle:300,1');
