<?php

namespace Tests\Feature;

use App\Modules\Conference\Application\ConferenceManagement;
use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Infrastructure\User;
use App\Modules\Submission\Application\PrivatePdf;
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

final class PapersTest extends TestCase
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

    public function test_versioned_submission_window_inclusive_start_exclusive_end_and_extension(): void
    {
        $this->actingAs($this->author);
        $this->travelTo(Carbon::parse('2027-01-01T05:29:59Z'));
        $this->postJson($this->url(), $this->payload())->assertUnprocessable()->assertJsonValidationErrors('submission');
        $this->travelTo(Carbon::parse('2027-01-01T05:30:00Z'));
        $first = $this->submit();
        $old = $first->currentVersion()->firstOrFail();
        $baseline = $this->conference->versions()->where('version', 1)->sole();
        self::assertSame($baseline->id, $old->policy_version_id);
        $this->travelTo(Carbon::parse('2027-01-10T13:30:00Z'));
        $this->postJson($this->url(), $this->payload())->assertUnprocessable()->assertJsonValidationErrors('submission');
        $this->postJson('/en/papers/'.$first->id.'/versions', $this->payload())
            ->assertUnprocessable()->assertJsonValidationErrors('submission');
        $this->actingAs($this->other)->putJson('/en/conferences/'.$this->conference->id.'/schedule', [
            'submission_end' => '2027-01-15T17:00', 'reason' => 'Unauthorized request',
        ])->assertNotFound();
        $this->actingAs($this->author);

        $management = app(ConferenceManagement::class);
        $management->schedule($this->chair->id, $this->conference->id, [
            'submission_start' => '2027-01-01T09:00', 'submission_end' => '2027-01-15T17:00', 'reason' => 'Official extension',
        ]);
        $this->postJson($this->url(), $this->payload())->assertUnprocessable()->assertJsonValidationErrors('submission');
        $management->publish($this->chair->id, $this->conference->id);
        $this->post('/en/papers/'.$first->id.'/versions', $this->payload(['title' => 'Revision']))->assertStatus(303);
        self::assertSame($baseline->id, $old->fresh()->policy_version_id);
        self::assertSame($this->conference->versions()->where('version', 2)->sole()->id,
            $first->currentVersion()->firstOrFail()->policy_version_id);
        $this->assertDatabaseCount('papers', 1);
        $this->assertDatabaseCount('paper_versions', 2);
    }

    public function test_registered_paper_replays_and_private_files_are_bound_to_owner_and_version(): void
    {
        $this->actingAs($this->author)->get('/fa/events/'.$this->conference->id.'/papers')
            ->assertOk()->assertSee('lang="fa" dir="rtl"', false);
        $request = $this->payload(['coauthors' => "Synthetic coauthor\nSecond coauthor"]);
        $this->post($this->url(), $request)->assertStatus(303);
        $paper = Paper::sole();
        $initial = $paper->currentVersion()->firstOrFail();
        $this->post($this->url(), $request)->assertStatus(303)->assertRedirect('/en/papers/'.$paper->id);
        $this->post($this->url(), [...$request, 'title' => 'Conflict'])->assertConflict();
        $this->assertDatabaseCount('paper_authors', 3);
        $this->assertDatabaseCount('paper_versions', 1);
        Storage::disk('papers')->assertExists($initial->private_path);
        $download = '/en/papers/'.$paper->id.'/files/'.$initial->id;
        $result = $this->get($download)->assertOk()->assertDownload('manuscript-v1.pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        self::assertSame(file_get_contents($this->fixture()), $result->streamedContent());
        $this->get('/storage/'.$initial->private_path)->assertForbidden();
        $this->actingAs($this->other)->get('/en/papers/'.$paper->id)->assertNotFound();
        $this->get($download)->assertNotFound();
        $this->post('/en/papers/'.$paper->id.'/versions', $this->payload())->assertNotFound();

        $this->actingAs($this->author);
        $revision = $this->payload(['title' => 'Corrected paper']);
        $this->post('/en/papers/'.$paper->id.'/versions', $revision)->assertStatus(303);
        $this->post('/en/papers/'.$paper->id.'/versions', $revision)->assertStatus(303);
        $this->assertDatabaseCount('paper_versions', 2);
        $this->get($download)->assertOk();
        $this->get('/en/papers/'.$paper->id)->assertSee('Corrected paper')->assertSee('Synthetic coauthor');
        $paper->update(['status' => 'decision_pending']);
        $this->get('/en/papers/'.$paper->id)->assertSee('Under review')->assertDontSee('decision_pending');
        $this->post('/en/papers/'.$paper->id.'/withdrawal')->assertConflict();
    }

    public function test_unpublished_inactive_or_other_conference_track_cannot_be_used(): void
    {
        $otherConference = Conference::where('created_by', $this->other->id)->sole();
        $other = $this->publish($otherConference);
        $management = app(ConferenceManagement::class);
        $management->track($this->chair->id, $this->conference->id, null, ['title' => 'Unpublished track']);
        $hidden = $this->conference->tracks()->where('title', 'Unpublished track')->sole();
        $this->actingAs($this->author);
        foreach ([$other, $hidden->id] as $track) {
            $this->postJson($this->url(), $this->payload(['track_id' => $track]))
                ->assertUnprocessable()->assertJsonValidationErrors('track_id');
        }
        $this->get('/en/events/'.$this->conference->id.'/papers')->assertDontSee('Unpublished track');
        $management->track($this->chair->id, $this->conference->id, $this->track, ['title' => 'Track A', 'active' => false]);
        $this->postJson($this->url(), $this->payload())->assertUnprocessable()->assertJsonValidationErrors('track_id');
        $this->assertDatabaseCount('papers', 0);
    }

    public function test_real_pdf_bytes_enforce_size_type_and_anonymity_acknowledgement(): void
    {
        $this->post($this->url(), $this->payload())->assertRedirect('/en/login');
        $this->actingAs($this->author);
        $this->postJson($this->url(), $this->payload(['anonymous' => '0']))
            ->assertUnprocessable()->assertJsonValidationErrors('anonymous');
        $this->postJson($this->url(), $this->payload(['pdf' => $this->upload('paper.pdf', 'plain text')]))
            ->assertUnprocessable()->assertJsonValidationErrors('pdf');
        $this->postJson($this->url(), $this->payload(['pdf' => $this->upload('paper.txt', file_get_contents($this->fixture()))]))
            ->assertUnprocessable()->assertJsonValidationErrors('pdf');
        $this->postJson($this->url(), $this->payload(['pdf' => $this->largePdf(PrivatePdf::MAX_BYTES + 1)]))
            ->assertUnprocessable()->assertJsonValidationErrors('pdf');
        $this->post($this->url(), $this->payload(['pdf' => $this->largePdf(PrivatePdf::MAX_BYTES)]))->assertStatus(303);
        $version = PaperVersion::sole();
        self::assertSame(20_971_520, $version->bytes);
        $download = '/en/papers/'.$version->paper_id.'/files/'.$version->id;
        $this->get($download)->assertOk()->assertDownload('manuscript-v1.pdf');
        $this->actingAs($this->other)->get($download)->assertNotFound();
        $this->assertDatabaseCount('papers', 1);
    }

    public function test_screening_is_anonymous_scoped_and_stale_or_flagged_versions_cannot_pass(): void
    {
        $this->actingAs($this->author);
        $fixture = file_get_contents($this->fixture());
        $flag = UploadedFile::fake()->createWithContent('flagged.pdf', str_replace('%%EOF', '/Author (Placeholder)'.PHP_EOL.'%%EOF', $fixture));
        $paper = $this->submit(['pdf' => $flag]);
        $first = $paper->currentVersion()->firstOrFail();
        self::assertSame(['metadata'], $first->metadata_flags);
        $route = '/en/events/'.$this->conference->id.'/screening/'.$paper->id;
        $form = ['version_id' => $first->id, 'outcome' => 'pass', 'reviewed' => '1'];
        $this->actingAs($this->other)->get($route)->assertNotFound();
        $wrongTrack = $this->conference->tracks()->create(['title' => 'Unrelated scope', 'active' => true]);
        DB::table('conference_scientific_roles')->insert([
            'conference_id' => $this->conference->id, 'track_id' => $wrongTrack->id, 'user_id' => $this->other->id,
        ]);
        $this->post($route, $form)->assertNotFound();
        $this->actingAs($this->chair)->get($route)->assertOk()->assertSee('flagged for human review')
            ->assertDontSee($this->author->name)->assertDontSee($first->private_path);
        $this->postJson($route, $form)->assertUnprocessable()->assertJsonValidationErrors('outcome');
        $this->postJson($route.'/inspect', ['version_id' => $first->id])->assertUnprocessable();
        $this->post($route.'/inspect', ['version_id' => $first->id, 'inspection_reason' => 'Check flagged metadata'])
            ->assertOk()->assertDownload('manuscript-v1.pdf');
        $this->assertDatabaseHas('paper_screenings', ['version_id' => $first->id, 'outcome' => 'inspection', 'actor_id' => $this->chair->id]);

        $this->actingAs($this->author)->post('/en/papers/'.$paper->id.'/versions', $this->payload())->assertStatus(303);
        $next = $paper->currentVersion()->firstOrFail();
        DB::table('conference_scientific_roles')->insert([
            'conference_id' => $this->conference->id, 'track_id' => $paper->track_id, 'user_id' => $this->other->id,
        ]);
        $this->actingAs($this->other)->post($route, $form)->assertConflict();
        $this->postJson($route, ['version_id' => $next->id, 'outcome' => 'pass'])->assertUnprocessable()
            ->assertJsonValidationErrors('reviewed');
        $this->post($route, [...$form, 'version_id' => $next->id])->assertStatus(303);
        $candidate = app(AssignmentCandidate::class);
        self::assertSame($next->id, $candidate->forConference($this->conference->id, $paper->id)['version_id']);
        self::assertNull($candidate->forConference(999999, $paper->id));
        $this->actingAs($this->author)->post('/en/papers/'.$paper->id.'/withdrawal')->assertStatus(303);
        self::assertSame('withdrawn', $paper->fresh()->status);
        self::assertNull($candidate->forConference($this->conference->id, $paper->id));
    }

    public function test_desk_reject_requires_reason_and_does_not_create_assignment_candidate(): void
    {
        $paper = $this->actingAs($this->author)->submit();
        $version = $paper->currentVersion()->firstOrFail();
        self::assertNull(app(AssignmentCandidate::class)->forConference($this->conference->id, $paper->id));
        $route = '/en/events/'.$this->conference->id.'/screening/'.$paper->id;
        $input = ['version_id' => $version->id, 'outcome' => 'reject'];
        $this->actingAs($this->chair)->postJson($route, $input)->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->post($route, [...$input, 'reason' => 'Required scientific scope'])->assertStatus(303);
        self::assertSame('desk_rejected', $paper->fresh()->status);
        $this->assertDatabaseHas('paper_screenings', ['outcome' => 'reject', 'reason' => 'Required scientific scope']);
        self::assertNull(app(AssignmentCandidate::class)->forConference($this->conference->id, $paper->id));
    }

    public function test_file_and_metadata_roll_back_together_when_version_persistence_fails(): void
    {
        PaperVersion::creating(fn () => throw new RuntimeException('Deliberate write failure'));
        $this->actingAs($this->author)->post($this->url(), $this->payload())->assertServerError();
        $this->assertDatabaseCount('papers', 0);
        $this->assertDatabaseCount('paper_authors', 0);
        $this->assertDatabaseCount('paper_versions', 0);
        self::assertSame([], Storage::disk('papers')->allFiles());
    }

    public function test_database_rejects_version_of_another_conference_policy(): void
    {
        $paper = $this->actingAs($this->author)->submit();
        $otherConference = Conference::where('created_by', $this->other->id)->sole();
        $this->publish($otherConference);
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('paper_version_policy_scope_fk');
        DB::table('paper_versions')->where('paper_id', $paper->id)
            ->update(['policy_version_id' => $otherConference->versions()->sole()->id]);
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

    private function largePdf(int $bytes): UploadedFile
    {
        $padding = $bytes - array_sum(array_map(strlen(...), $this->pdfEnvelope(0)));
        $difference = $padding + array_sum(array_map(strlen(...), $this->pdfEnvelope($padding))) - $bytes;
        $padding -= $difference;
        [$start, $end] = $this->pdfEnvelope($padding);
        $stream = $this->uploadStream();
        fwrite($stream, $start);
        while ($padding > 0) {
            $size = min(65536, $padding);
            fwrite($stream, str_repeat(' ', $size));
            $padding -= $size;
        }
        fwrite($stream, $end);
        self::assertSame($bytes, ftell($stream));

        return new UploadedFile(stream_get_meta_data($stream)['uri'], 'limit.pdf', 'application/pdf', UPLOAD_ERR_OK, true);
    }

    private function pdfEnvelope(int $padding): array
    {
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Count 1 /Kids [3 0 R] >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R >>',
        ];
        $start = "%PDF-1.4\n";
        $entries = "0000000000 65535 f \n";
        foreach ($objects as $index => $object) {
            $entries .= sprintf("%010d 00000 n \n", strlen($start));
            $start .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $entries .= sprintf("%010d 00000 n \n", strlen($start));
        $start .= "4 0 obj\n<< /Length ".($padding + 5)." >>\nstream\nq\n";
        $end = "\nQ\nendstream\nendobj\n";
        $offset = strlen($start) + $padding + strlen($end);

        return [$start, $end."xref\n0 5\n".$entries."trailer\n<< /Root 1 0 R /Size 5 >>\nstartxref\n".$offset."\n%%EOF\n"];
    }

    private function upload(string $name, string $content): UploadedFile
    {
        $stream = $this->uploadStream();
        fwrite($stream, $content);

        return new UploadedFile(stream_get_meta_data($stream)['uri'], $name, 'application/pdf', UPLOAD_ERR_OK, true);
    }

    private function uploadStream()
    {
        $stream = tmpfile();
        if ($stream === false) {
            throw new LogicException('PHP must have a writable temporary directory for upload tests.');
        }
        $this->uploads[] = $stream;

        return $stream;
    }
}
