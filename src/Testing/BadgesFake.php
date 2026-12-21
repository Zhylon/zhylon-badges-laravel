<?php

namespace Zhylon\BadgesLaravel\Testing;

use PHPUnit\Framework\Assert;
use Zhylon\BadgesLaravel\BadgesClient;

/**
 * Records badges instead of sending them.
 */
class BadgesFake extends BadgesClient
{
    /** @var list<array{slug: string, payload: array<string, int|string>}> */
    private array $pushed = [];

    public function __construct()
    {
        parent::__construct(url: '', key: '');
    }

    public function hasKey(): bool
    {
        return true;
    }

    /**
     * @param  (callable(array<string, int|string>): bool)|null  $callback
     */
    public function assertPushed(string $slug, ?callable $callback = null): void
    {
        Assert::assertTrue(
            $this->wasPushed($slug, $callback),
            "The expected badge [{$slug}] was not pushed."
        );
    }

    /**
     * @param  (callable(array<string, int|string>): bool)|null  $callback
     */
    public function assertNotPushed(string $slug, ?callable $callback = null): void
    {
        Assert::assertFalse(
            $this->wasPushed($slug, $callback),
            "The unexpected badge [{$slug}] was pushed."
        );
    }

    public function assertNothingPushed(): void
    {
        Assert::assertSame(
            [],
            array_column($this->pushed, 'slug'),
            'Badges were pushed unexpectedly.'
        );
    }

    protected function send(string $slug, array $payload): bool
    {
        $this->pushed[] = compact('slug', 'payload');

        return true;
    }

    private function wasPushed(string $slug, ?callable $callback): bool
    {
        foreach ($this->pushed as $badge) {
            if ($slug === $badge['slug'] && (null === $callback || $callback($badge['payload']))) {
                return true;
            }
        }

        return false;
    }
}
