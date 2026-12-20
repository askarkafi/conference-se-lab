<?php

namespace App\Modules\Conference\Http;

use App\Modules\Conference\Application\ConferenceAdministration;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final readonly class AccessController
{
    public function __construct(private ConferenceAdministration $administration) {}

    public function show(Request $request,string $locale,int $conference): View
    {
        return view('conference.access',['conference'=>$conference,'data'=>$this->administration->roles($request->user()->id,$conference)]);
    }

    public function change(Request $request,string $locale,int $conference): RedirectResponse
    {
        $data=$request->validate(['user_id'=>['required','integer','min:1'],'track_id'=>['nullable','integer','min:1'],'action'=>['required','in:grant,revoke']]);
        $this->administration->scientific($request->user()->id,$conference,(int)$data['user_id'],isset($data['track_id'])?(int)$data['track_id']:null,$data['action']==='grant');
        return redirect()->route('conferences.access',[$locale,$conference],303);
    }
}
