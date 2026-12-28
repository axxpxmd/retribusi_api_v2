<?php

use App\Models\TmOpd;
use App\Models\TmPengguna;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

it('returns consistent JSON error for unknown API endpoints', function (): void {
    $this->getJson('/api/tidak-ada')
        ->assertNotFound()
        ->assertExactJson([
            'status' => false,
            'message' => 'Endpoint tidak ditemukan.',
        ]);
});

it('returns consistent JSON error for model not found exceptions', function (): void {
    Route::middleware('api')->get('/api/_test/model-not-found', function (): never {
        throw (new ModelNotFoundException)->setModel(TmOpd::class, [999]);
    });

    $this->getJson('/api/_test/model-not-found')
        ->assertNotFound()
        ->assertExactJson([
            'status' => false,
            'message' => 'Data tidak ditemukan.',
        ]);
});

it('returns consistent JSON error for disallowed HTTP methods', function (): void {
    $this->postJson('/api/jenis-pendapatan')
        ->assertMethodNotAllowed()
        ->assertHeader('Allow')
        ->assertExactJson([
            'status' => false,
            'message' => 'Metode HTTP tidak diizinkan.',
        ]);
});

it('returns consistent JSON error for validation failures', function (): void {
    Route::middleware('api')->get('/api/_test/validation', function (): never {
        throw ValidationException::withMessages([
            'nama' => ['Field nama wajib diisi.'],
        ]);
    });

    $this->getJson('/api/_test/validation')
        ->assertUnprocessable()
        ->assertExactJson([
            'status' => false,
            'message' => 'Data yang dikirim tidak valid.',
            'errors' => [
                'nama' => ['Field nama wajib diisi.'],
            ],
        ]);
});

it('returns consistent JSON error for authorization failures', function (): void {
    Route::middleware('api')->get('/api/_test/forbidden', function (): never {
        throw new AuthorizationException;
    });

    $this->getJson('/api/_test/forbidden')
        ->assertForbidden()
        ->assertExactJson([
            'status' => false,
            'message' => 'Anda tidak memiliki akses untuk melakukan tindakan ini.',
        ]);
});

it('returns consistent JSON error for unhandled server exceptions without debug details when debug is off', function (): void {
    config()->set('app.debug', false);

    Route::middleware('api')->get('/api/_test/error', function (): never {
        throw new RuntimeException('Koneksi gagal internal.');
    });

    $this->getJson('/api/_test/error')
        ->assertInternalServerError()
        ->assertExactJson([
            'status' => false,
            'message' => 'Terjadi kesalahan pada server.',
        ])
        ->assertJsonMissingPath('debug');
});

it('includes debug details for unhandled server exceptions when debug is enabled', function (): void {
    config()->set('app.debug', true);

    Route::middleware('api')->get('/api/_test/error-debug', function (): never {
        throw new RuntimeException('Detail error debug.');
    });

    $this->getJson('/api/_test/error-debug')
        ->assertInternalServerError()
        ->assertJson([
            'status' => false,
            'message' => 'Terjadi kesalahan pada server.',
            'debug' => [
                'exception' => RuntimeException::class,
                'message' => 'Detail error debug.',
            ],
        ]);
});

it('rate limits requests without an API-Key header at 30 per minute', function (): void {
    $client = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.10']);

    for ($i = 0; $i < 30; $i++) {
        $client->getJson('/api/jenis-pendapatan')
            ->assertUnauthorized()
            ->assertHeader('X-RateLimit-Limit', '30');
    }

    $client->getJson('/api/jenis-pendapatan')
        ->assertTooManyRequests()
        ->assertHeader('Retry-After')
        ->assertJson([
            'status' => false,
            'message' => 'Terlalu banyak permintaan. Silakan coba lagi nanti.',
        ])
        ->assertJsonStructure(['status', 'message', 'retry_after']);
});

it('rate limits requests with an API-Key header at 60 per minute', function (): void {
    Schema::create('tmopds', function (Blueprint $table): void {
        $table->id();
        $table->string('kode', 10);
        $table->string('n_opd', 100);
        $table->string('initial', 20);
        $table->timestamps();
    });

    Schema::create('tmjenis_pendapatan', function (Blueprint $table): void {
        $table->id();
        $table->string('jenis_pendapatan', 150)->nullable();
        $table->decimal('target_pendapatan', 15, 0)->nullable();
    });

    Schema::create('tr_opd_jenis_pendapatans', function (Blueprint $table): void {
        $table->id();
        $table->unsignedInteger('id_opd')->nullable();
        $table->unsignedInteger('id_jenis_pendapatan')->nullable();
    });

    Schema::create('tmpenggunas', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('user_id');
        $table->bigInteger('opd_id');
        $table->string('full_name', 100);
        $table->string('email', 100);
        $table->string('phone', 20);
        $table->string('photo', 200);
        $table->string('api_key', 300)->nullable();
        $table->timestamps();
    });

    $opd = TmOpd::create([
        'kode' => '110201',
        'n_opd' => 'DINAS KESEHATAN',
        'initial' => 'DINKES',
    ]);

    TmPengguna::create([
        'user_id' => 247,
        'opd_id' => $opd->id,
        'full_name' => 'Dinkes API',
        'email' => 'dinkes@example.com',
        'phone' => '08123456789',
        'photo' => '-',
        'api_key' => 'rate-limit-test-key',
    ]);

    $client = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.20'])
        ->withHeader('API-Key', 'rate-limit-test-key');

    for ($i = 0; $i < 60; $i++) {
        $client->getJson('/api/jenis-pendapatan')
            ->assertSuccessful()
            ->assertHeader('X-RateLimit-Limit', '60');
    }

    $client->getJson('/api/jenis-pendapatan')
        ->assertTooManyRequests()
        ->assertHeader('Retry-After')
        ->assertJson([
            'status' => false,
            'message' => 'Terlalu banyak permintaan. Silakan coba lagi nanti.',
        ])
        ->assertJsonStructure(['status', 'message', 'retry_after']);
});
