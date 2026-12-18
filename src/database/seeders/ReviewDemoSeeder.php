<?php

namespace Database\Seeders;

use App\Modules\Conference\Application\ConferenceManagement;
use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Infrastructure\User;
use App\Modules\Review\Application\ReviewWorkflow;
use App\Modules\Submission\Application\PaperWorkflow;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use LogicException;

final class ReviewDemoSeeder extends Seeder
{
    public function run(ConferenceManagement $management, PaperWorkflow $papers, ReviewWorkflow $review): void
    {
        if (! app()->environment('local') || DB::connection()->getDatabaseName() !== 'conferencese_dev' ||
            ! in_array(DB::connection()->getConfig('host'), ['localhost', '127.0.0.1'], true)) {
            throw new LogicException('Review demo requires the dedicated local development schema.');
        }
        $this->call(SubmissionDemoSeeder::class);
        $chair = User::where('email', 'organizer.a@example.test')->sole();
        $author = User::where('email', 'member@example.test')->sole();
        $reviewer = User::where('email', 'organizer.b@example.test')->sole();
        $conference = Conference::where('creation_key', 'd469cb3a-eef6-44b5-8332-fc95269d2271')->sole();
        $policy = $conference->publication()->firstOrFail()->policy;
        if ($policy->windows['review'] === null) {
            $schedule = ['reason' => 'Synthetic review demo opening'];
            foreach ($policy->windows as $stage => $window) {
                if ($window !== null) {
                    $schedule[$stage.'_start'] = \Illuminate\Support\Carbon::parse($window['start'])->setTimezone($conference->timezone)->format('Y-m-d\TH:i');
                    $schedule[$stage.'_end'] = \Illuminate\Support\Carbon::parse($window['end'])->setTimezone($conference->timezone)->format('Y-m-d\TH:i');
                }
            }
            $schedule['review_start'] = now($conference->timezone)->subDay()->format('Y-m-d\TH:i');
            $schedule['review_end'] = now($conference->timezone)->addDays(30)->format('Y-m-d\TH:i');
            $management->schedule($chair->id, $conference->id, $schedule);
            $management->publish($chair->id, $conference->id);
        }
        $key = 'ab2db94b-20f1-401a-8c31-5b58c8244787';
        $paper = DB::table('papers')->where('conference_id', $conference->id)->where('request_key', $key)->first();
        if ($paper === null) {
            $model = $papers->create($author->id, $conference->id, [
                'title' => 'Synthetic review manuscript', 'abstract' => 'An anonymous synthetic manuscript for the review workflow.',
                'track_id' => $conference->tracks()->where('active', true)->firstOrFail()->id, 'coauthors' => [], 'request_key' => $key,
            ], new UploadedFile(base_path('tests/Fixtures/anonymous-paper.pdf'), 'anonymous.pdf', 'application/pdf', UPLOAD_ERR_OK, true));
            $papers->screen($chair->id, $conference->id, $model->id, ['version_id' => $model->currentVersion->id, 'outcome' => 'pass']);
            $paper = $model;
        }
        $membership = DB::table('conference_reviewers')->where('conference_id', $conference->id)->where('user_id', $reviewer->id)->first();
        if ($membership === null) {
            $memberId = $review->grant($chair->id, $conference->id, $reviewer->id, 3);
        } else {
            $memberId = $membership->id;
        }
        $this->command->line('/fa/events/'.$conference->id.'/review/'.$paper->id.' (synthetic reviewer membership '.$memberId.')');
        $this->command->line('/fa/reviews');
    }
}
