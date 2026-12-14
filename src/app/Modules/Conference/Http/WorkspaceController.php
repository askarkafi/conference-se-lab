<?php

namespace App\Modules\Conference\Http;

use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Contracts\OrganizationAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final readonly class WorkspaceController
{
    public function __construct(private OrganizationAccess $access) {}

    public function index(Request $request): View
    {
        $actorId = (int) $request->user()->getAuthIdentifier();
        $organizations = $this->access->allowedOrganizations($actorId);
        $names = $organizations->pluck('name', 'id');
        $conferences = Conference::query()->where('created_by', $actorId)
            ->whereIn('organization_id', $names->keys())
            ->orderByDesc('id')
            ->simplePaginate(15)
            ->through(function (Conference $conference) use ($names): Conference {
                $conference->organization_name = $names->get($conference->organization_id);

                return $conference;
            });

        return view('workspace.index', compact('organizations', 'conferences'));
    }

    public function show(Request $request, string $locale, int $conference): View
    {
        $actorId = (int) $request->user()->getAuthIdentifier();
        $conference = Conference::query()->where('created_by', $actorId)->findOrFail($conference);
        Gate::authorize('view', $conference);
        $organization = $this->access->allowedOrganizations($actorId)->firstWhere('id', $conference->organization_id);
        abort_if($organization === null, 404);
        $organizationName = $organization['name'];

        return view('conference.show', compact('conference', 'organizationName'));
    }
}
