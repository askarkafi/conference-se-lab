<?php

namespace App\Modules\Conference\Contracts;

final readonly class ReviewMinimumChanging
{
    public function __construct(public int $conference) {}
}
