<?php

namespace Zhylon\BadgesLaravel\Tests\Fixtures;

use Zhylon\BadgesLaravel\BadgeValue;
use Zhylon\BadgesLaravel\BadgeSource;

class UptimeSource implements BadgeSource
{
    public function __construct(private readonly Uptime $uptime) {}

    public function resolve(): BadgeValue
    {
        return BadgeValue::text($this->uptime->percent.'%')->color(match (true) {
            $this->uptime->percent >= 99.9 => 'green',
            $this->uptime->percent >= 99   => 'orange',
            default                        => 'red',
        });
    }
}
