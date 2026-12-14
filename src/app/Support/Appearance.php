<?php

namespace App\Support;

final class Appearance
{
    public static function systemPalette(): string
    {
        $configured = config('appearance.default');

        return in_array($configured, config('appearance.palettes'), true)
            ? $configured
            : 'navy-gold';
    }
}
