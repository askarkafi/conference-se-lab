<?php

namespace Database\Seeders;

use App\Modules\Conference\Application\ConferenceManagement;
use App\Modules\Identity\Contracts\OrganizationAccess;
use App\Modules\Identity\Infrastructure\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

final class SubmissionDemoSeeder extends Seeder
{
    public function run(ConferenceManagement $conference, OrganizationAccess $access): void
    {
        if (! app()->environment('local') || DB::connection()->getDatabaseName() !== 'conferencese_dev' ||
            ! in_array(DB::connection()->getConfig('host'), ['localhost', '127.0.0.1'], true)) {
            throw new LogicException('Submission demo is limited to the dedicated local development database.');
        }

        $this->call(DatabaseSeeder::class);
        $actor = User::where('email', 'organizer.a@example.test')->sole();
        $org = $access->allowedOrganizations($actor->id)->sole()['id'];
        $event = $conference->create($actor->id, $org, 'همایش آزمایشی ارسال مقاله', 'Asia/Tehran',
            'd469cb3a-eef6-44b5-8332-fc95269d2271');
        if ($event->status === 'published') {
            $this->command->line('/fa/events/'.$event->id);

            return;
        }

        $day = now('Asia/Tehran')->startOfDay();
        $conference->settings($actor->id, $event->id, [
            'title' => $event->title, 'timezone' => $event->timezone,
            'call_text' => 'برای بازبینی محلی، مقاله ساختگی خود را در محور مهندسی نرم‌افزار ارسال کنید.',
            'contact_email' => 'submission-demo@example.test',
            'event_start' => $day->copy()->addDays(45)->format('Y-m-d\TH:i'),
            'event_end' => $day->copy()->addDays(46)->format('Y-m-d\TH:i'),
        ]);
        if (! $event->tracks()->exists()) {
            $conference->track($actor->id, $event->id, null, ['title' => 'مهندسی نرم‌افزار', 'active' => true]);
        }
        $conference->schedule($actor->id, $event->id, [
            'submission_start' => $day->copy()->subDay()->format('Y-m-d\TH:i'),
            'submission_end' => $day->copy()->addDays(30)->format('Y-m-d\TH:i'),
        ]);
        if (! DB::table('conference_scientific_roles')->where('conference_id', $event->id)->where('user_id', $actor->id)->exists()) {
            DB::table('conference_scientific_roles')->insert(['conference_id' => $event->id, 'user_id' => $actor->id]);
        }
        $conference->publish($actor->id, $event->id);
        $this->command->line('/fa/events/'.$event->id);
    }
}
