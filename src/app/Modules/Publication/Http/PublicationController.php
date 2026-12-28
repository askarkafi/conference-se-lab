<?php

namespace App\Modules\Publication\Http;

use App\Modules\Publication\Application\Publishing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final readonly class PublicationController
{
    public function __construct(private Publishing $publishing) {}

    public function index(Request $request): View
    {
        return view('publication.index', ['events' => $this->publishing->conferences($request->user()->id)]);
    }

    public function preview(Request $request, string $locale, int $conference): View
    {
        return view('publication.preview', ['conference' => $conference,
            ...$this->publishing->preview($request->user()->id, $conference)]);
    }

    public function export(Request $request, string $locale, int $conference): BinaryFileResponse
    {
        $request->validate(['purpose' => ['required', 'in:proceedings']]);

        return $this->publishing->export($request->user()->id, $conference);
    }

    public function consent(Request $request, string $locale, int $conference, int $paper, int $version): RedirectResponse
    {
        $request->validate(['grant' => ['required', 'boolean'], 'include_names' => ['sometimes', 'boolean']]);
        $this->publishing->consent($request->user()->id, $conference, $paper, $version,
            $request->boolean('grant'), $request->boolean('include_names'));

        return redirect()->route('papers.show', [$locale, $paper], 303)
            ->with('status', __('extensions.saved'));
    }
}
