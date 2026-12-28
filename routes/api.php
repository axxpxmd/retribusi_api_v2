<?php

use App\Http\Controllers\Api\JenisPendapatanController;
use Illuminate\Support\Facades\Route;

Route::middleware('api.key')->group(function (): void {
    Route::get('/jenis-pendapatan', [JenisPendapatanController::class, 'index'])
        ->name('api.jenis-pendapatan.index');
});
