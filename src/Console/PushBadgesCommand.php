<?php

namespace Zhylon\BadgesLaravel\Console;

use Throwable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Zhylon\BadgesLaravel\Frequency;
use Zhylon\BadgesLaravel\BadgesClient;
use Zhylon\BadgesLaravel\BadgeResolver;

class PushBadgesCommand extends Command
{
    protected $signature = 'badges:push
        {slug? : Push only this badge}
        {--frequency= : Push only badges with this frequency}
        {--dry-run : Show the values without sending them}';

    protected $description = 'Push the badges from config/zbadges.php to Zhylon Badges';

    public function handle(BadgesClient $client, BadgeResolver $resolver): int
    {
        $badges = config('zbadges.badges') ?? [];
        $slug = $this->argument('slug');
        $frequency = $this->option('frequency');

        if (null !== $slug) {
            if (! array_key_exists($slug, $badges)) {
                $this->error("There is no badge [{$slug}] in config/zbadges.php.");

                return self::FAILURE;
            }

            $badges = [$slug => $badges[$slug]];
        }

        if (null !== $frequency) {
            if (null === Frequency::tryFrom($frequency)) {
                $this->error("Unknown frequency [{$frequency}]. Allowed are: ".Frequency::list().'.');

                return self::FAILURE;
            }

            $badges = array_filter($badges, fn (mixed $badge) => $frequency === Frequency::ofBadge($badge)?->value);
        }

        if ([] === $badges) {
            $this->info('No badges to push.');

            return self::SUCCESS;
        }

        $dryRun = $this->option('dry-run');
        $failed = false;
        $rows = [];

        foreach ($badges as $slug => $badge) {
            $slug = (string) $slug;

            try {
                $fields = $resolver->resolve($badge);
            } catch (Throwable $e) {
                $failed = true;
                $this->error("{$slug}: {$e->getMessage()}");
                rescue(fn () => Log::warning('Badge could not be resolved.', [
                    'slug'      => $slug,
                    'exception' => $e::class,
                    'detail'    => $e->getMessage(),
                ]), report: false);

                continue;
            }

            if ($dryRun) {
                $rows[] = [
                    $slug,
                    $fields['value'] ?? $fields['text'],
                    $fields['label'],
                    $fields['color'],
                    Frequency::ofBadge($badge)?->value,
                ];
            } elseif ($client->put($slug, ...$fields)) {
                $this->info("{$slug}: pushed.");
            } elseif ($client->hasKey()) {
                $failed = true;
                $this->error("{$slug}: could not be pushed, see the log for details.");
            }
        }

        if ([] !== $rows) {
            $this->table(['Slug', 'Value', 'Label', 'Color', 'Frequency'], $rows);
        }

        // Not a failure: local and test environments usually have no key.
        if (! $dryRun && ! $client->hasKey()) {
            $this->warn('ZHYLON_BADGES_KEY is not set, nothing was pushed.');
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
