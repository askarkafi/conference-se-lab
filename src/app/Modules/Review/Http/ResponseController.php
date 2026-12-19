<?php

namespace App\Modules\Review\Http;

use App\Modules\Review\Application\ResponseWorkflow;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

final readonly class ResponseController
{
    public function __construct(private ResponseWorkflow $workflow) {}
    public function release(Request $request,string $locale,int $conference,int $paper,int $assignment): RedirectResponse
    {
        $data=$request->validate(['comment'=>['required','string','max:5000'],'anonymous'=>['accepted']]);
        $this->workflow->release($request->user()->id,$conference,$paper,$assignment,$data['comment']);
        return redirect()->route('decisions.chair',[$locale,$conference,$paper],303);
    }
    public function show(Request $request,string $locale,int $conference,int $paper): Response
    { return response()->view('review.responses',['data'=>$this->workflow->authorView($request->user()->id,$conference,$paper),'conference'=>$conference,'paper'=>$paper])->header('Cache-Control','private, no-store'); }
    public function respond(Request $request,string $locale,int $conference,int $paper,int $publication): RedirectResponse
    {
        $data=$request->validate(['response'=>['required','string','max:5000']]);
        $this->workflow->respond($request->user()->id,$conference,$paper,$publication,$data['response']);
        return redirect()->route('responses.show',[$locale,$conference,$paper],303);
    }
}
