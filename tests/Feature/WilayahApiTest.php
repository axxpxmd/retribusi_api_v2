<?php

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\TmOpd;
use App\Models\TmPengguna;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    Schema::create('tmopds', function (Blueprint $table): void {
        $table->id();
        $table->string('kode', 10);
        $table->string('n_opd', 100);
        $table->string('initial', 20);
        $table->timestamps();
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

    Schema::create('kecamatans', function (Blueprint $table): void {
        $table->id();
        $table->string('kode', 9);
        $table->string('n_kecamatan', 50);
        $table->unsignedInteger('kabupaten_id');
        $table->timestamps();
    });

    Schema::create('kelurahans', function (Blueprint $table): void {
        $table->id();
        $table->string('kode', 14);
        $table->string('n_kelurahan', 50);
        $table->unsignedInteger('kecamatan_id');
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
        'api_key' => 'valid-api-key',
    ]);
});

it('rejects kecamatan and kelurahan requests without an API-Key header', function (): void {
    $this->getJson('/api/kecamatan')
        ->assertUnauthorized()
        ->assertJson([
            'status' => false,
            'message' => 'Header API-Key wajib diisi.',
        ]);

    $this->getJson('/api/kelurahan/495')
        ->assertUnauthorized()
        ->assertJson([
            'status' => false,
            'message' => 'Header API-Key wajib diisi.',
        ]);
});

it('returns only kecamatan with kabupaten_id 40 ordered by id with trimmed names', function (): void {
    Kecamatan::create([
        'kode' => '11.05.07',
        'n_kecamatan' => ' Arongan Lambalek',
        'kabupaten_id' => 1,
    ]);

    $ciputat = Kecamatan::create([
        'kode' => '36.74.04',
        'n_kecamatan' => ' Ciputat',
        'kabupaten_id' => 40,
    ]);

    $pamulang = Kecamatan::create([
        'kode' => '36.74.06',
        'n_kecamatan' => ' Pamulang',
        'kabupaten_id' => 40,
    ]);

    $this->withHeader('API-Key', 'valid-api-key')
        ->getJson('/api/kecamatan')
        ->assertSuccessful()
        ->assertExactJson([
            'status' => true,
            'message' => 'Data kecamatan berhasil diambil.',
            'data' => [
                [
                    'id' => $ciputat->id,
                    'kode' => '36.74.04',
                    'n_kecamatan' => 'Ciputat',
                ],
                [
                    'id' => $pamulang->id,
                    'kode' => '36.74.06',
                    'n_kecamatan' => 'Pamulang',
                ],
            ],
        ]);
});

it('returns kelurahan for a kecamatan belonging to kabupaten_id 40', function (): void {
    $ciputat = Kecamatan::create([
        'kode' => '36.74.04',
        'n_kecamatan' => ' Ciputat',
        'kabupaten_id' => 40,
    ]);

    $pamulang = Kecamatan::create([
        'kode' => '36.74.06',
        'n_kecamatan' => ' Pamulang',
        'kabupaten_id' => 40,
    ]);

    $cipayung = Kelurahan::create([
        'kode' => '36.74.04.1007',
        'n_kelurahan' => 'Cipayung',
        'kecamatan_id' => $ciputat->id,
    ]);

    $jombang = Kelurahan::create([
        'kode' => '36.74.04.1006',
        'n_kelurahan' => 'Jombang',
        'kecamatan_id' => $ciputat->id,
    ]);

    Kelurahan::create([
        'kode' => '36.74.06.1001',
        'n_kelurahan' => 'Pamulang Barat',
        'kecamatan_id' => $pamulang->id,
    ]);

    $this->withHeader('API-Key', 'valid-api-key')
        ->getJson("/api/kelurahan/{$ciputat->id}")
        ->assertSuccessful()
        ->assertExactJson([
            'status' => true,
            'message' => 'Data kelurahan berhasil diambil.',
            'kecamatan' => [
                'id' => $ciputat->id,
                'kode' => '36.74.04',
                'n_kecamatan' => 'Ciputat',
            ],
            'data' => [
                [
                    'id' => $cipayung->id,
                    'kode' => '36.74.04.1007',
                    'n_kelurahan' => 'Cipayung',
                    'kecamatan_id' => $ciputat->id,
                ],
                [
                    'id' => $jombang->id,
                    'kode' => '36.74.04.1006',
                    'n_kelurahan' => 'Jombang',
                    'kecamatan_id' => $ciputat->id,
                ],
            ],
        ]);
});

it('returns 404 when requesting kelurahan for missing kecamatan or outside kabupaten_id 40', function (): void {
    $otherKecamatan = Kecamatan::create([
        'kode' => '11.05.07',
        'n_kecamatan' => 'Arongan Lambalek',
        'kabupaten_id' => 1,
    ]);

    $this->withHeader('API-Key', 'valid-api-key')
        ->getJson("/api/kelurahan/{$otherKecamatan->id}")
        ->assertNotFound()
        ->assertExactJson([
            'status' => false,
            'message' => 'Data tidak ditemukan.',
        ]);

    $this->withHeader('API-Key', 'valid-api-key')
        ->getJson('/api/kelurahan/999999')
        ->assertNotFound()
        ->assertExactJson([
            'status' => false,
            'message' => 'Data tidak ditemukan.',
        ]);
});
