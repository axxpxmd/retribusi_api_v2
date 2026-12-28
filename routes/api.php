<?php

use App\Http\Controllers\Api\MasterData\JenisPendapatanController;
use App\Http\Controllers\Api\MasterData\KecamatanController;
use App\Http\Controllers\Api\MasterData\KelurahanController;
use App\Http\Controllers\Api\MasterData\PenandaTanganController;
use App\Http\Controllers\Api\MasterData\RincianJenisPendapatanController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Retribusi API v2 Routes
|--------------------------------------------------------------------------
|
| Global middleware (didaftarkan di bootstrap/app.php):
| - throttle:api : 60 req/menit per API-Key (120/menit per IP), 30/menit tanpa API-Key
| - Error handler: format JSON seragam melalui App\Support\ApiExceptionRenderer
|
| Seluruh endpoint terproteksi wajib mengirimkan header:
| - API-Key: <tmpenggunas.api_key>
|
*/

Route::name('api.')->middleware('api.key')->group(function (): void {
    /*
    |----------------------------------------------------------------------
    | Master Data — Pendapatan
    |----------------------------------------------------------------------
    */
    // Daftar jenis pendapatan sesuai OPD pemilik API-Key
    Route::get('/jenis-pendapatan', [JenisPendapatanController::class, 'index'])
        ->name('jenis-pendapatan.index');

    // Daftar rincian jenis pendapatan sesuai OPD pemilik API-Key (opsional: ?id_jenis_pendapatan=)
    Route::get('/rincian-jenis-pendapatan', [RincianJenisPendapatanController::class, 'index'])
        ->name('rincian-jenis-pendapatan.index');

    /*
    |----------------------------------------------------------------------
    | Master Data — Penanda Tangan
    |----------------------------------------------------------------------
    */
    // Daftar pejabat penanda tangan sesuai OPD pemilik API-Key
    Route::get('/penanda-tangan', [PenandaTanganController::class, 'index'])
        ->name('penanda-tangan.index');

    /*
    |----------------------------------------------------------------------
    | Master Data — Wilayah (Kota Tangerang Selatan / kabupaten_id = 40)
    |----------------------------------------------------------------------
    */
    // Daftar kecamatan pada kabupaten_id = 40
    Route::get('/kecamatan', [KecamatanController::class, 'index'])
        ->name('kecamatan.index');

    // Daftar kelurahan berdasarkan ID kecamatan (hanya dalam kabupaten_id = 40)
    Route::get('/kelurahan/{kecamatanId}', [KelurahanController::class, 'index'])
        ->whereNumber('kecamatanId')
        ->name('kelurahan.index');
});
