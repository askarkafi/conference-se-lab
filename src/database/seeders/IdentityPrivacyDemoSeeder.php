<?php

namespace Database\Seeders;

use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Contracts\ConferencePermissions;
use App\Modules\Identity\Infrastructure\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

final class IdentityPrivacyDemoSeeder extends Seeder
{
    public function run(ConferencePermissions $permissions): void
    {
        if (!app()->environment('local') || DB::connection()->getDatabaseName()!=='conferencese_dev' ||
            !in_array(DB::connection()->getConfig('host'),['localhost','127.0.0.1'],true)) {
            throw new LogicException('Synthetic privacy demo requires the local development database.');
        }
        $this->call(DecisionDemoSeeder::class);
        $conference=Conference::where('creation_key','d469cb3a-eef6-44b5-8332-fc95269d2271')->sole();
        $actor=User::where('email','organizer.b@example.test')->sole();
        $delegate=User::where('email','organizer.a@example.test')->sole();
        // Fixture authorization only for the existing synthetic conference.
        DB::transaction(function () use ($conference,$actor,$delegate,$permissions): void {
            foreach (ConferencePermissions::PERMISSIONS as $permission) {
                if (!$permissions->has($delegate->id,$conference->id,$permission)) {
                    $permissions->provision($actor->id,$conference->id,$delegate->id,$permission);
                }
            }
        });
        $this->command->line('/fa/conferences/'.$conference->id.'/access');
        $this->command->line('/fa/conferences/'.$conference->id.'/audit');
        $this->command->line('actor='.$delegate->id.' conference='.$conference->id);
    }
}
