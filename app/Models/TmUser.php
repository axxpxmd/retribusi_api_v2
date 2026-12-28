<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Table('tmusers')]
#[Fillable([
    'username',
    'password',
    'session_id',
    'password_status',
    'last_password_change',
])]
#[Hidden([
    'password',
    'remember_token',
    'session_id',
])]
class TmUser extends Authenticatable
{
    use Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'password_status' => 'integer',
            'last_password_change' => 'datetime',
        ];
    }

    public function pengguna(): HasOne
    {
        return $this->hasOne(TmPengguna::class, 'user_id');
    }

    public function ttdOpds(): HasMany
    {
        return $this->hasMany(TrTtdOpd::class, 'user_id');
    }

    public function opdsTtd(): BelongsToMany
    {
        return $this->belongsToMany(
            TmOpd::class,
            'tr_ttd_opds',
            'user_id',
            'id_opd',
        );
    }

    public function transaksiOpdsApi(): HasMany
    {
        return $this->hasMany(TmTransaksiOpd::class, 'user_api');
    }
}
