<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('kelurahans')]
#[Fillable([
    'kode',
    'n_kelurahan',
    'kecamatan_id',
])]
class Kelurahan extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kecamatan_id' => 'integer',
        ];
    }

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class, 'kecamatan_id');
    }

    public function transaksiOpds(): HasMany
    {
        return $this->hasMany(TmTransaksiOpd::class, 'kelurahan_id');
    }

    public function dataWps(): HasMany
    {
        return $this->hasMany(TmDataWp::class, 'kelurahan_id');
    }
}
