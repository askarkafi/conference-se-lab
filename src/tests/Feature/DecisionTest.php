<?php

namespace Tests\Feature;

use App\Modules\Conference\Application\ConferenceManagement;
use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Infrastructure\User;
use App\Modules\Review\Application\ReviewWorkflow;
use App\Modules\Decision\Application\DecisionWorkflow;
use Illuminate\Support\Facades\Queue;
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

final class DecisionTest extends TestCase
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
        $organization=app(\App\Modules\Identity\Contracts\OrganizationAccess::class)->allowedOrganizations($this->chair->id)->sole()['id'];
        $key=(string)Str::uuid();
        $this->actingAs($this->chair)->post('/en/conferences',['organization_id'=>$organization,'title'=>'End-to-end synthetic conference','timezone'=>'Asia/Tehran','creation_key'=>$key])->assertStatus(303);
        $this->conference=Conference::where('creation_key',$key)->sole();
        $this->track = $this->publish($this->conference);
        DB::table('conference_scientific_roles')->insert([
            'conference_id' => $this->conference->id, 'user_id' => $this->chair->id,
        ]);
        $this->travelTo(Carbon::parse('2027-01-02T05:30:00Z'));
    }

    private function twoReviews(Paper $paper): array
    {
        $workflow=app(ReviewWorkflow::class);
        $second=User::create(['name'=>'Second synthetic reviewer','email'=>'second@example.test','password'=>'Synthetic!123','active'=>true]);
        $ids=[];
        foreach ([$this->other,$second] as $user) {
            $member=$workflow->grant($this->chair->id,$this->conference->id,$user->id,2);
            $this->clearance($paper,$member);
            $id=$workflow->invite($this->chair->id,$this->conference->id,$paper->id,$member,'2027-01-04T00:00:00Z');
            $workflow->respond($user->id,$id,true);
            $workflow->submit($user->id,$id,['quality'=>4,'originality'=>5,'comment'=>'Anonymous review']);
            $ids[]=[$id,$user->id];
        }
        return $ids;
    }

    public function test_publication_requires_announced_acceptance_current_file_and_consent(): void
    {
        [$paper, $prefix] = $this->internalAcceptance();
        $event = $this->conference->id;
        $url = '/en/conferences/'.$event.'/publication';
        $this->actingAs($this->other)->get($url)->assertNotFound();
        $this->actingAs($this->author)->post($url.'/export', ['purpose'=>'proceedings'])->assertNotFound();
        $this->actingAs($this->chair)->get($url)->assertOk()->assertViewHas('rows', []);
        $this->actingAs($this->chair)->post($prefix.'/publish')->assertStatus(303);
        $this->get($url)->assertOk()->assertSee(__('extensions.missing_final'));
        $this->post($url.'/export', ['purpose'=>'proceedings'])->assertConflict();
        $this->actingAs($this->author)->post('/en/papers/'.$paper->id.'/final',['request_key'=>(string)Str::uuid(),'pdf'=>$this->payload()['pdf']])->assertStatus(303);
        $file = DB::table('final_paper_versions')->sole();
        $this->get('/fa/papers/'.$paper->id)->assertOk()->assertSee('name="grant"', false);
        $consent = '/en/conferences/'.$event.'/papers/'.$paper->id.'/consent/'.$file->id;
        $this->actingAs($this->other)->post($consent,['grant'=>1])->assertNotFound();
        $this->actingAs($this->chair)->get($url)->assertOk()->assertSee(__('extensions.no_consent'));
        $this->post($url.'/export', ['purpose'=>'proceedings'])->assertConflict();
        $this->assertDatabaseCount('publication_exports', 0);
        $this->actingAs($this->author)->post($consent,['grant'=>1])->assertStatus(303);
        $this->get('/en/papers/'.$paper->id)->assertOk()->assertSee(__('extensions.withdraw'));
        $this->actingAs($this->chair)->get('/fa/publication')->assertOk()->assertSee($this->conference->title);
        $this->get($url)->assertSee(__('extensions.ready'));
        $this->postJson($url.'/export', ['purpose'=>'other'])->assertUnprocessable();
        $this->actingAs($this->author)->post($consent,['grant'=>0])->assertStatus(303);
        $this->actingAs($this->chair)->post($url.'/export', ['purpose'=>'proceedings'])->assertConflict();
        $this->assertDatabaseCount('publication_exports', 0);
    }

    private function internalAcceptance(): array
    {
        $paper=$this->screened(); $this->twoReviews($paper);
        $prefix='/en/events/'.$this->conference->id.'/decision/'.$paper->id;
        $this->actingAs($this->chair);
        $this->post($prefix.'/record',['outcome'=>'accepted','reason'=>'Private chair reasoning'])->assertStatus(303);

        return [$paper, $prefix];
    }

    public function test_publication_package_binds_consent_to_version_filters_names_and_scopes_authority(): void
    {
        [$paper, $prefix] = $this->internalAcceptance();
        $this->actingAs($this->chair)->post($prefix.'/publish')->assertStatus(303);
        $this->actingAs($this->author)->post('/en/papers/'.$paper->id.'/final',['request_key'=>(string)Str::uuid(),'pdf'=>$this->payload()['pdf']])->assertStatus(303);
        $event = $this->conference->id;
        $url = '/en/conferences/'.$event.'/publication';
        $version = DB::table('final_paper_versions')->sole();
        $consent = '/en/conferences/'.$event.'/papers/'.$paper->id.'/consent/';
        $this->post($consent.$version->id, ['grant'=>1, 'include_names'=>1])->assertStatus(303);
        $this->post('/en/conferences/'.($event+100).'/papers/'.$paper->id.'/consent/'.$version->id,['grant'=>1])->assertNotFound();
        $this->actingAs($this->other)->get($url)->assertNotFound();
        $this->actingAs($this->chair)->post('/en/conferences/'.($event+100).'/publication/export',['purpose'=>'proceedings'])->assertNotFound();
        $this->actingAs($this->author)->post('/en/papers/'.$paper->id.'/final',['request_key'=>(string)Str::uuid(),'pdf'=>$this->payload()['pdf']])->assertStatus(303);
        $latest = DB::table('final_paper_versions')->orderByDesc('number')->first();
        self::assertNotSame($latest->id, $version->id);
        $this->post($consent.$version->id, ['grant'=>1])->assertConflict();
        $this->actingAs($this->chair)->post($url.'/export',['purpose'=>'proceedings'])->assertConflict();
        $this->actingAs($this->author)->post($consent.$latest->id, ['grant'=>1])->assertStatus(303);
        DB::table('paper_versions')->where('paper_id',$paper->id)->update(['title'=>"=2+2, Research"]);
        $this->actingAs($this->chair)->get($url)->assertOk()->assertSee(__('extensions.ready'));
        $archive = $this->post($url.'/export',['purpose'=>'proceedings'])->assertOk()
            ->assertDownload('publication-'.$event.'.zip')->assertHeader('Content-Type','application/zip');
        $this->checkArchive($archive, $paper, $latest, false);
        $this->actingAs($this->author)->post($consent.$latest->id, ['grant'=>1, 'include_names'=>1])->assertStatus(303);
        $archive = $this->actingAs($this->chair)->post($url.'/export',['purpose'=>'proceedings'])->assertOk();
        $this->checkArchive($archive, $paper, $latest, true);
        $this->assertDatabaseCount('publication_exports',2);
        $this->assertDatabaseHas('identity_audit_events',['operation'=>'publication_export','actor_id'=>$this->chair->id]);
        DB::table('conference_scientific_roles')->where('user_id',$this->chair->id)->update(['revoked_at'=>now()]);
        $this->post($url.'/export',['purpose'=>'proceedings'])->assertNotFound();
    }

    public function test_export_rechecks_private_content_and_does_not_log_a_broken_archive_as_success(): void
    {
        [$paper, $prefix] = $this->internalAcceptance();
        $this->actingAs($this->chair)->post($prefix.'/publish')->assertStatus(303);
        $this->actingAs($this->author)->post('/en/papers/'.$paper->id.'/final',['request_key'=>(string)Str::uuid(),'pdf'=>$this->payload()['pdf']])->assertStatus(303);
        $event = $this->conference->id;
        $url = '/en/conferences/'.$event.'/publication';
        $version = DB::table('final_paper_versions')->sole();
        $consent = '/en/conferences/'.$event.'/papers/'.$paper->id.'/consent/';
        $this->post($consent.$version->id, ['grant'=>1])->assertStatus(303);
        Storage::disk('papers')->put($version->private_path, 'different synthetic content');
        $this->actingAs($this->chair)->post($url.'/export', ['purpose'=>'proceedings'])->assertConflict();
        Storage::disk('papers')->delete($version->private_path);
        $this->get($url)->assertOk()->assertSee(__('extensions.unavailable'));
        $this->post($url.'/export', ['purpose'=>'proceedings'])->assertConflict();
        $this->assertDatabaseCount('publication_exports', 0);
        $this->assertDatabaseMissing('identity_audit_events', ['operation'=>'publication_export']);
    }

    private function checkArchive(\Illuminate\Testing\TestResponse $archive, Paper $paper, object $version, bool $include): void
    {
        $path = $archive->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive();
        self::assertTrue($zip->open($path));
        try {
            $name = 'paper-'.$paper->id.'-v'.$version->number.'.pdf';
            self::assertSame(2,$zip->numFiles);
            self::assertSame(Storage::disk('papers')->get($version->private_path), $zip->getFromName($name));
            $csv = $zip->getFromName('metadata.csv');
            self::assertStringNotContainsString($this->author->email, $csv);
            self::assertStringNotContainsString('Private chair reasoning',$csv);
            $row = str_getcsv(explode("\r\n", $csv)[1], ',', '"', '');
            self::assertSame([(string)$paper->id, "'=2+2, Research", $include ? $this->author->name : '', $name], $row);
        } finally {
            $zip->close();
            unlink($path);
        }
    }

    public function test_scientific_workflow_internal_secrecy_publication_notice_and_final(): void
    {
        $paper=$this->screened(); $this->twoReviews($paper);
        $prefix='/en/events/'.$this->conference->id.'/decision/'.$paper->id;
        $result='/en/events/'.$this->conference->id.'/result/'.$paper->id;
        $this->actingAs($this->other)->post($prefix.'/record',['outcome'=>'accepted','reason'=>'Unauthorized'])->assertNotFound();
        $otherConference=Conference::where('created_by',$this->other->id)->sole();
        $this->publish($otherConference);
        $this->actingAs($this->author)->get('/en/events/'.$otherConference->id.'/result/'.$paper->id)->assertNotFound();
        $this->actingAs($this->chair)->get($prefix)->assertOk()->assertSee('Anonymous review');
        $this->post($prefix.'/record',['outcome'=>'accepted','reason'=>'Private chair reasoning'])->assertStatus(303);
        $this->actingAs($this->author)->get($result)->assertOk()->assertSee('No published result yet.')->assertDontSee('Private chair reasoning');
        $this->post('/en/events/'.$this->conference->id.'/responses/'.$paper->id.'/9999',['response'=>'Disabled response'])->assertConflict();
        $this->get('/en/papers/'.$paper->id)->assertSee('Under review');
        $this->post($prefix.'/publish')->assertNotFound();
        $this->actingAs($this->chair)->post($prefix.'/publish')->assertStatus(303);
        $this->post($prefix.'/publish')->assertStatus(303);
        $this->assertDatabaseCount('decision_publications',1);
        $this->assertDatabaseCount('decision_notifications',1);
        $this->assertDatabaseCount('jobs',1);
        $job=Queue::connection('database')->pop(); self::assertNotNull($job); $job->fire(); $job->delete();
        $this->assertDatabaseHas('decision_notifications',['state'=>'delivered','recipient_id'=>$this->author->id]);
        $this->actingAs($this->author)->get($result)->assertSee('Accepted')->assertDontSee('Private chair reasoning')->assertDontSee($this->other->name);
        $this->get('/en/notifications')->assertSee('Accepted');
        $this->actingAs($this->other)->get($result)->assertNotFound();
        $this->get('/en/notifications')->assertDontSee('Accepted');
        $this->actingAs($this->author)->get('/en/papers/'.$paper->id)
            ->assertOk()->assertSee('id="final-pdf"', false)->assertDontSee('name="anonymous"', false)
            ->assertDontSee('name="grant"', false);
        $this->actingAs($this->author)->post('/en/papers/'.$paper->id.'/final',['request_key'=>(string)Str::uuid(),'pdf'=>$this->payload()['pdf']])->assertStatus(303);
        $this->assertSame('final_submitted',$paper->fresh()->status);
        $program='/en/conferences/'.$this->conference->id.'/program';
        $this->actingAs($this->chair)->post($program.'/venues',['name'=>'Scientific hall'])->assertStatus(303);
        $venue=DB::table('program_venues')->sole();
        $this->post($program.'/sessions',['venue_id'=>$venue->id,'title'=>'Scientific session','starts_at'=>'2027-02-01T09:00','ends_at'=>'2027-02-01T10:00'])->assertStatus(303);
        $session=DB::table('program_sessions')->sole();
        $this->post($program.'/sessions/'.$session->id.'/presentations',['paper_id'=>$paper->id,'presenter_email'=>$this->author->email])->assertStatus(303);
        $this->post($program.'/publication')->assertStatus(303);
        $this->get('/en/events/'.$this->conference->id.'/program')->assertOk()->assertSee('Scientific session')->assertSee('Anonymous paper')->assertDontSee('Private chair reasoning');
        $this->actingAs($this->author);
        $first=DB::table('final_paper_versions')->sole();
        $this->get('/en/papers/'.$paper->id.'/final/'.$first->id)->assertOk();
        $this->actingAs($this->other)->get('/en/papers/'.$paper->id.'/final/'.$first->id)->assertNotFound();
        $this->actingAs($this->author)->post('/en/papers/'.$paper->id.'/final',['request_key'=>(string)Str::uuid(),'pdf'=>$this->payload()['pdf']])->assertStatus(303);
        $this->assertDatabaseCount('final_paper_versions',2);
        $this->post('/en/papers/'.$paper->id.'/withdrawal')->assertStatus(303);
        $this->assertDatabaseHas('paper_withdrawal_requests',['paper_id'=>$paper->id,'state'=>'pending']);
        $this->assertSame('final_submitted',$paper->fresh()->status);
    }

    public function test_integrated_defensive_access_matrix_and_localized_workflow(): void
    {
        $paper=$this->screened();
        $assignments=$this->twoReviews($paper);
        $conference=$this->conference->id;
        $version=$paper->currentVersion()->firstOrFail();
        $outsider=User::create(['name'=>'Synthetic outsider','email'=>'outsider@example.test','password'=>'Synthetic!123','active'=>true]);
        $secret='Synthetic private decision marker';
        $this->actingAs($this->chair)->post("/en/events/$conference/decision/$paper->id/record",['outcome'=>'accepted','reason'=>$secret])->assertStatus(303);
        $paths=["conferences/$conference","conferences/$conference/edit","conferences/$conference/access","conferences/$conference/audit",
            "conferences/$conference/registration-settings","conferences/$conference/finance","conferences/$conference/program",
            "events/$conference/screening","events/$conference/screening/$paper->id","events/$conference/screening/$paper->id/files/$version->id",
            "events/$conference/review/$paper->id","events/$conference/decision/$paper->id","events/$conference/result/$paper->id",
            "papers/$paper->id","papers/$paper->id/files/$version->id","reviews/{$assignments[0][0]}","reviews/{$assignments[0][0]}/file"];
        foreach (['fa'=>'rtl','en'=>'ltr'] as $locale=>$direction) {
            $this->actingAs($outsider);
            foreach ($paths as $path) {
                $this->get("/$locale/$path")->assertNotFound()->assertDontSee($secret)->assertDontSee($paper->currentVersion->title)->assertDontSee($version->private_path);
            }
            $this->postJson("/$locale/conferences/$conference/audit/export",['fields'=>['paper_id','name'],'purpose'=>'data_owner_request'])->assertNotFound()->assertDontSee($secret);
            $this->postJson("/$locale/events/$conference/decision/$paper->id/publish")->assertNotFound();
            $this->actingAs($this->author)->get("/$locale/events/$conference/result/$paper->id")->assertOk()->assertDontSee($secret)->assertSee('dir="'.$direction.'"',false);
            $reviewer=User::findOrFail($assignments[0][1]);
            $this->actingAs($reviewer)->get("/$locale/reviews/{$assignments[0][0]}")->assertOk()->assertDontSee($this->author->name)->assertDontSee($secret);
        }
        $this->assertDatabaseCount('decision_publications',0);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Synthetic!123',$outsider->fresh()->password));
        $this->assertNotSame('Synthetic!123',$outsider->fresh()->password);
        $this->actingAs($this->chair)->post("/en/events/$conference/decision/$paper->id/publish")->assertStatus(303);
        $this->post("/en/conferences/$conference/registration-settings",['capacity'=>20,'amount'=>0,'reservation_minutes'=>15,'opens_at'=>'2027-01-01T00:00','closes_at'=>'2027-01-10T00:00'])->assertStatus(303);
        $program="/en/conferences/$conference/program";
        $this->post($program.'/venues',['name'=>'Synthetic hall'])->assertStatus(303);
        $venue=DB::table('program_venues')->sole();
        $this->post($program.'/sessions',['venue_id'=>$venue->id,'title'=>'Synthetic session','starts_at'=>'2027-02-01T09:00','ends_at'=>'2027-02-01T10:00'])->assertStatus(303);
        $session=DB::table('program_sessions')->sole();
        $this->post($program.'/sessions/'.$session->id.'/presentations',['paper_id'=>$paper->id,'presenter_email'=>$this->author->email])->assertStatus(303);
        $this->post($program.'/publication')->assertStatus(303);
        foreach (['fa'=>'rtl','en'=>'ltr'] as $locale=>$direction) {
            $this->actingAs($this->author)->get("/$locale/events/$conference/papers")->assertOk()->assertSee('dir="'.$direction.'"',false);
            $this->get("/$locale/events/$conference/registration")->assertOk()->assertSee('dir="'.$direction.'"',false);
            $this->get("/$locale/events/$conference/program")->assertOk()->assertSee('dir="'.$direction.'"',false)->assertSee('09:00')->assertSee('Synthetic session')->assertDontSee($secret);
        }
        $this->post('/en/events/'.$conference.'/registration',['request_key'=>(string)Str::uuid()])->assertStatus(303);
        $this->assertDatabaseHas('registrations',['conference_id'=>$conference,'user_id'=>$this->author->id,'state'=>'confirmed']);
    }

    public function test_integrated_defensive_mutation_matrix_preserves_private_records(): void
    {
        $paper=$this->screened();$assignments=$this->twoReviews($paper);$c=$this->conference->id;
        $assignment=$assignments[0][0];$reviewer=DB::table('review_assignments')->where('id',$assignment)->value('reviewer_id');
        $version=$paper->currentVersion()->firstOrFail()->id;
        $outsider=User::create(['name'=>'Synthetic mutation outsider','email'=>'mutation-outsider@example.test','password'=>'Synthetic!123','active'=>true]);
        $this->actingAs($outsider);
        $review="/en/events/$c/review/$paper->id";
        $cases=[
            ['POST',"/en/conferences/$c/access",['user_id'=>$outsider->id,'track_id'=>$this->track,'action'=>'grant']],
            ['POST',"/en/conferences/$c/access/reviewer",['user_id'=>$outsider->id,'capacity'=>2]],
            ['POST',"/en/conferences/$c/tracks",['track_title'=>'Synthetic unauthorized']],
            ['POST',"/en/conferences/$c/publication",[]],
            ['POST',"/en/conferences/$c/program/venues",['name'=>'Synthetic unauthorized']],
            ['POST',"/en/conferences/$c/program/publication",[]],
            ['POST',"/en/conferences/$c/registration-settings",['capacity'=>1,'amount'=>0,'reservation_minutes'=>15,'opens_at'=>'2027-01-01T00:00','closes_at'=>'2027-01-10T00:00']],
            ['POST',"/en/events/$c/screening/$paper->id",['version_id'=>$version,'outcome'=>'pass','reviewed'=>'1']],
            ['POST',"/en/events/$c/screening/$paper->id/inspect",['version_id'=>$version,'inspection_reason'=>'Synthetic check']],
            ['POST',"$review/grant",['user_id'=>$outsider->id,'capacity'=>1]],
            ['POST',"$review/assess",['reviewer_id'=>$reviewer,'outcome'=>'clear','reason'=>'Synthetic check','identity_relation'=>'distinct','affiliation_relation'=>'distinct','collaboration_relation'=>'none']],
            ['POST',"$review/invite",['reviewer_id'=>$reviewer,'expiration'=>'2027-01-04T00:00:00Z']],
            ['POST',"$review/identities",['reviewer_id'=>$reviewer,'reason'=>'Synthetic check']],
            ['POST',"$review/revoke",['reviewer_id'=>$reviewer]],
            ['POST',"$review/$assignment/cancel",['reason'=>'Synthetic check']],
            ['POST',"$review/$assignment/resume",['reason'=>'Synthetic check']],
            ['POST',"/en/reviews/$assignment/response",['response'=>'decline']],
            ['POST',"/en/reviews/$assignment/submit",['quality'=>2,'originality'=>2,'comment'=>'Synthetic check']],
            ['POST',"/en/reviews/$assignment/report",['kind'=>'disclosure','reason'=>'Synthetic check']],
            ['POST',"/en/papers/$paper->id/withdrawal",[]],
            ['POST',"/en/events/$c/decision/$paper->id/record",['outcome'=>'rejected','reason'=>'Synthetic check']],
        ];
        foreach ($cases as [$method,$path,$payload]) {
            $this->json($method,$path,$payload)->assertNotFound()->assertDontSee($this->author->name)->assertDontSee('Anonymous paper');
        }
        $this->assertDatabaseCount('review_assignments',2);
        $this->assertDatabaseCount('scientific_decisions',0);
        $this->assertDatabaseCount('program_venues',0);
        $this->assertSame('under_review',$paper->fresh()->status);
    }

    public function test_publication_rechecks_conflict_and_preserves_internal_decision(): void
    {
        $paper=$this->screened(); $assignments=$this->twoReviews($paper);
        $prefix='/en/events/'.$this->conference->id.'/decision/'.$paper->id;
        $this->actingAs($this->chair)->post($prefix.'/record',['outcome'=>'accepted','reason'=>'Internal'])->assertStatus(303);
        [$id,$reviewer]=$assignments[0]; app(ReviewWorkflow::class)->report($reviewer,$id,'conflict','Synthetic conflict');
        $this->post($prefix.'/publish')->assertConflict();
        $this->assertDatabaseHas('scientific_decisions',['paper_id'=>$paper->id,'outcome'=>'accepted']);
        $this->assertDatabaseCount('decision_publications',0); $this->assertDatabaseCount('decision_notifications',0);
        $this->assertSame('decision_pending',$paper->fresh()->status);
    }

    public function test_correction_is_versioned_and_final_is_denied_for_rejected_or_unpublished(): void
    {
        $paper=$this->screened(); $this->twoReviews($paper);
        $prefix='/en/events/'.$this->conference->id.'/decision/'.$paper->id;
        $this->actingAs($this->chair)->post($prefix.'/record',['outcome'=>'accepted','reason'=>'Internal'])->assertStatus(303);
        $this->actingAs($this->author)->post('/en/papers/'.$paper->id.'/final',['request_key'=>(string)Str::uuid(),'pdf'=>$this->payload()['pdf']])->assertConflict();
        $this->actingAs($this->chair)->post($prefix.'/publish')->assertStatus(303);
        $published=DB::table('decision_publications')->sole();
        $this->postJson($prefix.'/correct',['expected'=>$published->id,'outcome'=>'rejected'])->assertUnprocessable();
        $this->actingAs($this->other)->post($prefix.'/correct',['expected'=>$published->id,'outcome'=>'rejected','reason'=>'Correction'])->assertNotFound();
        $this->actingAs($this->chair)->post($prefix.'/correct',['expected'=>$published->id,'outcome'=>'rejected','reason'=>'Correction'])->assertStatus(303);
        $this->assertDatabaseCount('decision_publications',2); $this->assertDatabaseCount('decision_notifications',2);
        $this->assertDatabaseHas('decision_publications',['id'=>$published->id,'outcome'=>'accepted']);
        $this->actingAs($this->author)->post('/en/papers/'.$paper->id.'/final',['request_key'=>(string)Str::uuid(),'pdf'=>$this->payload()['pdf']])->assertConflict();
    }

    private function screened(): Paper
    {
        $paper = $this->actingAs($this->author)->submit();
        $this->actingAs($this->chair)->post('/en/events/'.$this->conference->id.'/screening/'.$paper->id, [
            'version_id' => $paper->currentVersion->id, 'outcome' => 'pass', 'reviewed' => '1',
        ])->assertStatus(303);
        return $paper->fresh();
    }

    private function clearance(Paper $paper, int $reviewer, array $overrides = []): string
    {
        return app(ReviewWorkflow::class)->assess($this->chair->id, $this->conference->id, $paper->id, $reviewer, [
            'outcome' => 'clear', 'reason' => 'Synthetic identity, affiliation and collaboration checked',
            'identity_checked' => true, 'affiliation_checked' => true, 'collaboration_checked' => true,
            'identity_relation' => 'distinct', 'affiliation_relation' => 'distinct', 'collaboration_relation' => 'none', ...$overrides,
        ]);
    }

    public function test_optional_response_and_minimum_locked_after_invitation(): void
    {
        $paper=$this->screened();
        $service=app(ConferenceManagement::class);
        $service->schedule($this->chair->id,$this->conference->id,[
            'submission_start'=>'2027-01-01T09:00','submission_end'=>'2027-01-10T17:00',
            'review_start'=>'2027-01-01T09:00','review_end'=>'2027-01-10T17:00',
            'final_start'=>'2027-01-02T09:00','final_end'=>'2027-01-20T17:00',
            'response_start'=>'2027-01-02T09:00','response_end'=>'2027-01-08T17:00','reason'=>'Enable synthetic response',
        ]);
        $service->publish($this->chair->id,$this->conference->id);
        $pairs=$this->twoReviews($paper); $id=$pairs[0][0];
        $origin='/en/events/'.$this->conference->id;
        $this->actingAs($this->author)->post($origin.'/responses/'.$paper->id.'/9999',['response'=>'No published review'])->assertNotFound();
        $this->actingAs($this->chair)->post($origin.'/decision/'.$paper->id.'/comments/'.$id,['comment'=>'Anonymous public comment','anonymous'=>'1'])->assertStatus(303);
        $published=DB::table('review_comment_publications')->sole();
        $this->actingAs($this->author)->get($origin.'/responses/'.$paper->id)->assertOk()->assertSee('Anonymous public comment')->assertDontSee($this->other->name);
        $this->post($origin.'/responses/'.$paper->id.'/'.$published->id,['response'=>'Synthetic rebuttal'])->assertStatus(303);
        $this->actingAs($this->chair)->get($origin.'/decision/'.$paper->id)->assertSee('Synthetic rebuttal');
        $this->put('/en/conferences/'.$this->conference->id.'/schedule',['minimum_reviews'=>1,'reason'=>'Decrease threshold'])->assertConflict();
        $this->travelTo(Carbon::parse('2027-01-09T00:00:00Z'));
        $this->actingAs($this->author)->post($origin.'/responses/'.$paper->id.'/'.$published->id,['response'=>'Late'])->assertConflict();
    }

    public function test_one_valid_review_blocks_internal_decision(): void
    {
        $paper=$this->screened(); $workflow=app(ReviewWorkflow::class);
        $member=$workflow->grant($this->chair->id,$this->conference->id,$this->other->id,1); $this->clearance($paper,$member);
        $id=$workflow->invite($this->chair->id,$this->conference->id,$paper->id,$member,'2027-01-04T00:00:00Z');
        $workflow->respond($this->other->id,$id,true); $workflow->submit($this->other->id,$id,['quality'=>4,'originality'=>4,'comment'=>'Review']);
        $this->actingAs($this->chair)->get('/en/events/'.$this->conference->id.'/decision/'.$paper->id)->assertOk()->assertSee('At least 2 valid reviews are required');
        $this->get('/fa/events/'.$this->conference->id.'/decision/'.$paper->id)->assertOk()->assertSee('حداقل 2 داوری معتبر');
        $this->post('/en/events/'.$this->conference->id.'/decision/'.$paper->id.'/record',['outcome'=>'accepted','reason'=>'Insufficient'])->assertConflict();
        $this->assertDatabaseCount('scientific_decisions',0);
    }

    public function test_notification_failure_does_not_reverse_decision_and_retry_is_unique(): void
    {
        $paper=$this->screened(); $this->twoReviews($paper);
        $workflow=app(DecisionWorkflow::class);
        $workflow->record($this->chair->id,$this->conference->id,$paper->id,'accepted','Internal');
        $publication=$workflow->publish($this->chair->id,$this->conference->id,$paper->id);
        $notice=DB::table('decision_notifications')->sole();
        $delivery=$this->mock(\App\Modules\Notification\Application\InboxDelivery::class);
        $failure=new RuntimeException('Synthetic destination failure');
        $delivery->shouldReceive('deliver')->once()->with($notice->id)->andThrow($failure);
        $job=Queue::connection('database')->pop(); self::assertNotNull($job);
        try { $job->fire(); self::fail('Expected delivery failure'); }
        catch (RuntimeException $error) { self::assertSame($failure,$error); $job->fail($error); }
        $this->assertSame('accepted',$paper->fresh()->status);
        $this->assertDatabaseHas('decision_notifications',['id'=>$notice->id,'state'=>'failed','attempts'=>1]);
        $this->assertSame($publication,$workflow->publish($this->chair->id,$this->conference->id,$paper->id));
        $this->assertDatabaseCount('decision_notifications',1);
        $this->app->forgetInstance(\App\Modules\Notification\Application\InboxDelivery::class);
        $this->app->instance(\App\Modules\Notification\Application\InboxDelivery::class,new \App\Modules\Notification\Application\InboxDelivery());
        $workflow->retry($this->chair->id,$this->conference->id,$paper->id);
        $job=Queue::connection('database')->pop(); self::assertNotNull($job); $job->fire(); $job->delete();
        $this->assertDatabaseHas('decision_notifications',['id'=>$notice->id,'state'=>'delivered','attempts'=>2]);
        $this->assertDatabaseCount('decision_notifications',1);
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
            'final_start' => '2027-01-02T09:00', 'final_end' => '2027-01-20T17:00',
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
