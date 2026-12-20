<?php

namespace App\Modules\Audit\Http;

use App\Modules\Audit\Application\ConferenceAudit;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final readonly class AuditController
{
    public function __construct(private ConferenceAudit $audit) {}

    public function show(Request $request,string $locale,int $conference): Response
    {
        return response()->view('audit.history',['events'=>$this->audit->history($request->user()->id,$conference),'conference'=>$conference])->header('Cache-Control','private, no-store');
    }

    public function export(Request $request,string $locale,int $conference): Response
    {
        $data=$request->validate(['fields'=>['required','array','min:1','max:3'],'fields.*'=>['required','string','distinct'],'purpose'=>['required','string']]);
        $csv=$this->audit->authorCsv($request->user()->id,$conference,$data['fields'],$data['purpose']);
        return response($csv,200,['Content-Type'=>'text/csv; charset=UTF-8','Content-Disposition'=>'attachment; filename="conference-authors.csv"','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
}
