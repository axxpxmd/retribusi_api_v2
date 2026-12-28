<?php

use App\Models\TmJenisPendapatan;
use App\Models\TmOpd;
use App\Models\TmPengguna;
use App\Models\TmRincianJenisPendapatan;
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

    Schema::create('tmrincian_jenis_pendapatans', function (Blueprint $table): void {
        $table->id();
        $table->unsignedInteger('id_jenis_pendapatan')->nullable();
        $table->string('kd_jenis', 10)->nullable();
        $table->string('rincian_pendapatan', 150)->nullable();
        $table->string('nmr_rekening', 30)->nullable();
        $table->string('nmr_rekening_denda', 30)->nullable();
        $table->string('no_hp', 20);
        $table->longText('password');
        $table->string('nmid', 100)->nullable();
        $table->timestamps();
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

it('rejects rincian jenis pendapatan requests without an API-Key header', function (): void {
    $this->getJson('/api/rincian-jenis-pendapatan')
        ->assertUnauthorized()
        ->assertJson([
            'status' => false,
            'message' => 'Header API-Key wajib diisi.',
        ]);
});

it('rejects rincian jenis pendapatan requests with an invalid API-Key header', function (): void {
    $this->withHeader('API-Key', 'wrong-key')
        ->getJson('/api/rincian-jenis-pendapatan')
        ->assertUnauthorized()
        ->assertJson([
            'status' => false,
            'message' => 'API-Key tidak valid.',
        ]);
});

it('validates id_jenis_pendapatan query parameter', function (): void {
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
        'api_key' => 'dinkes-key',
    ]);

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson('/api/rincian-jenis-pendapatan?id_jenis_pendapatan=abc')
        ->assertUnprocessable()
        ->assertJson([
            'status' => false,
            'message' => 'Data yang dikirim tidak valid.',
        ])
        ->assertJsonStructure(['status', 'message', 'errors' => ['id_jenis_pendapatan']]);
});

it('returns rincian jenis pendapatan scoped to the OPD without sensitive fields', function (): void {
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

    TrOpdJenisPendapatan::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenisKesehatan->id,
    ]);

    TrOpdJenisPendapatan::create([
        'id_opd' => $dishub->id,
        'id_jenis_pendapatan' => $jenisParkir->id,
    ]);

    $rincian1 = TmRincianJenisPendapatan::create([
        'id_jenis_pendapatan' => $jenisKesehatan->id,
        'kd_jenis' => '01',
        'rincian_pendapatan' => 'Puskesmas Kedaung',
        'nmr_rekening' => '4.1.02.01.01.0001',
        'nmr_rekening_denda' => '4.1.04.13.01.0001',
        'no_hp' => '081234567890',
        'password' => 'secret-qris-password',
        'nmid' => 'ID1022194067032',
    ]);

    TmRincianJenisPendapatan::create([
        'id_jenis_pendapatan' => $jenisParkir->id,
        'kd_jenis' => '01',
        'rincian_pendapatan' => 'Parkir Tepi Jalan',
        'nmr_rekening' => '4.1.02.01.02.0001',
        'nmr_rekening_denda' => '4.1.04.13.01.0002',
        'no_hp' => '089876543210',
        'password' => 'other-secret-password',
        'nmid' => 'ID9999999999999',
    ]);

    TmPengguna::create([
        'user_id' => 247,
        'opd_id' => $dinkes->id,
        'full_name' => 'Dinkes API',
        'email' => 'dinkes@example.com',
        'phone' => '08123456789',
        'photo' => '-',
        'api_key' => 'dinkes-key',
    ]);

    $response = $this->withHeader('API-Key', 'dinkes-key')
        ->getJson('/api/rincian-jenis-pendapatan');

    $response->assertSuccessful()
        ->assertJson([
            'status' => true,
            'message' => 'Data rincian jenis pendapatan berhasil diambil.',
            'opd' => [
                'id' => $dinkes->id,
                'n_opd' => 'DINAS KESEHATAN',
                'initial' => 'DINKES',
            ],
            'data' => [
                [
                    'id' => $rincian1->id,
                    'jenis_pendapatan' => 'Retribusi Pelayanan Kesehatan',
                    'rincian_pendapatan' => 'Puskesmas Kedaung',
                    'nmr_rekening' => '4.1.02.01.01.0001',
                    'nmr_rekening_denda' => '4.1.04.13.01.0001',
                ],
            ],
        ])
        ->assertJsonCount(1, 'data')
        ->assertJsonMissingPath('opd.kode')
        ->assertJsonMissingPath('data.0.id_jenis_pendapatan')
        ->assertJsonMissingPath('data.0.kd_jenis')
        ->assertJsonMissingPath('data.0.nmid')
        ->assertJsonMissingPath('data.0.password')
        ->assertJsonMissingPath('data.0.no_hp');
});

it('filters rincian jenis pendapatan by id_jenis_pendapatan without leaking other OPDs', function (): void {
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

    TrOpdJenisPendapatan::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenisKesehatan->id,
    ]);

    TrOpdJenisPendapatan::create([
        'id_opd' => $dishub->id,
        'id_jenis_pendapatan' => $jenisParkir->id,
    ]);

    $rincianDinkes = TmRincianJenisPendapatan::create([
        'id_jenis_pendapatan' => $jenisKesehatan->id,
        'kd_jenis' => '01',
        'rincian_pendapatan' => 'Puskesmas Kedaung',
        'no_hp' => '081234567890',
        'password' => 'secret',
    ]);

    TmRincianJenisPendapatan::create([
        'id_jenis_pendapatan' => $jenisParkir->id,
        'kd_jenis' => '01',
        'rincian_pendapatan' => 'Parkir Tepi Jalan',
        'no_hp' => '089876543210',
        'password' => 'secret',
    ]);

    TmPengguna::create([
        'user_id' => 247,
        'opd_id' => $dinkes->id,
        'full_name' => 'Dinkes API',
        'email' => 'dinkes@example.com',
        'phone' => '08123456789',
        'photo' => '-',
        'api_key' => 'dinkes-key',
    ]);

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson("/api/rincian-jenis-pendapatan?id_jenis_pendapatan={$jenisKesehatan->id}")
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $rincianDinkes->id);

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson("/api/rincian-jenis-pendapatan?id_jenis_pendapatan={$jenisParkir->id}")
        ->assertSuccessful()
        ->assertJsonCount(0, 'data');
});
