<?php

namespace App\Modules\Conference\Infrastructure;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ConferencePublication extends Model
{
    protected $primaryKey = 'conference_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['policy_version_id', 'snapshot', 'published_at'];

    protected $casts = ['snapshot' => 'array', 'published_at' => 'immutable_datetime'];

    public function policy(): BelongsTo
    {
        return $this->belongsTo(ConferencePolicyVersion::class, 'policy_version_id');
    }
}
