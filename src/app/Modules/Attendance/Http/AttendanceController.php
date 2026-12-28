<?php

namespace App\Modules\Attendance\Http;

use App\Modules\Attendance\Application\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final readonly class AttendanceController
{
    public function __construct(private AttendanceService $service) {}

    public function index(Request $request): View
    {
        return view('attendance.index', ['events' => $this->service->conferences($request->user()->id)]);
    }

    public function desk(Request $request, string $locale, int $conference): View
    {
        return view('attendance.desk', ['conference' => $conference,
            ...$this->service->desk($request->user()->id, $conference)]);
    }

    public function checkIn(Request $request, string $locale, int $conference, int $registration): RedirectResponse
    {
        $id = $this->service->checkIn($request->user()->id, $conference, $registration);

        return redirect()->route('attendance.desk', [$locale, $conference], 303)
            ->with('entry_id', $id);
    }

    public function issue(Request $request, string $locale, int $conference, int $registration): RedirectResponse
    {
        $reference = $this->service->issue($request->user()->id, $conference, $registration);

        return redirect()->route('attendance.certificate', [$locale, $conference, $reference], 303);
    }

    public function certificate(Request $request, string $locale, int $conference, string $reference): Response
    {
        $certificate = $this->service->certificate($request->user()->id, $conference, $reference);

        return response()->view('attendance.certificate', compact('certificate'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function revoke(Request $request, string $locale, int $conference, string $reference): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:300']]);
        $this->service->revoke($request->user()->id, $conference, $reference, $data['reason']);

        return redirect()->route('attendance.desk', [$locale, $conference], 303);
    }
}
