<?php

namespace App\Modules\Conference\Application;

use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Conference\Contracts\ReviewMinimumChanging;
use App\Modules\Conference\Infrastructure\ConferencePolicyVersion;
use App\Modules\Identity\Contracts\OrganizationAccess;
use Closure;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class ConferenceManagement
{
    public function __construct(private OrganizationAccess $access) {}

    public function create(int $actor, int $organization, string $title, string $timezone, string $key): Conference
    {
        $title = Str::trim($title);
        $key = strtolower($key);
        $fingerprint = hash('sha256', json_encode([$title, $timezone], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($actor, $organization, $title, $timezone, $key, $fingerprint): Conference {
            abort_unless($this->access->lockOrganizerAccess($actor, $organization), 403);
            $previous = Conference::query()->where('created_by', $actor)->where('organization_id', $organization)
                ->where('creation_key', $key)->lockForUpdate()->first();
            if ($previous !== null) {
                abort_unless(hash_equals($previous->creation_fingerprint, $fingerprint), 409, __('conference.key_conflict'));

                return $previous;
            }

            return Conference::query()->create([
                'organization_id' => $organization,
                'created_by' => $actor,
                'title' => $title,
                'timezone' => $timezone,
                'status' => 'draft',
                'creation_key' => $key,
                'creation_fingerprint' => $fingerprint,
            ]);
        }, 3);
    }

    public function settings(int $actor, int $id, array $data): void
    {
        $this->mutate($actor, $id, function (Conference $conference) use ($data): void {
            if ($conference->timezone !== $data['timezone'] && $this->latestVersion($conference) !== null) {
                $this->invalid('timezone', 'timezone_locked');
            }

            $event = ConferenceDates::pair($data['event_start'] ?? null, $data['event_end'] ?? null,
                $data['timezone'], 'event_start', 'event_end');
            $conference->title = $data['title'];
            $conference->timezone = $data['timezone'];
            $conference->call_text = $data['call_text'] ?? null;
            $conference->contact_email = $data['contact_email'] ?? null;
            $conference->event_starts_at = $event ? new DateTimeImmutable($event['start']) : null;
            $conference->event_ends_at = $event ? new DateTimeImmutable($event['end']) : null;
            $conference->save();
        });
    }

    public function track(int $actor, int $id, ?int $track, array $data): void
    {
        $this->mutate($actor, $id, function (Conference $conference) use ($track, $data): void {
            if ($track === null) {
                $conference->tracks()->create($data);

                return;
            }

            $conference->tracks()->findOrFail($track)->update($data);
        });
    }

    public function schedule(int $actor, int $id, array $data): void
    {
        $this->mutate($actor, $id, function (Conference $conference) use ($actor, $data): void {
            $windows = [];
            foreach (ConferencePolicyVersion::STAGES as $stage) {
                $start = $stage.'_start';
                $end = $stage.'_end';
                $windows[$stage] = ConferenceDates::pair($data[$start] ?? null, $data[$end] ?? null,
                    $conference->timezone, $start, $end);
            }

            $latest = $this->latestVersion($conference);
            $months = (int) ($data['conflict_months'] ?? $latest?->conflict_months ?? 36);
            if ($months < 1 || $months > 65535) {
                $this->invalid('conflict_months', 'invalid_date');
            }
            $minimum = (int) ($data['minimum_reviews'] ?? $latest?->minimum_reviews ?? 2);
            abort_unless($minimum >= 1 && $minimum <= 65535, 422);
            if ($latest !== null && (int) $latest->minimum_reviews !== $minimum) {
                event(new ReviewMinimumChanging($conference->id));
            }
            if ($latest?->windows === $windows && (int) $latest->conflict_months === $months && (int) $latest->minimum_reviews === $minimum) {
                return;
            }

            $reason = $data['reason'] ?? null;
            $publication = $conference->publication()->lockForUpdate()->first();
            if ($publication !== null) {
                if ($reason === null) {
                    $this->invalid('reason', 'reason_required');
                }
                $applied = $publication->policy()->lockForUpdate()->firstOrFail();
                foreach ($applied->windows as $stage => $previous) {
                    $next = $windows[$stage];
                    if ($previous !== null && ($next === null || $next['start'] !== $previous['start'] ||
                        $next['end'] < $previous['end'])) {
                        $this->invalid($stage.'_end', 'extension_only');
                    }
                }
            }

            $conference->versions()->create([
                'version' => ($latest?->version ?? 0) + 1,
                'windows' => $windows,
                'conflict_months' => $months, 'minimum_reviews' => $minimum,
                'changed_by' => $actor,
                'reason' => $reason,
            ]);
        });
    }

    public function publish(int $actor, int $id): void
    {
        $this->mutate($actor, $id, function (Conference $conference): void {
            $policy = $this->latestVersion($conference);
            $submission = $policy?->windows['submission'] ?? null;
            if ($submission === null) {
                $this->invalid('publication', 'publish_submission');
            }

            $tracks = $conference->tracks()->where('active', true)->orderBy('id')->lockForUpdate()->get(['id', 'title']);
            if ($tracks->isEmpty()) {
                $this->invalid('publication', 'publish_tracks');
            }

            if ($conference->call_text === null || $conference->contact_email === null ||
                $conference->event_starts_at === null || $conference->event_ends_at === null) {
                $this->invalid('publication', 'publish_settings');
            }

            $snapshot = [
                'title' => $conference->title,
                'timezone' => $conference->timezone,
                'call_text' => $conference->call_text,
                'contact_email' => $conference->contact_email,
                'event_start' => $conference->event_starts_at->format(DATE_ATOM),
                'event_end' => $conference->event_ends_at->format(DATE_ATOM),
                'tracks' => $tracks->pluck('title')->all(),
                'track_options' => $tracks->map(fn ($track) => ['id' => $track->id, 'title' => $track->title])->all(),
                'submission' => $submission,
            ];

            $publication = $conference->publication()->lockForUpdate()->first();
            if ($publication === null || $publication->snapshot !== $snapshot || $publication->policy_version_id !== $policy->id) {
                $conference->publication()->updateOrCreate([], [
                    'policy_version_id' => $policy->id,
                    'snapshot' => $snapshot,
                    'published_at' => now(),
                ]);
            }

            $conference->status = 'published';
            $conference->save();
        });
    }

    private function mutate(int $actor, int $id, Closure $change): void
    {
        $owned = Conference::query()->where('created_by', $actor)->findOrFail($id, ['organization_id']);
        DB::transaction(function () use ($actor, $id, $owned, $change): void {
            abort_unless($this->access->lockOrganizerAccess($actor, $owned->organization_id), 404);
            $conference = Conference::query()->where('organization_id', $owned->organization_id)
                ->where('created_by', $actor)->lockForUpdate()->findOrFail($id);
            $change($conference);
        }, 3);
    }

    private function latestVersion(Conference $conference): ?ConferencePolicyVersion
    {
        return $conference->versions()->orderByDesc('version')->lockForUpdate()->first();
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => __('conference.'.$message)]);
    }
}
