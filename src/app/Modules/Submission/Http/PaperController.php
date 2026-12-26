<?php

namespace App\Modules\Submission\Http;

use App\Modules\Conference\Contracts\SubmissionConference;
use App\Modules\Submission\Application\PaperWorkflow;
use App\Modules\Submission\Application\PrivatePdf;
use App\Modules\Submission\Contracts\AssignmentCandidate;
use App\Modules\Submission\Infrastructure\Paper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class PaperController
{
    public function __construct(private PaperWorkflow $workflow, private SubmissionConference $conference,
        private AssignmentCandidate $candidates) {}

    public function index(Request $request): View
    {
        return view('papers.index', [
            'papers' => Paper::where('corresponding_id', $this->actor($request))->with('currentVersion')
                ->orderByDesc('id')->simplePaginate(15),
        ]);
    }

    public function create(string $locale, int $conference): View
    {
        return view('papers.create', ['conference' => $conference, 'call' => $this->conference->published($conference)]);
    }

    public function store(Request $request, string $locale, int $conference): RedirectResponse
    {
        $data = $request->validate([...$this->manuscriptRules(),
            'track_id' => ['required', 'integer', 'min:1'], 'coauthors' => ['nullable', 'string', 'max:3500'],
        ], [], ['title' => __('papers.title')]);
        $coauthors = preg_split('/\R/u', $data['coauthors'] ?? '') ?: [];
        $coauthors = array_values(array_filter(array_map(Str::trim(...), $coauthors), fn (string $line) => $line !== ''));
        if (count($coauthors) > 20 || array_any($coauthors, fn (string $name) => mb_strlen($name) > 160)) {
            throw ValidationException::withMessages(['coauthors' => __('papers.coauthor_limit')]);
        }
        $data['coauthors'] = $coauthors;
        $data['track_id'] = (int) $data['track_id'];
        $paper = $this->workflow->create($this->actor($request), $conference, $data, $request->file('pdf'));

        return $this->toPaper($locale, $paper->id, 'registered');
    }

    public function show(Request $request, string $locale, int $paper): View
    {
        $paper = $this->workflow->owned($this->actor($request), $paper);
        $versions = $paper->versions()->orderByDesc('number')->paginate(12);
        $authors = DB::table('paper_authors')->where('paper_id', $paper->id)->orderBy('position')->pluck('name');

        $current = $paper->currentVersion()->firstOrFail();

        $initial = $paper->isInInitialScreening();
        $final = in_array($paper->status, ['accepted', 'final_submitted'], true);
        $windows = $this->conference->paperWindows($paper->conference_id, $initial, $final);

        return view('papers.show', [
            'paper' => $paper, 'versions' => $versions, 'current' => $current,
            'revisionWindow' => $windows['revision'], 'authors' => $authors,
            'flagged' => $initial && $this->workflow->flagged($current),
            'finalVersions' => $final
                ? DB::table('final_paper_versions')->where('paper_id', $paper->id)->get(['id', 'number'])
                : [],
            'finalWindow' => $windows['final'],
            'withdrawalPending' => ! $initial && DB::table('paper_withdrawal_requests')->where('paper_id', $paper->id)->exists(),
        ]);
    }

    public function revise(Request $request, string $locale, int $paper): RedirectResponse
    {
        $this->workflow->owned($this->actor($request), $paper);
        $data = $request->validate($this->manuscriptRules(), [], ['title' => __('papers.title')]);
        $this->workflow->revise($this->actor($request), $paper, $data, $request->file('pdf'));

        return $this->toPaper($locale, $paper, 'registered');
    }

    public function file(Request $request, string $locale, int $paper, int $version): StreamedResponse
    {
        $record = $this->workflow->owned($this->actor($request), $paper)->versions()->findOrFail($version);

        return PrivatePdf::download($record->private_path, $record->number);
    }

    public function withdraw(Request $request, string $locale, int $paper): RedirectResponse
    {
        $withdrawn=$this->workflow->withdraw($this->actor($request), $paper);

        return $this->toPaper($locale, $paper, $withdrawn ? 'withdrawn' : 'withdrawal_requested');
    }

    public function finalUpload(Request $request,string $locale,int $paper): RedirectResponse
    {
        $data=$request->validate(['request_key'=>['required','uuid'],'pdf'=>['required','file']]);
        $this->workflow->finalUpload($this->actor($request),$paper,$data['request_key'],$request->file('pdf'));
        return $this->toPaper($locale,$paper,'registered');
    }
    public function finalFile(Request $request,string $locale,int $paper,int $version): StreamedResponse
    {
        return $this->workflow->finalDownload($this->actor($request),$paper,$version);
    }

    public function queue(Request $request, string $locale, int $conference): View
    {
        $papers = $this->workflow->screeningPapers($this->actor($request), $conference)
            ->where('corresponding_id', '<>', $this->actor($request))->with('currentVersion')
            ->orderByDesc('id')->simplePaginate(15);

        return view('papers.queue', compact('papers', 'conference'));
    }

    public function screening(Request $request, string $locale, int $conference, int $paper): View
    {
        $paper = $this->workflow->screeningPapers($this->actor($request), $conference)
            ->where('corresponding_id', '<>', $this->actor($request))->findOrFail($paper);
        $version = $paper->currentVersion()->firstOrFail();
        $flagged = $this->workflow->flagged($version);
        $eligible = $this->candidates->forConference($conference, $paper->id) !== null;

        $canInspect = $this->workflow->canInspect($this->actor($request), $conference);

        return view('papers.screening', compact('paper', 'conference', 'version', 'flagged', 'eligible', 'canInspect'));
    }

    public function screen(Request $request, string $locale, int $conference, int $paper): RedirectResponse
    {
        $data = $request->validate([
            'version_id' => ['required', 'integer', 'min:1'],
            'outcome' => ['required', Rule::in(['pass', 'reject', 'flag'])],
            'reviewed' => ['accepted_if:outcome,pass'],
            'reason' => ['required_if:outcome,reject,flag', 'nullable', 'string', 'max:500'],
        ]);
        $data['version_id'] = (int) $data['version_id'];
        $this->workflow->screen($this->actor($request), $conference, $paper, $data);

        return redirect()->route('papers.screening', compact('locale', 'conference', 'paper'), 303)
            ->with('status', __('papers.screen_saved'));
    }

    public function inspect(Request $request, string $locale, int $conference, int $paper): StreamedResponse
    {
        $data = $request->validate(['version_id' => ['required', 'integer', 'min:1'], 'inspection_reason' => ['required', 'string', 'max:500']]);
        $version = $this->workflow->inspectFlagged($this->actor($request), $conference, $paper, (int) $data['version_id'], $data['inspection_reason']);

        return PrivatePdf::download($version->private_path, $version->number);
    }

    public function screeningFile(Request $request, string $locale, int $conference, int $paper, int $version): StreamedResponse
    {
        $record = $this->workflow->screeningFile($this->actor($request), $conference, $paper, $version);

        return PrivatePdf::download($record->private_path, $record->number);
    }

    private function manuscriptRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'abstract' => ['required', 'string', 'max:5000'],
            'pdf' => ['required', 'file'],
            'anonymous' => ['accepted'],
            'request_key' => ['required', 'uuid'],
            'status' => ['missing'], 'corresponding_id' => ['missing'], 'policy_version_id' => ['missing'],
        ];
    }

    private function actor(Request $request): int
    {
        return (int) $request->user()->getAuthIdentifier();
    }

    private function toPaper(string $locale, int $paper, string $message): RedirectResponse
    {
        return redirect()->route('papers.show', compact('locale', 'paper'), 303)->with('status', __('papers.'.$message));
    }
}
