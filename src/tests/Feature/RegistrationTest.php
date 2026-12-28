<?php

namespace Tests\Feature;

use App\Modules\Conference\Application\ConferenceManagement;
use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Infrastructure\User;
use App\Modules\Registration\Application\RegistrationWorkflow;
use App\Modules\Registration\Application\PaymentSimulator;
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

final class RegistrationTest extends TestCase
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

    private function configure(int $amount,int $capacity): void
    {
        $this->actingAs($this->chair)->post('/en/conferences/'.$this->conference->id.'/registration-settings',[
            'capacity'=>$capacity,'amount'=>$amount,'reservation_minutes'=>15,'opens_at'=>'2027-01-01T00:00','closes_at'=>'2027-01-10T00:00',
        ])->assertStatus(303);
    }
    private function register(User $actor,?string $key=null): int
    {
        $key??=(string)Str::uuid();
        $this->actingAs($actor)->post('/en/events/'.$this->conference->id.'/registration',['request_key'=>$key])->assertStatus(303);
        return DB::table('registrations')->where('request_key',$key)->value('id');
    }
    public function test_attendance_needs_confirmed_registration_and_scoped_admission_authority(): void
    {
        $this->configure(0, 3);
        $id = $this->register($this->author);
        $second = $this->register($this->other);
        $event = $this->conference->id;
        $desk = '/en/conferences/'.$event.'/attendance';
        $this->actingAs($this->chair)->get($desk)->assertNotFound();
        $this->post($desk.'/'.$id.'/check-in')->assertNotFound();
        $access = app(ConferencePermissions::class);
        $access->provision($this->other->id, $event, $this->chair->id, 'attendance');
        $this->get('/en/attendance')->assertOk()->assertSee($this->conference->title);
        $this->get($desk)->assertOk()->assertSee('#'.$id);
        $this->post($desk.'/'.$id.'/issue')->assertConflict();
        $this->assertDatabaseCount('attendance_certificates', 0);
        $this->post($desk.'/'.$id.'/check-in')->assertStatus(303)->assertSessionHas('entry_id');
        $entry = DB::table('check_ins')->sole();
        $this->post($desk.'/'.$id.'/check-in')->assertSessionHas('entry_id', $entry->id);
        $this->assertDatabaseCount('check_ins', 1);
        $this->get('/fa/conferences/'.$event.'/attendance')->assertOk()->assertSee('#'.$entry->id);
        $other = Conference::where('created_by', $this->other->id)->sole();
        $this->publish($other);
        $access->provision($this->other->id, $other->id, $this->chair->id, 'attendance');
        $this->post('/en/conferences/'.$other->id.'/attendance/'.$id.'/check-in')->assertNotFound();
        $this->actingAs($this->other)->post('/en/events/'.$event.'/registration/'.$second.'/cancel')->assertStatus(303);
        $this->actingAs($this->chair)->post($desk.'/'.$second.'/check-in')->assertConflict();
        $this->assertDatabaseCount('check_ins', 1);
        $access->revokePermission($this->other->id, $event, $this->chair->id, 'attendance');
        $this->post($desk.'/'.$id.'/issue')->assertNotFound();
    }

    public function test_pending_payment_does_not_authorize_attendance(): void
    {
        $this->configure(150, 1);
        $id = $this->register($this->author);
        $event = $this->conference->id;
        app(ConferencePermissions::class)->provision($this->other->id, $event, $this->chair->id, 'attendance');
        $this->actingAs($this->chair)->post('/en/conferences/'.$event.'/attendance/'.$id.'/check-in')->assertConflict();
        $this->assertDatabaseCount('check_ins', 0);
    }

    public function test_certificate_is_unique_private_retrievable_and_revocation_preserves_history(): void
    {
        $this->configure(0, 2);
        $id = $this->register($this->author);
        $event = $this->conference->id;
        $desk = '/en/conferences/'.$event.'/attendance/'.$id;
        app(ConferencePermissions::class)->provision($this->other->id, $event, $this->chair->id, 'attendance');
        $this->actingAs($this->chair)->post($desk.'/check-in')->assertStatus(303);
        $this->post($desk.'/issue')->assertStatus(303);
        $record = DB::table('attendance_certificates')->sole();
        $url = '/en/conferences/'.$event.'/certificates/'.$record->reference;
        $this->post($desk.'/issue')->assertRedirect($url);
        $this->assertDatabaseCount('attendance_certificates', 1);
        $this->get($url)->assertOk()->assertSee($this->author->name)->assertSee($record->reference);
        $this->actingAs($this->other)->get($url)->assertNotFound();
        $this->actingAs($this->author)->get('/en/events/'.$event.'/registration')->assertOk()->assertSee($record->reference);
        $this->get($url)->assertOk()->assertDontSee('Revoke certificate');
        $this->post($url.'/revoke', ['reason' => 'Forbidden'])->assertNotFound();
        $this->actingAs($this->chair)->post($url.'/revoke', ['reason' => ' '])->assertSessionHasErrors('reason');
        $this->post($url.'/revoke', ['reason' => 'Incorrect name'])->assertStatus(303);
        $this->post($url.'/revoke', ['reason' => 'Overwrite'])->assertStatus(303);
        $this->assertDatabaseHas('attendance_certificates', ['reference'=>$record->reference, 'reason'=>'Incorrect name']);
        $this->get($url)->assertOk()->assertSee('Certificate revoked');
        $this->post($desk.'/issue')->assertStatus(303);
        $this->assertDatabaseCount('attendance_certificates', 2);
        self::assertSame(1, DB::table('attendance_certificates')->whereNull('revoked_at')->count());
        self::assertSame(2, DB::table('identity_audit_events')->where('operation', 'certificate_issued')->count());
        self::assertSame(1, DB::table('identity_audit_events')->where('operation', 'certificate_revoked')->count());
        $this->actingAs($this->author)->post('/en/events/'.$event.'/registration/'.$id.'/cancel')->assertStatus(303);
        $latest = DB::table('attendance_certificates')->whereNull('revoked_at')->sole();
        $this->get('/en/conferences/'.$event.'/certificates/'.$latest->reference)->assertConflict();
    }

    public function test_free_registration_is_idempotent_and_capacity_is_scoped(): void
    {
        $this->configure(0,1);
        $key=(string)Str::uuid(); $id=$this->register($this->author,$key);
        self::assertSame($id,$this->register($this->author,$key));
        $url='/en/events/'.$this->conference->id.'/registration';
        $this->post($url,['request_key'=>(string)Str::uuid()])->assertConflict();
        $this->actingAs($this->other)->post($url,['request_key'=>(string)Str::uuid()])->assertConflict();
        $this->assertDatabaseHas('registrations',['id'=>$id,'state'=>'confirmed']);
        $this->assertDatabaseCount('registration_payment_attempts',0);
        $this->actingAs($this->author)->post($url.'/'.$id.'/cancel')->assertStatus(303);
        $this->assertDatabaseHas('registrations',['id'=>$id,'state'=>'cancelled']);
        $this->register($this->other);
        $this->assertDatabaseCount('registrations',2);
    }

    public function test_paid_success_is_unique_and_finance_cancellation_preserves_history(): void
    {
        $this->configure(150,1);
        $url='/en/events/'.$this->conference->id.'/registration';
        $this->actingAs($this->author)->postJson($url,['request_key'=>(string)Str::uuid(),'amount'=>1])->assertUnprocessable();
        $id=$this->register($this->author);
        $this->assertDatabaseHas('registrations',['id'=>$id,'state'=>'pending']);
        $attempt=DB::table('registration_payment_attempts')->sole();
        $workflow=app(RegistrationWorkflow::class); $sim=app(PaymentSimulator::class);
        try {
            $workflow->callback($attempt->reference,1,$attempt->reference,'success',$sim->sign($attempt->reference,1,$attempt->reference,'success'));
            self::fail('Wrong amount accepted');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $error) { self::assertSame(422,$error->getStatusCode()); }
        $this->assertDatabaseCount('registration_payments',0);
        $this->post($url.'/'.$id.'/simulate',['outcome'=>'success'])->assertStatus(303);
        $this->post($url.'/'.$id.'/simulate',['outcome'=>'success'])->assertStatus(303);
        $this->assertDatabaseHas('registrations',['id'=>$id,'state'=>'confirmed']);
        $this->assertDatabaseCount('registration_payments',1); $this->assertDatabaseCount('registration_receipts',1);
        $this->get($url)->assertOk()->assertSee('Receipt');
        $this->post($url.'/'.$id.'/cancel')->assertStatus(303);
        $this->assertDatabaseHas('registration_financial_reviews',['registration_id'=>$id,'reason'=>'cancelled_paid']);
        $this->assertDatabaseCount('registration_payments',1); $this->assertDatabaseCount('registration_receipts',1);
        $finance='/en/conferences/'.$this->conference->id.'/finance';
        $this->get($finance)->assertNotFound();
        app(ConferencePermissions::class)->provision($this->chair->id,$this->conference->id,$this->other->id,'finance');
        $this->actingAs($this->other)->get($finance)->assertOk()->assertSee('150');
        $this->get('/en/finance')->assertOk()->assertSee($this->conference->title);
        $this->get('/en/papers')->assertSee('href="'.route('registration.finance.index', 'en').'"', false);
        $this->actingAs($this->author)->get('/en/papers')
            ->assertDontSee('href="'.route('registration.finance.index', 'en').'"', false);
        $this->actingAs($this->other);
        $report=$workflow->finance($this->other->id,$this->conference->id); self::assertSame(150,$report['total']);
        $other=Conference::where('created_by',$this->other->id)->sole();
        $this->publish($other);
        $this->get('/en/conferences/'.$other->id.'/finance')->assertNotFound();
    }

    public function test_late_payment_does_not_restore_expired_reservation(): void
    {
        $this->configure(150,1);
        $id=$this->register($this->author);
        $url='/en/events/'.$this->conference->id.'/registration';
        $attempt=DB::table('registration_payment_attempts')->sole();
        $workflow=app(RegistrationWorkflow::class);
        try { $workflow->callback($attempt->reference,150,$attempt->reference,'success','invalid'); self::fail('Invalid signature accepted'); }
        catch (\Symfony\Component\HttpKernel\Exception\HttpException $error) { self::assertSame(422,$error->getStatusCode()); }
        $this->travel(15)->minutes();
        $replacement=$this->register($this->other);
        $this->actingAs($this->author)->post($url.'/'.$id.'/simulate',['outcome'=>'success'])->assertStatus(303);
        $this->post($url.'/'.$id.'/simulate',['outcome'=>'success'])->assertStatus(303);
        $this->assertDatabaseHas('registrations',['id'=>$id,'state'=>'expired']);
        $this->assertDatabaseHas('registrations',['id'=>$replacement,'state'=>'pending']);
        $this->assertDatabaseHas('registration_payments',['state'=>'late','amount'=>150]);
        $this->assertDatabaseCount('registration_financial_reviews',1); $this->assertDatabaseCount('registration_receipts',0);
        $this->actingAs($this->other)->post($url.'/'.$id.'/cancel')->assertNotFound();
    }

    public function test_registration_closed_and_cancellation_after_start_are_rejected(): void
    {
        $this->configure(0,2);
        $id=$this->register($this->author);
        $url='/en/events/'.$this->conference->id.'/registration';
        $this->travelTo(Carbon::parse('2027-01-10T00:00:00Z'));
        $this->actingAs($this->other)->post($url,['request_key'=>(string)Str::uuid()])->assertConflict();
        $this->travelTo(Carbon::parse('2027-02-01T05:30:00Z'));
        $this->actingAs($this->author)->post($url.'/'.$id.'/cancel')->assertConflict();
        $this->assertDatabaseHas('registrations',['id'=>$id,'state'=>'confirmed']);
        app(ConferencePermissions::class)->provision($this->other->id,$this->conference->id,$this->chair->id,'retention');
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2028-03-01T00:00:00Z'));
        app(\App\Modules\Audit\Application\RetentionWorkflow::class)->apply($this->chair->id,$this->conference->id);
        $this->assertDatabaseMissing('registration_events',['conference_id'=>$this->conference->id,'operation'=>'registered_free']);
        $this->assertDatabaseHas('registrations',['id'=>$id,'state'=>'confirmed']);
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

}
