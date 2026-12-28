<?php

use App\Models\TmJenisPendapatan;
use App\Models\TmOpd;
use App\Models\TmPengguna;
use App\Models\TrOpdJenisPendapatan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    Schema::create('tmopds', function (Blueprint $table): void {
        $table->id();
        $table->string('kode', 10);
        $table->string('n_opd', 100);
        $table->string('initial', 20);
        $table->string('alamat', 200)->nullable();
        $table->string('npwpd', 20)->nullable();
        $table->string('nm_ttd', 100)->nullable();
        $table->decimal('nip_ttd', 18, 0)->nullable();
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
        $table->string('nip', 20)->nullable();
        $table->string('email', 100);
        $table->string('phone', 20);
        $table->string('photo', 200);
        $table->string('api_key', 300)->nullable();
        $table->string('url_callback', 300)->nullable();
        $table->string('nik', 16)->nullable();
        $table->timestamps();
    });
});

it('rejects requests without an API-Key header', function (): void {
    $this->getJson('/api/jenis-pendapatan')
        ->assertUnauthorized()
        ->assertJson([
            'status' => false,
            'message' => 'Header API-Key wajib diisi.',
        ]);
});

it('rejects requests with an empty API-Key header', function (): void {
    $this->withHeader('API-Key', '   ')
        ->getJson('/api/jenis-pendapatan')
        ->assertUnauthorized()
        ->assertJson([
            'status' => false,
            'message' => 'Header API-Key wajib diisi.',
        ]);
});

it('rejects requests with an invalid API-Key header', function (): void {
    TmOpd::create([
        'kode' => '110201',
        'n_opd' => 'DINAS KESEHATAN',
        'initial' => 'DINKES',
    ]);

    TmPengguna::create([
        'user_id' => 247,
        'opd_id' => 1,
        'full_name' => 'dinkes API',
        'email' => 'dinkes@example.com',
        'phone' => '08123456789',
        'photo' => '-',
        'api_key' => 'valid-secret-key',
    ]);

    $this->withHeader('API-Key', 'wrong-key')
        ->getJson('/api/jenis-pendapatan')
        ->assertUnauthorized()
        ->assertJson([
            'status' => false,
            'message' => 'API-Key tidak valid.',
        ]);

    $this->withHeader('API-Key', 'VALID-SECRET-KEY')
        ->getJson('/api/jenis-pendapatan')
        ->assertUnauthorized()
        ->assertJson([
            'status' => false,
            'message' => 'API-Key tidak valid.',
        ]);
});

it('returns forbidden when the API-Key owner has no valid OPD', function (): void {
    TmPengguna::create([
        'user_id' => 5,
        'opd_id' => 0,
        'full_name' => 'No OPD User',
        'email' => 'noopd@example.com',
        'phone' => '08123456789',
        'photo' => '-',
        'api_key' => 'no-opd-key',
    ]);

    $this->withHeader('API-Key', 'no-opd-key')
        ->getJson('/api/jenis-pendapatan')
        ->assertForbidden()
        ->assertJson([
            'status' => false,
            'message' => 'OPD untuk API-Key ini tidak ditemukan.',
        ]);
});

it('returns jenis pendapatan filtered by the opd_id from tmpenggunas', function (): void {
    $dinkes = TmOpd::create([
        'kode' => '110201',
        'n_opd' => 'DINAS KESEHATAN',
        'initial' => 'DINKES',
    ]);

    $dishub = TmOpd::create([
        'kode' => '120901',
        'n_opd' => 'DINAS PERHUBUNGAN',
        'initial' => 'DISHUB',
    ]);

    $jenisKesehatan = TmJenisPendapatan::create([
        'jenis_pendapatan' => 'Retribusi Pelayanan Kesehatan',
        'target_pendapatan' => 765000000,
    ]);

    $jenisParkir = TmJenisPendapatan::create([
        'jenis_pendapatan' => 'Retribusi Pelayanan Parkir',
        'target_pendapatan' => 400000000,
    ]);

    $jenisTerminal = TmJenisPendapatan::create([
        'jenis_pendapatan' => 'Retribusi Terminal',
        'target_pendapatan' => 50000000,
    ]);

    TrOpdJenisPendapatan::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenisKesehatan->id,
    ]);

    TrOpdJenisPendapatan::create([
        'id_opd' => $dishub->id,
        'id_jenis_pendapatan' => $jenisParkir->id,
    ]);

    TrOpdJenisPendapatan::create([
        'id_opd' => $dishub->id,
        'id_jenis_pendapatan' => $jenisTerminal->id,
    ]);

    TmPengguna::create([
        'user_id' => 151,
        'opd_id' => $dishub->id,
        'full_name' => 'dishub',
        'email' => 'dishub@example.com',
        'phone' => '08123456789',
        'photo' => '-',
        'api_key' => 'dishub-api-key',
    ]);

    $response = $this->withHeader('API-Key', 'dishub-api-key')
        ->getJson('/api/jenis-pendapatan');

    $response->assertSuccessful()
        ->assertJson([
            'status' => true,
            'message' => 'Data jenis pendapatan berhasil diambil.',
            'opd' => [
                'id' => $dishub->id,
                'kode' => '120901',
                'n_opd' => 'DINAS PERHUBUNGAN',
                'initial' => 'DISHUB',
            ],
            'data' => [
                [
                    'id' => $jenisParkir->id,
                    'jenis_pendapatan' => 'Retribusi Pelayanan Parkir',
                    'target_pendapatan' => '400000000',
                ],
                [
                    'id' => $jenisTerminal->id,
                    'jenis_pendapatan' => 'Retribusi Terminal',
                    'target_pendapatan' => '50000000',
                ],
            ],
        ])
        ->assertJsonCount(2, 'data');
});

it('returns an empty list when the OPD has no jenis pendapatan mapped', function (): void {
    $opd = TmOpd::create([
        'kode' => '110101',
        'n_opd' => 'DINAS PENDIDIKAN',
        'initial' => 'DINDIK',
    ]);

    TmPengguna::create([
        'user_id' => 10,
        'opd_id' => $opd->id,
        'full_name' => 'Dindik API',
        'email' => 'dindik@example.com',
        'phone' => '08123456789',
        'photo' => '-',
        'api_key' => 'dindik-api-key',
    ]);

    $this->withHeader('API-Key', 'dindik-api-key')
        ->getJson('/api/jenis-pendapatan')
        ->assertSuccessful()
        ->assertJson([
            'status' => true,
            'opd' => [
                'id' => $opd->id,
                'kode' => '110101',
                'n_opd' => 'DINAS PENDIDIKAN',
                'initial' => 'DINDIK',
            ],
            'data' => [],
        ]);
});
