<?php

use Illuminate\Support\Facades\Event;
use Illuminate\Log\Events\MessageLogged;
use Zhylon\BadgesLaravel\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

/**
 * Collects everything that is logged from now on.
 *
 * @return ArrayObject<int, MessageLogged>
 */
function captureLog(): ArrayObject
{
    $entries = new ArrayObject;
    Event::listen(MessageLogged::class, fn (MessageLogged $entry) => $entries->append($entry));

    return $entries;
}
