<?php

use App\Http\Controllers\Api\MasterData\JenisPendapatanController;
use App\Http\Controllers\Api\MasterData\KecamatanController;
use App\Http\Controllers\Api\MasterData\KelurahanController;
use App\Http\Controllers\Api\MasterData\PenandaTanganController;
use App\Http\Controllers\Api\MasterData\RincianJenisPendapatanController;
use App\Http\Controllers\Api\SkrdController;
use App\Http\Controllers\Api\StsController;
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
    // Master Data — Pendapatan (scoped ke OPD pemilik API-Key)
    Route::get('/jenis-pendapatan', [JenisPendapatanController::class, 'index'])->name('jenis-pendapatan.index');
    Route::get('/rincian-jenis-pendapatan', [RincianJenisPendapatanController::class, 'index'])->name('rincian-jenis-pendapatan.index'); // opsional: ?id_jenis_pendapatan=

    // Master Data — Penanda Tangan (scoped ke OPD pemilik API-Key)
    Route::get('/penanda-tangan', [PenandaTanganController::class, 'index'])->name('penanda-tangan.index');

    // Master Data — Wilayah (kabupaten_id = 40)
    Route::get('/kecamatan', [KecamatanController::class, 'index'])->name('kecamatan.index');
    Route::get('/kelurahan/{kecamatanId}', [KelurahanController::class, 'index'])->whereNumber('kecamatanId')->name('kelurahan.index');

    // Transaksi — SKRD (scoped ke OPD pemilik API-Key, status_bayar = 0)
    Route::get('/skrd', [SkrdController::class, 'index'])->name('skrd.index');
    Route::get('/skrd/{id}', [SkrdController::class, 'show'])->whereNumber('id')->name('skrd.show');

    // Transaksi — STS (scoped ke OPD pemilik API-Key, default status_bayar = 1)
    Route::get('/sts', [StsController::class, 'index'])->name('sts.index');
    Route::get('/sts/{id}', [StsController::class, 'show'])->whereNumber('id')->name('sts.show');
});
