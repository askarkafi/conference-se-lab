<?php

namespace Tests\Feature;

use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Infrastructure\OrganizationMembership;
use App\Modules\Identity\Infrastructure\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

final class ProductFoundationTest extends TestCase
{
    use RefreshDatabase;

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
    }

    public function test_guest_sees_localized_sign_in_and_private_paths_require_authentication(): void
    {
        $this->get('/up')->assertOk();
        $this->get('/')->assertRedirect('/fa');
        $this->get('/fa/login')->assertOk()->assertSee('lang="fa" dir="rtl"', false)->assertSee('/favicon.ico');
        $this->get('/en/login')->assertOk()->assertSee('lang="en" dir="ltr"', false)->assertSee('/favicon.ico');
        $this->get('/en/conferences/1')->assertRedirect('/en/login');
        $this->get('/de/login')->assertNotFound();
    }

    public function test_active_account_can_login_see_its_workspace_and_logout(): void
    {
        $this->post('/en/login', ['email' => 'organizer.a@example.test', 'password' => 'LocalDemo!051'])
            ->assertStatus(303)->assertRedirect('/en');
        $this->assertAuthenticatedAs($this->account('organizer.a'));
        config(['appearance.default' => 'burgundy-cream']);
        $this->get('/en')->assertOk()
            ->assertSee('data-palette="burgundy-cream"', false)
            ->assertSee('data-layout="workspace"', false)
            ->assertSee('همایش ملی مهندسی نرم‌افزار')->assertDontSee('Research Systems Forum');
        $this->post('/en/logout')->assertStatus(303)->assertRedirect('/en/login');
        $this->assertGuest();
    }

    public function test_invalid_password_and_inactive_accounts_are_denied(): void
    {
        $this->post('/fa/login', ['email' => 'organizer.a@example.test', 'password' => 'incorrect'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->account('organizer.a')->update(['active' => false]);
        $this->post('/fa/login', ['email' => 'organizer.a@example.test', 'password' => 'LocalDemo!051'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_disabling_an_account_ends_its_existing_session(): void
    {
        $user = $this->account('organizer.a');
        $this->actingAs($user);
        $user->update(['active' => false]);

        $this->get('/en')->assertRedirect('/en/login');
        $this->assertGuest();
    }

    public function test_organizer_can_read_only_own_draft_and_other_ids_are_hidden(): void
    {
        $actor = $this->account('organizer.a');
        $own = Conference::where('created_by', $actor->id)->sole();
        $other = Conference::where('created_by', '<>', $actor->id)->sole();

        $this->actingAs($actor)->get('/fa/conferences/'.$own->id)
            ->assertOk()->assertSee($own->title)->assertSee('Asia/Tehran');
        $this->get('/fa/conferences/'.$other->id)->assertNotFound();
        $this->get('/fa/conferences/99999')->assertNotFound();
    }

    public function test_revocation_removes_workspace_and_direct_draft_access(): void
    {
        $actor = $this->account('organizer.a');
        $own = Conference::where('created_by', $actor->id)->sole();
        OrganizationMembership::where('user_id', $actor->id)->update(['revoked_at' => now()]);

        $this->actingAs($actor)->get('/fa')->assertOk()->assertDontSee($own->title);
        $this->get('/fa/conferences/'.$own->id)->assertNotFound();
    }

    public function test_ordinary_member_cannot_list_or_view_a_draft(): void
    {
        $draft = Conference::where('created_by', $this->account('organizer.a')->id)->sole();
        $this->actingAs($this->account('member'))->get('/en')->assertOk()->assertDontSee($draft->title);
        $this->get('/en/conferences/'.$draft->id)->assertNotFound();
    }

    public function test_idempotent_seed_and_conference_key_are_backed_by_mariadb(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('conferences', 2);
        $this->assertDatabaseCount('organization_memberships', 3);
        $draft = Conference::where('created_by', $this->account('organizer.a')->id)->sole();
        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        $draft->replicate()->save();
    }

    private function account(string $localPart): User
    {
        return User::where('email', $localPart.'@example.test')->sole();
    }
}
