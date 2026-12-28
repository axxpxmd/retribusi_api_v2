<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('tmrincian_jenis_pendapatans')]
#[Fillable([
    'id_jenis_pendapatan',
    'kd_jenis',
    'rincian_pendapatan',
    'nmr_rekening',
    'nmr_rekening_denda',
    'no_hp',
    'password',
    'nmid',
])]
#[Hidden(['password'])]
class TmRincianJenisPendapatan extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_jenis_pendapatan' => 'integer',
        ];
    }

    public function jenisPendapatan(): BelongsTo
    {
        return $this->belongsTo(TmJenisPendapatan::class, 'id_jenis_pendapatan');
    }

    public function transaksiOpds(): HasMany
    {
        return $this->hasMany(TmTransaksiOpd::class, 'id_rincian_jenis_pendapatan');
    }

    public function dataWps(): HasMany
    {
        return $this->hasMany(TmDataWp::class, 'id_rincian_jenis_pendapatan');
    }
}
