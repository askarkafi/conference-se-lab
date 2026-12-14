<?php

namespace App\Modules\Submission\Infrastructure;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class Paper extends Model
{
    protected $fillable = ['conference_id', 'track_id', 'corresponding_id', 'status', 'request_key', 'request_fingerprint'];

    public function versions(): HasMany
    {
        return $this->hasMany(PaperVersion::class);
    }

    public function currentVersion(): HasOne
    {
        return $this->hasOne(PaperVersion::class)->latestOfMany('number');
    }

    public function authorStatus(): string
    {
        return $this->status === 'decision_pending' ? 'under_review' : $this->status;
    }

    public function isInInitialScreening(): bool
    {
        return in_array($this->status, ['submitted', 'screened'], true);
    }
}
