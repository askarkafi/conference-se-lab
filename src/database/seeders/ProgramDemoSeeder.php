<?php

namespace Database\Seeders;

use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Infrastructure\User;
use App\Modules\Program\Application\ProgramWorkflow;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

final class ProgramDemoSeeder extends Seeder
{
    public function run(ProgramWorkflow $program): void
    {
        if (!app()->environment('local') || DB::connection()->getDatabaseName()!=='conferencese_dev' ||
            !in_array(DB::connection()->getConfig('host'),['localhost','127.0.0.1'],true)) {
            throw new LogicException('Synthetic program demo requires the local development database.');
        }
        $this->call(RegistrationDemoSeeder::class);
        $conference=Conference::where('creation_key','d469cb3a-eef6-44b5-8332-fc95269d2271')->sole();
        $organizer=User::where('email','organizer.a@example.test')->sole();
        $data=$program->workspace($organizer->id,$conference->id);
        if ($data['sessions']->isEmpty()) {
            $start=Carbon::parse($data['conference']['start'],'UTC')->setTimezone($data['conference']['timezone']);
            $end=Carbon::parse($data['conference']['end'],'UTC');
            if ($start->copy()->addHours(2)->lte($end)) {
                $program->venue($organizer->id,$conference->id,'Synthetic hall');
                $venue=$program->workspace($organizer->id,$conference->id)['venues']->firstWhere('name','Synthetic hall');
                foreach (['Opening session','Second session'] as $title) {
                    $finish=$start->copy()->addHour();
                    $program->session($organizer->id,$conference->id,null,['title'=>$title,'venue_id'=>$venue->id,
                        'starts_at'=>$start->format('Y-m-d\TH:i'),'ends_at'=>$finish->format('Y-m-d\TH:i')]);
                    $start=$finish;
                }
            }
        }
        $this->command->line('/fa/conferences/'.$conference->id.'/program');
        $this->command->line('/fa/events/'.$conference->id.'/program (after publication)');
        $this->command->line('Assign a paper after its actual scientific decision is accepted and published.');
    }
}
