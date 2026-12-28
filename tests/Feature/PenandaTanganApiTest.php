<?php

use App\Models\TmOpd;
use App\Models\TmPengguna;
use App\Models\TrTtdOpd;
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

    Schema::create('tr_ttd_opds', function (Blueprint $table): void {
        $table->id();
        $table->unsignedInteger('id_opd')->nullable();
        $table->unsignedInteger('user_id')->nullable();
        $table->timestamps();
    });
});

it('rejects penanda tangan requests without an API-Key header', function (): void {
    $this->getJson('/api/penanda-tangan')
        ->assertUnauthorized()
        ->assertJson([
            'status' => false,
            'message' => 'Header API-Key wajib diisi.',
        ]);
});

it('rejects penanda tangan requests with an invalid API-Key header', function (): void {
    $this->withHeader('API-Key', 'wrong-key')
        ->getJson('/api/penanda-tangan')
        ->assertUnauthorized()
        ->assertJson([
            'status' => false,
            'message' => 'API-Key tidak valid.',
        ]);
});

it('returns penanda tangan scoped to the OPD without sensitive fields', function (): void {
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

    TmPengguna::create([
        'user_id' => 247,
        'opd_id' => $dinkes->id,
        'full_name' => 'Dinkes API',
        'email' => 'dinkes-api@example.com',
        'phone' => '08123456789',
        'photo' => '-',
        'api_key' => 'dinkes-key',
    ]);

    TmPengguna::create([
        'user_id' => 30,
        'opd_id' => $dinkes->id,
        'full_name' => 'dr. ALLIN HENDALIN MAHDANIAR, M.Km',
        'nip' => '197610152007012007',
        'email' => 'allin@example.com',
        'phone' => '0816639312',
        'photo' => '-',
        'nik' => '3674010101010001',
    ]);

    TmPengguna::create([
        'user_id' => 40,
        'opd_id' => $dishub->id,
        'full_name' => 'Pejabat Dishub',
        'nip' => '198001012005011001',
        'email' => 'dishub@example.com',
        'phone' => '081299999999',
        'photo' => '-',
    ]);

    $ttdDinkes = TrTtdOpd::create([
        'id_opd' => $dinkes->id,
        'user_id' => 30,
    ]);

    TrTtdOpd::create([
        'id_opd' => $dishub->id,
        'user_id' => 40,
    ]);

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson('/api/penanda-tangan')
        ->assertSuccessful()
        ->assertExactJson([
            'status' => true,
            'message' => 'Data penanda tangan berhasil diambil.',
            'opd' => [
                'id' => $dinkes->id,
                'kode' => '110201',
                'n_opd' => 'DINAS KESEHATAN',
                'initial' => 'DINKES',
            ],
            'data' => [
                [
                    'id' => $ttdDinkes->id,
                    'nama' => 'dr. ALLIN HENDALIN MAHDANIAR, M.Km',
                    'nip' => '197610152007012007',
                ],
            ],
        ]);
});

it('returns an empty list when the OPD has no penanda tangan mapped', function (): void {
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
        'api_key' => 'dindik-key',
    ]);

    $this->withHeader('API-Key', 'dindik-key')
        ->getJson('/api/penanda-tangan')
        ->assertSuccessful()
        ->assertJson([
            'status' => true,
            'message' => 'Data penanda tangan berhasil diambil.',
            'data' => [],
        ]);
});
