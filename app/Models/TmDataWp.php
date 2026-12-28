<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('tmdata_wp')]
#[Fillable([
    'id_opd',
    'id_jenis_pendapatan',
    'id_rincian_jenis_pendapatan',
    'kecamatan_id',
    'kelurahan_id',
    'nm_wajib_pajak',
    'alamat_wp',
    'lokasi',
    'email',
    'no_telp',
])]
class TmDataWp extends Model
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
}
