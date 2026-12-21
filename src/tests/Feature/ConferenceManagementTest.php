<?php

namespace Tests\Feature;

use App\Modules\Conference\Application\ConferenceManagement;
use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Infrastructure\OrganizationMembership;
use App\Modules\Identity\Infrastructure\User;
use Database\Seeders\DatabaseSeeder;
use DateTimeImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use RuntimeException;
use Tests\TestCase;

final class ConferenceManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $organizer;

    private Conference $conference;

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
        $this->seed(DatabaseSeeder::class);
        $this->organizer = User::where('email', 'organizer.a@example.test')->sole();
        $this->conference = Conference::where('created_by', $this->organizer->id)->sole();
    }

    public function test_create_form_and_replay_return_one_private_draft_even_after_editing(): void
    {
        $this->actingAs($this->organizer)->get('/fa/conferences/create')->assertOk()
            ->assertSee('lang="fa" dir="rtl"', false)
            ->assertSee('name="creation_key"', false)
            ->assertSee('/en/conferences/create')
            ->assertDontSee('Research Systems Forum');
        $input = [
            'organization_id' => $this->conference->organization_id,
            'title' => '  Local conference  ',
            'timezone' => 'Asia/Tehran',
            'creation_key' => (string) Str::uuid(),
        ];
        $first = $this->post('/en/conferences', $input)->assertStatus(303);
        $draft = Conference::where('creation_key', $input['creation_key'])->sole();
        $draftUrl = '/en/conferences/'.$draft->id;
        $first->assertRedirect($draftUrl);
        $this->assertSame('Local conference', $draft->title);
        $this->assertSame('draft', $draft->status);
        $this->assertSame($this->organizer->id, $draft->created_by);
        $this->assertDatabaseCount('organization_memberships', 3);
        $this->get('/en/events/'.$draft->id)->assertNotFound();

        $this->put($draftUrl.'/settings', $this->settings(['title' => 'Edited title']))->assertStatus(303);
        $this->post('/en/conferences', [...$input, 'creation_key' => strtoupper($input['creation_key'])])
            ->assertStatus(303)->assertRedirect($draftUrl);
        $this->post('/en/conferences', [...$input, 'title' => 'Different draft'])->assertConflict();
        $this->assertDatabaseCount('conferences', 3);
    }

    public function test_create_rejects_invalid_and_unauthorized_requests(): void
    {
        $input = [
            'organization_id' => $this->conference->organization_id,
            'title' => 'Conference',
            'timezone' => 'Asia/Tehran',
            'creation_key' => (string) Str::uuid(),
        ];
        $this->post('/en/conferences', $input)->assertRedirect('/en/login');
        $member = User::where('email', 'member@example.test')->sole();
        $this->actingAs($member)->get('/en/conferences/create')->assertForbidden();
        $this->post('/en/conferences', $input)->assertForbidden();
        $this->actingAs($this->organizer);
        $this->post('/en/conferences', [...$input, 'organization_id' => 99999])->assertForbidden();
        $other = Conference::where('id', '<>', $this->conference->id)->sole();
        $this->post('/en/conferences', [...$input, 'organization_id' => $other->organization_id])->assertForbidden();
        $this->postJson('/en/conferences', [...$input, 'title' => ' ', 'timezone' => 'bad/zone', 'creation_key' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors(['title', 'timezone', 'creation_key']);
        $this->postJson('/fa/conferences', [...$input, 'title' => ' '])->assertUnprocessable()
            ->assertJsonPath('errors.title.0', 'وارد کردن «عنوان کنفرانس» ضروری است.');
        $this->postJson('/en/conferences', [...$input, 'status' => null, 'created_by' => 99, 'user_id' => 99, 'role' => 'organizer'])
            ->assertUnprocessable()->assertJsonValidationErrors(['status', 'created_by', 'user_id', 'role']);
        $this->assertDatabaseCount('conferences', 2);
    }

    public function test_mutations_are_scoped_to_creator_membership_and_same_conference(): void
    {
        $other = Conference::where('id', '<>', $this->conference->id)->sole();
        $otherTrack = $other->tracks()->create(['title' => 'Other track', 'active' => true]);
        $this->actingAs($this->organizer)->patch($this->url('/tracks/'.$otherTrack->id), ['track_title' => 'Edited', 'active' => '0'])
            ->assertNotFound();
        $this->post('/en/conferences/'.$other->id.'/publication')->assertNotFound();
        $this->get('/en/conferences/'.$other->id.'/edit')->assertNotFound();
        $this->assertTrue($otherTrack->fresh()->active);
        $this->assertSame('Other track', $otherTrack->fresh()->title);

        $sibling = app(ConferenceManagement::class)->create($this->organizer->id,
            $this->conference->organization_id, 'Another conference in the same organization',
            'Asia/Tehran', (string) Str::uuid());
        $siblingTrack = $sibling->tracks()->create(['title' => 'Sibling track', 'active' => true]);
        $this->patch($this->url('/tracks/'.$siblingTrack->id), ['track_title' => 'Edited', 'active' => 0])
            ->assertNotFound();
        $this->assertSame('Sibling track', $siblingTrack->fresh()->title);
        $this->assertTrue($siblingTrack->fresh()->active);

        OrganizationMembership::where('user_id', $this->organizer->id)->update(['revoked_at' => now()]);
        $this->get($this->url('/edit'))->assertNotFound();
        $this->put($this->url('/settings'), $this->settings())->assertNotFound();
        $this->post($this->url('/tracks'), ['track_title' => 'Blocked track'])->assertNotFound();
        $this->put($this->url('/schedule'), $this->window())->assertNotFound();
        $this->post($this->url('/publication'))->assertNotFound();
        $this->assertDatabaseCount('conference_policy_versions', 0);
        $this->assertDatabaseCount('conference_publications', 0);
    }

    public function test_publish_requires_saved_settings_a_valid_window_and_an_active_owned_track(): void
    {
        $this->actingAs($this->organizer)->get($this->url('/edit'))->assertOk();
        $this->postJson($this->url('/publication'))->assertUnprocessable()->assertJsonValidationErrors('publication');
        $this->put($this->url('/schedule'), $this->window())->assertStatus(303);
        $other = Conference::where('id', '<>', $this->conference->id)->sole();
        $other->tracks()->create(['title' => 'Other organization', 'active' => true]);
        $this->postJson($this->url('/publication'))->assertUnprocessable()
            ->assertJsonPath('errors.publication.0', __('conference.publish_tracks'));

        $this->post($this->url('/tracks'), ['track_title' => '  Scientific track  '])->assertStatus(303);
        $track = $this->conference->tracks()->sole();
        $this->assertSame('Scientific track', $track->title);
        $this->postJson($this->url('/publication'))->assertUnprocessable()
            ->assertJsonPath('errors.publication.0', __('conference.publish_settings'));

        $this->put($this->url('/settings'), $this->settings())->assertStatus(303);
        $this->patch($this->url('/tracks/'.$track->id), ['track_title' => 'Scientific track', 'active' => 0])->assertStatus(303);
        $this->postJson($this->url('/publication'))->assertUnprocessable()
            ->assertJsonPath('errors.publication.0', __('conference.publish_tracks'));
        $this->assertSame('draft', $this->conference->fresh()->status);
        $this->assertDatabaseCount('conference_publications', 0);

        $this->patch($this->url('/tracks/'.$track->id), ['track_title' => 'Scientific track', 'active' => 1])->assertStatus(303);
        $this->post($this->url('/publication'))->assertStatus(303);
        $this->assertSame('published', $this->conference->fresh()->status);
    }

    public function test_publication_exposes_only_the_escaped_public_snapshot_and_requires_republication(): void
    {
        $this->publishExample();
        $public = '/en/events/'.$this->conference->id;
        $this->get($public)->assertOk()->assertSee('data-layout="public-conference"', false)
            ->assertDontSee('data-layout="workspace"', false)->assertSee('/fa/events/'.$this->conference->id);
        auth()->logout();
        $this->get($public)->assertOk()->assertSee('Published title')
            ->assertSee('track A')->assertSee('contact@example.test')->assertSee('2027-01-20 10:00')
            ->assertSee('&lt;script&gt;', false)->assertDontSee('Research text <script>', false)
            ->assertDontSee('creation_fingerprint')->assertDontSee('organizer.a@example.test');
        $this->get('/fa/events/'.$this->conference->id)->assertOk()->assertSee('lang="fa" dir="rtl"', false);
        $this->actingAs($this->organizer)->put($this->url('/settings'), $this->settings(['title' => 'Private revision']))
            ->assertStatus(303);
        $this->get($public)->assertSee('Published title')->assertDontSee('Private revision');
        $this->post($this->url('/publication'))->assertStatus(303);
        $this->get($public)->assertSee('Private revision')->assertDontSee('Published title');
    }

    public function test_schedule_versions_use_utc_boundaries_and_audited_extensions(): void
    {
        $this->publishExample();
        $version = $this->conference->versions()->sole();
        $this->assertSame('2027-01-01T05:30:00+00:00', $version->windows['submission']['start']);
        $this->assertSame(['allowed' => true, 'policy_version_id' => $version->id, 'version' => 1],
            $version->windowDecision('submission', new DateTimeImmutable($version->windows['submission']['start'])));
        $this->assertFalse($version->windowDecision('submission', new DateTimeImmutable($version->windows['submission']['end']))['allowed']);
        $this->assertFalse($version->windowDecision('response', new DateTimeImmutable('2027-01-01T06:00:00Z'))['allowed']);
        $this->put($this->url('/schedule'), $this->window())->assertStatus(303);
        $this->assertDatabaseCount('conference_policy_versions', 1);
        $extended = $this->window(['submission_end' => '2027-01-13T17:00']);
        $this->putJson($this->url('/schedule'), $extended)->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->putJson($this->url('/schedule'), $this->window(['reason' => 'Reason', 'submission_end' => '2027-01-09T18:00']))
            ->assertUnprocessable()->assertJsonValidationErrors('submission_end');
        $this->put($this->url('/schedule'), [...$extended, 'reason' => 'Approved extension'])->assertStatus(303);
        $latest = $this->conference->versions()->where('version', 2)->sole();
        $this->assertSame('Approved extension', $latest->reason);
        $this->assertSame($this->organizer->id, $latest->changed_by);
        $this->assertSame($version->id, $this->conference->publication()->sole()->policy_version_id);
        $this->post($this->url('/publication'))->assertStatus(303);
        $this->assertSame($latest->id, $this->conference->publication()->sole()->policy_version_id);
        $this->assertDatabaseCount('conference_publications', 1);
    }

    public function test_invalid_and_ambiguous_local_dates_leave_policy_unchanged(): void
    {
        $this->actingAs($this->organizer);
        $this->put($this->url('/settings'), $this->settings(['timezone' => 'America/New_York']))->assertStatus(303);
        foreach (['2027-03-14T02:30', '2027-11-07T01:30', '2027-02-30T02:30'] as $start) {
            $this->putJson($this->url('/schedule'), $this->window(['submission_start' => $start]))
                ->assertUnprocessable()->assertJsonValidationErrors('submission_start');
        }
        $this->putJson($this->url('/schedule'), $this->window(['submission_end' => '2027-01-01T09:00']))
            ->assertUnprocessable()->assertJsonValidationErrors('submission_end');
        $this->assertDatabaseCount('conference_policy_versions', 0);
        $this->postJson($this->url('/publication'))->assertUnprocessable()->assertJsonValidationErrors('publication');
        $this->assertSame('draft',$this->conference->fresh()->status);
        $this->assertDatabaseCount('conference_publications',0);
        $this->put($this->url('/schedule'), $this->window())->assertStatus(303);
        $this->putJson($this->url('/settings'), $this->settings(['timezone' => 'UTC']))
            ->assertUnprocessable()->assertJsonValidationErrors('timezone');
        $this->assertSame('America/New_York', $this->conference->fresh()->timezone);
    }

    public function test_failed_status_write_rolls_back_the_inserted_publication(): void
    {
        $this->actingAs($this->organizer);
        $this->put($this->url('/settings'), $this->settings())->assertStatus(303);
        $this->put($this->url('/schedule'), $this->window())->assertStatus(303);
        $this->post($this->url('/tracks'), ['track_title' => 'track A'])->assertStatus(303);
        Conference::updating(function (Conference $conference): void {
            if ($conference->isDirty('status')) {
                throw new RuntimeException('Deliberate status write failure');
            }
        });
        try {
            app(ConferenceManagement::class)->publish($this->organizer->id, $this->conference->id);
            self::fail('The expected write failure did not occur.');
        } catch (RuntimeException $failure) {
            $this->assertSame('Deliberate status write failure', $failure->getMessage());
        }
        $this->assertDatabaseCount('conference_publications', 0);
        $this->assertSame('draft', $this->conference->fresh()->status);
        $this->get('/en/events/'.$this->conference->id)->assertNotFound();
    }

    public function test_database_rejects_a_publication_linked_to_another_conference_policy(): void
    {
        $this->publishExample();
        $publication = $this->conference->publication()->sole();
        $other = Conference::where('id', '<>', $this->conference->id)->sole();
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('publication_conference_policy_fk');
        DB::table('conference_publications')->insert([
            'conference_id' => $other->id, 'policy_version_id' => $publication->policy_version_id,
            'snapshot' => '{}', 'published_at' => now(),
        ]);
    }

    private function publishExample(): void
    {
        $this->actingAs($this->organizer);
        $this->put($this->url('/settings'), $this->settings())->assertStatus(303);
        $this->put($this->url('/schedule'), $this->window())->assertStatus(303);
        $this->post($this->url('/tracks'), ['track_title' => 'track A'])->assertStatus(303);
        $this->post($this->url('/publication'))->assertStatus(303);
    }

    private function url(string $suffix): string
    {
        return '/en/conferences/'.$this->conference->id.$suffix;
    }

    private function settings(array $extra = []): array
    {
        return [
            'title' => 'Published title', 'timezone' => 'Asia/Tehran',
            'call_text' => 'Research text <script>', 'contact_email' => 'contact@example.test',
            'event_start' => '2027-01-20T10:00', 'event_end' => '2027-01-21T17:00',
            ...$extra,
        ];
    }

    private function window(array $extra = []): array
    {
        return ['submission_start' => '2027-01-01T09:00', 'submission_end' => '2027-01-10T17:00', ...$extra];
    }
}
