<?php

namespace Zhylon\BadgesLaravel;

use Throwable;
use SensitiveParameter;
use InvalidArgumentException;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class BadgesClient
{
    public function __construct(
        private readonly string $url,
        #[SensitiveParameter]
        private readonly string $key,
        private readonly float $timeout = 5,
    ) {}

    /**
     * Creates or updates a badge. Only the given fields are sent, the others stay as they are.
     *
     * Network and API errors are logged and give false, they never throw.
     *
     * @throws InvalidArgumentException if both value and text are given
     */
    public function put(
        string $slug,
        ?int $value = null,
        ?string $text = null,
        ?string $label = null,
        ?string $color = null,
    ): bool {
        if (null !== $value && null !== $text) {
            throw new InvalidArgumentException('A badge has either a value or a text, not both.');
        }

        return $this->send($slug, array_filter(
            compact('value', 'text', 'label', 'color'),
            fn (int|string|null $field) => null !== $field,
        ));
    }

    public function hasKey(): bool
    {
        return '' !== $this->key;
    }

    /**
     * @param  array<string, int|string>  $payload
     */
    protected function send(string $slug, array $payload): bool
    {
        if (! $this->hasKey()) {
            $this->log('debug', 'Badge not pushed: no API key configured.', ['slug' => $slug]);

            return false;
        }

        try {
            // A redirect would turn the PUT into a GET and could report success for nothing.
            $response = Http::withToken($this->key)
                ->acceptJson()
                ->timeout($this->timeout)
                ->withoutRedirecting()
                ->put(rtrim($this->url, '/').'/api/badges/'.rawurlencode($slug), $payload);

            if ($response->successful()) {
                return true;
            }

            $status = $response->status();
            $detail = $this->detail($response);
        } catch (Throwable $e) {
            $status = null;
            $detail = $e->getMessage();
        }

        $this->log('warning', 'Badge could not be pushed.', [
            'slug'   => $slug,
            'status' => $status,
            // Guzzle quotes invalid header values in its messages, so the key could be in there.
            'detail' => null === $detail ? null : str_replace($this->key, '[key]', $detail),
        ]);

        return false;
    }

    private function detail(Response $response): ?string
    {
        $errors = $response->json('errors');
        $details = is_array($errors) ? array_filter(array_column($errors, 'detail'), is_string(...)) : [];

        return [] === $details ? null : implode(' ', $details);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function log(string $level, string $message, array $context): void
    {
        // Even a broken log must not break the app because of a badge.
        rescue(fn () => Log::log($level, $message, $context), report: false);
    }
}
