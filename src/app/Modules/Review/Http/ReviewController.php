<?php

namespace App\Modules\Review\Http;

use App\Modules\Review\Application\ReviewWorkflow;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class ReviewController
{
    public function __construct(private ReviewWorkflow $workflow) {}

    public function inbox(Request $request): View
    {
        return view('review.inbox', ['invitations' => $this->workflow->inbox($this->actor($request))]);
    }

    public function show(Request $request, string $locale, int $assignment): View
    {
        return view('review.show', ['review' => $this->workflow->detail($this->actor($request), $assignment)]);
    }

    public function respond(Request $request, string $locale, int $assignment): RedirectResponse
    {
        $data = $request->validate(['response' => ['required', 'in:accept,decline']]);
        $this->workflow->respond($this->actor($request), $assignment, $data['response'] === 'accept');
        return redirect()->route('reviews.inbox', $locale, 303);
    }

    public function download(Request $request, string $locale, int $assignment): StreamedResponse
    {
        return $this->workflow->file($this->actor($request), $assignment);
    }

    public function submit(Request $request, string $locale, int $assignment): RedirectResponse
    {
        $data = $request->validate(['quality' => ['required', 'integer', 'between:1,5'],
            'originality' => ['required', 'integer', 'between:1,5'], 'comment' => ['required', 'string', 'max:5000']]);
        $this->workflow->submit($this->actor($request), $assignment, $data);
        return redirect()->route('reviews.show', [$locale, $assignment], 303);
    }

    public function report(Request $request, string $locale, int $assignment): RedirectResponse
    {
        $data = $request->validate(['kind' => ['required', 'in:conflict,disclosure'], 'reason' => ['required', 'string', 'max:500']]);
        $this->workflow->report($this->actor($request), $assignment, $data['kind'], $data['reason']);
        return redirect()->route('reviews.inbox', $locale, 303);
    }

    public function chair(Request $request, string $locale, int $conference, int $paper): View
    {
        return view('review.chair', ['data' => $this->workflow->chairView($this->actor($request), $conference, $paper),
            'conference' => $conference, 'paper' => $paper]);
    }

    public function grant(Request $request, string $locale, int $conference, int $paper): RedirectResponse
    {
        $data = $request->validate(['user_id' => ['required', 'integer', 'min:1'], 'capacity' => ['required', 'integer', 'between:1,65535'], 'reason' => ['nullable', 'string', 'max:500']]);
        $this->workflow->chairView($this->actor($request), $conference, $paper);
        $id = $this->workflow->grant($this->actor($request), $conference, $data['user_id'], $data['capacity'], $data['reason'] ?? null);
        return $this->back($locale, $conference, $paper)->with('status', __('reviews.member_created', ['id' => $id]));
    }

    public function assess(Request $request, string $locale, int $conference, int $paper): RedirectResponse
    {
        $data = $request->validate(['reviewer_id' => ['required', 'integer', 'min:1'], 'outcome' => ['required', 'in:clear,suspected,active'],
            'reason' => ['required', 'string', 'max:1000'], 'identity_checked' => ['sometimes', 'boolean'],
            'affiliation_checked' => ['sometimes', 'boolean'], 'collaboration_checked' => ['sometimes', 'boolean'],
            'identity_relation' => ['required', 'in:unknown,same,distinct'], 'affiliation_relation' => ['required', 'in:unknown,shared,distinct'],
            'collaboration_relation' => ['required', 'in:unknown,none,previous'], 'last_collaboration' => ['nullable', 'required_if:collaboration_relation,previous', 'date_format:Y-m-d', 'before_or_equal:today']]);
        $outcome = $this->workflow->assess($this->actor($request), $conference, $paper, $data['reviewer_id'],
            $data + ['identity_checked' => false, 'affiliation_checked' => false, 'collaboration_checked' => false]);
        return $this->back($locale, $conference, $paper)->with('status', __('reviews.'.$outcome));
    }

    public function invite(Request $request, string $locale, int $conference, int $paper): RedirectResponse
    {
        $data = $request->validate(['reviewer_id' => ['required', 'integer', 'min:1'], 'expiration' => ['required', 'date']]);
        $this->workflow->invite($this->actor($request), $conference, $paper, $data['reviewer_id'], $data['expiration']);
        return $this->back($locale, $conference, $paper);
    }

    public function identities(Request $request, string $locale, int $conference, int $paper): Response
    {
        $data = $request->validate(['reviewer_id' => ['required', 'integer', 'min:1'], 'reason' => ['required', 'string', 'max:500']]);
        return response()->view('review.identities', ['identities' => $this->workflow->inspectIdentities($this->actor($request), $conference, $paper, $data['reviewer_id'], $data['reason'])])->header('Cache-Control', 'private, no-store');
    }

    public function cancel(Request $request, string $locale, int $conference, int $paper, int $assignment): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $this->workflow->cancel($this->actor($request), $conference, $paper, $assignment, $data['reason']);
        return $this->back($locale, $conference, $paper);
    }

    public function resume(Request $request, string $locale, int $conference, int $paper, int $assignment): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $this->workflow->resume($this->actor($request), $conference, $paper, $assignment, $data['reason']);
        return $this->back($locale, $conference, $paper);
    }

    public function revoke(Request $request, string $locale, int $conference, int $paper): RedirectResponse
    {
        $data = $request->validate(['reviewer_id' => ['required', 'integer', 'min:1']]);
        $this->workflow->revoke($this->actor($request), $conference, $data['reviewer_id']);
        return $this->back($locale, $conference, $paper);
    }

    public function administerReviewer(Request $request,string $locale,int $conference): RedirectResponse
    {
        $data=$request->validate(['user_id'=>['required','integer','min:1'],'capacity'=>['required','integer','between:1,65535'],'reason'=>['nullable','string','max:500']]);
        $this->workflow->grant($this->actor($request),$conference,(int)$data['user_id'],(int)$data['capacity'],$data['reason']??null);
        return redirect()->route('conferences.access',[$locale,$conference],303);
    }

    public function revokeReviewer(Request $request,string $locale,int $conference,int $reviewer): RedirectResponse
    {
        $this->workflow->revoke($this->actor($request),$conference,$reviewer);
        return redirect()->route('conferences.access',[$locale,$conference],303);
    }

    private function actor(Request $request): int { return (int) $request->user()->getAuthIdentifier(); }

    private function back(string $locale, int $conference, int $paper): RedirectResponse
    {
        return redirect()->route('reviews.chair', [$locale, $conference, $paper], 303);
    }
}
