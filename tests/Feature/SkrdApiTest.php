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
        $table->string('nomor_va_bjb', 50)->nullable();
        $table->string('total_bayar_bjb', 13)->nullable();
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

function createOpdWithApiKey(string $kode = '110201', string $nama = 'DINAS KESEHATAN', string $initial = 'DINKES', string $apiKey = 'dinkes-key'): TmOpd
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

it('rejects skrd requests without an API-Key header', function (): void {
    $this->getJson('/api/skrd')
        ->assertUnauthorized()
        ->assertJson([
            'status' => false,
            'message' => 'Header API-Key wajib diisi.',
        ]);
});

it('rejects skrd requests with an invalid API-Key header', function (): void {
    $this->withHeader('API-Key', 'wrong-key')
        ->getJson('/api/skrd')
        ->assertUnauthorized()
        ->assertJson([
            'status' => false,
            'message' => 'API-Key tidak valid.',
        ]);
});

it('validates filter and pagination query parameters', function (): void {
    createOpdWithApiKey();

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson('/api/skrd?tgl_awal=2026-12-20&tgl_akhir=2026-12-10&status_ttd=9&per_page=500&sort_by=invalid&sort_dir=up')
        ->assertUnprocessable()
        ->assertJson([
            'status' => false,
            'message' => 'Data yang dikirim tidak valid.',
        ])
        ->assertJsonStructure([
            'status',
            'message',
            'errors' => ['tgl_akhir', 'status_ttd', 'per_page', 'sort_by', 'sort_dir'],
        ]);
});

it('returns only unpaid skrd within default 30 days scoped to the API-Key OPD and masks unsigned no_bayar', function (): void {
    $this->travelTo('2026-12-28 10:00:00');

    $dinkes = createOpdWithApiKey('110201', 'DINAS KESEHATAN', 'DINKES', 'dinkes-key');
    $dishub = createOpdWithApiKey('120901', 'DINAS PERHUBUNGAN', 'DISHUB', 'dishub-key');

    $jenis = TmJenisPendapatan::create([
        'jenis_pendapatan' => 'Retribusi Pelayanan Kesehatan',
        'target_pendapatan' => 500000000,
    ]);

    $signedSkrd = TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenis->id,
        'rincian_jenis_pendapatan' => 'Puskesmas Kedaung',
        'uraian_retribusi' => 'Pelayanan Laboratorium',
        'no_skrd' => 'SKRD-001',
        'no_bayar' => '1234567890',
        'nm_wajib_pajak' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'no_telp' => '081234567890',
        'jumlah_bayar' => '150000',
        'denda' => '0',
        'total_bayar' => '150000',
        'status_ttd' => '1',
        'status_bayar' => 0,
        'tgl_skrd_awal' => '2026-12-20',
        'tgl_skrd_akhir' => '2027-01-20',
        'text_qris' => 'secret-qris',
        'invoice_id' => 'secret-invoice',
        'created_by' => 'Admin Kesehatan',
        'updated_by' => 'Admin Kesehatan | Perbarui SKRD',
    ]);

    $unsignedSkrd = TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenis->id,
        'rincian_jenis_pendapatan' => 'Puskesmas Pamulang',
        'no_skrd' => 'SKRD-002',
        'no_bayar' => '9876543210',
        'nm_wajib_pajak' => 'Siti Aminah',
        'jumlah_bayar' => '250000',
        'status_ttd' => '0',
        'status_bayar' => 0,
        'tgl_skrd_awal' => '2026-12-28',
    ]);

    // Already paid (must be excluded)
    TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenis->id,
        'no_skrd' => 'SKRD-PAID',
        'no_bayar' => '1111111111',
        'nm_wajib_pajak' => 'Sudah Bayar',
        'jumlah_bayar' => '100000',
        'status_ttd' => '1',
        'status_bayar' => 1,
        'tgl_skrd_awal' => '2026-12-25',
    ]);

    // Older than 30 days (must be excluded by default)
    TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenis->id,
        'no_skrd' => 'SKRD-OLD',
        'no_bayar' => '2222222222',
        'nm_wajib_pajak' => 'Transaksi Lama',
        'jumlah_bayar' => '100000',
        'status_ttd' => '1',
        'status_bayar' => 0,
        'tgl_skrd_awal' => '2026-10-01',
    ]);

    // Another OPD (must not leak)
    TmTransaksiOpd::create([
        'id_opd' => $dishub->id,
        'id_jenis_pendapatan' => $jenis->id,
        'no_skrd' => 'SKRD-OTHER',
        'no_bayar' => '3333333333',
        'nm_wajib_pajak' => 'Dishub WP',
        'jumlah_bayar' => '100000',
        'status_ttd' => '1',
        'status_bayar' => 0,
        'tgl_skrd_awal' => '2026-12-25',
    ]);

    $response = $this->withHeader('API-Key', 'dinkes-key')
        ->getJson('/api/skrd');

    $response->assertSuccessful()
        ->assertJson([
            'status' => true,
            'message' => 'Data SKRD berhasil diambil.',
            'opd' => [
                'id' => $dinkes->id,
                'n_opd' => 'DINAS KESEHATAN',
                'initial' => 'DINKES',
            ],
            'filters' => [
                'tgl_awal' => '2026-11-28',
                'tgl_akhir' => '2026-12-28',
                'no_skrd' => null,
                'status_ttd' => 'all',
                'search' => null,
            ],
            'meta' => [
                'current_page' => 1,
                'per_page' => 25,
                'total' => 2,
                'last_page' => 1,
            ],
        ])
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $unsignedSkrd->id)
        ->assertJsonPath('data.0.no_bayar', '9876******')
        ->assertJsonPath('data.0.status_ttd', '0')
        ->assertJsonPath('data.0.ketetapan', 250000)
        ->assertJsonPath('data.1.id', $signedSkrd->id)
        ->assertJsonPath('data.1.no_bayar', '1234567890')
        ->assertJsonPath('data.1.jenis_retribusi', 'Retribusi Pelayanan Kesehatan')
        ->assertJsonPath('data.1.status_ttd', '1')
        ->assertJsonMissingPath('opd.kode')
        ->assertJsonMissingPath('data.1.uraian_retribusi')
        ->assertJsonMissingPath('data.1.opd_initial')
        ->assertJsonMissingPath('data.1.jumlah_bayar')
        ->assertJsonMissingPath('data.1.total_bayar')
        ->assertJsonMissingPath('data.1.status_ttd_label')
        ->assertJsonMissingPath('data.1.text_qris')
        ->assertJsonMissingPath('data.1.invoice_id')
        ->assertJsonMissingPath('data.1.email')
        ->assertJsonMissingPath('data.1.no_telp');
});

it('filters skrd by date range, no_skrd, status_ttd, and search keyword', function (): void {
    $dinkes = createOpdWithApiKey();

    $jenisLab = TmJenisPendapatan::create([
        'jenis_pendapatan' => 'Retribusi Laboratorium',
    ]);

    $jenisParkir = TmJenisPendapatan::create([
        'jenis_pendapatan' => 'Retribusi Parkir Kesehatan',
    ]);

    $match = TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenisLab->id,
        'rincian_jenis_pendapatan' => 'Lab Daerah',
        'uraian_retribusi' => 'Cek Darah Lengkap',
        'no_skrd' => 'SKRD-LAB-2026-01',
        'no_bayar' => '7777888899',
        'nm_wajib_pajak' => 'Andi Wijaya',
        'jumlah_bayar' => '75000',
        'status_ttd' => '2',
        'status_bayar' => 0,
        'tgl_skrd_awal' => '2026-09-15',
    ]);

    TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenisParkir->id,
        'no_skrd' => 'SKRD-PRK-2026-02',
        'no_bayar' => '5555666677',
        'nm_wajib_pajak' => 'Rina Putri',
        'jumlah_bayar' => '50000',
        'status_ttd' => '1',
        'status_bayar' => 0,
        'tgl_skrd_awal' => '2026-09-15',
    ]);

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson('/api/skrd?tgl_awal=2026-09-01&tgl_akhir=2026-09-30&no_skrd=LAB&status_ttd=2&search=Darah')
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $match->id)
        ->assertJsonPath('data.0.status_ttd', '2');

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson('/api/skrd?tgl_awal=2026-09-01&tgl_akhir=2026-09-30&search=Parkir Kesehatan')
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.no_skrd', 'SKRD-PRK-2026-02');
});

it('supports sorting and pagination matching the SKRD table', function (): void {
    $this->travelTo('2026-12-28 10:00:00');
    $dinkes = createOpdWithApiKey();

    $jenis = TmJenisPendapatan::create([
        'jenis_pendapatan' => 'Retribusi Kesehatan',
    ]);

    TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenis->id,
        'no_skrd' => 'SKRD-A',
        'jumlah_bayar' => '20000',
        'status_ttd' => '1',
        'status_bayar' => 0,
        'tgl_skrd_awal' => '2026-12-20',
    ]);

    TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenis->id,
        'no_skrd' => 'SKRD-B',
        'jumlah_bayar' => '100000',
        'status_ttd' => '1',
        'status_bayar' => 0,
        'tgl_skrd_awal' => '2026-12-21',
    ]);

    TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'id_jenis_pendapatan' => $jenis->id,
        'no_skrd' => 'SKRD-C',
        'jumlah_bayar' => '5000',
        'status_ttd' => '1',
        'status_bayar' => 0,
        'tgl_skrd_awal' => '2026-12-22',
    ]);

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson('/api/skrd?sort_by=jumlah_bayar&sort_dir=asc&per_page=2&page=1')
        ->assertSuccessful()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.no_skrd', 'SKRD-C')
        ->assertJsonPath('data.1.no_skrd', 'SKRD-A')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonPath('meta.last_page', 2);
});

it('returns skrd detail scoped to the API-Key OPD', function (): void {
    $dinkes = createOpdWithApiKey('110201', 'DINAS KESEHATAN', 'DINKES', 'dinkes-key');
    $dishub = createOpdWithApiKey('120901', 'DINAS PERHUBUNGAN', 'DISHUB', 'dishub-key');

    $kecamatan = Kecamatan::create([
        'kode' => '36.74.06',
        'n_kecamatan' => ' Pamulang',
        'kabupaten_id' => 40,
    ]);

    $kelurahan = Kelurahan::create([
        'kode' => '36.74.06.1001',
        'n_kelurahan' => 'Kedaung',
        'kecamatan_id' => $kecamatan->id,
    ]);

    $jenis = TmJenisPendapatan::create([
        'jenis_pendapatan' => 'Retribusi Pelayanan Kesehatan',
    ]);

    $rincian = TmRincianJenisPendapatan::create([
        'id_jenis_pendapatan' => $jenis->id,
        'kd_jenis' => '01',
        'rincian_pendapatan' => 'Puskesmas Kedaung',
        'nmr_rekening' => '4.1.02.01.01.0001',
        'no_hp' => '081234567890',
        'password' => 'secret',
    ]);

    $skrd = TmTransaksiOpd::create([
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
        'alamat_wp' => 'Jl. Raya Kedaung No. 1',
        'lokasi' => 'Pamulang',
        'kecamatan_id' => $kecamatan->id,
        'kelurahan_id' => $kelurahan->id,
        'uraian_retribusi' => 'Pelayanan Laboratorium',
        'no_skrd' => 'SKRD-DETAIL-01',
        'no_bayar' => '1234567890',
        'jumlah_bayar' => '150000',
        'denda' => '5000',
        'diskon' => '0',
        'total_bayar' => '155000',
        'nomor_va_bjb' => '1234567890123456',
        'total_bayar_bjb' => '155000',
        'status_ttd' => '1',
        'status_bayar' => 0,
        'tgl_skrd_awal' => '2026-12-20',
        'tgl_skrd_akhir' => '2027-01-20',
        'tgl_strd_akhir' => '2027-02-20',
        'text_qris' => 'secret-qris',
        'invoice_id' => 'secret-invoice',
        'created_by' => 'Admin Kesehatan',
        'updated_by' => 'Admin Kesehatan | Perbarui SKRD',
    ]);

    $otherOpdSkrd = TmTransaksiOpd::create([
        'id_opd' => $dishub->id,
        'no_skrd' => 'SKRD-OTHER',
        'status_bayar' => 0,
    ]);

    $paidSkrd = TmTransaksiOpd::create([
        'id_opd' => $dinkes->id,
        'no_skrd' => 'SKRD-PAID',
        'status_bayar' => 1,
    ]);

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson("/api/skrd/{$skrd->id}")
        ->assertSuccessful()
        ->assertJson([
            'status' => true,
            'message' => 'Detail SKRD berhasil diambil.',
            'opd' => [
                'id' => $dinkes->id,
                'n_opd' => 'DINAS KESEHATAN',
                'initial' => 'DINKES',
            ],
            'data' => [
                'id' => $skrd->id,
                'no_skrd' => 'SKRD-DETAIL-01',
                'no_bayar' => '1234567890',
                'nmr_daftar' => 'REG-001',
                'wajib_pajak' => [
                    'nm_wajib_pajak' => 'Budi Santoso',
                    'no_telp' => '081234567890',
                    'email' => 'budi@example.com',
                    'alamat_wp' => 'Jl. Raya Kedaung No. 1',
                    'lokasi' => 'Pamulang',
                    'kecamatan' => 'Pamulang',
                    'kelurahan' => 'Kedaung',
                ],
                'jenis_pendapatan' => 'Retribusi Pelayanan Kesehatan',
                'rincian_jenis_pendapatan' => 'Puskesmas Kedaung',
                'ketetapan' => 150000,
                'denda' => 5000,
                'diskon' => 0,
                'nomor_va_bjb' => '1234567890123456',
                'status_bayar' => 0,
                'status_bayar_label' => 'Belum Bayar',
                'status_ttd' => '1',
                'status_ttd_label' => 'Sudah TTD',
                'nm_ttd' => 'dr. Kepala Dinas',
                'nip_ttd' => '197610152007012007',
                'tgl_ttd' => '2026-12-20',
                'tgl_skrd_awal' => '2026-12-20',
                'tgl_skrd_akhir' => '2027-01-20',
                'tgl_strd_akhir' => '2027-02-20',
                'created_by' => 'Admin Kesehatan',
                'updated_by' => 'Admin Kesehatan | Perbarui SKRD',
            ],
        ])
        ->assertJsonMissingPath('opd.kode')
        ->assertJsonMissingPath('data.rincian_jenis_pendapatan_detail')
        ->assertJsonMissingPath('data.jumlah_bayar')
        ->assertJsonMissingPath('data.total_bayar')
        ->assertJsonMissingPath('data.total_bayar_bjb')
        ->assertJsonMissingPath('data.text_qris')
        ->assertJsonMissingPath('data.invoice_id');

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson("/api/skrd/{$otherOpdSkrd->id}")
        ->assertNotFound()
        ->assertJson([
            'status' => false,
            'message' => 'Data SKRD tidak ditemukan.',
        ]);

    $this->withHeader('API-Key', 'dinkes-key')
        ->getJson("/api/skrd/{$paidSkrd->id}")
        ->assertNotFound()
        ->assertJson([
            'status' => false,
            'message' => 'Data SKRD tidak ditemukan.',
        ]);
});
