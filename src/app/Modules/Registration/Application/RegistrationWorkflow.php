<?php

namespace App\Modules\Registration\Application;

use App\Modules\Conference\Contracts\RegistrationConference;
use App\Modules\Identity\Contracts\ConferencePermissions;
use App\Modules\Identity\Contracts\ScientificAccess;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class RegistrationWorkflow
{
    public function __construct(private RegistrationConference $conference,private ScientificAccess $accounts,
        private ConferencePermissions $permissions,private PaymentSimulator $simulator) {}

    public function settings(int $actor,int $conference,array $data): void
    {
        DB::transaction(function () use ($actor,$conference,$data): void {
            $this->conference->manage($actor,$conference);
            $current=$this->policy($conference);
            $opens=Carbon::parse($data['opens_at'])->utc();
            $closes=Carbon::parse($data['closes_at'])->utc();
            abort_unless($opens->lt($closes) && $data['capacity']>0 && $data['amount']>=0 && $data['reservation_minutes']>0,422);
            abort_if($data['capacity']<$this->occupied($conference),409);
            DB::table('registration_policies')->insert(['conference_id'=>$conference,'version'=>($current?->version??0)+1,
                'capacity'=>$data['capacity'],'amount'=>$data['amount'],'reservation_minutes'=>$data['reservation_minutes'],
                'opens_at'=>$opens,'closes_at'=>$closes,'actor_id'=>$actor,'created_at'=>now()]);
            $this->event($actor,$conference,'policy_changed');
        },3);
    }

    public function organizerPolicy(int $actor,int $conference): ?object
    {
        return DB::transaction(function () use ($actor,$conference): ?object {
            $this->conference->manage($actor,$conference);
            return $this->policy($conference);
        });
    }

    public function publicPolicy(int $conference): ?object
    {
        $this->conference->published($conference);
        return $this->policy($conference);
    }

    public function register(int $actor,int $conference,string $key): int
    {
        return DB::transaction(function () use ($actor,$conference,$key): int {
            $this->conference->published($conference,true);
            $this->accounts->lockActiveName($actor);
            $existing=DB::table('registrations')->where('conference_id',$conference)->where('user_id',$actor)->where('request_key',$key)->first();
            if ($existing) { return $existing->id; }
            $policy=$this->policy($conference);
            abort_unless($policy && now()->gte(Carbon::parse($policy->opens_at)) && now()->lt(Carbon::parse($policy->closes_at)),409);
            $this->expire($conference);
            abort_if(DB::table('registrations')->where('conference_id',$conference)->where('user_id',$actor)->whereIn('state',['pending','confirmed'])->exists(),409);
            abort_if($this->occupied($conference)>=$policy->capacity,409);
            $paid=$policy->amount>0;
            $expiry=$paid ? now()->addMinutes($policy->reservation_minutes) : null;
            $id=DB::table('registrations')->insertGetId(['conference_id'=>$conference,'user_id'=>$actor,'policy_id'=>$policy->id,
                'state'=>$paid?'pending':'confirmed','request_key'=>$key,'expires_at'=>$expiry,'created_at'=>now(),'updated_at'=>now()]);
            if ($paid) {
                DB::table('registration_payment_attempts')->insert(['conference_id'=>$conference,'registration_id'=>$id,
                    'reference'=>(string)Str::uuid(),'amount'=>$policy->amount,'expires_at'=>$expiry,'created_at'=>now()]);
            }
            $this->event($actor,$conference,$paid?'reserved':'registered_free');
            return $id;
        },3);
    }

    public function simulate(int $actor,int $conference,int $registration,string $outcome): void
    {
        $row=$this->owned($actor,$conference,$registration);
        abort_unless($row->attempt,404);
        $attempt=$row->attempt;
        $reference=$attempt->reference;
        $provider=$reference; // deterministic simulator reference for retried delivery
        $this->callback($reference,$attempt->amount,$provider,$outcome,$this->simulator->sign($reference,$attempt->amount,$provider,$outcome));
    }

    public function callback(string $reference,int $amount,string $provider,string $outcome,string $signature): void
    {
        abort_unless($this->simulator->verify($reference,$amount,$provider,$outcome,$signature),422);
        $scope=DB::table('registration_payment_attempts')->where('reference',$reference)->first(['id','conference_id']);
        abort_unless($scope,404);
        DB::transaction(function () use ($scope,$amount,$provider,$outcome): void {
            $conference=$scope->conference_id;
            $this->conference->published($conference,true);
            $attempt=DB::table('registration_payment_attempts')->where('conference_id',$conference)->where('id',$scope->id)->lockForUpdate()->first();
            abort_unless($attempt,404);
            abort_unless($attempt->amount===$amount,422);
            $registered=DB::table('registrations')->where('conference_id',$conference)->lockForUpdate()->find($attempt->registration_id);
            $prior=DB::table('registration_payments')->where('attempt_id',$attempt->id)->lockForUpdate()->first();
            if ($prior) {
                abort_unless($prior->provider_reference===$provider && $prior->amount===$amount,409);
                return;
            }
            abort_if(DB::table('registration_payments')->where('provider_reference',$provider)->exists(),409);
            $this->expire($conference);
            $registered=DB::table('registrations')->where('id',$registered->id)->lockForUpdate()->first();
            if ($outcome==='failure') {
                if ($registered->state==='pending') {
                    DB::table('registrations')->where('id',$registered->id)->update(['state'=>'failed','updated_at'=>now()]);
                    $this->event($registered->user_id,$conference,'payment_failed');
                }
                return;
            }
            $policy=$this->policy($conference);
            $valid=$registered->state==='pending' && now()->lt(Carbon::parse($attempt->expires_at)) && $policy && $this->occupied($conference)<=$policy->capacity;
            $payment=DB::table('registration_payments')->insertGetId(['conference_id'=>$conference,'attempt_id'=>$attempt->id,'provider_reference'=>$provider,
                'amount'=>$amount,'state'=>$valid?'confirmed':'late','received_at'=>now()]);
            if ($valid) {
                DB::table('registrations')->where('id',$registered->id)->update(['state'=>'confirmed','expires_at'=>null,'updated_at'=>now()]);
                DB::table('registration_receipts')->insert(['conference_id'=>$conference,'payment_id'=>$payment,'number'=>(string)Str::uuid(),'created_at'=>now()]);
            } else {
                $this->review($conference,$registered->id,'late_payment');
            }
            $this->event($registered->user_id,$conference,$valid?'payment_confirmed':'payment_late');
        },3);
    }

    public function cancel(int $actor,int $conference,int $registration): void
    {
        DB::transaction(function () use ($actor,$conference,$registration): void {
            $event=$this->conference->published($conference,true);
            $row=DB::table('registrations')->where('conference_id',$conference)->where('user_id',$actor)->lockForUpdate()->find($registration);
            abort_unless($row,404);
            if ($row->state==='cancelled') { return; }
            abort_unless($event['starts_at'] && now()->lt($event['starts_at']) && in_array($row->state,['pending','confirmed'],true),409);
            $this->expire($conference);
            $row=DB::table('registrations')->where('id',$registration)->first();
            abort_unless(in_array($row->state,['pending','confirmed'],true),409);
            DB::table('registrations')->where('id',$registration)->update(['state'=>'cancelled','updated_at'=>now()]);
            if (DB::table('registration_payment_attempts')->join('registration_payments','registration_payments.attempt_id','=','registration_payment_attempts.id')->where('registration_id',$registration)->exists()) {
                $this->review($conference,$registration,'cancelled_paid');
            }
            $this->event($actor,$conference,'cancelled');
        },3);
    }

    public function owned(int $actor,int $conference,int $registration): object
    {
        $row=DB::table('registrations')->where('conference_id',$conference)->where('user_id',$actor)->find($registration);
        abort_unless($row,404);
        if ($row->state==='pending' && Carbon::parse($row->expires_at)->lte(now())) { $row->state='expired'; }
        $row->attempt=DB::table('registration_payment_attempts')->where('registration_id',$registration)->first();
        $row->receipt=$row->attempt ? DB::table('registration_receipts')->join('registration_payments','registration_payments.id','=','registration_receipts.payment_id')->where('attempt_id',$row->attempt->id)->first(['number']) : null;
        return $row;
    }

    public function mine(int $actor,int $conference): array
    {
        return DB::table('registrations')->where('conference_id',$conference)->where('user_id',$actor)->orderByDesc('id')->pluck('id')->map(fn($id)=>$this->owned($actor,$conference,$id))->all();
    }

    public function financialConferences(int $actor): array
    {
        return $this->conference->publishedList($this->permissions->conferences($actor,'finance'));
    }

    public function finance(int $actor,int $conference): array
    {
        abort_unless($this->permissions->has($actor,$conference,'finance'),404);
        $payments=DB::table('registration_payments')->where('conference_id',$conference)->get(['provider_reference','amount','state','received_at']);
        return ['payments'=>$payments,'total'=>$payments->sum('amount'),'confirmed'=>$payments->where('state','confirmed')->sum('amount'),
            'attempts'=>DB::table('registration_payment_attempts as a')->join('registrations as r','r.id','=','a.registration_id')->where('a.conference_id',$conference)->get(['a.reference','a.amount','r.state']),
            'reviews'=>DB::table('registration_financial_reviews')->where('conference_id',$conference)->get(['registration_id','reason','created_at'])];
    }

    private function policy(int $conference): ?object
    { return DB::table('registration_policies')->where('conference_id',$conference)->orderByDesc('version')->first(); }
    private function occupied(int $conference): int
    { return DB::table('registrations')->where('conference_id',$conference)->where(fn($q)=>$q->where('state','confirmed')->orWhere(fn($q)=>$q->where('state','pending')->where('expires_at','>',now())))->count(); }
    private function expire(int $conference): void
    { DB::table('registrations')->where('conference_id',$conference)->where('state','pending')->where('expires_at','<=',now())->update(['state'=>'expired','updated_at'=>now()]); }
    private function review(int $conference,int $registration,string $reason): void
    { DB::table('registration_financial_reviews')->insertOrIgnore(['conference_id'=>$conference,'registration_id'=>$registration,'reason'=>$reason,'created_at'=>now()]); }
    private function event(int $actor,int $conference,string $operation): void
    { DB::table('registration_events')->insert(['actor_id'=>$actor,'conference_id'=>$conference,'operation'=>$operation,'created_at'=>now()]); }
}
