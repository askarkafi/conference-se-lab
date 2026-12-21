<?php

namespace App\Modules\Audit\Application;

use App\Modules\Identity\Contracts\ConferencePermissions;
use App\Modules\Identity\Contracts\ScientificAccess;
use App\Modules\Identity\Contracts\AuditProjection as IdentityAudit;
use App\Modules\Conference\Contracts\AuditProjection as PolicyAudit;
use App\Modules\Review\Contracts\AuditProjection as ReviewAudit;
use App\Modules\Decision\Contracts\AuditProjection as DecisionAudit;
use App\Modules\Submission\Contracts\AuditProjection as SubmissionAudit;
use App\Modules\Submission\Contracts\PersonalExport;
use App\Modules\Registration\Contracts\AuditProjection as RegistrationAudit;
use Illuminate\Support\Facades\DB;

final readonly class ConferenceAudit
{
    public function __construct(private ConferencePermissions $permissions, private ScientificAccess $science,
        private IdentityAudit $identity, private PolicyAudit $policy, private ReviewAudit $review, private DecisionAudit $decision,
        private SubmissionAudit $submission, private PersonalExport $export, private RetentionWorkflow $retention, private RegistrationAudit $registration) {}

    public function history(int $actor,int $conference): array
    {
        $full=$this->permissions->has($actor,$conference,'audit');
        $scientific=$this->science->scopes($actor,$conference)->containsStrict(null);
        abort_unless($full || $scientific,404);
        $projections=['review'=>$this->review,'decision'=>$this->decision,'submission'=>$this->submission];
        if ($full) { $projections+=['identity'=>$this->identity,'policy'=>$this->policy,'registration'=>$this->registration]; }
        $cutoff=now()->subDays($this->retention->policy($conference)['audit_days'])->toDateTimeString();
        $events=[];
        foreach ($projections as $module=>$projection) {
            foreach ($projection->forConference($conference) as $event) {
                if ($event['created_at']>$cutoff) { $events[]=$event+['module'=>$module]; }
            }
        }
        usort($events,fn($a,$b)=>strcmp($b['created_at'],$a['created_at']));
        return array_slice($events,0,500);
    }

    public function authorCsv(int $actor,int $conference,array $fields,string $purpose): string
    {
        $allowed=['paper_id','position','name'];
        $authorized=$this->permissions->has($actor,$conference,'export');
        if (!$authorized || array_diff($fields,$allowed)!==[] || $fields===[] || !in_array($purpose,['data_owner_request','authorized_review'],true)) {
            if ($this->policy->exists($conference)) { $this->permissions->audit($actor,$conference,'personal_export','denied'); }
            abort(404);
        }
        return DB::transaction(function () use ($actor,$conference,$fields,$purpose): string {
            abort_unless($this->permissions->has($actor,$conference,'export',true),404);
            $stream=fopen('php://temp','w+');
            fputcsv($stream,$fields,',','"','');
            foreach ($this->export->authors($conference) as $row) {
                $values=array_map(function ($field) use ($row) {
                    $value=(string)$row->$field;
                    return preg_match('/^[\x00-\x20]*[=+\-@]/',$value) ? "'".$value : $value;
                },$fields);
                fputcsv($stream,$values,',','"','');
            }
            rewind($stream); $csv=stream_get_contents($stream); fclose($stream);
            $this->permissions->audit($actor,$conference,'personal_export_'.$purpose,'success');
            return $csv;
        },3);
    }
}
