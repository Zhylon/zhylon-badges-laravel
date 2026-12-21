<?php

namespace Zhylon\BadgesLaravel;

use Illuminate\Support\ServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Zhylon\BadgesLaravel\Console\PushBadgesCommand;

class BadgesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/zbadges.php', 'zbadges');

        $this->app->singleton(BadgesClient::class, function () {
            return new BadgesClient(
                url: (string) config('zbadges.url'),
                key: (string) config('zbadges.key'),
                // Zero would mean no timeout at all.
                timeout: (float) config('zbadges.timeout') ?: 5,
            );
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/zbadges.php' => config_path('zbadges.php'),
        ], 'zbadges-config');

        $this->commands([PushBadgesCommand::class]);

        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $this->schedule($schedule));
    }

    private function schedule(Schedule $schedule): void
    {
        if (! config('zbadges.schedule.enabled', true)) {
            return;
        }

        // Unknown frequencies are left out here, badges:push reports them.
        $used = array_map(Frequency::ofBadge(...), config('zbadges.badges') ?? []);

        foreach (Frequency::cases() as $frequency) {
            if (! in_array($frequency, $used, true)) {
                continue;
            }

            $event = $schedule->command('badges:push --frequency='.$frequency->value)
                ->{$frequency->value}()
                ->withoutOverlapping();

            if (config('zbadges.schedule.on_one_server', false)) {
                $event->onOneServer();
            }
        }
    }
}
