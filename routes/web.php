<?php

use App\Http\Controllers\LampController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/lampu', [LampController::class, 'index'])->name('lamp.index');
Route::get('/lampu/status', [LampController::class, 'status'])->name('lamp.status');
Route::post('/lampu/toggle', [LampController::class, 'toggle'])->name('lamp.toggle');
Route::post('/lampu/mode', [LampController::class, 'mode'])->name('lamp.mode');
Route::post('/lampu/schedule', [LampController::class, 'schedule'])->name('lamp.schedule');
