<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('tmpenggunas')]
#[Fillable([
    'user_id',
    'opd_id',
    'full_name',
    'nip',
    'email',
    'phone',
    'photo',
    'api_key',
    'url_callback',
    'nik',
])]
class TmPengguna extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'opd_id' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(TmUser::class, 'user_id');
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(TmOpd::class, 'opd_id');
    }
}
