<?php

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\TmJenisPendapatan;
use App\Models\TmOpd;
use App\Models\TmPengguna;
use App\Models\TmRincianJenisPendapatan;
use App\Models\TmTransaksiOpd;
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

    Schema::create('kecamatans', function (Blueprint $table): void {
        $table->id();
        $table->string('kode', 9);
        $table->string('n_kecamatan', 100);
        $table->unsignedInteger('kabupaten_id')->default(40);
        $table->timestamps();
    });

    Schema::create('kelurahans', function (Blueprint $table): void {
        $table->id();
        $table->string('kode', 14);
        $table->string('n_kelurahan', 100);
        $table->unsignedInteger('kecamatan_id');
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

    Schema::create('tmtransaksi_opd', function (Blueprint $table): void {
        $table->id();
        $table->unsignedInteger('id_opd')->nullable();
        $table->unsignedInteger('id_jenis_pendapatan')->nullable();
        $table->unsignedInteger('id_rincian_jenis_pendapatan')->nullable();
        $table->string('rincian_jenis_pendapatan', 150)->nullable();
        $table->date('tgl_ttd')->nullable();
        $table->string('nm_ttd', 100)->nullable();
        $table->string('nip_ttd', 20)->nullable();
        $table->string('nmr_daftar', 30)->nullable();
        $table->string('uraian_retribusi', 300)->nullable();
        $table->string('no_skrd', 20)->nullable();
        $table->string('no_bayar', 15)->nullable();
        $table->string('nm_wajib_pajak', 100)->nullable();
        $table->string('email', 200)->nullable();
        $table->string('no_telp', 20)->nullable();
        $table->text('alamat_wp')->nullable();
        $table->text('lokasi')->nullable();
        $table->unsignedInteger('kecamatan_id')->nullable();
        $table->unsignedInteger('kelurahan_id')->nullable();
        $table->string('jumlah_bayar', 13)->nullable();
        $table->string('denda', 13)->nullable();
        $table->string('diskon', 3)->nullable();
        $table->string('total_bayar', 13)->nullable();
        $table->string('total_bayar_bjb', 13)->nullable();
        $table->string('nomor_va_bjb', 50)->nullable();
        $table->string('chanel_bayar', 50)->nullable();
        $table->string('ntb', 100)->nullable();
        $table->dateTime('tgl_bayar')->nullable();
        $table->string('status_ttd', 1)->nullable()->default('0');
        $table->tinyInteger('status_bayar')->nullable()->default(0);
        $table->date('tgl_skrd_awal')->nullable();
        $table->date('tgl_skrd_akhir')->nullable();
        $table->date('tgl_strd_akhir')->nullable();
        $table->text('text_qris')->nullable();
        $table->string('invoice_id', 100)->nullable();
        $table->string('created_by', 50)->nullable();
        $table->string('updated_by', 50)->nullable();
        $table->timestamps();
    });
});

function createTransaksiOpdWithApiKey(string $kode = '110201', string $nama = 'DINAS KESEHATAN', string $initial = 'DINKES', string $apiKey = 'dinkes-key'): TmOpd
{
    $opd = TmOpd::create([
        'kode' => $kode,
        'n_opd' => $nama,
        'initial' => $initial,
    ]);

    TmPengguna::create([
        'user_id' => 100 + $opd->id,
        'opd_id' => $opd->id,
        'full_name' => $nama.' API',
        'email' => strtolower($initial).'@example.com',
        'phone' => '08123456789',
        'photo' => '-',
        'api_key' => $apiKey,
    ]);

    return $opd;
}

it('rejects transaksi lookup without an API-Key header', function (): void {
    $this->getJson('/api/transaksi/1234567890')
        ->assertUnauthorized()
        ->assertJson([
            'status' => false,
            'message' => 'Header API-Key wajib diisi.',
        ]);
});

it('returns the latest transaksi matching no_bayar scoped to the API-Key OPD', function (): void {
    $dinkes = createTransaksiOpdWithApiKey('110201', 'DINAS KESEHATAN', 'DINKES', 'dinkes-key');
    $dishub = createTransaksiOpdWithApiKey('120901', 'DINAS PERHUBUNGAN', 'DISHUB', 'dishub-key');

    $kecamatan = Kecamatan::create([
        'kode' => '36.74.06',
        'n_kecamatan' => ' Pamulang',
        'kabupaten_id' => 40,
    ]);

    $kelurahan = Kelurahan::create([
        'kode' => '36.74.06.1001',
        'n_kelurahan' => 'Pamulang Barat',
        'kecamatan_id' => $kecamatan->id,
    ]);

    $jenis = TmJenisPendapatan::create([
        'jenis_pendapatan' => 'Retribusi Pelayanan Kesehatan',
    ]);

    $rincian = TmRincianJenisPendapatan::create([
        'id_jenis_pendapatan' => $jenis->id,
        'kd_jenis' => '01',
        'rincian_pendapatan' => 'Puskesmas Kedaung',
        'no_hp' => '081234567890',
        'password' => 'secret',
    ]);

    // Older duplicate no_bayar (should not be returned)
    TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'no_skrd' => 'SKRD-OLD',
        'no_bayar' => '1234567890',
        'status_bayar' => 0,
        'status_ttd' => '1',
    ]);

    // Latest duplicate no_bayar
    $latest = TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenis->id,
        'id_rincian_jenis_pendapatan' => $rincian->id,
        'rincian_jenis_pendapatan' => 'Puskesmas Kedaung',
        'kecamatan_id' => $kecamatan->id,
        'kelurahan_id' => $kelurahan->id,
        'no_skrd' => 'SKRD-NEW',
        'no_bayar' => '1234567890',
        'nm_wajib_pajak' => 'Budi Santoso',
        'jumlah_bayar' => '150000',
        'denda' => '0',
        'diskon' => '0',
        'total_bayar' => '150000',
        'status_bayar' => 1,
        'status_ttd' => '1',
        'ntb' => 'NTB-999',
        'tgl_bayar' => '2026-12-28 12:00:00',
        'created_by' => 'Admin Kesehatan',
        'updated_by' => 'Admin Kesehatan | Perbarui',
        'text_qris' => 'secret-qris',
        'invoice_id' => 'secret-invoice',
    ]);

    // Other OPD row with different no_bayar
    TmTransaksiOpd::create([
        'id_opd' => $dishub->id,
        'no_skrd' => 'SKRD-DISHUB',
        'no_bayar' => '9999888877',
        'status_bayar' => 1,
        'status_ttd' => '1',
    ]);

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson('/api/transaksi/1234567890')
        ->assertSuccessful()
        ->assertJson([
            'status' => true,
            'message' => 'Data transaksi berhasil diambil.',
            'opd' => [
                'id' => $dinkes->id,
                'n_opd' => 'DINAS KESEHATAN',
                'initial' => 'DINKES',
            ],
            'data' => [
                'id' => $latest->id,
                'no_skrd' => 'SKRD-NEW',
                'no_bayar' => '1234567890',
                'wajib_pajak' => [
                    'nm_wajib_pajak' => 'Budi Santoso',
                    'kecamatan' => 'Pamulang',
                    'kelurahan' => 'Pamulang Barat',
                ],
                'jenis_pendapatan' => 'Retribusi Pelayanan Kesehatan',
                'rincian_jenis_pendapatan' => 'Puskesmas Kedaung',
                'ketetapan' => 150000,
                'total_bayar' => 150000,
                'status_bayar' => 1,
                'status_bayar_label' => 'Sudah Bayar',
                'status_ttd' => '1',
                'status_ttd_label' => 'Sudah TTD',
                'ntb' => 'NTB-999',
                'tgl_bayar' => '2026-12-28 12:00:00',
                'created_by' => 'Admin Kesehatan',
                'updated_by' => 'Admin Kesehatan | Perbarui',
            ],
        ])
        ->assertJsonMissingPath('opd.kode')
        ->assertJsonMissingPath('data.text_qris')
        ->assertJsonMissingPath('data.invoice_id');

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson('/api/transaksi/9999888877')
        ->assertNotFound()
        ->assertJson([
            'status' => false,
            'message' => 'Data transaksi tidak ditemukan.',
        ]);
});

it('returns unpaid transaksi with masked no_bayar when status_ttd is not 1', function (): void {
    $dinkes = createTransaksiOpdWithApiKey();

    $unpaid = TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'no_skrd' => 'SKRD-UNPAID',
        'no_bayar' => '5555666677',
        'jumlah_bayar' => '75000',
        'status_bayar' => 0,
        'status_ttd' => '0',
    ]);

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson('/api/transaksi/5555666677')
        ->assertSuccessful()
        ->assertJsonPath('data.id', $unpaid->id)
        ->assertJsonPath('data.no_bayar', '5555******')
        ->assertJsonPath('data.status_bayar', 0)
        ->assertJsonPath('data.status_bayar_label', 'Belum Bayar')
        ->assertJsonPath('data.status_ttd', '0')
        ->assertJsonPath('data.status_ttd_label', 'Belum TTD');
});
