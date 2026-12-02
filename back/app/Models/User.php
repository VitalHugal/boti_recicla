<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Personal data (name, e-mail, CPF, notify) lives encrypted in `info_user`;
 * `cpf_hash` is a keyed HMAC used for uniqueness lookups.
 *
 * @property array{name: string, email: string, cpf: string, notify: bool|null} $info_user
 * @property-read string|null $name
 * @property-read string|null $email
 * @property-read string|null $cpf
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, SoftDeletes;

    protected $fillable = [
        'info_user',
        'cpf_hash',
    ];

    protected $hidden = [
        'info_user',
        'cpf_hash',
    ];

    protected function casts(): array
    {
        return [
            'info_user' => 'encrypted:array',
        ];
    }

    public function participation(): HasOne
    {
        return $this->hasOne(Participation::class, 'fk_user_id');
    }

    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->info_user['name'] ?? null);
    }

    protected function email(): Attribute
    {
        return Attribute::get(fn () => $this->info_user['email'] ?? null);
    }

    protected function cpf(): Attribute
    {
        return Attribute::get(fn () => $this->info_user['cpf'] ?? null);
    }
}
