<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('tr_ttd_opds')]
#[Fillable([
    'id_opd',
    'user_id',
])]
class TrTtdOpd extends Model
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
            'user_id' => 'integer',
        ];
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(TmOpd::class, 'id_opd');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(TmUser::class, 'user_id');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(TmPengguna::class, 'user_id', 'user_id');
    }
}
