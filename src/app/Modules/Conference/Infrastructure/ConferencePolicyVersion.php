<?php

namespace App\Modules\Conference\Infrastructure;

use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

final class ConferencePolicyVersion extends Model
{
    public const STAGES = ['submission', 'review', 'response', 'final'];

    protected $fillable = ['version', 'windows', 'changed_by', 'reason', 'conflict_months', 'minimum_reviews'];

    protected $casts = ['windows' => 'array'];

    /** @return array{allowed: bool, policy_version_id: int, version: int} */
    public function windowDecision(string $stage, DateTimeInterface $instant): array
    {
        $window = $this->windows[$stage] ?? null;

        return [
            'allowed' => $window !== null
                && $instant >= new DateTimeImmutable($window['start'])
                && $instant < new DateTimeImmutable($window['end']),
            'policy_version_id' => $this->id,
            'version' => $this->version,
        ];
    }
}
