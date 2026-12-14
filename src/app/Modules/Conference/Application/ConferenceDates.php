<?php

namespace App\Modules\Conference\Application;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Validation\ValidationException;

final class ConferenceDates
{
    /** @return array{start: string, end: string}|null */
    public static function pair(?string $start, ?string $end, string $timezone, string $startField, string $endField): ?array
    {
        if ($start === null && $end === null) {
            return null;
        }

        $first = self::instant($start, $timezone, $startField);
        $last = self::instant($end, $timezone, $endField);
        if ($first >= $last) {
            throw ValidationException::withMessages([$endField => __('conference.date_order')]);
        }

        return ['start' => $first->format(DATE_ATOM), 'end' => $last->format(DATE_ATOM)];
    }

    public static function local(?string $instant, string $timezone, string $format = 'Y-m-d\TH:i'): string
    {
        if ($instant === null) {
            return '';
        }

        return (new DateTimeImmutable($instant, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone($timezone))->format($format);
    }

    private static function instant(?string $value, string $timezone, string $field): DateTimeImmutable
    {
        $wall = $value === null ? false : DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, new DateTimeZone('UTC'));
        if ($wall === false || $wall->format('Y-m-d\TH:i') !== $value || (int) $wall->format('Y') < 1000) {
            throw ValidationException::withMessages([$field => __('conference.date_invalid')]);
        }

        $zone = new DateTimeZone($timezone);
        $stamp = $wall->getTimestamp();
        $transitions = $zone->getTransitions($stamp - 172800, $stamp + 172800);
        $offsets = $transitions === false ? [$zone->getOffset($wall)] : array_unique(array_column($transitions, 'offset'));
        $matches = [];
        foreach ($offsets as $offset) {
            $candidate = $wall->setTimestamp($stamp - $offset);
            if ((int) $candidate->format('Y') >= 1000 && (int) $candidate->format('Y') <= 9999 &&
                $candidate->setTimezone($zone)->format('Y-m-d\TH:i') === $value) {
                $matches[] = $candidate;
            }
        }

        if (count($matches) !== 1) {
            throw ValidationException::withMessages([$field => __('conference.date_invalid')]);
        }

        return $matches[0];
    }
}
