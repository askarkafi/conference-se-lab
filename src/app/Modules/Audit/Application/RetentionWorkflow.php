<?php

namespace App\Modules\Audit\Application;

use App\Modules\Conference\Contracts\AuditProjection as ConferenceRecords;
use App\Modules\Identity\Contracts\ConferencePermissions;
use App\Modules\Identity\Contracts\AuditProjection as IdentityAudit;
use App\Modules\Review\Contracts\AuditProjection as ReviewAudit;
use App\Modules\Decision\Contracts\AuditProjection as DecisionAudit;
use App\Modules\Submission\Contracts\Retention as SubmissionRetention;
use App\Modules\Review\Contracts\Retention as ReviewRetention;
use App\Modules\Registration\Contracts\AuditProjection as RegistrationAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

final readonly class RetentionWorkflow
{
    public function __construct(private ConferenceRecords $conference,private ConferencePermissions $permissions,
        private IdentityAudit $identity,private \App\Modules\Identity\Contracts\ScientificAccess $accounts,private ReviewAudit $reviewAudit,private DecisionAudit $decisionAudit,
        private SubmissionRetention $papers,private ReviewRetention $reviews,private RegistrationAudit $registration) {}

    public function policy(int $conference): array
    {
        $row=DB::table('conference_retention_policies')->where('conference_id',$conference)->orderByDesc('version')->first();
        return ['content_days'=>(int)($row->content_days??180),'audit_days'=>(int)($row->audit_days??365),'backup_days'=>(int)($row->backup_days??30),'version'=>(int)($row->version??0)];
    }

    /** Backup storage implementation consumes this inventory-based decision during deployment. */
    public function expiredBackups(int $actor,int $conference,array $inventory): array
    {
        abort_unless($this->permissions->has($actor,$conference,'retention'),404);
        $cutoff=now()->subDays($this->policy($conference)['backup_days']);
        $expired=[];
        foreach ($inventory as $backup) {
            if (\Illuminate\Support\Carbon::parse($backup['created_at'])->lte($cutoff)) {
                $expired[]=$backup['id'];
            }
        }
        return $expired;
    }

    public function setPolicy(int $actor,int $conference,int $content,int $audit,int $backup): void
    {
        DB::transaction(function () use ($actor,$conference,$content,$audit,$backup): void {
            $this->conference->lock($conference);
            abort_unless($this->permissions->has($actor,$conference,'retention',true),404);
            abort_unless(min($content,$audit,$backup)>0 && max($content,$audit,$backup)<=65535,422);
            $current=$this->policy($conference);
            DB::table('conference_retention_policies')->insert(['conference_id'=>$conference,'version'=>$current['version']+1,
                'content_days'=>$content,'audit_days'=>$audit,'backup_days'=>$backup,'actor_id'=>$actor,'created_at'=>now()]);
            $this->permissions->audit($actor,$conference,'retention_policy_changed','success');
        },3);
    }

    public function plan(int $actor,int $conference): array
    {
        abort_unless($this->permissions->has($actor,$conference,'retention'),404);
        $policy=$this->policy($conference);
        $end=$this->conference->endDate($conference);
        $entries=[];
        if ($end && $end->copy()->addDays($policy['content_days'])->lte(now())) {
            $entries=[...$this->papers->candidates($conference),...$this->reviews->candidates($conference)];
        }
        $before=now()->subDays($policy['audit_days'])->toDateTimeString();
        foreach (['identity_audit'=>$this->identity,'review_audit'=>$this->reviewAudit,'decision_audit'=>$this->decisionAudit,'registration_audit'=>$this->registration] as $kind=>$owner) {
            foreach ($owner->expired($conference,$before) as $id) { $entries[]=['kind'=>$kind,'id'=>$id]; }
        }
        return $entries;
    }

    public function apply(int $actor,int $conference,?string $replay=null): string
    {
        return DB::transaction(function () use ($actor,$conference,$replay): string {
            $this->conference->lock($conference);
            abort_unless($this->permissions->has($actor,$conference,'retention',true),404);
            $entries=$this->plan($actor,$conference);
            if ($replay!==null) { $entries=[...$entries,...$this->readLedger($conference,$replay)]; }
            // Durable intent is written before deletion; replay is idempotent and contains identifiers only.
            $path='privacy-ledger/'.$conference.'/'.Str::uuid().'.json';
            $payload=json_encode(['conference'=>$conference,'entries'=>$entries,'created_at'=>now()->toIso8601String()],JSON_THROW_ON_ERROR);
            $document=json_encode(['payload'=>$payload,'signature'=>hash_hmac('sha256',$payload,$this->ledgerKey())],JSON_THROW_ON_ERROR);
            if (!Storage::disk('local')->put($path,$document)) { throw new RuntimeException('Retention ledger write failed'); }
            foreach ($entries as $entry) { $this->delete($conference,$entry['kind'],(int)$entry['id']); }
            $this->permissions->audit($actor,$conference,'retention_applied','success');
            return $path;
        });
    }

    /** System-level retention is an explicit deployment-console action, independent of conference grants. */
    public function applyGlobalAudit(int $actor,?string $replay=null): string
    {
        return DB::transaction(function () use ($actor,$replay): string {
            $this->accounts->lockActiveName($actor);
            $entries=array_map(fn($id)=>['kind'=>'global_identity_audit','id'=>$id],$this->identity->expiredGlobal(now()->subDays(365)->toDateTimeString()));
            if ($replay!==null) {
                $document=json_decode($replay,true,flags:JSON_THROW_ON_ERROR);
                $payload=$document['payload']??'';
                if (!is_string($payload) || !hash_equals(hash_hmac('sha256',$payload,$this->ledgerKey()),(string)($document['signature']??''))) { throw new RuntimeException('Invalid global ledger signature'); }
                $data=json_decode($payload,true,flags:JSON_THROW_ON_ERROR);
                if (($data['scope']??null)!=='global_audit' || !is_array($data['entries']??null)) { throw new RuntimeException('Invalid global ledger scope'); }
                foreach ($data['entries'] as $entry) {
                    if (($entry['kind']??null)!=='global_identity_audit' || !is_int($entry['id']??null) || $entry['id']<1) { throw new RuntimeException('Invalid global ledger entry'); }
                }
                $entries=[...$entries,...$data['entries']];
            }
            $payload=json_encode(['scope'=>'global_audit','entries'=>$entries,'created_at'=>now()->toIso8601String()],JSON_THROW_ON_ERROR);
            $path='privacy-ledger/global/'.Str::uuid().'.json';
            $document=json_encode(['payload'=>$payload,'signature'=>hash_hmac('sha256',$payload,$this->ledgerKey())],JSON_THROW_ON_ERROR);
            if (!Storage::disk('local')->put($path,$document)) { throw new RuntimeException('Global ledger write failed'); }
            foreach ($entries as $entry) { $this->identity->deleteGlobal($entry['id']); }
            $this->permissions->audit($actor,null,'global_audit_retention','success');
            return $path;
        });
    }

    private function ledgerKey(): string
    {
        $key=(string)config('app.key');
        if ($key==='') { throw new RuntimeException('Application key required for retention ledger'); }
        return $key;
    }

    private function readLedger(int $conference,string $document): array
    {
        $ledger=json_decode($document,true,flags:JSON_THROW_ON_ERROR);
        $payload=$ledger['payload']??'';
        if (!is_string($payload) || !hash_equals(hash_hmac('sha256',$payload,$this->ledgerKey()),(string)($ledger['signature']??''))) {
            throw new RuntimeException('Invalid retention ledger signature');
        }
        $data=json_decode($payload,true,flags:JSON_THROW_ON_ERROR);
        if (($data['conference']??null)!==$conference || !is_array($data['entries']??null)) { throw new RuntimeException('Invalid retention ledger scope'); }
        foreach ($data['entries'] as $entry) {
            if (!is_int($entry['id']??null) || $entry['id']<1 || !in_array($entry['kind']??null,
                ['paper_versions','final_paper_versions','reviews','review_comment_publications','author_review_responses','identity_audit','review_audit','decision_audit','registration_audit'],true)) {
                throw new RuntimeException('Invalid retention ledger entry');
            }
        }
        return $data['entries'];
    }

    private function delete(int $conference,string $kind,int $id): void
    {
        match($kind) {
            'paper_versions','final_paper_versions'=>$this->papers->delete($conference,$kind,$id),
            'reviews','review_comment_publications','author_review_responses'=>$this->reviews->delete($conference,$kind,$id),
            'identity_audit'=>$this->identity->deleteExpired($conference,$id),
            'review_audit'=>$this->reviewAudit->deleteExpired($conference,$id),
            'decision_audit'=>$this->decisionAudit->deleteExpired($conference,$id),
            'registration_audit'=>$this->registration->deleteExpired($conference,$id),
        };
    }
}
