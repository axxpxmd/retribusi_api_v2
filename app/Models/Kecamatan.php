<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('kecamatans')]
#[Fillable([
    'kode',
    'n_kecamatan',
    'kabupaten_id',
])]
class Kecamatan extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kabupaten_id' => 'integer',
        ];
    }

    public function kelurahans(): HasMany
    {
        return $this->hasMany(Kelurahan::class, 'kecamatan_id');
    }

    public function transaksiOpds(): HasMany
    {
        return $this->hasMany(TmTransaksiOpd::class, 'kecamatan_id');
    }

    public function dataWps(): HasMany
    {
        return $this->hasMany(TmDataWp::class, 'kecamatan_id');
    }
}
