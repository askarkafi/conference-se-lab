<?php

namespace App\Modules\Identity\Infrastructure;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Organization extends Model
{
    protected $fillable = ['name', 'active'];

    public function memberships(): HasMany
    {
        return $this->hasMany(OrganizationMembership::class);
    }
}
