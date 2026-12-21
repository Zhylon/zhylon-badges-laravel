<?php

namespace Zhylon\BadgesLaravel\Facades;

use Illuminate\Support\Facades\Facade;
use Zhylon\BadgesLaravel\BadgesClient;
use Zhylon\BadgesLaravel\Testing\BadgesFake;

/**
 * @method static bool put(string $slug, ?int $value = null, ?string $text = null, ?string $label = null, ?string $color = null)
 * @method static bool hasKey()
 * @method static void assertPushed(string $slug, ?callable $callback = null)
 * @method static void assertNotPushed(string $slug, ?callable $callback = null)
 * @method static void assertNothingPushed()
 *
 * @see BadgesClient
 * @see BadgesFake
 */
class Badges extends Facade
{
    /**
     * Replaces the client, so nothing is sent and pushed badges can be asserted.
     */
    public static function fake(): BadgesFake
    {
        static::swap($fake = new BadgesFake);

        return $fake;
    }

    protected static function getFacadeAccessor(): string
    {
        return BadgesClient::class;
    }
}
