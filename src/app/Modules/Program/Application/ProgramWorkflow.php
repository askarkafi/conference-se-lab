<?php

namespace App\Modules\Program\Application;

use App\Modules\Conference\Contracts\ProgramConference;
use App\Modules\Decision\Contracts\ProgramAcceptance;
use App\Modules\Identity\Contracts\ConferencePermissions;
use App\Modules\Identity\Contracts\ProgramPresenter;
use App\Modules\Identity\Contracts\ScientificAccess;
use App\Modules\Notification\Contracts\ProgramNotices;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class ProgramWorkflow
{
    public function __construct(private ProgramConference $conference, private ProgramAcceptance $acceptance,
        private ProgramPresenter $presenter, private ScientificAccess $science, private ConferencePermissions $permissions,
        private ProgramNotices $notices) {}

    public function workspace(int $actor, int $conference): array
    {
        return DB::transaction(function () use ($actor,$conference): array {
            [$policy,$organizer] = $this->access($actor,$conference,true);
            $presentations=$this->presentations($conference)->orderBy('id')->lockForUpdate()->get();
            return ['conference'=>$policy,'organizer'=>$organizer,'venues'=>$this->venues($conference)->orderBy('name')->lockForUpdate()->get(),
                'sessions'=>$this->sessions($conference)->orderBy('starts_at')->orderBy('id')->lockForUpdate()->get(),
                'presentations'=>$presentations,'presenterNames'=>$this->presenter->displayNames($presentations->pluck('presenter_id')->all()),
                'papers'=>$this->acceptance->accepted($conference),'latest'=>$this->latest($conference,true),
                'noticeSummary'=>$organizer ? $this->notices->summary($conference) : []];
        }, 3);
    }

    public function venue(int $actor, int $conference, string $name): void
    {
        DB::transaction(function () use ($actor,$conference,$name): void {
            $this->access($actor,$conference);
            if ($this->venues($conference)->where('name',$name)->lockForUpdate()->first()) { return; }
            DB::table('program_venues')->insert(['conference_id'=>$conference,'name'=>$name]);
            $this->event($actor,$conference,'program_venue_created');
        }, 3);
    }

    public function session(int $actor, int $conference, ?int $session, array $data): void
    {
        DB::transaction(function () use ($actor,$conference,$session,$data): void {
            [$policy] = $this->access($actor,$conference);
            $this->required($this->venues($conference),$data['venue_id']);
            if ($session !== null) { $this->required($this->sessions($conference),$session); }
            [$start,$end] = $this->conference->sessionRange($policy,$data['starts_at'],$data['ends_at']);
            $this->withinEvent($policy,$start,$end);
            $this->assertVenueFree($conference,$data['venue_id'],$start,$end,$session);
            if ($session !== null) {
                $presentations=$this->presentations($conference)->where('session_id',$session)->orderBy('presenter_id')->lockForUpdate()->get();
                foreach ($presentations as $presentation) { $this->presenter->lock($presentation->presenter_id); }
                foreach ($presentations as $presentation) {
                    $this->assertPresenterFree($presentation->presenter_id,$start,$end,$session);
                }
            }
            $values = ['venue_id'=>$data['venue_id'],'title'=>$data['title'],'starts_at'=>$start,'ends_at'=>$end];
            if ($session === null) {
                DB::table('program_sessions')->insert($values+['conference_id'=>$conference]);
            } else {
                $this->sessions($conference)->where('id',$session)->update($values);
            }
            $this->event($actor,$conference,'program_session_saved');
        }, 3);
    }

    public function removeSession(int $actor, int $conference, int $session): void
    {
        DB::transaction(function () use ($actor,$conference,$session): void {
            $this->access($actor,$conference);
            $this->required($this->sessions($conference),$session);
            abort_if($this->presentations($conference)->where('session_id',$session)->lockForUpdate()->first(),409,__('program.remove_presentations_first'));
            $this->sessions($conference)->where('id',$session)->delete();
            $this->event($actor,$conference,'program_session_removed');
        }, 3);
    }

    public function assign(int $actor, int $conference, int $session, int $paper, string $email): void
    {
        DB::transaction(function () use ($actor,$conference,$session,$paper,$email): void {
            $this->access($actor,$conference,true);
            $slot=$this->required($this->sessions($conference),$session);
            $this->acceptance->paper($conference,$paper);
            $presenter=$this->presenter->byEmail($email);
            $existing=$this->presentations($conference)->where('paper_id',$paper)->lockForUpdate()->first();
            if ($existing && $existing->session_id===$session && $existing->presenter_id===$presenter['id']) { return; }
            abort_if($existing,409,__('program.paper_assigned'));
            $this->assertPresenterFree($presenter['id'],$slot->starts_at,$slot->ends_at);
            DB::table('program_presentations')->insert(['conference_id'=>$conference,'session_id'=>$session,
                'paper_id'=>$paper,'presenter_id'=>$presenter['id']]);
            $this->event($actor,$conference,'program_presentation_added');
        }, 3);
    }

    public function removePresentation(int $actor, int $conference, int $presentation): void
    {
        DB::transaction(function () use ($actor,$conference,$presentation): void {
            $this->access($actor,$conference,true);
            $this->required($this->presentations($conference),$presentation);
            $this->presentations($conference)->where('id',$presentation)->delete();
            $this->event($actor,$conference,'program_presentation_removed');
        }, 3);
    }

    public function publish(int $actor, int $conference): int
    {
        return DB::transaction(function () use ($actor,$conference): int {
            [$policy] = $this->access($actor,$conference);
            $sessions = $this->sessions($conference)->orderBy('starts_at')->orderBy('id')->lockForUpdate()->get();
            abort_if($sessions->isEmpty(),409,__('program.empty'));
            $venues=$this->venues($conference)->lockForUpdate()->pluck('name','id');
            $presenters=$this->presentations($conference)->orderBy('presenter_id')->lockForUpdate()->pluck('presenter_id')->unique();
            foreach ($presenters as $presenter) { $this->presenter->lock($presenter); }
            $items=[]; $recipients=[];
            foreach ($sessions as $session) {
                $this->withinEvent($policy,$session->starts_at,$session->ends_at);
                $this->assertVenueFree($conference,$session->venue_id,$session->starts_at,$session->ends_at,$session->id);
                $talks=[];
                foreach ($this->presentations($conference)->where('session_id',$session->id)->orderBy('id')->lockForUpdate()->get() as $presentation) {
                    $this->assertPresenterFree($presentation->presenter_id,$session->starts_at,$session->ends_at,$session->id,$presentation->id);
                    $paper=$this->acceptance->paper($conference,$presentation->paper_id);
                    $talks[]=['title'=>$paper['title'],'presenter'=>$this->presenter->name($presentation->presenter_id)];
                    $recipients[]=$paper['author_id']; $recipients[]=$presentation->presenter_id;
                }
                $items[]=['title'=>$session->title,'venue'=>$venues[$session->venue_id], 'start'=>$session->starts_at,
                    'end'=>$session->ends_at,'presentations'=>$talks];
            }
            $snapshot=['title'=>$policy['title'],'timezone'=>$policy['timezone'],'sessions'=>$items];
            $recipients=array_values(array_unique($recipients)); sort($recipients);
            $previous=$this->latest($conference,true);
            $oldRecipients=$previous ? json_decode($previous->recipient_ids,true,512,JSON_THROW_ON_ERROR) : [];
            if ($previous && json_decode($previous->snapshot,true,512,JSON_THROW_ON_ERROR)===$snapshot && $oldRecipients===$recipients) {
                return $previous->version;
            }
            $version=($previous?->version ?? 0)+1;
            $id=DB::table('program_publications')->insertGetId(['conference_id'=>$conference,'version'=>$version,
                'snapshot'=>json_encode($snapshot,JSON_THROW_ON_ERROR),'recipient_ids'=>json_encode($recipients,JSON_THROW_ON_ERROR),
                'actor_id'=>$actor,'published_at'=>now()]);
            $this->notices->enqueue($conference,$id,$version,array_merge($recipients,$oldRecipients));
            $this->event($actor,$conference,'program_published');
            return $version;
        }, 3);
    }

    public function retryNotices(int $actor,int $conference,int $publication): void
    {
        DB::transaction(function () use ($actor,$conference,$publication): void {
            $this->access($actor,$conference);
            $this->required(DB::table('program_publications')->where('conference_id',$conference),$publication);
            $this->notices->retry($conference,$publication);
            $this->event($actor,$conference,'program_notice_retry');
        },3);
    }

    public function publicProgram(int $conference): array
    {
        $this->conference->published($conference);
        $publication=$this->latest($conference);
        abort_unless($publication,404);
        return ['version'=>$publication->version,'snapshot'=>json_decode($publication->snapshot,true,512,JSON_THROW_ON_ERROR)];
    }

    private function access(int $actor,int $conference,bool $scientific = false): array
    {
        $organizer=$this->conference->organizer($actor,$conference);
        $policy=$this->conference->published($conference,true);
        if (!$organizer && $scientific) {
            $this->science->lockActiveName($actor);
            abort_unless($this->science->scopes($actor,$conference,true)->containsStrict(null),404);
        } else { abort_unless($organizer,404); }
        return [$policy,$organizer];
    }

    private function withinEvent(array $policy,string $start,string $end): void
    {
        if ($start < $policy['start'] || $end > $policy['end'] || $start >= $end) {
            throw ValidationException::withMessages(['ends_at'=>__('program.outside_event')]);
        }
    }

    private function assertVenueFree(int $conference,int $venue,string $start,string $end,?int $exclude): void
    {
        $query=$this->sessions($conference)->where('venue_id',$venue)->where('starts_at','<',$end)->where('ends_at','>',$start);
        if ($exclude!==null) { $query->where('id','<>',$exclude); }
        if ($query->lockForUpdate()->first()) {
            throw ValidationException::withMessages(['venue_id'=>__('program.venue_conflict')]);
        }
    }

    private function assertPresenterFree(int $presenter,string $start,string $end,?int $excludeSession=null,?int $excludePresentation=null): void
    {
        $query=DB::table('program_presentations as p')->join('program_sessions as s',function ($join): void {
            $join->on('s.id','=','p.session_id')->on('s.conference_id','=','p.conference_id');
        })->where('p.presenter_id',$presenter)->where('s.starts_at','<',$end)->where('s.ends_at','>',$start);
        if ($excludePresentation!==null) { $query->where('p.id','<>',$excludePresentation); }
        elseif ($excludeSession!==null) { $query->where('s.id','<>',$excludeSession); }
        if ($query->lockForUpdate()->first(['p.id'])) {
            throw ValidationException::withMessages(['presenter_email'=>__('program.presenter_conflict')]);
        }
    }

    private function venues(int $conference) { return DB::table('program_venues')->where('conference_id',$conference); }
    private function sessions(int $conference) { return DB::table('program_sessions')->where('conference_id',$conference); }
    private function presentations(int $conference) { return DB::table('program_presentations')->where('conference_id',$conference); }
    private function latest(int $conference,bool $locked=false): ?object
    {
        $query=DB::table('program_publications')->where('conference_id',$conference)->orderByDesc('version');
        return ($locked ? $query->lockForUpdate() : $query)->first();
    }
    private function required(\Illuminate\Database\Query\Builder $query,int $id): object
    {
        $record=$query->where('id',$id)->lockForUpdate()->first();
        abort_unless($record,404);
        return $record;
    }
    private function event(int $actor,int $conference,string $operation): void { $this->permissions->audit($actor,$conference,$operation,'success'); }
}
