<?php

namespace App\Modules\Identity\Infrastructure;

use Illuminate\Foundation\Auth\User as Authenticatable;

final class User extends Authenticatable
{
    protected $fillable = ['name', 'email', 'password', 'active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'password' => 'hashed', 'session_version' => 'integer'];
    }
}
