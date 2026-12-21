<?php

namespace Zhylon\BadgesLaravel\Tests\Fixtures;

use RuntimeException;
use Zhylon\BadgesLaravel\BadgeValue;
use Zhylon\BadgesLaravel\BadgeSource;

class BrokenSource implements BadgeSource
{
    public function resolve(): BadgeValue
    {
        throw new RuntimeException('Source is broken');
    }
}
