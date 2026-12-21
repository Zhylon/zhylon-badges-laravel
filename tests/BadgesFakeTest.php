<?php

use Illuminate\Support\Facades\Http;
use Zhylon\BadgesLaravel\BadgesClient;
use Zhylon\BadgesLaravel\Facades\Badges;
use PHPUnit\Framework\AssertionFailedError;
use Zhylon\BadgesLaravel\Testing\BadgesFake;

it('replaces the client and sends nothing', function () {
    Http::fake();
    config()->set('zbadges.key', null);

    $fake = Badges::fake();

    expect($fake)->toBeInstanceOf(BadgesFake::class)
        ->and($this->app->make(BadgesClient::class))->toBe($fake)
        ->and(Badges::put('zh-users', value: 3))->toBeTrue();

    Http::assertNothingSent();
});

it('asserts pushed badges', function () {
    Badges::fake();
    Badges::assertNothingPushed();

    Badges::put('zh-users', value: 3);

    Badges::assertPushed('zh-users');
    Badges::assertPushed('zh-users', fn (array $payload) => 3 === $payload['value']);
    Badges::assertNotPushed('cap-status');
    Badges::assertNotPushed('zh-users', fn (array $payload) => 4 === $payload['value']);
});

it('fails wrong assertions', function (Closure $assertion) {
    Badges::fake();
    Badges::put('zh-users', value: 3);

    expect($assertion)->toThrow(AssertionFailedError::class);
})->with([
    'other slug'     => [fn () => Badges::assertPushed('cap-status')],
    'other payload'  => [fn () => Badges::assertPushed('zh-users', fn (array $payload) => 4 === $payload['value'])],
    'not pushed'     => [fn () => Badges::assertNotPushed('zh-users')],
    'nothing pushed' => [fn () => Badges::assertNothingPushed()],
]);

it('still throws for value and text together', function () {
    Badges::fake();

    expect(fn () => Badges::put('zh-users', value: 1, text: 'beta'))->toThrow(InvalidArgumentException::class);
});
