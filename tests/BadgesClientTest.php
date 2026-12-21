<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Zhylon\BadgesLaravel\BadgesClient;
use Zhylon\BadgesLaravel\Facades\Badges;
use Illuminate\Http\Client\ConnectionException;

it('sends only the given fields with the key as bearer token', function (array $fields) {
    Http::fake(['*' => Http::response(['data' => []])]);

    expect(Badges::put('zh-users', ...$fields))->toBeTrue();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => 'PUT' === $request->method()
        && 'https://badges.zhyloncontent.net/api/badges/zh-users' === $request->url()
        && $request->hasHeader('Authorization', 'Bearer secret-key')
        && $request->hasHeader('Accept', 'application/json')
        && $request->isJson()
        && $request->data() === $fields);
})->with([
    'number'          => [['value' => 1234]],
    'zero'            => [['value' => 0]],
    'text and color'  => [['text' => 'beta', 'color' => 'orange']],
    'text and label'  => [['text' => 'v2', 'label' => 'api']],
    'label and color' => [['label' => 'users', 'color' => 'blue']],
]);

it('uses the configured url', function () {
    config()->set('zbadges.url', 'https://badges.example.com/');
    Http::fake(['*' => Http::response()]);

    Badges::put('zh-users', value: 1);

    Http::assertSent(fn (Request $request) => 'https://badges.example.com/api/badges/zh-users' === $request->url());
});

it('keeps the slug inside of the badges endpoint', function () {
    Http::fake(['*' => Http::response()]);

    Badges::put('../users?a=b', value: 1);

    Http::assertSent(fn (Request $request) => 'https://badges.zhyloncontent.net/api/badges/..%2Fusers%3Fa%3Db' === $request->url());
});

it('returns false and logs api errors', function (int $status) {
    $log = captureLog();
    Http::fake(['*' => Http::response([
        'errors' => [['status' => (string) $status, 'title' => 'Error', 'detail' => 'What went wrong.']],
    ], $status)]);

    expect(Badges::put('zh-users', value: 1))->toBeFalse()
        ->and($log)->toHaveCount(1)
        ->and($log[0]->level)->toBe('warning')
        ->and($log[0]->context)->toBe(['slug' => 'zh-users', 'status' => $status, 'detail' => 'What went wrong.']);
})->with([401, 409, 422, 429, 500, 503]);

it('returns false for errors in an unexpected format', function (mixed $body) {
    $log = captureLog();
    Http::fake(['*' => Http::response($body, 502)]);

    expect(Badges::put('zh-users', value: 1))->toBeFalse()
        ->and($log[0]->context)->toBe(['slug' => 'zh-users', 'status' => 502, 'detail' => null]);
})->with([
    'html'              => ['<html>Bad Gateway</html>'],
    'errors no list'    => [['errors' => 'broken']],
    'detail no string'  => [['errors' => [['detail' => ['a']]]]],
    'errors of strings' => [['errors' => ['broken']]],
]);

it('returns false and logs timeouts', function () {
    $log = captureLog();
    Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));

    expect(Badges::put('zh-users', value: 1))->toBeFalse()
        ->and($log)->toHaveCount(1)
        ->and($log[0]->level)->toBe('warning')
        ->and($log[0]->context)->toBe([
            'slug'   => 'zh-users',
            'status' => null,
            'detail' => 'cURL error 28: Operation timed out',
        ]);
});

it('does not take a redirect for a success', function () {
    $log = captureLog();
    Http::fake(['*' => Http::response('', 302, ['Location' => 'https://example.com'])]);

    expect(Badges::put('zh-users', value: 1))->toBeFalse()
        ->and($log[0]->context['status'])->toBe(302);
});

it('does not throw if the log is broken', function () {
    Http::fake(['*' => Http::response('', 500)]);
    Log::shouldReceive('log')->andThrow(new RuntimeException('Disk is full'));

    expect(Badges::put('zh-users', value: 1))->toBeFalse();
});

it('does nothing without a key', function (?string $key) {
    config()->set('zbadges.key', $key);
    $log = captureLog();
    Http::fake();

    expect(Badges::put('zh-users', value: 1))->toBeFalse()
        ->and($log)->toHaveCount(1)
        ->and($log[0]->level)->toBe('debug');

    Http::assertNothingSent();
})->with(['missing' => null, 'empty' => '']);

it('never logs the key', function (Closure $response) {
    $log = captureLog();
    Http::fake($response);

    expect(Badges::put('zh-users', value: 1))->toBeFalse()
        ->and($log)->toHaveCount(1)
        ->and(json_encode([$log[0]->message, $log[0]->context]))->not->toContain('secret-key');
})->with([
    'api error' => [fn () => Http::response(['errors' => [['detail' => 'Unknown key secret-key']]], 401)],
    'exception' => [fn () => throw new RuntimeException('"Bearer secret-key" is not valid header value')],
]);

it('does not log a key that is no valid header value', function () {
    config()->set('zbadges.key', "secret-key\nx");
    $log = captureLog();
    Http::fake();

    expect(Badges::put('zh-users', value: 1))->toBeFalse()
        ->and($log)->toHaveCount(1)
        ->and(json_encode($log[0]->context))->not->toContain('secret-key');
});

it('throws for value and text together before sending anything', function () {
    Http::fake();

    expect(fn () => Badges::put('zh-users', value: 1, text: 'beta'))->toThrow(InvalidArgumentException::class);

    Http::assertNothingSent();
});

it('accepts a timeout from the env', function (mixed $timeout, float $expected) {
    config()->set('zbadges.timeout', $timeout);
    $used = null;
    Http::fake(function (Request $request, array $options) use (&$used) {
        $used = $options['timeout'];

        return Http::response();
    });

    expect($this->app->make(BadgesClient::class)->put('zh-users', value: 1))->toBeTrue()
        ->and((float) $used)->toBe($expected);
})->with([
    'string'   => ['3', 3.0],
    'fraction' => ['0.5', 0.5],
    'empty'    => ['', 5.0],
]);
