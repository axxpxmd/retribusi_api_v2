<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Table('tmtransaksi_opd')]
#[Fillable([
    'id_opd',
    'id_jenis_pendapatan',
    'id_rincian_jenis_pendapatan',
    'rincian_jenis_pendapatan',
    'tgl_ttd',
    'nm_ttd',
    'nip_ttd',
    'nmr_daftar',
    'nm_wajib_pajak',
    'email',
    'no_telp',
    'alamat_wp',
    'lokasi',
    'kecamatan_id',
    'kelurahan_id',
    'uraian_retribusi',
    'no_skrd',
    'no_bayar',
    'jumlah_bayar',
    'status_ttd',
    'denda',
    'status_denda',
    'diskon',
    'status_diskon',
    'total_bayar',
    'nomor_va_bjb',
    'total_bayar_bjb',
    'chanel_bayar',
    'invoice_id',
    'text_qris',
    'status_bayar',
    'tgl_skrd_awal',
    'tgl_skrd_akhir',
    'tgl_strd_akhir',
    'ntb',
    'tgl_bayar',
    'no_bku',
    'tgl_bku',
    'jumlah_cetak',
    'tgl_cetak_trkhr',
    'c_status',
    'user_api',
    'history_ttd',
    'file_pendukung',
    'created_by',
    'updated_by',
])]
class TmTransaksiOpd extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_opd' => 'integer',
            'id_jenis_pendapatan' => 'integer',
            'id_rincian_jenis_pendapatan' => 'integer',
            'kecamatan_id' => 'integer',
            'kelurahan_id' => 'integer',
            'tgl_ttd' => 'date',
            'status_bayar' => 'integer',
            'tgl_skrd_awal' => 'date',
            'tgl_skrd_akhir' => 'date',
            'tgl_strd_akhir' => 'date',
            'tgl_bayar' => 'datetime',
            'tgl_bku' => 'date',
            'jumlah_cetak' => 'integer',
            'tgl_cetak_trkhr' => 'datetime',
            'c_status' => 'integer',
            'user_api' => 'integer',
        ];
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(TmOpd::class, 'id_opd');
    }

    public function jenisPendapatan(): BelongsTo
    {
        return $this->belongsTo(TmJenisPendapatan::class, 'id_jenis_pendapatan');
    }

    public function rincianJenisPendapatan(): BelongsTo
    {
        return $this->belongsTo(TmRincianJenisPendapatan::class, 'id_rincian_jenis_pendapatan');
    }

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class, 'kecamatan_id');
    }

    public function kelurahan(): BelongsTo
    {
        return $this->belongsTo(Kelurahan::class, 'kelurahan_id');
    }

    public function apiUser(): BelongsTo
    {
        return $this->belongsTo(TmUser::class, 'user_api');
    }

    /**
     * Get the masked payment number when the SKRD has not been signed yet.
     */
    protected function maskedNoBayar(): Attribute
    {
        return Attribute::get(function (): ?string {
            $noBayar = trim((string) ($this->no_bayar ?? ''));
            if ($noBayar === '' || $noBayar === '-') {
                return null;
            }

            if ((string) $this->status_ttd === '1') {
                return $noBayar;
            }

            $length = strlen($noBayar);
            if ($length <= 4) {
                return Str::mask($noBayar, '*', 1);
            }

            $visiblePrefix = min(4, max(1, $length - 3));

            return Str::mask($noBayar, '*', $visiblePrefix);
        });
    }

    /**
     * Get the human-readable label for status_ttd.
     */
    protected function statusTtdLabel(): Attribute
    {
        return Attribute::get(fn (): string => match ((string) ($this->status_ttd ?? '0')) {
            '1' => 'Sudah TTD',
            '2' => 'Proses TTD',
            default => 'Belum TTD',
        });
    }
}
