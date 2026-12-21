<?php

namespace Database\Seeders;

use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Infrastructure\User;
use App\Modules\Identity\Contracts\ConferencePermissions;
use App\Modules\Registration\Application\RegistrationWorkflow;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

final class RegistrationDemoSeeder extends Seeder
{
    public function run(RegistrationWorkflow $registration, ConferencePermissions $permissions): void
    {
        if (!app()->environment('local') || DB::connection()->getDatabaseName()!=='conferencese_dev' ||
            !in_array(DB::connection()->getConfig('host'),['localhost','127.0.0.1'],true)) {
            throw new LogicException('Synthetic registration demo requires the local development database.');
        }
        $this->call(IdentityPrivacyDemoSeeder::class);
        $conference=Conference::where('creation_key','d469cb3a-eef6-44b5-8332-fc95269d2271')->sole();
        $chair=User::where('email','organizer.a@example.test')->sole();
        if ($registration->organizerPolicy($chair->id,$conference->id)===null) {
            $registration->settings($chair->id,$conference->id,['capacity'=>20,'amount'=>150,'reservation_minutes'=>15,
                'opens_at'=>now()->subDay()->utc()->format('Y-m-d\TH:i'),'closes_at'=>now()->addDays(30)->utc()->format('Y-m-d\TH:i')]);
        }
        $this->command->line('/fa/events/'.$conference->id.'/registration');
        $this->command->line('/fa/conferences/'.$conference->id.'/registration-settings');
        $this->command->line('/fa/conferences/'.$conference->id.'/finance');
    }
}
