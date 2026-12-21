<?php

namespace Tests\Feature;

use App\Modules\Conference\Application\ConferenceManagement;
use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Infrastructure\User;
use App\Modules\Review\Application\ReviewWorkflow;
use App\Modules\Identity\Contracts\ConferencePermissions;
use App\Modules\Submission\Contracts\AssignmentCandidate;
use App\Modules\Submission\Infrastructure\Paper;
use App\Modules\Submission\Infrastructure\PaperVersion;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LogicException;
use RuntimeException;
use Tests\TestCase;

final class AccessAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $author;
    private User $chair;
    private User $other;
    private Conference $conference;
    private int $track;
    private array $uploads = [];

    protected function beforeRefreshingDatabase(): void
    {
        $connection = DB::connection();
        if ($connection->getDatabaseName() !== 'conferencese_test' ||
            ! in_array($connection->getConfig('host'), ['localhost', '127.0.0.1'], true) ||
            ! str_contains((string) $connection->getPdo()->getAttribute(\PDO::ATTR_SERVER_VERSION), 'MariaDB')) {
            throw new LogicException('Run product tests only against the dedicated local MariaDB conferencese_test database.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('papers');
        $this->seed(DatabaseSeeder::class);
        $this->author = User::where('email', 'member@example.test')->sole();
        $this->chair = User::where('email', 'organizer.a@example.test')->sole();
        $this->other = User::where('email', 'organizer.b@example.test')->sole();
        $this->conference = Conference::where('created_by', $this->chair->id)->sole();
        $this->track = $this->publish($this->conference);
        DB::table('conference_scientific_roles')->insert([
            'conference_id' => $this->conference->id, 'user_id' => $this->chair->id,
        ]);
        $this->travelTo(Carbon::parse('2027-01-02T05:30:00Z'));
    }

    public function test_delegation_is_scoped_and_audited(): void
    {
        $permissions=app(ConferencePermissions::class);
        $permissions->provision($this->other->id,$this->conference->id,$this->chair->id,'delegate');
        $url='/en/conferences/'.$this->conference->id.'/access';
        $data=['user_id'=>$this->other->id,'track_id'=>$this->track,'action'=>'grant'];
        $this->actingAs($this->author)->post($url,$data)->assertNotFound();
        $this->actingAs($this->chair)->post($url,[...$data,'user_id'=>$this->chair->id])->assertNotFound();
        $other=Conference::where('created_by',$this->other->id)->sole();
        $otherTrack=$this->publish($other);
        $this->post($url,[...$data,'track_id'=>$otherTrack])->assertNotFound();
        $this->post('/en/conferences/'.$other->id.'/access',$data)->assertNotFound();
        $this->post($url,$data)->assertStatus(303);
        $this->assertDatabaseHas('conference_scientific_roles',['conference_id'=>$this->conference->id,'user_id'=>$this->other->id,'track_id'=>$this->track]);
        $this->assertDatabaseHas('identity_audit_events',['conference_id'=>$this->conference->id,'actor_id'=>$this->chair->id,'operation'=>'scientific_role_granted']);
        $this->get($url)->assertOk();
        $service=app(ConferenceManagement::class);
        $service->track($this->chair->id,$this->conference->id,null,['title'=>'Second track']);
        $service->publish($this->chair->id,$this->conference->id);
        $secondTrack=$this->conference->tracks()->where('title','Second track')->sole()->id;
        $ownPaper=$this->actingAs($this->author)->submit(['title'=>'Allowed track paper']);
        $forbiddenPaper=$this->submit(['title'=>'Forbidden track paper','track_id'=>$secondTrack]);
        $queue='/en/events/'.$this->conference->id.'/screening';
        $this->actingAs($this->other)->get($queue)->assertOk()->assertSee('Allowed track paper')->assertDontSee('Forbidden track paper');
        $this->get($queue.'/'.$forbiddenPaper->id)->assertNotFound();
        $this->actingAs($this->chair)->post($url,[...$data,'action'=>'revoke'])->assertStatus(303);
        $this->assertDatabaseHas('identity_audit_events',['operation'=>'scientific_role_revoked','subject_id'=>$this->other->id]);
        $this->actingAs($this->other)->get($queue.'/'.$ownPaper->id)->assertNotFound();
        $this->actingAs($this->chair);
        $this->post($url.'/reviewer',['user_id'=>$this->other->id,'capacity'=>2])->assertStatus(303);
        $this->from($url)->post($url.'/reviewer',['user_id'=>$this->other->id,'capacity'=>3])->assertRedirect($url)->assertSessionHasErrorsIn('reviewerGrant',['reason']);
        $this->get($url)->assertOk()->assertSee(__('reviews.capacity_reason_required'));
        $this->post($url.'/reviewer',['user_id'=>$this->other->id,'capacity'=>3,'reason'=>'Capacity change'])->assertStatus(303);
        $membership=DB::table('conference_reviewers')->where('conference_id',$this->conference->id)->where('user_id',$this->other->id)->sole();
        $this->assertDatabaseHas('review_events',['operation'=>'reviewer_granted','conference_id'=>$this->conference->id]);
        $this->post($url.'/reviewer/'.$membership->id.'/revoke')->assertStatus(303);
        $this->assertNotNull(DB::table('conference_reviewers')->find($membership->id)->revoked_at);
    }

    public function test_audit_and_personal_export_are_scoped_minimal_and_recorded(): void
    {
        $permissions=app(ConferencePermissions::class);
        foreach (['audit','export'] as $permission) { $permissions->provision($this->other->id,$this->conference->id,$this->chair->id,$permission); }
        $paper=$this->actingAs($this->author)->submit(['coauthors'=>"=SUM(1,2)"]);
        $other=Conference::where('created_by',$this->other->id)->sole();
        $otherTrack=$this->publish($other);
        $this->post('/en/events/'.$other->id.'/papers',$this->payload(['coauthors'=>'Foreign conference author','track_id'=>$otherTrack]))->assertStatus(303);
        $url='/en/conferences/'.$this->conference->id.'/audit';
        $this->get($url)->assertNotFound();
        $data=['fields'=>['paper_id','name'],'purpose'=>'data_owner_request'];
        $this->post($url.'/export',$data)->assertNotFound();
        $this->assertDatabaseHas('identity_audit_events',['operation'=>'personal_export','result'=>'denied']);
        $this->actingAs($this->chair)->get($url)->assertOk()->assertDontSee('Research abstract')->assertDontSee('LocalDemo!051');
        $this->post($url.'/export',[...$data,'fields'=>['password']])->assertNotFound();
        $this->post($url.'/export',$data)->assertOk()->assertHeader('Content-Type','text/csv; charset=UTF-8')->assertSee("'=SUM(1,2)",false)->assertDontSee('Research abstract')->assertDontSee('Foreign conference author');
        $this->assertDatabaseHas('identity_audit_events',['operation'=>'personal_export_data_owner_request','result'=>'success']);
        $other=Conference::where('created_by',$this->other->id)->sole();
        $this->post('/en/conferences/'.$other->id.'/audit/export',$data)->assertNotFound();
        $this->actingAs($this->author)->delete($url)->assertMethodNotAllowed();
    }

    public function test_retention_eligibility_scoped_removal_and_restore_replay(): void
    {
        $permission=app(ConferencePermissions::class);
        $permission->provision($this->other->id,$this->conference->id,$this->chair->id,'retention');
        $paper=$this->actingAs($this->author)->submit();
        $version=$paper->currentVersion;
        app(\App\Modules\Submission\Application\PaperWorkflow::class)->screen($this->chair->id,$this->conference->id,$paper->id,['version_id'=>$version->id,'outcome'=>'pass']);
        $review=app(ReviewWorkflow::class);
        $member=$review->grant($this->chair->id,$this->conference->id,$this->other->id,2);
        $review->assess($this->chair->id,$this->conference->id,$paper->id,$member,['outcome'=>'clear','reason'=>'Synthetic checks',
            'identity_checked'=>true,'affiliation_checked'=>true,'collaboration_checked'=>true,'identity_relation'=>'distinct','affiliation_relation'=>'distinct','collaboration_relation'=>'none']);
        $assignment=$review->invite($this->chair->id,$this->conference->id,$paper->id,$member,'2027-01-04T00:00:00Z');
        $review->respond($this->other->id,$assignment,true);
        $review->submit($this->other->id,$assignment,['quality'=>4,'originality'=>4,'comment'=>'Expired private review text']);
        $original=Storage::disk('papers')->get($version->private_path);
        Storage::fake('local');
        $workflow=app(\App\Modules\Audit\Application\RetentionWorkflow::class);
        $this->assertSame([], $workflow->plan($this->chair->id,$this->conference->id));
        $other=Conference::where('created_by',$this->other->id)->sole();
        $otherTrack=$this->publish($other);
        $this->post('/en/events/'.$other->id.'/papers',$this->payload(['track_id'=>$otherTrack]))->assertStatus(303);
        $otherPaper=Paper::where('conference_id',$other->id)->sole();
        $otherFile=$otherPaper->currentVersion->private_path;
        $this->travelTo(Carbon::parse('2028-03-01T00:00:00Z'));
        $entries=$workflow->plan($this->chair->id,$this->conference->id);
        $this->assertContains(['kind'=>'paper_versions','id'=>$version->id],$entries);
        $this->assertSame(['old'],$workflow->expiredBackups($this->chair->id,$this->conference->id,[['id'=>'old','created_at'=>'2028-01-01'],['id'=>'recent','created_at'=>'2028-02-20']]));
        $ledgerPath=$workflow->apply($this->chair->id,$this->conference->id);
        $document=Storage::disk('local')->get($ledgerPath);
        Storage::disk('papers')->assertMissing($version->private_path);
        Storage::disk('papers')->assertExists($otherFile);
        $this->assertNotNull($version->fresh()->content_deleted_at);
        $this->assertDatabaseHas('reviews',['assignment_id'=>$assignment,'comment'=>'']);
        $this->assertDatabaseMissing('review_events',['assignment_id'=>$assignment,'operation'=>'submitted']);
        $this->get('/en/papers/'.$paper->id.'/files/'.$version->id)->assertNotFound();
        // Simulate restored bytes and a date before expiry; the independently retained record still removes them.
        Storage::disk('papers')->put($version->private_path,$original);
        DB::table('paper_versions')->where('id',$version->id)->update(['content_deleted_at'=>null]);
        $this->travelTo(Carbon::parse('2027-01-02T05:30:00Z'));
        DB::table('reviews')->where('assignment_id',$assignment)->update(['comment'=>'Restored obsolete text','content_deleted_at'=>null]);
        $workflow->apply($this->chair->id,$this->conference->id,$document);
        $this->assertDatabaseHas('reviews',['assignment_id'=>$assignment,'comment'=>'']);
        Storage::disk('papers')->assertMissing($version->private_path);
        Storage::disk('papers')->assertExists($otherFile);
        $permission->audit($this->chair->id,null,'synthetic_global','success');
        $global=DB::table('identity_audit_events')->whereNull('conference_id')->where('operation','synthetic_global')->sole();
        $this->travelTo(Carbon::parse('2028-03-01T00:00:00Z'));
        $globalLedger=$workflow->applyGlobalAudit($this->chair->id);
        $this->assertDatabaseMissing('identity_audit_events',['id'=>$global->id]);
        DB::table('identity_audit_events')->insert((array)$global);
        $this->travelTo(Carbon::parse('2027-01-02T05:30:00Z'));
        $workflow->applyGlobalAudit($this->chair->id,Storage::disk('local')->get($globalLedger));
        $this->assertDatabaseMissing('identity_audit_events',['id'=>$global->id]);
        config(['app.restore_pending'=>true]);
        $this->get('/en')->assertServiceUnavailable();
        $this->get('/en/events/'.$this->conference->id)->assertServiceUnavailable();
    }

    private function publish(Conference $conference): int
    {
        $service = app(ConferenceManagement::class);
        $service->settings($conference->created_by, $conference->id, [
            'title' => $conference->title, 'timezone' => 'Asia/Tehran', 'call_text' => 'Test call',
            'contact_email' => 'conference@example.test', 'event_start' => '2027-02-01T09:00', 'event_end' => '2027-02-02T09:00',
        ]);
        $service->track($conference->created_by, $conference->id, null, ['title' => 'Track A']);
        $service->schedule($conference->created_by, $conference->id, [
            'submission_start' => '2027-01-01T09:00', 'submission_end' => '2027-01-10T17:00',
            'review_start' => '2027-01-01T09:00', 'review_end' => '2027-01-10T17:00',
        ]);
        $service->publish($conference->created_by, $conference->id);

        return $conference->tracks()->sole()->id;
    }

    private function url(): string
    {
        return '/en/events/'.$this->conference->id.'/papers';
    }

    private function fixture(): string
    {
        return base_path('tests/Fixtures/anonymous-paper.pdf');
    }

    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'Anonymous paper', 'abstract' => 'Research abstract', 'track_id' => $this->track,
            'request_key' => (string) Str::uuid(), 'anonymous' => '1',
            'pdf' => UploadedFile::fake()->createWithContent('anonymous.pdf', file_get_contents($this->fixture())),
            ...$overrides,
        ];
    }

    private function submit(array $overrides = []): Paper
    {
        $this->post($this->url(), $this->payload($overrides))->assertStatus(303);

        return Paper::orderByDesc('id')->firstOrFail();
    }

}
