<?php

use App\Http\Controllers\Api\JenisPendapatanController;
use App\Http\Controllers\Api\RincianJenisPendapatanController;
use Illuminate\Support\Facades\Route;

Route::middleware('api.key')->group(function (): void {
    Route::get('/jenis-pendapatan', [JenisPendapatanController::class, 'index'])
        ->name('api.jenis-pendapatan.index');

    Route::get('/rincian-jenis-pendapatan', [RincianJenisPendapatanController::class, 'index'])
        ->name('api.rincian-jenis-pendapatan.index');
});
