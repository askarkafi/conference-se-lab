<?php

namespace Tests\Feature;

use App\Modules\Conference\Application\ConferenceManagement;
use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Infrastructure\User;
use App\Modules\Review\Application\ReviewWorkflow;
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

final class ReviewTest extends TestCase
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

    public function test_review_private_invitation_submission_and_withdrawal(): void
    {
        $paper = $this->screened();
        $workflow = app(ReviewWorkflow::class);
        $reviewer = $workflow->grant($this->chair->id, $this->conference->id, $this->other->id, 1);
        $this->assertSame('clear', $this->clearance($paper, $reviewer));
        $id = $workflow->invite($this->chair->id, $this->conference->id, $paper->id, $reviewer, '2027-01-04T00:00:00Z');
        $url = '/en/reviews/'.$id;
        $this->actingAs($this->author)->get($url.'/file')->assertNotFound();
        $this->actingAs($this->other)->get($url.'/file')->assertNotFound();
        $this->get('/en/reviews')->assertOk()->assertDontSee($this->author->name);
        $this->post($url.'/response', ['response' => 'accept'])->assertStatus(303);
        $this->get($url)->assertOk()->assertSee('Anonymous paper')->assertDontSee($this->author->name);
        $this->get($url.'/file')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($this->author)->get('/en/papers/'.$paper->id)->assertOk()->assertSee('Under review');
        $this->actingAs($this->other);
        $this->postJson($url.'/submit', ['quality' => 3])->assertUnprocessable();
        $this->post($url.'/submit', ['quality' => 3, 'originality' => 4, 'comment' => 'Anonymous review'])->assertStatus(303);
        $this->assertSame(1, $workflow->chairView($this->chair->id, $this->conference->id, $paper->id)['valid']);
        $this->travelTo(Carbon::parse('2027-01-11T00:00:00Z'));
        $this->assertSame(1, $workflow->chairView($this->chair->id, $this->conference->id, $paper->id)['valid']);
        $this->actingAs($this->author)->post('/en/papers/'.$paper->id.'/withdrawal')->assertStatus(303);
        $this->assertSame('withdrawn',$paper->fresh()->status);
        $this->actingAs($this->other)->get($url.'/file')->assertNotFound();
        $this->assertDatabaseHas('review_assignments', ['id' => $id, 'state' => 'cancelled']);
    }

    public function test_missing_evidence_and_active_conflict_block_invitation(): void
    {
        $paper = $this->screened();
        $workflow = app(ReviewWorkflow::class);
        $reviewer = $workflow->grant($this->chair->id, $this->conference->id, $this->other->id, 1);
        $this->assertSame('suspected', $this->clearance($paper, $reviewer, ['affiliation_checked' => false]));
        $url = '/en/events/'.$this->conference->id.'/review/'.$paper->id.'/invite';
        $this->actingAs($this->chair)->post($url, ['reviewer_id' => $reviewer, 'expiration' => '2027-01-04T00:00:00Z'])->assertConflict();
        $this->assertSame('active', $this->clearance($paper, $reviewer, ['collaboration_relation' => 'previous', 'last_collaboration' => '2026-01-02']));
        $this->post($url, ['reviewer_id' => $reviewer, 'expiration' => '2027-01-04T00:00:00Z'])->assertConflict();
        $this->assertDatabaseCount('review_assignments', 0);
        $this->get('/en/events/'.$this->conference->id.'/review/'.$paper->id)->assertOk()->assertSee('Synthetic identity, affiliation and collaboration checked');
        $this->actingAs($this->other)->get('/en/events/'.$this->conference->id.'/review/'.$paper->id)->assertNotFound();
    }

    public function test_late_conflict_removes_valid_count_and_requires_documented_resolution(): void
    {
        $paper = $this->screened();
        $workflow = app(ReviewWorkflow::class);
        $member = $workflow->grant($this->chair->id, $this->conference->id, $this->other->id, 1);
        $this->clearance($paper, $member);
        $id = $workflow->invite($this->chair->id, $this->conference->id, $paper->id, $member, '2027-01-04T00:00:00Z');
        $workflow->respond($this->other->id, $id, true);
        $workflow->submit($this->other->id, $id, ['quality' => 3, 'originality' => 4, 'comment' => 'Review']);
        $workflow->report($this->other->id, $id, 'conflict', 'Prior collaboration reported');
        $this->assertSame(0, $workflow->chairView($this->chair->id, $this->conference->id, $paper->id)['valid']);
        $this->actingAs($this->other)->get('/en/reviews/'.$id.'/file')->assertNotFound();
        $chair = '/en/events/'.$this->conference->id.'/review/'.$paper->id.'/'.$id.'/resume';
        $this->actingAs($this->chair)->post($chair, ['reason' => 'Insufficient evidence'])->assertConflict();
        $this->clearance($paper, $member);
        $this->post($chair, ['reason' => 'Documented resolution'])->assertStatus(303);
        $this->assertSame(1, DB::transaction(fn () => app(\App\Modules\Review\Contracts\ValidReviewCount::class)->forPaper($this->conference->id, $paper->id)));
    }

    public function test_capacity_duplicates_expiry_and_conference_scope(): void
    {
        $one = $this->screened();
        $two = $this->screened();
        $workflow = app(ReviewWorkflow::class);
        $member = $workflow->grant($this->chair->id, $this->conference->id, $this->other->id, 1);
        $this->clearance($one, $member);
        $this->clearance($two, $member);
        $id = $workflow->invite($this->chair->id, $this->conference->id, $one->id, $member, '2027-01-03T00:00:00Z');
        $data = ['reviewer_id' => $member, 'expiration' => '2027-01-04T00:00:00Z'];
        $prefix = '/en/events/'.$this->conference->id.'/review/';
        $this->actingAs($this->chair)->post($prefix.$one->id.'/invite', $data)->assertConflict();
        $this->post($prefix.$two->id.'/invite', $data)->assertConflict();
        $this->assertDatabaseCount('review_assignments',1);
        $this->postJson($prefix.$one->id.'/grant', ['user_id' => $this->other->id, 'capacity' => 2])->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->from($prefix.$one->id)->post($prefix.$one->id.'/grant', ['user_id' => $this->other->id, 'capacity' => 2])->assertRedirect($prefix.$one->id)->assertSessionHasErrorsIn('reviewerGrant',['reason']);
        $this->get($prefix.$one->id)->assertOk()->assertSee(__('reviews.capacity_reason_required'));
        $this->post($prefix.$one->id.'/grant', ['user_id' => $this->other->id, 'capacity' => 2, 'reason' => 'Approved capacity'])->assertStatus(303);
        $this->assertDatabaseHas('conference_reviewers', ['id' => $member, 'capacity' => 2]);
        $invalid=$this->actingAs($this->author)->submit(['title'=>'Unscreened manuscript']);
        $this->actingAs($this->chair)->post($prefix.$invalid->id.'/invite',$data)->assertNotFound();
        $this->assertDatabaseCount('review_assignments',1);
        $this->post($prefix.$one->id.'/grant', ['user_id' => $this->other->id, 'capacity' => 1, 'reason' => 'Return capacity'])->assertStatus(303);
        $this->actingAs($this->other)->get($prefix.$one->id)->assertNotFound();
        $this->travelTo(Carbon::parse('2027-01-03T00:00:00Z'));
        $this->post('/en/reviews/'.$id.'/response', ['response' => 'accept'])->assertConflict();
        $this->actingAs($this->chair)->post($prefix.$two->id.'/invite', $data)->assertStatus(303);
        $this->assertDatabaseHas('review_assignments', ['id' => $id, 'state' => 'expired']);
    }

    public function test_disclosure_revokes_delivery_and_requires_a_new_screened_version(): void
    {
        $paper = $this->screened();
        $workflow = app(ReviewWorkflow::class);
        $member = $workflow->grant($this->chair->id, $this->conference->id, $this->other->id, 1);
        $this->clearance($paper, $member);
        $id = $workflow->invite($this->chair->id, $this->conference->id, $paper->id, $member, '2027-01-04T00:00:00Z');
        $workflow->respond($this->other->id, $id, true);
        $workflow->report($this->other->id, $id, 'disclosure', 'Identity in text');
        $this->actingAs($this->other)->get('/en/reviews/'.$id.'/file')->assertNotFound();
        $this->assertSame('submitted', $paper->fresh()->status);
        $this->assertNull(app(AssignmentCandidate::class)->forConference($this->conference->id, $paper->id));
        $this->assertDatabaseHas('review_events', ['assignment_id' => $id, 'operation' => 'disclosure_report']);
        $prefix='/en/events/'.$this->conference->id;
        $oldVersion=$paper->currentVersion()->firstOrFail()->id;
        $this->actingAs($this->chair)->post($prefix.'/review/'.$paper->id.'/invite',['reviewer_id'=>$member,'expiration'=>'2027-01-04T00:00:00Z'])->assertNotFound();
        $this->actingAs($this->author)->post('/en/papers/'.$paper->id.'/versions',$this->payload(['title'=>'Corrected anonymous paper']))->assertStatus(303);
        $next=$paper->currentVersion()->firstOrFail();self::assertNotSame($oldVersion,$next->id);
        $this->actingAs($this->chair)->post($prefix.'/review/'.$paper->id.'/invite',['reviewer_id'=>$member,'expiration'=>'2027-01-04T00:00:00Z'])->assertNotFound();
        $this->post($prefix.'/screening/'.$paper->id,['version_id'=>$next->id,'outcome'=>'pass','reviewed'=>'1'])->assertStatus(303);
        $this->clearance($paper,$member);
        $replacement=$workflow->invite($this->chair->id,$this->conference->id,$paper->id,$member,'2027-01-04T00:00:00Z');
        $this->assertDatabaseHas('review_assignments',['id'=>$replacement,'version_id'=>$next->id]);
        $workflow->respond($this->other->id,$replacement,true);
        $this->actingAs($this->other)->get('/en/reviews/'.$replacement.'/file')->assertOk();
        $this->get('/en/reviews/'.$id.'/file')->assertNotFound();
    }

    public function test_review_policy_boundary_and_extension_use_published_version(): void
    {
        $paper = $this->screened();
        $workflow = app(ReviewWorkflow::class);
        $member = $workflow->grant($this->chair->id, $this->conference->id, $this->other->id, 1);
        $this->clearance($paper, $member);
        $id = $workflow->invite($this->chair->id, $this->conference->id, $paper->id, $member, '2027-01-08T00:00:00Z');
        $workflow->respond($this->other->id, $id, true);
        $url = '/en/reviews/'.$id;
        $data = ['quality' => 3, 'originality' => 4, 'comment' => 'Review at policy boundary'];
        $this->travelTo(Carbon::parse('2027-01-01T05:29:59Z'));
        $this->actingAs($this->other)->post($url.'/submit', $data)->assertConflict();
        $this->travelTo(Carbon::parse('2027-01-10T13:30:00Z'));
        $this->post($url.'/submit', $data)->assertConflict();
        $service = app(ConferenceManagement::class);
        $service->schedule($this->chair->id, $this->conference->id, [
            'submission_start' => '2027-01-01T09:00', 'submission_end' => '2027-01-10T17:00',
            'review_start' => '2027-01-01T09:00', 'review_end' => '2027-01-12T17:00', 'reason' => 'Official review extension',
        ]);
        $this->post($url.'/submit', $data)->assertConflict();
        $service->publish($this->chair->id, $this->conference->id);
        $this->post($url.'/submit', $data)->assertStatus(303);
        $this->assertDatabaseHas('reviews', ['assignment_id' => $id,
            'policy_version_id' => $this->conference->versions()->where('version', 2)->sole()->id]);
    }

    public function test_author_and_reviewer_cannot_access_exceptional_identity_inspection(): void
    {
        $paper = $this->screened();
        $workflow = app(ReviewWorkflow::class);
        $member = $workflow->grant($this->chair->id, $this->conference->id, $this->other->id, 1);
        $url = '/en/events/'.$this->conference->id.'/review/'.$paper->id.'/identities';
        $request = ['reviewer_id' => $member, 'reason' => 'Synthetic conflict verification'];
        $this->actingAs($this->author)->post($url, $request)->assertNotFound();
        $this->actingAs($this->other)->post($url, $request)->assertNotFound();
        $this->actingAs($this->chair)->post($url, $request)->assertOk()->assertSee($this->author->name)->assertSee($this->other->name);
        $this->assertDatabaseHas('review_events', ['actor_id' => $this->chair->id, 'operation' => 'identity_inspection', 'reason' => $request['reason']]);
    }

    public function test_two_valid_reviews_survive_window_close_and_declined_invitation_releases_capacity(): void
    {
        $paper = $this->screened();
        $otherPaper = $this->screened();
        $workflow = app(ReviewWorkflow::class);
        $second = User::create(['name' => 'Synthetic Reviewer Two', 'email' => 'reviewer.two@example.test', 'password' => 'Synthetic!123', 'active' => true]);
        $firstId = $workflow->grant($this->chair->id, $this->conference->id, $this->other->id, 1);
        $secondId = $workflow->grant($this->chair->id, $this->conference->id, $second->id, 1);
        $this->clearance($otherPaper, $firstId);
        $declined = $workflow->invite($this->chair->id, $this->conference->id, $otherPaper->id, $firstId, '2027-01-04T00:00:00Z');
        $this->actingAs($this->other)->post('/en/reviews/'.$declined.'/response', ['response' => 'decline'])->assertStatus(303);
        $this->get('/en/reviews/'.$declined.'/file')->assertNotFound();
        $this->post('/en/reviews/'.$declined.'/submit', ['quality' => 3, 'originality' => 3, 'comment' => 'Rejected'])->assertConflict();
        foreach ([[$firstId, $this->other->id], [$secondId, $second->id]] as [$member, $user]) {
            $this->clearance($paper, $member);
            $id = $workflow->invite($this->chair->id, $this->conference->id, $paper->id, $member, '2027-01-04T00:00:00Z');
            $workflow->respond($user, $id, true);
            $workflow->submit($user, $id, ['quality' => 4, 'originality' => 4, 'comment' => 'Synthetic review']);
        }
        $this->travelTo(Carbon::parse('2027-01-10T13:30:00Z'));
        $this->assertSame(2, $workflow->chairView($this->chair->id, $this->conference->id, $paper->id)['valid']);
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
