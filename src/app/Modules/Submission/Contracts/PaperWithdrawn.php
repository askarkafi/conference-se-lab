<?php

namespace App\Modules\Submission\Contracts;

final readonly class PaperWithdrawn
{
    public function __construct(public int $conference, public int $paper, public int $actor) {}
}
