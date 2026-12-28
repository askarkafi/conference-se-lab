<?php

namespace App\Modules\Attendance\Application;

use App\Modules\Conference\Contracts\RegistrationConference;
use App\Modules\Identity\Contracts\ConferencePermissions;
use App\Modules\Identity\Contracts\ScientificAccess;
use App\Modules\Registration\Contracts\Admission;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class AttendanceService
{
    public function __construct(
        private Admission $admission,
        private ConferencePermissions $permissions,
        private RegistrationConference $events,
        private ScientificAccess $accounts,
    ) {}

    private function manage(int $actor, int $conference, Closure $operation): mixed
    {
        return DB::transaction(function () use ($actor, $conference, $operation) {
            $event = $this->events->published($conference, true);
            abort_unless($this->permissions->has($actor, $conference, 'attendance', true), 404);

            return $operation($event);
        }, 3);
    }

    public function conferences(int $actor): array
    {
        return $this->events->publishedList($this->permissions->conferences($actor, 'attendance'));
    }

    public function desk(int $actor, int $conference): array
    {
        return $this->manage($actor, $conference, function (array $event) use ($conference) {
            $rows = DB::table('check_ins as entry')
                ->leftJoin('attendance_certificates as cert', function ($join) {
                    $join->on('cert.check_in_id', 'entry.id')->whereNull('cert.revoked_at');
                })->where('entry.conference_id', $conference)->orderByDesc('entry.id')
                ->get(['entry.id', 'entry.registration_id', 'entry.created_at', 'cert.reference'])
                ->keyBy('registration_id');

            return ['title' => $event['title'], 'confirmed' => $this->admission->confirmedIds($conference),
                'entries' => $rows];
        });
    }

    public function checkIn(int $actor, int $conference, int $registration): int
    {
        return $this->manage($actor, $conference, function () use ($actor, $conference, $registration) {
            $row = $this->admission->confirmed($conference, $registration, true);
            $previous = DB::table('check_ins')->where('registration_id', $row->id)->first();
            if ($previous) {
                return $previous->id;
            }
            $id = DB::table('check_ins')->insertGetId([
                'conference_id' => $conference, 'registration_id' => $row->id,
                'recorded_by' => $actor, 'created_at' => now(),
            ]);
            $this->permissions->audit($actor, $conference, 'attendance_recorded', 'success', $row->user_id);

            return $id;
        });
    }

    public function issue(int $actor, int $conference, int $registration): string
    {
        return $this->manage($actor, $conference, function (array $event) use ($actor, $conference, $registration) {
            $row = $this->admission->confirmed($conference, $registration, true);
            $entry = DB::table('check_ins')->where('conference_id', $conference)
                ->where('registration_id', $row->id)->lockForUpdate()->first();
            abort_unless($entry, 409, __('extensions.missing_entry'));
            $active = DB::table('attendance_certificates')->where('conference_id', $conference)
                ->where('user_id', $row->user_id)->whereNull('revoked_at')->lockForUpdate()->first();
            if ($active) {
                abort_unless($active->check_in_id === $entry->id, 409);
                return $active->reference;
            }

            $reference = (string) Str::uuid();
            DB::table('attendance_certificates')->insert([
                'conference_id' => $conference, 'check_in_id' => $entry->id, 'reference' => $reference,
                'user_id' => $row->user_id, 'recipient' => $this->accounts->lockActiveName($row->user_id),
                'conference_title' => $event['title'], 'created_at' => now(), 'issued_by' => $actor,
            ]);
            $this->permissions->audit($actor, $conference, 'certificate_issued', 'success', $row->user_id);

            return $reference;
        });
    }

    public function revoke(int $actor, int $conference, string $reference, string $reason): void
    {
        $this->manage($actor, $conference, function () use ($actor, $conference, $reference, $reason) {
            $query = DB::table('attendance_certificates')->where('conference_id', $conference)
                ->where('reference', $reference);
            $certificate = $query->lockForUpdate()->first();
            abort_unless($certificate, 404);
            if ($certificate->revoked_at === null) {
                $query->update(['revoked_at' => now(), 'revoked_by' => $actor, 'reason' => $reason]);
                $this->permissions->audit($actor, $conference, 'certificate_revoked', 'success', $certificate->user_id);
            }
        });
    }

    public function certificate(int $actor, int $conference, string $reference): object
    {
        $certificate = DB::table('attendance_certificates as cert')
            ->join('check_ins as entry', 'entry.id', '=', 'cert.check_in_id')
            ->where('cert.conference_id', $conference)->where('cert.reference', $reference)
            ->first(['cert.*', 'entry.registration_id', 'entry.created_at as attended_at']);
        abort_unless($certificate && ($actor === $certificate->user_id ||
            $this->permissions->has($actor, $conference, 'attendance')), 404);
        if (! $certificate->revoked_at) {
            $this->admission->confirmed($conference, $certificate->registration_id);
        }

        return $certificate;
    }

    public function history(int $actor, int $conference): array
    {
        return DB::table('attendance_certificates')->where('conference_id', $conference)
            ->where('user_id', $actor)->orderByDesc('id')->get(['reference', 'revoked_at'])->all();
    }
}
