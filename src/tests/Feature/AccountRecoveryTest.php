<?php

namespace Tests\Feature;

use App\Modules\Identity\Application\RecoveryCode;
use App\Modules\Identity\Infrastructure\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use LogicException;
use Tests\TestCase;

final class AccountRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $connection=DB::connection();
        if ($connection->getDatabaseName()!=='conferencese_test' || !in_array($connection->getConfig('host'),['localhost','127.0.0.1'],true) ||
            !str_contains((string)$connection->getPdo()->getAttribute(\PDO::ATTR_SERVER_VERSION),'MariaDB')) {
            throw new LogicException('Run product tests only against the dedicated local MariaDB conferencese_test database.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
    }

    private function requestCode(User $user): string
    {
        $this->post('/en/recovery',['email'=>$user->email])->assertStatus(303);
        $code=Mail::sent(RecoveryCode::class)->first()->code;
        Mail::assertSent(RecoveryCode::class,fn($mail)=>$mail->hasTo($user->email));
        $this->assertNotSame($code,DB::table('account_recoveries')->where('user_id',$user->id)->value('token_hash'));
        return $code;
    }

    public function test_recovery_is_single_use_and_revokes_old_sessions(): void
    {
        $user=User::where('email','member@example.test')->sole();
        $this->get('/fa/recovery')->assertOk()->assertSee('lang="fa" dir="rtl"',false);
        $code=$this->requestCode($user);
        DB::table('sessions')->insert(['id'=>'synthetic-old-session','user_id'=>$user->id,'payload'=>'synthetic','last_activity'=>time()]);
        $payload=['email'=>$user->email,'code'=>$code,'password'=>'NewSynthetic!123','password_confirmation'=>'NewSynthetic!123'];
        $this->post('/en/recovery/reset',$payload)->assertStatus(303);
        $this->assertDatabaseMissing('sessions',['id'=>'synthetic-old-session']);
        $this->assertDatabaseMissing('account_recoveries',['user_id'=>$user->id]);
        self::assertTrue(Hash::check('NewSynthetic!123',$user->fresh()->password));
        $this->postJson('/en/recovery/reset',$payload)->assertUnprocessable();
        $this->actingAs($user->fresh())->withSession(['account_session_version'=>0])->get('/en')->assertRedirect('/en/login');
        $this->post('/en/login',['email'=>$user->email,'password'=>'NewSynthetic!123'])->assertStatus(303);
        $this->get('/en')->assertOk();
    }

    public function test_unknown_invalid_and_expired_recovery_changes_no_credentials(): void
    {
        $user=User::where('email','member@example.test')->sole();
        $this->post('/en/recovery',['email'=>'absent@example.test'])->assertStatus(303);
        Mail::assertNothingSent();
        $code=$this->requestCode($user);
        $old=$user->password;
        DB::table('sessions')->insert(['id'=>'synthetic-unchanged-session','user_id'=>$user->id,'payload'=>'synthetic','last_activity'=>time()]);
        $memberships=DB::table('organization_memberships')->where('user_id',$user->id)->get()->toArray();
        $payload=['email'=>$user->email,'code'=>str_repeat('x',64),'password'=>'NewSynthetic!123','password_confirmation'=>'NewSynthetic!123'];
        $this->postJson('/en/recovery/reset',$payload)->assertUnprocessable();
        $this->travel(31)->minutes();
        $this->postJson('/en/recovery/reset',[...$payload,'code'=>$code])->assertUnprocessable();
        $this->assertSame($old,$user->fresh()->password);
        $this->assertSame(0,$user->fresh()->session_version);
        $this->assertDatabaseHas('sessions',['id'=>'synthetic-unchanged-session']);
        $this->assertEquals($memberships,DB::table('organization_memberships')->where('user_id',$user->id)->get()->toArray());
    }
}
