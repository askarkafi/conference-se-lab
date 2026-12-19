<?php

namespace App\Modules\Conference\Http;

use App\Modules\Conference\Application\ConferenceManagement;
use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Conference\Infrastructure\ConferencePolicyVersion;
use App\Modules\Conference\Infrastructure\ConferencePublication;
use App\Modules\Identity\Contracts\OrganizationAccess;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final readonly class ConferenceController
{
    public function __construct(private ConferenceManagement $management, private OrganizationAccess $access) {}

    public function create(Request $request): View
    {
        $organizations = $this->access->allowedOrganizations($this->actor($request));
        abort_if($organizations->isEmpty(), 403);

        return view('conference.create', ['organizations' => $organizations, 'zones' => DateTimeZone::listIdentifiers()]);
    }

    public function store(Request $request, string $locale): RedirectResponse
    {
        $data = $request->validate([
            'organization_id' => ['required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'max:255'],
            'timezone' => ['required', 'timezone', 'max:64'],
            'creation_key' => ['required', 'uuid'],
            'status' => ['missing'],
            'created_by' => ['missing'],
            'role' => ['missing'],
            'user_id' => ['missing'],
        ]);

        $conference = $this->management->create($this->actor($request), (int) $data['organization_id'],
            $data['title'], $data['timezone'], $data['creation_key']);

        return redirect()->route('conferences.show', ['locale' => $locale, 'conference' => $conference->id], 303);
    }

    public function edit(Request $request, string $locale, int $conference): View
    {
        $conference = Conference::where('created_by', $this->actor($request))->findOrFail($conference);
        Gate::authorize('view', $conference);

        return view('conference.edit', [
            'conference' => $conference,
            'tracks' => $conference->tracks()->orderBy('id')->get(),
            'policy' => $conference->versions()->orderByDesc('version')->first(),
            'publication' => $conference->publication()->first(),
            'zones' => DateTimeZone::listIdentifiers(),
            'stages' => ConferencePolicyVersion::STAGES,
        ]);
    }

    public function settings(Request $request, string $locale, int $conference): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'timezone' => ['required', 'timezone', 'max:64'],
            'call_text' => ['nullable', 'string', 'max:12000'],
            'contact_email' => ['nullable', 'email', 'max:254'],
            'event_start' => ['nullable', 'string', 'size:16'],
            'event_end' => ['nullable', 'string', 'size:16'],
        ]);
        $this->management->settings($this->actor($request), $conference, $data);

        return $this->saved($locale, $conference);
    }

    public function schedule(Request $request, string $locale, int $conference): RedirectResponse
    {
        $rules = ['reason' => ['nullable', 'string', 'max:500'], 'conflict_months' => ['sometimes', 'integer', 'between:1,65535'], 'minimum_reviews' => ['sometimes', 'integer', 'between:1,65535']];
        foreach (ConferencePolicyVersion::STAGES as $stage) {
            $rules[$stage.'_start'] = ['nullable', 'string', 'size:16'];
            $rules[$stage.'_end'] = ['nullable', 'string', 'size:16'];
        }
        $this->management->schedule($this->actor($request), $conference, $request->validate($rules));

        return $this->saved($locale, $conference);
    }

    public function addTrack(Request $request, string $locale, int $conference): RedirectResponse
    {
        $data = $request->validateWithBag('newTrack', ['track_title' => ['required', 'string', 'max:120']]);
        $this->management->track($this->actor($request), $conference, null, ['title' => $data['track_title']]);

        return $this->saved($locale, $conference);
    }

    public function editTrack(Request $request, string $locale, int $conference, int $track): RedirectResponse
    {
        $data = $request->validateWithBag('track'.$track, [
            'track_title' => ['required', 'string', 'max:120'],
            'active' => ['required', 'boolean'],
        ]);
        $this->management->track($this->actor($request), $conference, $track, [
            'title' => $data['track_title'], 'active' => $data['active'],
        ]);

        return $this->saved($locale, $conference);
    }

    public function publish(Request $request, string $locale, int $conference): RedirectResponse
    {
        $this->management->publish($this->actor($request), $conference);

        return $this->saved($locale, $conference, 'published');
    }

    public function showPublic(string $locale, int $conference): View
    {
        $publication = ConferencePublication::with('policy')->findOrFail($conference);
        $snapshot = $publication->snapshot;
        $open = $publication->policy->windowDecision('submission', now())['allowed'];

        return view('conference.public', compact('snapshot', 'open'));
    }

    private function saved(string $locale, int $conference, string $message = 'saved'): RedirectResponse
    {
        return redirect()->route('conferences.edit', ['locale' => $locale, 'conference' => $conference], 303)
            ->with('conference_notice', __('conference.'.$message));
    }

    private function actor(Request $request): int
    {
        return (int) $request->user()->getAuthIdentifier();
    }
}
