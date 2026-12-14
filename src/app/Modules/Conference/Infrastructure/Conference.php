<?php

namespace App\Modules\Conference\Infrastructure;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class Conference extends Model
{
    protected $fillable = [
        'organization_id', 'created_by', 'title', 'timezone', 'status', 'creation_key', 'creation_fingerprint',
    ];

    protected $hidden = ['creation_key', 'creation_fingerprint'];

    protected $casts = ['event_starts_at' => 'immutable_datetime', 'event_ends_at' => 'immutable_datetime'];

    public function tracks(): HasMany
    {
        return $this->hasMany(ConferenceTrack::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ConferencePolicyVersion::class);
    }

    public function publication(): HasOne
    {
        return $this->hasOne(ConferencePublication::class);
    }
}
