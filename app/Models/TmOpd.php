<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('tmopds')]
#[Fillable([
    'kode',
    'n_opd',
    'initial',
    'alamat',
    'npwpd',
    'nm_ttd',
    'nip_ttd',
])]
class TmOpd extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nip_ttd' => 'decimal:0',
        ];
    }

    public function transaksiOpds(): HasMany
    {
        return $this->hasMany(TmTransaksiOpd::class, 'id_opd');
    }

    public function dataWps(): HasMany
    {
        return $this->hasMany(TmDataWp::class, 'id_opd');
    }

    public function opdJenisPendapatans(): HasMany
    {
        return $this->hasMany(TrOpdJenisPendapatan::class, 'id_opd');
    }

    public function jenisPendapatans(): BelongsToMany
    {
        return $this->belongsToMany(
            TmJenisPendapatan::class,
            'tr_opd_jenis_pendapatans',
            'id_opd',
            'id_jenis_pendapatan',
        );
    }

    public function ttdOpds(): HasMany
    {
        return $this->hasMany(TrTtdOpd::class, 'id_opd');
    }

    public function ttdUsers(): BelongsToMany
    {
        return $this->belongsToMany(
            TmUser::class,
            'tr_ttd_opds',
            'id_opd',
            'user_id',
        );
    }

    public function penggunas(): HasMany
    {
        return $this->hasMany(TmPengguna::class, 'opd_id');
    }
}
