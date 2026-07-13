<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FeeReceiptController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TallyConnectionController;
use App\Http\Controllers\TallyPullController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::post('/tally/connect', [TallyConnectionController::class, 'connect'])->name('tally.connect');
Route::post('/tally/select-company', [TallyConnectionController::class, 'selectCompany'])->name('tally.select-company');

Route::post('/tally/pull', [TallyPullController::class, 'pull'])->name('tally.pull');
Route::get('/tally/history', [TallyPullController::class, 'history'])->name('tally.history');
Route::get('/tally/history/{history}', [TallyPullController::class, 'showHistory'])->name('tally.history.show');

Route::resource('students', StudentController::class);
Route::resource('fee-receipts', FeeReceiptController::class)->except(['edit', 'update']);
