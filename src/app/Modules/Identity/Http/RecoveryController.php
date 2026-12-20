<?php

namespace App\Modules\Identity\Http;

use App\Modules\Identity\Application\AccountRecovery;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final readonly class RecoveryController
{
    public function __construct(private AccountRecovery $recovery) {}

    public function show(): View
    {
        return view('auth.recovery');
    }

    public function request(Request $request, string $locale): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:254']]);
        $this->recovery->request($data['email']);
        return redirect()->route('recovery.show', $locale, 303)->with('status', __('auth.recovery_requested'));
    }

    public function reset(Request $request, string $locale): RedirectResponse
    {
        $data = $request->validate(['email' => ['required','email','max:254'], 'code' => ['required','string','size:64'],
            'password' => ['required','string','min:12','max:255','confirmed']]);
        $this->recovery->reset($data['email'], $data['code'], $data['password']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login', $locale, 303)->with('status', __('auth.recovery_done'));
    }
}
