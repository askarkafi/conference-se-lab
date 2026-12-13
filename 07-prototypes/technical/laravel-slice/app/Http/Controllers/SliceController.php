<?php

namespace App\Http\Controllers;

use App\Modules\Access\SubmissionAccess;
use App\Modules\Decision\PublishDecision;
use App\Modules\Submission\PrivateFiles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SliceController
{
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string|max:72']);
        if (! Auth::attempt($credentials)) {
            return back()->withErrors(['email' => 'ورود با این اطلاعات امکان‌پذیر نیست.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('cases.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function index(Request $request, SubmissionAccess $access): View
    {
        return view('cases', ['cases' => $access->visible($this->actor($request))]);
    }

    public function show(Request $request, int $conference, int $submission, SubmissionAccess $access): View
    {
        return view('case', $this->details($request, $conference, $submission, $access));
    }

    public function json(Request $request, int $conference, int $submission, SubmissionAccess $access): JsonResponse
    {
        return response()->json($this->details($request, $conference, $submission, $access))
            ->header('Cache-Control', 'private, no-store');
    }

    public function file(Request $request, int $conference, int $submission, PrivateFiles $files): StreamedResponse
    {
        return $files->download($this->actor($request), $conference, $submission);
    }

    public function upload(Request $request, int $conference, int $submission, SubmissionAccess $access, PrivateFiles $files): RedirectResponse
    {
        [, $role] = $access->forReader($this->actor($request), $conference, $submission);
        abort_unless($role === 'author', 404);
        $request->validate(['pdf' => 'required|file|mimetypes:application/pdf|extensions:pdf|max:20480']);
        $files->upload($this->actor($request), $conference, $submission, $request->file('pdf'));

        return back()->with('notice', 'فایل نمونه در فضای خصوصی ثبت شد.');
    }

    public function publish(Request $request, int $conference, int $submission, PublishDecision $publisher): RedirectResponse
    {
        $result = $publisher->publish($this->actor($request), $conference, $submission);

        return back()->with('notice', match ($result) {
            'published' => 'نتیجه منتشر شد و یک کار اعلان در صف پایگاه‌داده ثبت شد.',
            'already_published' => 'نتیجه قبلاً منتشر شده است.',
            'insufficient_reviews' => 'داوری معتبر کافی نیست. تصمیم داخلی باقی ماند.',
        });
    }

    public function invalidate(Request $request, int $conference, int $submission, int $review, PublishDecision $publisher): RedirectResponse
    {
        $publisher->invalidate($this->actor($request), $conference, $submission, $review);

        return back()->with('notice', 'شمارش داوری معتبر دوباره محاسبه شد.');
    }

    private function actor(Request $request): int
    {
        return (int) $request->user()->getAuthIdentifier();
    }

    private function details(Request $request, int $conference, int $submission, SubmissionAccess $access): array
    {
        [$case, $role] = $access->forReader($this->actor($request), $conference, $submission);
        $decision = DB::table('decisions')->where('conference_id', $conference)->where('submission_id', $submission)->first();
        $published = $decision?->published_at !== null;
        $view = [
            'conference' => $conference, 'submission' => $submission, 'title' => $case->title, 'role' => $role,
            'has_file' => $case->private_path !== null,
            'outcome' => $role === 'author' && $published ? $decision->outcome : null,
        ];
        if ($role === 'chair') {
            $view['published'] = $published;
            $view['internal_reason'] = $decision?->internal_reason;
            $view['reviews'] = DB::table('reviews')->where('conference_id', $conference)
                ->where('submission_id', $submission)->orderBy('id')->select('id', 'valid')->get();
        }

        return $view;
    }
}
