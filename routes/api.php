<?php

use App\Http\Controllers\Api\MasterData\JenisPendapatanController;
use App\Http\Controllers\Api\MasterData\KecamatanController;
use App\Http\Controllers\Api\MasterData\KelurahanController;
use App\Http\Controllers\Api\MasterData\PenandaTanganController;
use App\Http\Controllers\Api\MasterData\RincianJenisPendapatanController;
use App\Http\Controllers\Api\SkrdController;
use App\Http\Controllers\Api\StsController;
use App\Http\Controllers\Api\TransaksiController;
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
    |--------------------------------------------------------------------------
    | Master Data
    |--------------------------------------------------------------------------
    */

    // Pendapatan (scoped ke OPD pemilik API-Key)
    Route::get('/jenis-pendapatan', [JenisPendapatanController::class, 'index'])->name('jenis-pendapatan.index');
    Route::get('/rincian-jenis-pendapatan', [RincianJenisPendapatanController::class, 'index'])->name('rincian-jenis-pendapatan.index'); // opsional: ?id_jenis_pendapatan=

    // Penanda Tangan (scoped ke OPD pemilik API-Key)
    Route::get('/penanda-tangan', [PenandaTanganController::class, 'index'])->name('penanda-tangan.index');

    // Wilayah (kabupaten_id = 40)
    Route::get('/kecamatan', [KecamatanController::class, 'index'])->name('kecamatan.index');
    Route::get('/kelurahan/{kecamatanId}', [KelurahanController::class, 'index'])->whereNumber('kecamatanId')->name('kelurahan.index');

    /*
    |--------------------------------------------------------------------------
    | Transaksi (scoped ke OPD pemilik API-Key)
    |--------------------------------------------------------------------------
    */

    // SKRD (status_bayar = 0)
    Route::prefix('skrd')->name('skrd.')->controller(SkrdController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
    });

    // STS (status_bayar = 1, status_ttd = '1')
    Route::prefix('sts')->name('sts.')->controller(StsController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
    });

    // Transaksi berdasarkan No. Bayar (semua status bayar & TTD)
    Route::get('/transaksi/{noBayar}', [TransaksiController::class, 'show'])->where('noBayar', '[A-Za-z0-9\-]+')->name('transaksi.show');
});
