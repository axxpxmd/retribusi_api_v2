<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('tmjenis_pendapatan')]
#[WithoutTimestamps]
#[Fillable([
    'jenis_pendapatan',
    'target_pendapatan',
])]
class TmJenisPendapatan extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_pendapatan' => 'decimal:0',
        ];
    }

    public function rincianJenisPendapatans(): HasMany
    {
        return $this->hasMany(TmRincianJenisPendapatan::class, 'id_jenis_pendapatan');
    }

    public function opdJenisPendapatans(): HasMany
    {
        return $this->hasMany(TrOpdJenisPendapatan::class, 'id_jenis_pendapatan');
    }

    public function opds(): BelongsToMany
    {
        return $this->belongsToMany(
            TmOpd::class,
            'tr_opd_jenis_pendapatans',
            'id_jenis_pendapatan',
            'id_opd',
        );
    }

    public function transaksiOpds(): HasMany
    {
        return $this->hasMany(TmTransaksiOpd::class, 'id_jenis_pendapatan');
    }

    public function dataWps(): HasMany
    {
        return $this->hasMany(TmDataWp::class, 'id_jenis_pendapatan');
    }
}
