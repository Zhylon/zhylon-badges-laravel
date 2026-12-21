<?php

namespace Zhylon\BadgesLaravel\Tests\Fixtures;

/**
 * A dependency of UptimeSource, to prove that sources come from the container.
 */
class Uptime
{
    public function __construct(public float $percent = 99.95) {}
}
