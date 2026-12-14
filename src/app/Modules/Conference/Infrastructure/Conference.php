<?php

namespace App\Modules\Conference\Infrastructure;

use Illuminate\Database\Eloquent\Model;

final class Conference extends Model
{
    protected $fillable = [
        'organization_id', 'created_by', 'title', 'timezone', 'status', 'creation_key', 'creation_fingerprint',
    ];

    protected $hidden = ['creation_key', 'creation_fingerprint'];
}
