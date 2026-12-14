<?php

namespace App\Modules\Conference\Infrastructure;

use Illuminate\Database\Eloquent\Model;

final class ConferenceTrack extends Model
{
    protected $fillable = ['title', 'active'];

    protected $casts = ['active' => 'boolean'];
}
