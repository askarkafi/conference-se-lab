<?php

namespace App\Modules\Program\Http;

use App\Modules\Program\Application\ProgramWorkflow;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

final readonly class ProgramController
{
    public function __construct(private ProgramWorkflow $workflow) {}

    public function index(Request $request,string $locale,int $conference): Response
    {
        return response()->view('program.workspace',['data'=>$this->workflow->workspace($this->actor($request),$conference),
            'conference'=>$conference])->header('Cache-Control','private, no-store');
    }

    public function venue(Request $request,string $locale,int $conference): RedirectResponse
    {
        $data=$request->validate(['name'=>['required','string','max:120']]);
        return $this->perform($request,$locale,$conference,fn()=> $this->workflow->venue($this->actor($request),$conference,$data['name']));
    }

    public function session(Request $request,string $locale,int $conference,?int $session=null): RedirectResponse
    {
        $data=$request->validate(['venue_id'=>['required','integer','min:1'],'title'=>['required','string','max:180'],
            'starts_at'=>['required','date_format:Y-m-d\TH:i'],'ends_at'=>['required','date_format:Y-m-d\TH:i']]);
        return $this->perform($request,$locale,$conference,fn()=> $this->workflow->session($this->actor($request),$conference,$session,$data));
    }

    public function removeSession(Request $request,string $locale,int $conference,int $session): RedirectResponse
    {
        return $this->perform($request,$locale,$conference,fn()=> $this->workflow->removeSession($this->actor($request),$conference,$session));
    }

    public function assign(Request $request,string $locale,int $conference,int $session): RedirectResponse
    {
        $data=$request->validate(['paper_id'=>['required','integer','min:1'],'presenter_email'=>['required','email','max:255']]);
        return $this->perform($request,$locale,$conference,fn()=> $this->workflow->assign($this->actor($request),$conference,$session,$data['paper_id'],$data['presenter_email']));
    }

    public function removePresentation(Request $request,string $locale,int $conference,int $presentation): RedirectResponse
    {
        return $this->perform($request,$locale,$conference,fn()=> $this->workflow->removePresentation($this->actor($request),$conference,$presentation));
    }

    public function publish(Request $request,string $locale,int $conference): RedirectResponse
    {
        return $this->perform($request,$locale,$conference,fn()=> $this->workflow->publish($this->actor($request),$conference));
    }

    public function retryNotices(Request $request,string $locale,int $conference,int $publication): RedirectResponse
    {
        return $this->perform($request,$locale,$conference,fn()=> $this->workflow->retryNotices($this->actor($request),$conference,$publication));
    }

    public function publicProgram(string $locale,int $conference): Response
    {
        return response()->view('program.public',$this->workflow->publicProgram($conference));
    }

    private function actor(Request $request): int { return (int)$request->user()->getAuthIdentifier(); }

    private function perform(Request $request,string $locale,int $conference,callable $action): RedirectResponse
    {
        $redirect=redirect()->route('program.workspace',[$locale,$conference],303);
        try { $action(); }
        catch (HttpException $error) {
            if ($request->expectsJson() || !in_array($error->getStatusCode(),[409,422],true)) { throw $error; }
            return $redirect->withErrors(['program'=>$error->getMessage() ?: __('program.invalid')])->withInput();
        }
        return $redirect->with('program_notice',__('program.saved'));
    }
}
