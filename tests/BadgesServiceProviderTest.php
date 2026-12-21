<?php

use Zhylon\BadgesLaravel\BadgesClient;
use Illuminate\Support\ServiceProvider;
use Illuminate\Console\Scheduling\Event;
use Zhylon\BadgesLaravel\Facades\Badges;
use Illuminate\Console\Scheduling\Schedule;
use Zhylon\BadgesLaravel\BadgesServiceProvider;

/**
 * @return array<string, Event> scheduled events by frequency
 */
function badgeEvents(): array
{
    $events = [];

    foreach (app(Schedule::class)->events() as $event) {
        if (preg_match('/badges:push --frequency=(\w+)$/', $event->command, $matches)) {
            $events[$matches[1]] = $event;
        }
    }

    return $events;
}

it('merges the default config', function () {
    expect(config('zbadges.url'))->toBe('https://badges.zhyloncontent.net')
        ->and(config('zbadges.timeout'))->toBe(5)
        ->and(config('zbadges.schedule'))->toBe(['enabled' => true, 'on_one_server' => false])
        ->and(config('zbadges.badges'))->toBe([]);
});

it('binds the client as a singleton', function () {
    $client = $this->app->make(BadgesClient::class);

    expect($this->app->make(BadgesClient::class))->toBe($client)
        ->and(Badges::getFacadeRoot())->toBe($client);
});

it('publishes the config file under its own tag', function () {
    $paths = ServiceProvider::pathsToPublish(BadgesServiceProvider::class, 'zbadges-config');

    // The file name has to match the config key, otherwise Laravel loads it under a key nobody reads.
    expect(array_values($paths))->toBe([config_path('zbadges.php')])
        ->and(array_map(realpath(...), array_keys($paths)))->toBe([realpath(__DIR__.'/../config/zbadges.php')])
        ->and(ServiceProvider::pathsToPublish(BadgesServiceProvider::class, 'config'))->toBe([]);
});

it('schedules one entry for each used frequency', function () {
    config()->set('zbadges.badges', [
        'a' => ['value' => 1],
        'b' => ['value' => 1, 'frequency' => 'daily'],
        'c' => ['value' => 1, 'frequency' => 'everyFiveMinutes'],
        'd' => ['value' => 1, 'frequency' => 'everyFifteenMinutes'],
        'e' => ['value' => 1, 'frequency' => 'everyThirtyMinutes'],
        'f' => ['value' => 1, 'frequency' => 'hourly'],
        'g' => ['value' => 1, 'frequency' => 'weekly'],
    ]);

    $events = badgeEvents();

    expect(app(Schedule::class)->events())->toHaveCount(6)
        ->and(array_map(fn ($event) => $event->expression, $events))->toBe([
            'everyFiveMinutes'    => '*/5 * * * *',
            'everyFifteenMinutes' => '*/15 * * * *',
            'everyThirtyMinutes'  => '*/30 * * * *',
            'hourly'              => '0 * * * *',
            'daily'               => '0 0 * * *',
            'weekly'              => '0 0 * * 0',
        ]);

    foreach ($events as $event) {
        expect($event->withoutOverlapping)->toBeTrue()
            ->and($event->onOneServer)->toBeFalse();
    }
});

it('schedules on one server if configured', function () {
    config()->set('zbadges.schedule.on_one_server', true);
    config()->set('zbadges.badges', ['a' => ['value' => 1]]);

    expect(badgeEvents()['daily']->onOneServer)->toBeTrue();
});

it('schedules nothing if disabled', function () {
    config()->set('zbadges.schedule.enabled', false);
    config()->set('zbadges.badges', ['a' => ['value' => 1]]);

    expect(app(Schedule::class)->events())->toBe([]);
});

it('does not break the scheduler because of invalid badges', function () {
    config()->set('zbadges.badges', [
        'a' => ['value' => 1, 'frequency' => 'yearly'],
        'b' => ['value' => 1, 'frequency' => ['daily']],
        'c' => 'nope',
        'd' => ['value' => 1, 'frequency' => 'hourly'],
    ]);

    expect(array_keys(badgeEvents()))->toBe(['hourly']);
});
