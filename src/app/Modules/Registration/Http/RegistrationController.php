<?php

namespace App\Modules\Registration\Http;

use App\Modules\Registration\Application\RegistrationWorkflow;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final readonly class RegistrationController
{
    public function __construct(private RegistrationWorkflow $workflow) {}

    public function settings(Request $request,string $locale,int $conference): View
    {
        return view('registration.settings',['conference'=>$conference,'policy'=>$this->workflow->organizerPolicy($this->actor($request),$conference)]);
    }
    public function save(Request $request,string $locale,int $conference): RedirectResponse
    {
        $data=$request->validate(['capacity'=>['required','integer','between:1,1000000'],'amount'=>['required','integer','between:0,1000000000'],
            'reservation_minutes'=>['required','integer','between:1,1440'],'opens_at'=>['required','date_format:Y-m-d\TH:i'],'closes_at'=>['required','date_format:Y-m-d\TH:i']]);
        $this->workflow->settings($this->actor($request),$conference,$data);
        return redirect()->route('registration.settings',[$locale,$conference],303);
    }
    public function index(Request $request,string $locale,int $conference): View
    {
        return view('registration.index',['conference'=>$conference,'policy'=>$this->workflow->publicPolicy($conference),
            'registrations'=>$this->workflow->mine($this->actor($request),$conference)]);
    }
    public function register(Request $request,string $locale,int $conference): RedirectResponse
    {
        $data=$request->validate(['request_key'=>['required','uuid'],'amount'=>['missing'],'user_id'=>['missing']]);
        $this->workflow->register($this->actor($request),$conference,$data['request_key']);
        return redirect()->route('registration.index',[$locale,$conference],303);
    }
    public function simulate(Request $request,string $locale,int $conference,int $registration): RedirectResponse
    {
        $data=$request->validate(['outcome'=>['required','in:success,failure'],'amount'=>['missing'],'reference'=>['missing']]);
        $this->workflow->simulate($this->actor($request),$conference,$registration,$data['outcome']);
        return redirect()->route('registration.index',[$locale,$conference],303);
    }
    public function cancel(Request $request,string $locale,int $conference,int $registration): RedirectResponse
    {
        $this->workflow->cancel($this->actor($request),$conference,$registration);
        return redirect()->route('registration.index',[$locale,$conference],303);
    }
    public function financialConferences(Request $request): View
    {
        return view('registration.financial-conferences',['conferences'=>$this->workflow->financialConferences($this->actor($request))]);
    }
    public function finance(Request $request,string $locale,int $conference): View
    {
        return view('registration.finance',['report'=>$this->workflow->finance($this->actor($request),$conference)]);
    }
    private function actor(Request $request): int { return (int)$request->user()->getAuthIdentifier(); }
}
