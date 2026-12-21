<?php

use Illuminate\Support\Facades\Http;
use Zhylon\BadgesLaravel\BadgeSource;
use Zhylon\BadgesLaravel\Facades\Badges;
use Zhylon\BadgesLaravel\Tests\Fixtures\Member;
use Zhylon\BadgesLaravel\Tests\Fixtures\Uptime;
use Zhylon\BadgesLaravel\Tests\Fixtures\BrokenSource;
use Zhylon\BadgesLaravel\Tests\Fixtures\UptimeSource;

function pushesPayload(array $expected): void
{
    Badges::assertPushed('badge', function (array $payload) use ($expected) {
        expect($payload)->toBe($expected);

        return true;
    });
}

it('counts the records of a model', function () {
    $this->createMembers();
    Badges::fake();
    config()->set('zbadges.badges', ['badge' => ['label' => 'Members', 'color' => 'blue', 'source' => Member::class]]);

    $this->artisan('badges:push')->assertSuccessful();

    pushesPayload(['value' => 3, 'label' => 'Members', 'color' => 'blue']);
});

it('limits the count with a scope', function () {
    $this->createMembers();
    Badges::fake();
    config()->set('zbadges.badges', ['badge' => ['source' => Member::class, 'scope' => 'verified']]);

    $this->artisan('badges:push')->assertSuccessful();

    pushesPayload(['value' => 2]);
});

it('resolves a badge source from the container and prefers its color', function (float $uptime, string $color) {
    $this->app->instance(Uptime::class, new Uptime($uptime));
    Badges::fake();
    config()->set('zbadges.badges', ['badge' => ['color' => 'blue', 'source' => UptimeSource::class]]);

    $this->artisan('badges:push')->assertSuccessful();

    pushesPayload(['text' => $uptime.'%', 'color' => $color]);
})->with([[99.95, 'green'], [99.5, 'orange'], [98.2, 'red']]);

it('pushes fixed numbers and texts', function (array $badge, array $payload) {
    Badges::fake();
    config()->set('zbadges.badges', ['badge' => $badge]);

    $this->artisan('badges:push')->assertSuccessful();

    pushesPayload($payload);
})->with([
    'number'          => [['value' => 42], ['value' => 42]],
    'zero'            => [['value' => 0], ['value' => 0]],
    'number from env' => [['value' => '42'], ['value' => 42]],
    'text'            => [['text' => 'beta', 'color' => 'orange'], ['text' => 'beta', 'color' => 'orange']],
]);

describe('selection', function () {
    beforeEach(function () {
        config()->set('zbadges.badges', [
            'a' => ['value' => 1],
            'b' => ['value' => 2, 'frequency' => 'hourly'],
            'c' => ['value' => 3, 'frequency' => 'daily'],
        ]);
    });

    it('pushes the selected badges', function (array $arguments, array $expected) {
        Badges::fake();

        $this->artisan('badges:push', $arguments)->assertSuccessful();

        foreach (['a', 'b', 'c'] as $slug) {
            in_array($slug, $expected, true) ? Badges::assertPushed($slug) : Badges::assertNotPushed($slug);
        }
    })->with([
        'all'                 => [[], ['a', 'b', 'c']],
        'one slug'            => [['slug' => 'b'], ['b']],
        'daily is default'    => [['--frequency' => 'daily'], ['a', 'c']],
        'hourly'              => [['--frequency' => 'hourly'], ['b']],
        'unused frequency'    => [['--frequency' => 'weekly'], []],
        'slug with frequency' => [['slug' => 'a', '--frequency' => 'hourly'], []],
    ]);

    it('fails for an unknown slug or frequency', function (array $arguments, string $message) {
        Badges::fake();

        $this->artisan('badges:push', $arguments)->expectsOutputToContain($message)->assertFailed();

        Badges::assertNothingPushed();
    })->with([
        [['slug' => 'nope'], 'There is no badge [nope]'],
        [['--frequency' => 'yearly'], 'Unknown frequency [yearly]'],
    ]);

    it('shows the values in a dry run without sending them', function () {
        Http::fake();

        $this->artisan('badges:push', ['--dry-run' => true])
            ->expectsTable(['Slug', 'Value', 'Label', 'Color', 'Frequency'], [
                ['a', 1, null, null, 'daily'],
                ['b', 2, null, null, 'hourly'],
                ['c', 3, null, null, 'daily'],
            ])
            ->assertSuccessful();

        Http::assertNothingSent();
    });

    it('continues after a failed request and fails in the end', function () {
        Http::fake([
            '*/api/badges/a' => Http::response(['errors' => [['detail' => 'Taken']]], 409),
            '*'              => Http::response(),
        ]);

        $this->artisan('badges:push')
            ->expectsOutputToContain('a: could not be pushed')
            ->expectsOutputToContain('b: pushed')
            ->expectsOutputToContain('c: pushed')
            ->assertFailed();

        Http::assertSentCount(3);
    });

    it('is no failure without a key', function () {
        config()->set('zbadges.key', null);
        Http::fake();

        $this->artisan('badges:push')->expectsOutputToContain('nothing was pushed')->assertSuccessful();

        Http::assertNothingSent();
    });
});

it('reports a broken badge and pushes the others', function (mixed $badge, string $message) {
    $log = captureLog();
    Badges::fake();
    config()->set('zbadges.badges', ['broken' => $badge, 'fine' => ['value' => 1]]);

    $this->artisan('badges:push')->expectsOutputToContain('broken: '.$message)->assertFailed();

    Badges::assertNotPushed('broken');
    Badges::assertPushed('fine');
    expect($log)->toHaveCount(1)
        ->and($log[0]->level)->toBe('warning')
        ->and($log[0]->context['slug'])->toBe('broken');
})->with([
    'source throws'       => [['source' => BrokenSource::class], 'Source is broken'],
    'no source'           => [['label' => 'x'], 'Exactly one of'],
    'several sources'     => [['value' => 1, 'text' => 'x'], 'Exactly one of'],
    'unknown class'       => [['source' => 'App\Nope'], 'Unknown class [App\Nope]'],
    'unsuitable class'    => [['source' => Uptime::class], '['.Uptime::class.'] is neither'],
    'interface'           => [['source' => BadgeSource::class], 'Unknown class'],
    'unknown scope'       => [['source' => Member::class, 'scope' => 'nope'], 'Unknown scope [nope]'],
    'scope on a source'   => [['source' => UptimeSource::class, 'scope' => 'x'], '"scope" only works'],
    'scope on a number'   => [['value' => 1, 'scope' => 'x'], '"scope" only works'],
    'unknown frequency'   => [['value' => 1, 'frequency' => 'yearly'], 'Unknown frequency'],
    'unusable frequency'  => [['value' => 1, 'frequency' => ['daily']], 'Unknown frequency'],
    'negative number'     => [['value' => -1], '"value" has to be'],
    'number is a boolean' => [['value' => true], '"value" has to be'],
    'text is an array'    => [['text' => ['x']], '"text" has to be'],
    'label is an array'   => [['value' => 1, 'label' => ['x']], '"label" has to be'],
    'badge is no array'   => ['nope', 'The badge has to be an array'],
]);

it('has nothing to do without badges', function () {
    $this->artisan('badges:push')->expectsOutputToContain('No badges to push')->assertSuccessful();
});
