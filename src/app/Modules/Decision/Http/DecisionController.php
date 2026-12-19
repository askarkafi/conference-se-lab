<?php

namespace App\Modules\Decision\Http;

use App\Modules\Decision\Application\DecisionWorkflow;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

final readonly class DecisionController
{
    public function __construct(private DecisionWorkflow $workflow) {}
    public function chair(Request $request,string $locale,int $conference,int $paper): Response
    { return response()->view('decision.chair',['data'=>$this->workflow->chairView($this->actor($request),$conference,$paper),'conference'=>$conference,'paper'=>$paper])->header('Cache-Control','private, no-store'); }
    public function record(Request $request,string $locale,int $conference,int $paper): RedirectResponse
    { $data=$this->validateDecision($request); $this->workflow->record($this->actor($request),$conference,$paper,$data['outcome'],$data['reason']); return $this->back($locale,$conference,$paper); }
    public function publish(Request $request,string $locale,int $conference,int $paper): RedirectResponse
    { $this->workflow->publish($this->actor($request),$conference,$paper); return $this->back($locale,$conference,$paper); }
    public function correct(Request $request,string $locale,int $conference,int $paper): RedirectResponse
    { $data=$this->validateDecision($request); $expected=$request->validate(['expected'=>['required','integer','min:1']])['expected']; $this->workflow->correct($this->actor($request),$conference,$paper,$expected,$data['outcome'],$data['reason']); return $this->back($locale,$conference,$paper); }
    public function author(Request $request,string $locale,int $conference,int $paper): Response
    { return response()->view('decision.author',['result'=>$this->workflow->authorResult($this->actor($request),$conference,$paper),'paper'=>$paper])->header('Cache-Control','private, no-store'); }
    public function retry(Request $request,string $locale,int $conference,int $paper): RedirectResponse
    { $this->workflow->retry($this->actor($request),$conference,$paper); return $this->back($locale,$conference,$paper); }
    public function inbox(Request $request): Response
    { return response()->view('decision.inbox',['notices'=>$this->workflow->inbox($this->actor($request))])->header('Cache-Control','private, no-store'); }
    private function validateDecision(Request $request): array
    { return $request->validate(['outcome'=>['required','in:accepted,rejected'],'reason'=>['required','string','max:5000']]); }
    private function actor(Request $request): int { return (int)$request->user()->getAuthIdentifier(); }
    private function back(string $locale,int $conference,int $paper): RedirectResponse
    { return redirect()->route('decisions.chair',[$locale,$conference,$paper],303); }
}
