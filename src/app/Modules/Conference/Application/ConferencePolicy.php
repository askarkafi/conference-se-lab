<?php

namespace App\Modules\Conference\Application;

use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Contracts\OrganizationAccess;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Authenticatable;

final readonly class ConferencePolicy
{
    public function __construct(private OrganizationAccess $access) {}

    public function view(Authenticatable $actor, Conference $conference): Response
    {
        $actorId = (int) $actor->getAuthIdentifier();
        if ($conference->created_by === $actorId && $this->access->canOrganize($actorId, $conference->organization_id)) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }
}
