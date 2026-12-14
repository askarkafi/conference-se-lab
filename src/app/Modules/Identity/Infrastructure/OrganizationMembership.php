<?php

namespace App\Modules\Identity\Infrastructure;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class OrganizationMembership extends Model
{
    protected $fillable = ['user_id', 'organization_id', 'role', 'revoked_at'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
