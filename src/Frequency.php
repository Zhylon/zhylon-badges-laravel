<?php

namespace Zhylon\BadgesLaravel;

/**
 * The values are the names of the matching methods on Laravel's scheduled events.
 */
enum Frequency: string
{
    case EveryFiveMinutes = 'everyFiveMinutes';
    case EveryFifteenMinutes = 'everyFifteenMinutes';
    case EveryThirtyMinutes = 'everyThirtyMinutes';
    case Hourly = 'hourly';
    case Daily = 'daily';
    case Weekly = 'weekly';

    /**
     * The frequency of a badge from the config, or null if it is not a known one.
     */
    public static function ofBadge(mixed $badge): ?self
    {
        $frequency = is_array($badge) ? ($badge['frequency'] ?? self::Daily->value) : null;

        return is_string($frequency) ? self::tryFrom($frequency) : null;
    }

    public static function list(): string
    {
        return implode(', ', array_column(self::cases(), 'value'));
    }
}
