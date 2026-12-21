[![Zhylon Badges Laravel][zhylon-badges-laravel-image]][zhylon-badges-laravel-edit-link]

[![Latest Version on Packagist](https://img.shields.io/packagist/v/zhylon/badges-laravel.svg?style=flat-square)](https://packagist.org/packages/zhylon/badges-laravel)
[![Tests](https://img.shields.io/github/actions/workflow/status/Zhylon/zhylon-badges-laravel/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/Zhylon/zhylon-badges-laravel/actions/workflows/tests.yml)
[![PHP Version](https://img.shields.io/packagist/dependency-v/zhylon/badges-laravel/php?style=flat-square)](https://packagist.org/packages/zhylon/badges-laravel)
[![Laravel Version](https://img.shields.io/packagist/dependency-v/zhylon/badges-laravel/illuminate%2Fsupport?label=laravel&style=flat-square)](https://packagist.org/packages/zhylon/badges-laravel)
[![MIT Licensed](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)
[![Total Downloads](https://img.shields.io/packagist/dt/zhylon/badges-laravel.svg?style=flat-square)](https://packagist.org/packages/zhylon/badges-laravel)

Push live values from your Laravel app to [Zhylon Badges](https://badges.zhyloncontent.net) and show them as SVG badges in your GitHub READMEs.

## Requirements

- PHP 8.3+
- Laravel 12.x or 13.x
- An API key for the [badge service](https://badges.zhyloncontent.net)

## Installation

```bash
composer require zhylon/badges-laravel
```

Publish the config file:

```bash
php artisan vendor:publish --tag=zbadges-config
```

This creates `config/zbadges.php`.

Set your key in `.env`:

```env
ZHYLON_BADGES_KEY=your-api-key
```

Without a key nothing is sent, so local and test environments need no setup.

## Usage

### Single call

```php
use Zhylon\BadgesLaravel\Facades\Badges;

Badges::put('zh-users', value: 1234);
Badges::put('cap-status', text: 'beta', color: 'orange');
Badges::put('sa-api-version', text: 'v2', label: 'api');
```

| Argument | Description                                                                     |
|----------|---------------------------------------------------------------------------------|
| `slug`   | Lowercase letters, digits and hyphens                                           |
| `value`  | Whole number from 0                                                             |
| `text`   | Free text, up to 40 characters                                                  |
| `label`  | Up to 30 characters                                                             |
| `color`  | Color name (`blue`, `green`, `orange`, `red`, `lightgrey` …) or hex without `#` |

Only the fields you pass are changed. A badge has either a `value` or a `text`: setting one clears
the other, and passing both throws an `InvalidArgumentException`.

`put()` returns `true` or `false`. Network and API errors never throw, they are logged as a warning
with the slug, the HTTP status and the reason. The request runs synchronously and waits up to
`timeout` seconds, so prefer the scheduler or a queued job over calls during a web request.

### Badges in the config

Add your badges to `config/zbadges.php`, keyed by slug. Each badge has exactly one source:

```php
'badges' => [
    // Number of records of an Eloquent model, optionally limited by a local scope
    'zh-users' => [
        'label'     => 'Zhylon Users',
        'color'     => 'blue',
        'source'    => \App\Models\User::class,
        'scope'     => 'verified',
        'frequency' => 'hourly',
    ],

    // Your own BadgeSource class
    'sa-uptime' => [
        'label'     => 'uptime',
        'source'    => \App\Badges\UptimeSource::class,
        'frequency' => 'everyFiveMinutes',
    ],

    // Fixed number
    'cap-widget-version' => [
        'label' => 'widget',
        'value' => 3,
    ],

    // Fixed text
    'cap-status' => [
        'label' => 'status',
        'color' => 'orange',
        'text'  => env('BADGE_STATUS', 'beta'),
    ],
],
```

`frequency` is one of `everyFiveMinutes`, `everyFifteenMinutes`, `everyThirtyMinutes`, `hourly`,
`daily` (default) and `weekly`. Closures are not supported, so `config:cache` keeps working.

### Your own `BadgeSource`

For everything else, write a class that implements `BadgeSource`. It is resolved from the
container, so you can inject what you need. A color set here takes precedence over the config:

```php
namespace App\Badges;

use App\Services\UptimeService;
use Zhylon\BadgesLaravel\BadgeValue;
use Zhylon\BadgesLaravel\BadgeSource;

class UptimeSource implements BadgeSource
{
    public function __construct(private UptimeService $uptime) {}

    public function resolve(): BadgeValue
    {
        $percent = $this->uptime->lastThirtyDays();

        return BadgeValue::text($percent.'%')->color(match (true) {
            $percent >= 99.9 => 'green',
            $percent >= 99   => 'orange',
            default          => 'red',
        });
    }
}
```

Use `BadgeValue::number(1234)` for whole numbers.

### Scheduler and `badges:push`

The package adds one entry for each frequency you use to Laravel's scheduler. If
[the scheduler runs](https://laravel.com/docs/scheduling#running-the-scheduler) on your server,
there is nothing else to do. To push by hand:

```bash
php artisan badges:push                      # all badges
php artisan badges:push zh-users             # one badge
php artisan badges:push --frequency=hourly   # all badges with this frequency
php artisan badges:push --dry-run            # show the values, send nothing
```

Each badge runs on its own: if one fails, the error is shown and logged, and the next one follows.
The exit code is then `1`.

Run `badges:push --dry-run` after changing the config. A badge with an unknown `frequency` belongs
to no scheduler entry, so only a run without `--frequency` reports it.

Set `ZHYLON_BADGES_SCHEDULE=false` to schedule the command yourself. If your app runs on several
servers, set `schedule.on_one_server` to `true`. This needs a cache store with locks that all
servers share.

### Testing with `Badges::fake()`

```php
use Zhylon\BadgesLaravel\Facades\Badges;

Badges::fake();

// ... run your code

Badges::assertPushed('zh-users');
Badges::assertPushed('zh-users', fn (array $payload) => $payload['value'] === 3);
Badges::assertNotPushed('cap-status');
```

`Badges::assertNothingPushed()` checks that no badge was pushed at all. The fake also works with
`badges:push` and needs no key.

### Config

| Key                      | Env variable             | Default                            | Description                                                    |
|--------------------------|--------------------------|------------------------------------|----------------------------------------------------------------|
| `url`                    | `ZHYLON_BADGES_URL`      | `https://badges.zhyloncontent.net` | URL of the badge service                                       |
| `key`                    | `ZHYLON_BADGES_KEY`      | —                                  | API key of your app. Without it, nothing is sent               |
| `timeout`                | `ZHYLON_BADGES_TIMEOUT`  | `5`                                | Request timeout in seconds                                     |
| `schedule.enabled`       | `ZHYLON_BADGES_SCHEDULE` | `true`                             | Adds `badges:push` to the scheduler                            |
| `schedule.on_one_server` | —                        | `false`                            | Runs the scheduled command on one server only                  |
| `badges`                 | —                        | `[]`                               | Your badges, see [Badges in the config](#badges-in-the-config) |

## Security

Please review [our security policy](SECURITY.md) on how to report security vulnerabilities — in short: use GitHub's private vulnerability reporting or mail [security@zhylon.net](mailto:security@zhylon.net), not the issue tracker.

Please also note:

- Keep the API key in `.env`. It never belongs in `config/zbadges.php` or your repository.
- An unreachable badge service never breaks your app: errors are logged, not thrown.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## Testing

```bash
composer test
```

## License

MIT — see [LICENSE](LICENSE).


[zhylon-badges-laravel-image]: https://socialify.git.ci/Zhylon/zhylon-badges-laravel/image?description=1&font=Raleway&issues=1&language=1&owner=1&pattern=Charlie%20Brown&pulls=1&stargazers=1&theme=Light
[zhylon-badges-laravel-edit-link]: https://socialify.git.ci/Zhylon/zhylon-badges-laravel?description=1&font=Raleway&issues=1&language=1&owner=1&pattern=Charlie%20Brown&pulls=1&stargazers=1&theme=Light
