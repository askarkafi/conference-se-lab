<?php

namespace Tests\Feature;

use App\Modules\Conference\Application\ConferenceManagement;
use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Infrastructure\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

final class ProgramTest extends TestCase
{
    use RefreshDatabase;
    private User $organizer;
    private User $presenter;
    private User $other;
    private Conference $conference;
    private string $url;

    protected function beforeRefreshingDatabase(): void
    {
        $connection=DB::connection();
        if ($connection->getDatabaseName()!=='conferencese_test' ||
            !in_array($connection->getConfig('host'),['localhost','127.0.0.1'],true) ||
            !str_contains((string)$connection->getPdo()->getAttribute(\PDO::ATTR_SERVER_VERSION),'MariaDB')) {
            throw new LogicException('Run product tests only against the dedicated local MariaDB conferencese_test database.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        $this->organizer=User::where('email','organizer.a@example.test')->sole();
        $this->presenter=User::where('email','member@example.test')->sole();
        $this->other=User::where('email','organizer.b@example.test')->sole();
        $this->conference=Conference::where('created_by',$this->organizer->id)->sole();
        $this->publishConference($this->conference);
        $this->url='/en/conferences/'.$this->conference->id.'/program';
        $this->actingAs($this->organizer);
    }

    public function test_adjacent_sessions_allowed_and_overlapping_or_outside_sessions_rejected(): void
    {
        $venue=$this->venue('Hall A');
        $this->slot($venue,'First','09:00','10:00');
        $this->slot($venue,'Second','10:00','11:00');
        $this->postJson($this->url.'/sessions',$this->slotData($venue,'Overlap','09:59','10:30'))->assertUnprocessable()->assertJsonValidationErrors('venue_id');
        $this->postJson($this->url.'/sessions',$this->slotData($venue,'Before','08:00','09:30'))->assertUnprocessable()->assertJsonValidationErrors('ends_at');
        $this->postJson($this->url.'/sessions',$this->slotData($venue,'Reverse','12:00','11:00'))->assertUnprocessable();
        $this->assertDatabaseCount('program_sessions',2);
        $this->assertDatabaseHas('program_sessions',['title'=>'First','starts_at'=>'2027-02-01 05:30:00','ends_at'=>'2027-02-01 06:30:00']);
        $this->get($this->url)->assertOk()->assertSee('Hall A');
        $this->actingAs($this->other)->get($this->url)->assertNotFound();
        $this->postJson($this->url.'/venues',['name'=>'Unauthorized'])->assertNotFound();
    }

    public function test_presenter_conflict_published_acceptance_and_scope(): void
    {
        $a=$this->venue('A'); $b=$this->venue('B');
        $first=$this->slot($a,'First','09:00','10:00');
        $second=$this->slot($b,'Concurrent','09:30','10:30');
        $third=$this->slot($a,'Adjacent','10:00','11:00');
        $p1=$this->paper('Accepted first','accepted'); $p2=$this->paper('Accepted second','accepted');
        $p3=$this->paper('Rejected','rejected'); $internal=$this->paper('Internal only','accepted',false);
        $this->assign($first,$p1,$this->presenter)->assertStatus(303);
        $this->assign($first,$p1,$this->presenter)->assertStatus(303);
        $this->assign($second,$p2,$this->presenter)->assertUnprocessable()->assertJsonValidationErrors('presenter_email');
        $this->assign($third,$p3,$this->presenter)->assertConflict();
        $this->assign($third,$internal,$this->presenter)->assertConflict();
        $this->assign($third,$p2,$this->presenter)->assertStatus(303);
        $this->putJson($this->url.'/sessions/'.$third,$this->slotData($b,'Conflict edit','09:15','09:25'))->assertUnprocessable()->assertJsonValidationErrors('presenter_email');
        $this->assertDatabaseCount('program_presentations',2);
        $this->deleteJson($this->url.'/sessions/'.$first)->assertConflict();
        $otherConference=Conference::where('created_by',$this->other->id)->sole();$this->publishConference($otherConference);
        $otherUrl='/en/conferences/'.$otherConference->id.'/program';
        $this->actingAs($this->other)->postJson($otherUrl.'/sessions',$this->slotData($a,'Foreign','10:00','11:00'))->assertNotFound();
        $this->postJson($this->url.'/sessions/'.$first.'/presentations',['paper_id'=>$p2,'presenter_email'=>$this->other->email])->assertNotFound();
        DB::table('conference_scientific_roles')->insert(['conference_id'=>$this->conference->id,'user_id'=>$this->other->id]);
        $this->get($this->url)->assertOk();
        $this->postJson($this->url.'/publication')->assertNotFound();
    }

    public function test_public_snapshot_changes_only_on_publication_and_notices_are_unique(): void
    {
        $venue=$this->venue('Room one'); $session=$this->slot($venue,'Original session','09:00','10:00');
        $paper=$this->paper('Published article','accepted');
        $public='/en/events/'.$this->conference->id.'/program';
        $this->get($public)->assertNotFound();
        $this->assign($session,$paper,$this->presenter)->assertStatus(303);
        $this->post($this->url.'/publication')->assertStatus(303);
        $this->post($this->url.'/publication')->assertStatus(303);
        $this->assertDatabaseCount('program_publications',1);
        $this->assertDatabaseCount('program_notifications',1);
        $this->assertDatabaseCount('jobs',1);
        $job=Queue::connection('database')->pop(); self::assertNotNull($job);$job->fire();$job->delete();
        $this->actingAs($this->presenter)->get('/en/notifications')->assertSee('Scientific program updated');
        $this->actingAs($this->other)->get('/en/notifications')->assertDontSee('Scientific program updated');
        $this->get($public)->assertOk()->assertSee('Original session')->assertSee('Published article')->assertDontSee('Private decision reason')->assertDontSee($this->presenter->email);
        $this->get('/fa/events/'.$this->conference->id.'/program')->assertOk()->assertSee('Original session')->assertSee('dir="rtl"',false);
        $this->actingAs($this->organizer)->put($this->url.'/sessions/'.$session,$this->slotData($venue,'Revised session','10:00','11:00'))->assertStatus(303);
        $this->get($public)->assertSee('Original session')->assertDontSee('Revised session');
        $this->post($this->url.'/publication')->assertStatus(303);
        $this->get($public)->assertSee('Revised session')->assertDontSee('Original session');
        $this->assertDatabaseCount('program_publications',2);
        $this->assertDatabaseCount('program_notifications',2);
        $this->assertDatabaseHas('identity_audit_events',['operation'=>'program_published','conference_id'=>$this->conference->id]);
    }

    public function test_publication_rechecks_current_decision_and_preserves_previous_snapshot(): void
    {
        $venue=$this->venue('A'); $session=$this->slot($venue,'Initial','09:00','10:00');
        $paper=$this->paper('First','accepted');
        $this->assign($session,$paper,$this->presenter)->assertStatus(303);
        $this->post($this->url.'/publication')->assertStatus(303);
        DB::table('papers')->where('id',$paper)->update(['status'=>'rejected']);
        $this->put($this->url.'/sessions/'.$session,$this->slotData($venue,'Changed','10:00','11:00'))->assertStatus(303);
        $this->postJson($this->url.'/publication')->assertConflict();
        $this->get('/en/events/'.$this->conference->id.'/program')->assertSee('Initial')->assertDontSee('Changed');
        $this->assertDatabaseCount('program_publications',1);
    }

    public function test_account_cannot_be_double_booked_across_conferences_without_disclosing_other_program(): void
    {
        $venue=$this->venue('Private hall A');$first=$this->slot($venue,'Private conference A session','09:00','10:00');
        $paper=$this->paper('Accepted A','accepted');$this->assign($first,$paper,$this->presenter)->assertStatus(303);
        $firstConference=$this->conference;
        $this->conference=Conference::where('created_by',$this->other->id)->sole();
        $this->publishConference($this->conference,'UTC');
        $this->url='/en/conferences/'.$this->conference->id.'/program';
        // Both conferences have UTC-equivalent event times, but display different local timezones.
        $this->actingAs($this->other);
        $venue=$this->venue('Hall B');$second=$this->slot($venue,'B session','05:30','06:30');
        $secondPaper=$this->paper('Accepted B','accepted');
        $this->assign($second,$secondPaper,$this->presenter)->assertUnprocessable()
            ->assertJsonValidationErrors('presenter_email')->assertDontSee('Private hall A')->assertDontSee('Private conference A session');
        $this->put($this->url.'/sessions/'.$second,$this->slotData($venue,'B adjacent','06:30','07:30'))->assertStatus(303);
        $this->assign($second,$secondPaper,$this->presenter)->assertStatus(303);
        $this->putJson($this->url.'/sessions/'.$second,$this->slotData($venue,'B overlapping','06:00','07:00'))->assertUnprocessable()->assertJsonValidationErrors('presenter_email');
        $this->get('/en/conferences/'.$firstConference->id.'/program')->assertNotFound();
        $this->assertDatabaseCount('program_presentations',2);
    }

    public function test_failed_program_notice_is_visible_and_retry_does_not_duplicate_publication(): void
    {
        $venue=$this->venue('A');$session=$this->slot($venue,'Notice session','09:00','10:00');
        $paper=$this->paper('Accepted','accepted');$this->assign($session,$paper,$this->presenter)->assertStatus(303);
        $this->post($this->url.'/publication')->assertStatus(303);
        $publication=DB::table('program_publications')->sole();$notice=DB::table('program_notifications')->sole();
        $delivery=$this->mock(\App\Modules\Notification\Application\InboxDelivery::class);
        $error=new \RuntimeException('Synthetic program delivery failure');
        $delivery->shouldReceive('deliverProgram')->once()->with($notice->id)->andThrow($error);
        $job=Queue::connection('database')->pop(); self::assertNotNull($job);
        try { $job->fire(); self::fail('Expected program delivery failure'); }
        catch (\RuntimeException $failure) { self::assertSame($error,$failure); $job->fail($failure); }
        $this->assertDatabaseHas('program_notifications',['id'=>$notice->id,'state'=>'failed']);
        $this->get($this->url)->assertOk()->assertSee('Retry failed notices');
        $this->get('/en/events/'.$this->conference->id.'/program')->assertSee('Notice session');
        $retry=$this->url.'/publications/'.$publication->id.'/notices/retry';
        $this->actingAs($this->other)->postJson($retry)->assertNotFound();
        $this->app->forgetInstance(\App\Modules\Notification\Application\InboxDelivery::class);
        $this->app->instance(\App\Modules\Notification\Application\InboxDelivery::class,new \App\Modules\Notification\Application\InboxDelivery());
        $this->actingAs($this->organizer)->post($retry)->assertStatus(303);
        $this->post($retry)->assertStatus(303);
        $this->assertDatabaseCount('program_publications',1);
        $this->assertDatabaseCount('program_notifications',1);
        $this->assertDatabaseCount('jobs',1);
        $job=Queue::connection('database')->pop(); self::assertNotNull($job);$job->fire();$job->delete();
        $this->assertDatabaseHas('program_notifications',['id'=>$notice->id,'state'=>'delivered']);
        $this->actingAs($this->presenter)->get('/en/notifications')->assertSee('Scientific program updated');
    }

    private function publishConference(Conference $conference,string $timezone='Asia/Tehran'): void
    {
        $service=app(ConferenceManagement::class);
        $service->settings($conference->created_by,$conference->id,['title'=>$conference->title,'timezone'=>$timezone,
            'call_text'=>'Synthetic call','contact_email'=>'conference@example.test','event_start'=>$timezone==='UTC'?'2027-02-01T05:30':'2027-02-01T09:00',
            'event_end'=>$timezone==='UTC'?'2027-02-02T05:30':'2027-02-02T09:00']);
        $service->track($conference->created_by,$conference->id,null,['title'=>'Track A']);
        $service->schedule($conference->created_by,$conference->id,['submission_start'=>'2027-01-01T09:00','submission_end'=>'2027-01-10T17:00','review_start'=>'2027-01-01T09:00','review_end'=>'2027-01-10T17:00']);
        $service->publish($conference->created_by,$conference->id);
    }
    private function venue(string $name): int
    {
        $this->post($this->url.'/venues',['name'=>$name])->assertStatus(303);
        return DB::table('program_venues')->where('name',$name)->value('id');
    }
    private function slotData(int $venue,string $title,string $start,string $end): array
    { return ['venue_id'=>$venue,'title'=>$title,'starts_at'=>'2027-02-01T'.$start,'ends_at'=>'2027-02-01T'.$end]; }
    private function slot(int $venue,string $title,string $start,string $end): int
    {
        $this->post($this->url.'/sessions',$this->slotData($venue,$title,$start,$end))->assertStatus(303);
        return DB::table('program_sessions')->where('title',$title)->value('id');
    }
    private function assign(int $session,int $paper,User $presenter)
    { return $this->postJson($this->url.'/sessions/'.$session.'/presentations',['paper_id'=>$paper,'presenter_email'=>$presenter->email]); }
    private function paper(string $title,string $outcome,bool $published=true): int
    {
        $conference=$this->conference->id;$policy=$this->conference->publication()->sole()->policy_version_id;
        $paper=DB::table('papers')->insertGetId(['conference_id'=>$conference,'track_id'=>$this->conference->tracks()->sole()->id,
            'corresponding_id'=>$this->presenter->id,'status'=>$published?$outcome:'decision_pending','request_key'=>(string)Str::uuid(),'request_fingerprint'=>str_repeat('a',64),'created_at'=>now(),'updated_at'=>now()]);
        DB::table('paper_versions')->insert(['conference_id'=>$conference,'paper_id'=>$paper,'policy_version_id'=>$policy,'number'=>1,'request_key'=>(string)Str::uuid(),
            'request_fingerprint'=>str_repeat('a',64),'title'=>$title,'abstract'=>'Synthetic abstract','private_path'=>'synthetic/'.$paper,'bytes'=>1,'file_sha256'=>str_repeat('a',64),
            'metadata_flags'=>'[]','anonymous_confirmed_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        $decision=DB::table('scientific_decisions')->insertGetId(['conference_id'=>$conference,'paper_id'=>$paper,'actor_id'=>$this->organizer->id,
            'policy_version_id'=>$policy,'outcome'=>$outcome,'reason'=>'Private decision reason','created_at'=>now(),'updated_at'=>now()]);
        if ($published) { DB::table('decision_publications')->insert(['conference_id'=>$conference,'decision_id'=>$decision,'version'=>1,'actor_id'=>$this->organizer->id,
            'policy_version_id'=>$policy,'outcome'=>$outcome,'reason'=>'Private decision reason','valid_reviews'=>2,'published_at'=>now()]); }
        return $paper;
    }
}
