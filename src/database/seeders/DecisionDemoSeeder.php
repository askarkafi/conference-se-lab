<?php

namespace Database\Seeders;

use App\Modules\Conference\Application\ConferenceManagement;
use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Infrastructure\User;
use App\Modules\Review\Application\ReviewWorkflow;
use App\Modules\Submission\Application\PaperWorkflow;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

final class DecisionDemoSeeder extends Seeder
{
    public function run(ConferenceManagement $management, PaperWorkflow $papers, ReviewWorkflow $review): void
    {
        if (! app()->environment('local') || DB::connection()->getDatabaseName() !== 'conferencese_dev' ||
            ! in_array(DB::connection()->getConfig('host'), ['localhost','127.0.0.1'],true)) {
            throw new LogicException('Decision demo requires the dedicated local development schema.');
        }
        $this->call(ReviewDemoSeeder::class);
        $chair=User::where('email','organizer.a@example.test')->sole();
        $author=User::where('email','member@example.test')->sole();
        $reviewers=[User::where('email','organizer.b@example.test')->sole(),User::firstOrCreate(['email'=>'reviewer.two@example.test'],
            ['name'=>'Synthetic Reviewer Two','password'=>'LocalDemo!051','active'=>true])];
        $conference=Conference::where('creation_key','d469cb3a-eef6-44b5-8332-fc95269d2271')->sole();
        $policy=$conference->publication()->firstOrFail()->policy;
        if ($policy->windows['final']===null) {
            $schedule=['reason'=>'Synthetic final manuscript window'];
            foreach ($policy->windows as $stage=>$window) {
                if ($window!==null) {
                    $schedule[$stage.'_start']=Carbon::parse($window['start'])->setTimezone($conference->timezone)->format('Y-m-d\TH:i');
                    $schedule[$stage.'_end']=Carbon::parse($window['end'])->setTimezone($conference->timezone)->format('Y-m-d\TH:i');
                }
            }
            $schedule['final_start']=now($conference->timezone)->subDay()->format('Y-m-d\TH:i');
            $schedule['final_end']=now($conference->timezone)->addDays(30)->format('Y-m-d\TH:i');
            $management->schedule($chair->id,$conference->id,$schedule);
            $management->publish($chair->id,$conference->id);
        }
        $key='fb7f09d1-1b08-4b79-9c86-6878d5315496';
        $paper=DB::table('papers')->where('conference_id',$conference->id)->where('request_key',$key)->first();
        if ($paper===null) {
            $paper=$papers->create($author->id,$conference->id,['title'=>'Synthetic scientific decision manuscript',
                'abstract'=>'Synthetic anonymous article for end-to-end review and decision.', 'track_id'=>$conference->tracks()->where('active',true)->firstOrFail()->id,
                'coauthors'=>[],'request_key'=>$key],new UploadedFile(base_path('tests/Fixtures/anonymous-paper.pdf'),'anonymous.pdf','application/pdf',UPLOAD_ERR_OK,true));
            $papers->screen($chair->id,$conference->id,$paper->id,['version_id'=>$paper->currentVersion->id,'outcome'=>'pass']);
        }
        foreach ($reviewers as $reviewer) {
            $member=DB::table('conference_reviewers')->where('conference_id',$conference->id)->where('user_id',$reviewer->id)->first();
            $id=$member?->id ?? $review->grant($chair->id,$conference->id,$reviewer->id,3);
            $this->command->line($reviewer->email.' membership '.$id);
        }
        $this->command->line('/fa/events/'.$conference->id.'/review/'.$paper->id);
        $this->command->line('/fa/events/'.$conference->id.'/decision/'.$paper->id);
        $this->command->line('/fa/events/'.$conference->id.'/result/'.$paper->id);
    }
}
