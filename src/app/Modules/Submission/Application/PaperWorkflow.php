<?php

namespace App\Modules\Submission\Application;

use App\Modules\Conference\Contracts\SubmissionConference;
use App\Modules\Identity\Contracts\ScientificAccess;
use App\Modules\Submission\Infrastructure\Paper;
use App\Modules\Submission\Infrastructure\PaperVersion;
use App\Modules\Submission\Contracts\PaperWithdrawn;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

final readonly class PaperWorkflow
{
    public function __construct(private SubmissionConference $conference, private ScientificAccess $access) {}

    public function owned(int $actor, int $id): Paper
    {
        return Paper::query()->where('corresponding_id', $actor)->findOrFail($id);
    }

    public function create(int $actor, int $conference, array $input, UploadedFile $file): Paper
    {
        $scan = PrivatePdf::inspect($file);
        $key = strtolower($input['request_key']);
        $hash = $this->fingerprint([
            $input['track_id'], $input['title'], $input['abstract'], $input['coauthors'], $scan['file_sha256'],
        ]);

        return $this->transactionWithFile(function (Closure $save) use ($actor, $conference, $input, $file, $scan, $key, $hash): Paper {
            $authorName = $this->access->lockActiveName($actor);
            $policy = $this->conference->published($conference, true);
            $existing = Paper::query()->where('conference_id', $conference)->where('corresponding_id', $actor)
                ->where('request_key', $key)->first();
            if ($existing !== null) {
                abort_unless(hash_equals($existing->request_fingerprint, $hash), 409);

                return $existing;
            }
            $this->requireWindow($policy);
            $this->requireTrack($policy, $input['track_id']);

            $paper = Paper::query()->create([
                'conference_id' => $conference, 'track_id' => $input['track_id'], 'corresponding_id' => $actor,
                'status' => 'submitted', 'request_key' => $key, 'request_fingerprint' => $hash,
            ]);
            $authors = [];
            foreach ([$authorName, ...$input['coauthors']] as $index => $name) {
                $authors[] = ['paper_id' => $paper->id, 'position' => $index + 1, 'name' => $name];
            }
            DB::table('paper_authors')->insert($authors);
            $this->writeVersion($paper, $input, $scan, $policy['policy_version_id'], 1, $key, $hash, $save($file));

            return $paper;
        });
    }

    public function revise(int $actor, int $id, array $data, UploadedFile $file): void
    {
        $owned = $this->owned($actor, $id);
        $scan = PrivatePdf::inspect($file);
        $key = strtolower($data['request_key']);
        $hash = $this->fingerprint([$data['title'], $data['abstract'], $scan['file_sha256']]);

        $this->transactionWithFile(function (Closure $save) use ($actor, $owned, $data, $file, $scan, $key, $hash): void {
            $this->access->lockActiveName($actor);
            $policy = $this->conference->published($owned->conference_id, true);
            $paper = Paper::query()->where('corresponding_id', $actor)->lockForUpdate()->findOrFail($owned->id);
            $previous = $paper->versions()->where('request_key', $key)->first();
            if ($previous !== null) {
                abort_unless(hash_equals($previous->request_fingerprint, $hash), 409);

                return;
            }
            $this->requireWindow($policy);
            $this->requireTrack($policy, $paper->track_id);
            abort_unless($paper->isInInitialScreening(), 409);
            $number = (int) $paper->versions()->max('number') + 1;
            $this->writeVersion($paper, $data, $scan, $policy['policy_version_id'], $number, $key, $hash, $save($file));
            if ($paper->status === 'screened') {
                $paper->update(['status' => 'submitted']);
            }
        });
    }

    public function withdraw(int $actor, int $id): bool
    {
        return DB::transaction(function () use ($actor, $id): bool {
            $owned = $this->owned($actor, $id);
            $this->conference->published($owned->conference_id, true);
            $this->access->lockActiveName($actor);
            $paper = Paper::query()->where('corresponding_id', $actor)->lockForUpdate()->findOrFail($id);
            if ($paper->status === 'withdrawn') {
                return true;
            }
            if (in_array($paper->status, ['decision_pending','accepted','rejected','final_submitted','archived'], true)) {
                DB::table('paper_withdrawal_requests')->insertOrIgnore(['conference_id'=>$paper->conference_id,'paper_id'=>$paper->id,'actor_id'=>$actor,'state'=>'pending','created_at'=>now()]);
                return false;
            }
            abort_unless(in_array($paper->status, ['submitted', 'screened', 'under_review'], true), 409, __('papers.withdraw_unavailable'));
            $paper->status = 'withdrawn';
            $paper->withdrawn_at = now();
            $paper->save();
            event(new PaperWithdrawn($paper->conference_id, $paper->id, $actor));
            return true;
        });
    }

    public function finalUpload(int $actor,int $id,string $key,UploadedFile $file): void
    {
        $owned=$this->owned($actor,$id);
        $scan=PrivatePdf::inspect($file);
        $this->transactionWithFile(function (Closure $save) use ($actor,$owned,$key,$file,$scan): void {
            $this->access->lockActiveName($actor);
            $policy=$this->conference->published($owned->conference_id,true,'final');
            $paper=Paper::where('corresponding_id',$actor)->lockForUpdate()->findOrFail($owned->id);
            $previous=DB::table('final_paper_versions')->where('paper_id',$paper->id)->where('request_key',$key)->first();
            if ($previous) {
                abort_unless(hash_equals($previous->file_sha256,$scan['file_sha256']),409);
                return;
            }
            abort_unless(in_array($paper->status,['accepted','final_submitted'],true) && $policy['allowed'],409);
            DB::table('final_paper_versions')->insert(['conference_id'=>$paper->conference_id,'paper_id'=>$paper->id,
                'policy_version_id'=>$policy['policy_version_id'],'number'=>(int) DB::table('final_paper_versions')->where('paper_id',$paper->id)->max('number')+1,
                'request_key'=>$key,'file_sha256'=>$scan['file_sha256'],'bytes'=>$scan['bytes'],'private_path'=>$save($file),'created_at'=>now(),'updated_at'=>now()]);
            $paper->update(['status'=>'final_submitted']);
        });
    }

    public function finalDownload(int $actor,int $id,int $version): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $paper=$this->owned($actor,$id);
        $record=DB::table('final_paper_versions')->where('conference_id',$paper->conference_id)->where('paper_id',$id)->find($version);
        abort_unless($record,404);
        return PrivatePdf::download($record->private_path,$record->number);
    }

    public function screeningPapers(int $actor, int $conference): Builder
    {
        $scopes = $this->access->scopes($actor, $conference);
        abort_if($scopes->isEmpty(), 404);

        return Paper::query()->where('conference_id', $conference)
            ->when(! $scopes->containsStrict(null), fn (Builder $papers) => $papers->whereIn('track_id', $scopes));
    }

    public function flagged(PaperVersion $version): bool
    {
        return $version->metadata_flags !== [] || DB::table('paper_screenings')->where('version_id', $version->id)
            ->where('outcome', 'flag')->exists();
    }

    public function canInspect(int $actor, int $conference): bool
    {
        return $this->access->scopes($actor, $conference)->containsStrict(null);
    }

    public function screen(int $actor, int $conference, int $id, array $input): void
    {
        DB::transaction(function () use ($actor, $conference, $id, $input): void {
            $paper = $this->lockScreening($actor, $conference, $id);
            $version = $this->expectCurrent($paper, $input['version_id']);
            $outcome = $input['outcome'];
            abort_unless($paper->isInInitialScreening(), 409);
            if ($outcome === 'pass') {
                if ($this->flagged($version)) {
                    throw ValidationException::withMessages(['outcome' => __('papers.flagged_requires_revision')]);
                }
                $paper->status = 'screened';
            }
            if ($outcome === 'reject') {
                abort_unless($paper->status === 'submitted', 409);
                $paper->status = 'desk_rejected';
            }
            $this->recordScreening($paper, $version, $actor, $outcome, $input['reason'] ?? null);
            $paper->save();
        });
    }

    public function screeningFile(int $actor, int $conference, int $id, int $versionId): PaperVersion
    {
        return DB::transaction(function () use ($actor, $conference, $id, $versionId): PaperVersion {
            $paper = $this->lockScreening($actor, $conference, $id);
            abort_unless($paper->isInInitialScreening(), 404);
            $version = $this->expectCurrent($paper, $versionId);
            abort_if($this->flagged($version), 404);

            return $version;
        });
    }

    public function inspectFlagged(int $actor, int $conference, int $id, int $versionId, string $reason): PaperVersion
    {
        return DB::transaction(function () use ($actor, $conference, $id, $versionId, $reason): PaperVersion {
            $paper = $this->lockScreening($actor, $conference, $id, true);
            $version = $this->expectCurrent($paper, $versionId);
            abort_unless($this->flagged($version) && Storage::disk('papers')->exists($version->private_path), 404);
            $this->recordScreening($paper, $version, $actor, 'inspection', $reason);

            return $version;
        });
    }

    private function lockScreening(int $actor, int $conference, int $id, bool $scientificOnly = false): Paper
    {
        $this->access->lockActiveName($actor);
        $scopes = $this->access->scopes($actor, $conference, true);
        abort_if($scopes->isEmpty() || ($scientificOnly && ! $scopes->containsStrict(null)), 404);
        $paper = Paper::query()->where('conference_id', $conference)->where('corresponding_id', '<>', $actor)
            ->lockForUpdate()->findOrFail($id);
        abort_unless($scopes->containsStrict(null) || $scopes->contains($paper->track_id), 404);

        return $paper;
    }

    private function expectCurrent(Paper $paper, int $id): PaperVersion
    {
        $version = $paper->versions()->orderByDesc('number')->firstOrFail();
        abort_unless($version->id === $id, 409, __('papers.stale_version'));

        return $version;
    }

    private function recordScreening(Paper $paper, PaperVersion $version, int $actor, string $outcome, ?string $reason): void
    {
        DB::table('paper_screenings')->insert([
            'paper_id' => $paper->id, 'version_id' => $version->id, 'actor_id' => $actor,
            'outcome' => $outcome, 'reason' => $reason, 'created_at' => now(),
        ]);
    }

    private function requireWindow(array $policy): void
    {
        if (! $policy['allowed']) {
            throw ValidationException::withMessages(['submission' => __('papers.window_closed')]);
        }
    }

    private function requireTrack(array $policy, int $track): void
    {
        if (! in_array($track, array_column($policy['tracks'], 'id'), true)) {
            throw ValidationException::withMessages(['track_id' => __('papers.track_invalid')]);
        }
    }

    private function writeVersion(Paper $paper, array $input, array $scan, int $policy, int $number,
        string $key, string $hash, string $path): void
    {
        $paper->versions()->create([
            'conference_id' => $paper->conference_id, 'policy_version_id' => $policy, 'number' => $number,
            'request_key' => $key, 'request_fingerprint' => $hash,
            'title' => $input['title'], 'abstract' => $input['abstract'],
            'private_path' => $path, 'anonymous_confirmed_at' => now(), ...$scan,
        ]);
    }

    private function fingerprint(array $values): string
    {
        return hash('sha256', json_encode($values, JSON_THROW_ON_ERROR));
    }

    private function transactionWithFile(Closure $write): mixed
    {
        $path = null;
        try {
            return DB::transaction(function () use ($write, &$path): mixed {
                return $write(function (UploadedFile $file) use (&$path): string {
                    return $path = PrivatePdf::store($file);
                });
            });
        } catch (Throwable $failure) {
            if ($path !== null) {
                try {
                    // Keep the file if commit outcome cannot be confirmed or the row exists.
                    if (! PaperVersion::query()->where('private_path', $path)->exists() && ! DB::table('final_paper_versions')->where('private_path',$path)->exists()) {
                        Storage::disk('papers')->delete($path);
                    }
                } catch (Throwable) {
                    // Private orphan files can be reconciled against committed rows.
                }
            }
            throw $failure;
        }
    }
}
