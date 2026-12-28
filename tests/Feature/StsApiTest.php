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

function createStsOpdWithApiKey(string $kode = '110201', string $nama = 'DINAS KESEHATAN', string $initial = 'DINKES', string $apiKey = 'dinkes-key'): TmOpd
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

it('rejects sts requests without an API-Key header', function (): void {
    $this->getJson('/api/sts')
        ->assertUnauthorized()
        ->assertJson([
            'status' => false,
            'message' => 'Header API-Key wajib diisi.',
        ]);
});

it('validates sts filter and pagination query parameters', function (): void {
    createStsOpdWithApiKey();

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson('/api/sts?tgl_bayar_awal=2026-12-28&tgl_bayar_akhir=2026-12-20&per_page=200&sort_by=invalid&sort_dir=up')
        ->assertUnprocessable()
        ->assertJson([
            'status' => false,
            'message' => 'Data yang dikirim tidak valid.',
        ])
        ->assertJsonStructure([
            'status',
            'message',
            'errors' => ['tgl_bayar_akhir', 'per_page', 'sort_by', 'sort_dir'],
        ]);
});

it('returns only paid sts for today by tgl_bayar scoped to the API-Key OPD by default', function (): void {
    $this->travelTo('2026-12-28 15:00:00');

    $dinkes = createStsOpdWithApiKey('110201', 'DINAS KESEHATAN', 'DINKES', 'dinkes-key');
    $dishub = createStsOpdWithApiKey('120901', 'DINAS PERHUBUNGAN', 'DISHUB', 'dishub-key');

    $jenis = TmJenisPendapatan::create([
        'jenis_pendapatan' => 'Retribusi Pelayanan Kesehatan',
    ]);

    $paidToday = TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenis->id,
        'no_skrd' => 'SKRD-STS-01',
        'no_bayar' => '1234567890',
        'nm_wajib_pajak' => 'Budi Santoso',
        'ntb' => 'NTB-001',
        'tgl_bayar' => '2026-12-28 11:30:00',
        'tgl_skrd_awal' => '2026-12-20',
        'total_bayar' => '150000',
        'total_bayar_bjb' => '155000',
        'status_bayar' => 1,
        'status_ttd' => '1',
        'text_qris' => 'secret-qris',
    ]);

    // Paid yesterday (excluded by default today)
    TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenis->id,
        'no_skrd' => 'SKRD-YESTERDAY',
        'tgl_bayar' => '2026-12-27 11:30:00',
        'tgl_skrd_awal' => '2026-12-27',
        'total_bayar' => '100000',
        'status_bayar' => 1,
        'status_ttd' => '1',
    ]);

    // Unpaid today (excluded by default status_bayar = 1)
    TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenis->id,
        'no_skrd' => 'SKRD-UNPAID',
        'tgl_skrd_awal' => '2026-12-28',
        'total_bayar' => '100000',
        'status_bayar' => 0,
        'status_ttd' => '1',
    ]);

    // Another OPD (must not leak)
    TmTransaksiOpd::create([
        'id_opd' => $dishub->id,
        'id_jenis_pendapatan' => $jenis->id,
        'no_skrd' => 'SKRD-OTHER',
        'tgl_bayar' => '2026-12-28 11:30:00',
        'tgl_skrd_awal' => '2026-12-28',
        'total_bayar' => '100000',
        'status_bayar' => 1,
        'status_ttd' => '1',
    ]);

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson('/api/sts')
        ->assertSuccessful()
        ->assertJson([
            'status' => true,
            'message' => 'Data STS berhasil diambil.',
            'opd' => [
                'id' => $dinkes->id,
                'n_opd' => 'DINAS KESEHATAN',
                'initial' => 'DINKES',
            ],
            'filters' => [
                'tgl_bayar_awal' => '2026-12-28',
                'tgl_bayar_akhir' => '2026-12-28',
                'no_skrd' => null,
                'no_bayar' => null,
                'search' => null,
            ],
            'data' => [
                [
                    'id' => $paidToday->id,
                    'no_skrd' => 'SKRD-STS-01',
                    'no_bayar' => '1234567890',
                    'nm_wajib_pajak' => 'Budi Santoso',
                    'jenis_retribusi' => 'Retribusi Pelayanan Kesehatan',
                    'ntb' => 'NTB-001',
                    'tgl_bayar' => '2026-12-28 11:30:00',
                    'tgl_skrd_awal' => '2026-12-20',
                    'total_bayar' => 155000,
                    'status_bayar' => 1,
                    'status_ttd' => '1',
                ],
            ],
            'meta' => [
                'current_page' => 1,
                'per_page' => 25,
                'total' => 1,
                'last_page' => 1,
            ],
        ])
        ->assertJsonCount(1, 'data')
        ->assertJsonMissingPath('opd.kode')
        ->assertJsonMissingPath('filters.jenis_tanggal')
        ->assertJsonMissingPath('filters.status_bayar')
        ->assertJsonMissingPath('filters.status_ttd')
        ->assertJsonMissingPath('data.0.text_qris');
});

it('always returns paid sts even if status_bayar query param is sent and supports filters and total_bayar sorting', function (): void {
    $dinkes = createStsOpdWithApiKey();

    $jenis = TmJenisPendapatan::create([
        'jenis_pendapatan' => 'Retribusi Laboratorium',
    ]);

    $paid = TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenis->id,
        'no_skrd' => 'SKRD-LAB-01',
        'no_bayar' => '8888111122',
        'nm_wajib_pajak' => 'Andi Wijaya',
        'ntb' => 'NTB-LAB-01',
        'tgl_bayar' => '2026-11-10 09:00:00',
        'tgl_skrd_awal' => '2026-11-05',
        'total_bayar' => '50000',
        'total_bayar_bjb' => '120000',
        'status_bayar' => 1,
        'status_ttd' => '1',
    ]);

    $unpaid = TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenis->id,
        'no_skrd' => 'SKRD-LAB-02',
        'no_bayar' => '8888999900',
        'nm_wajib_pajak' => 'Siti Aminah',
        'tgl_bayar' => null,
        'tgl_skrd_awal' => '2026-11-10',
        'total_bayar' => '30000',
        'status_bayar' => 0,
        'status_ttd' => '0',
    ]);

    // Unpaid record is never returned even if caller passes status_bayar=0 or all
    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson('/api/sts?status_bayar=all&tgl_bayar_awal=2026-11-10&tgl_bayar_akhir=2026-11-10&sort_by=total_bayar&sort_dir=asc')
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $paid->id)
        ->assertJsonPath('data.0.total_bayar', 120000);

    // Filter by tgl_bayar range, no_skrd, no_bayar, and search NTB
    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson('/api/sts?tgl_bayar_awal=2026-11-10&tgl_bayar_akhir=2026-11-10&no_skrd=LAB-01&no_bayar=88881111&search=NTB-LAB')
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $paid->id);

    // Even unpaid rows that happen to have tgl_bayar are excluded
    TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenis->id,
        'no_skrd' => 'SKRD-UNPAID-DATE',
        'tgl_bayar' => '2026-11-10 09:30:00',
        'status_bayar' => 0,
        'status_ttd' => '1',
    ]);

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson('/api/sts?status_bayar=0&tgl_bayar_awal=2026-11-10&tgl_bayar_akhir=2026-11-10')
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $paid->id);

    // Unsigned paid row is excluded because STS requires status_ttd = 1
    TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenis->id,
        'no_skrd' => 'SKRD-UNSIGNED-PAID',
        'tgl_bayar' => '2026-11-10 09:45:00',
        'total_bayar' => '15000',
        'status_bayar' => 1,
        'status_ttd' => '0',
    ]);

    // Multiple signed paid rows sort numerically by total_bayar
    $smallerPaid = TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenis->id,
        'no_skrd' => 'SKRD-LAB-03',
        'tgl_bayar' => '2026-11-10 10:00:00',
        'total_bayar' => '30000',
        'status_bayar' => 1,
        'status_ttd' => '1',
        'no_bayar' => '8888999900',
    ]);

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson('/api/sts?status_ttd=0&tgl_bayar_awal=2026-11-10&tgl_bayar_akhir=2026-11-10&sort_by=total_bayar&sort_dir=asc')
        ->assertSuccessful()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $smallerPaid->id)
        ->assertJsonPath('data.0.no_bayar', '8888999900')
        ->assertJsonPath('data.1.id', $paid->id);
});

it('returns sts detail scoped to the API-Key OPD and paid status', function (): void {
    $dinkes = createStsOpdWithApiKey('110201', 'DINAS KESEHATAN', 'DINKES', 'dinkes-key');
    $dishub = createStsOpdWithApiKey('120901', 'DINAS PERHUBUNGAN', 'DISHUB', 'dishub-key');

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

    $sts = TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenis->id,
        'id_rincian_jenis_pendapatan' => $rincian->id,
        'rincian_jenis_pendapatan' => 'Puskesmas Kedaung',
        'tgl_ttd' => '2026-12-20',
        'nm_ttd' => 'dr. Kepala Dinas',
        'nip_ttd' => '197610152007012007',
        'nmr_daftar' => 'REG-001',
        'nm_wajib_pajak' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'no_telp' => '081234567890',
        'alamat_wp' => 'Jl. Raya Pamulang No. 1',
        'lokasi' => 'Pamulang',
        'kecamatan_id' => $kecamatan->id,
        'kelurahan_id' => $kelurahan->id,
        'uraian_retribusi' => 'Pelayanan Laboratorium',
        'no_skrd' => 'SKRD-STS-DETAIL',
        'no_bayar' => '1234567890',
        'jumlah_bayar' => '150000',
        'denda' => '5000',
        'diskon' => '0',
        'total_bayar' => '155000',
        'total_bayar_bjb' => '155000',
        'nomor_va_bjb' => '1234567890123456',
        'chanel_bayar' => 'VA BJB',
        'ntb' => 'NTB-DETAIL-01',
        'tgl_bayar' => '2026-12-28 11:30:00',
        'status_ttd' => '1',
        'status_bayar' => 1,
        'tgl_skrd_awal' => '2026-12-20',
        'tgl_skrd_akhir' => '2027-01-20',
        'tgl_strd_akhir' => '2027-02-20',
        'created_by' => 'Admin Kesehatan',
        'updated_by' => 'Admin Kesehatan | Perbarui SKRD',
        'text_qris' => 'secret-qris',
        'invoice_id' => 'secret-invoice',
    ]);

    $unpaid = TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'no_skrd' => 'SKRD-UNPAID',
        'status_bayar' => 0,
    ]);

    $otherOpd = TmTransaksiOpd::create([
        'id_opd' => $dishub->id,
        'no_skrd' => 'SKRD-OTHER',
        'status_bayar' => 1,
    ]);

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson("/api/sts/{$sts->id}")
        ->assertSuccessful()
        ->assertJson([
            'status' => true,
            'message' => 'Detail STS berhasil diambil.',
            'opd' => [
                'id' => $dinkes->id,
                'n_opd' => 'DINAS KESEHATAN',
                'initial' => 'DINKES',
            ],
            'data' => [
                'id' => $sts->id,
                'no_skrd' => 'SKRD-STS-DETAIL',
                'no_bayar' => '1234567890',
                'nmr_daftar' => 'REG-001',
                'wajib_pajak' => [
                    'nm_wajib_pajak' => 'Budi Santoso',
                    'kecamatan' => 'Pamulang',
                    'kelurahan' => 'Pamulang Barat',
                ],
                'jenis_pendapatan' => 'Retribusi Pelayanan Kesehatan',
                'rincian_jenis_pendapatan' => 'Puskesmas Kedaung',
                'ketetapan' => 150000,
                'denda' => 5000,
                'diskon' => 0,
                'total_bayar' => 155000,
                'status_bayar' => 1,
                'nomor_va_bjb' => '1234567890123456',
                'chanel_bayar' => 'VA BJB',
                'tgl_bayar' => '2026-12-28 11:30:00',
                'ntb' => 'NTB-DETAIL-01',
                'status_ttd' => '1',
                'status_ttd_label' => 'Sudah TTD',
                'created_by' => 'Admin Kesehatan',
                'updated_by' => 'Admin Kesehatan | Perbarui SKRD',
            ],
        ])
        ->assertJsonMissingPath('opd.kode')
        ->assertJsonMissingPath('data.text_qris')
        ->assertJsonMissingPath('data.invoice_id');

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson("/api/sts/{$unpaid->id}")
        ->assertNotFound()
        ->assertJson([
            'status' => false,
            'message' => 'Data STS tidak ditemukan.',
        ]);

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson("/api/sts/{$otherOpd->id}")
        ->assertNotFound()
        ->assertJson([
            'status' => false,
            'message' => 'Data STS tidak ditemukan.',
        ]);
});
