<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('tr_opd_jenis_pendapatans')]
#[WithoutTimestamps]
#[Fillable([
    'id_opd',
    'id_jenis_pendapatan',
])]
class TrOpdJenisPendapatan extends Model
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
}
