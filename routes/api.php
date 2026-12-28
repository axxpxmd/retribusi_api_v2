<?php

use App\Http\Controllers\Api\JenisPendapatanController;
use App\Http\Controllers\Api\KecamatanController;
use App\Http\Controllers\Api\KelurahanController;
use App\Http\Controllers\Api\PenandaTanganController;
use App\Http\Controllers\Api\RincianJenisPendapatanController;
use Illuminate\Support\Facades\Route;

Route::middleware('api.key')->group(function (): void {
    Route::get('/jenis-pendapatan', [JenisPendapatanController::class, 'index'])
        ->name('api.jenis-pendapatan.index');

    Route::get('/rincian-jenis-pendapatan', [RincianJenisPendapatanController::class, 'index'])
        ->name('api.rincian-jenis-pendapatan.index');

    Route::get('/penanda-tangan', [PenandaTanganController::class, 'index'])
        ->name('api.penanda-tangan.index');

    Route::get('/kecamatan', [KecamatanController::class, 'index'])
        ->name('api.kecamatan.index');

    Route::get('/kelurahan/{kecamatanId}', [KelurahanController::class, 'index'])
        ->whereNumber('kecamatanId')
        ->name('api.kelurahan.index');
});
