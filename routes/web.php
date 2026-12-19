<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::get('/api/dashboard', [DashboardController::class, 'json'])->name('api.dashboard');
Route::get('/api/dashboard/sequential', [DashboardController::class, 'sequential'])->name('api.dashboard.sequential');
