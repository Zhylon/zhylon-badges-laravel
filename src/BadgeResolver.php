<?php

namespace Zhylon\BadgesLaravel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Container\Container;
use Zhylon\BadgesLaravel\Exceptions\InvalidBadgeConfig;

/**
 * Turns a badge from the config into the arguments for BadgesClient::put().
 */
class BadgeResolver
{
    public function __construct(private readonly Container $container) {}

    /**
     * @throws InvalidBadgeConfig
     *
     * @return array{value: ?int, text: ?string, label: ?string, color: ?string}
     */
    public function resolve(mixed $badge): array
    {
        if (! is_array($badge)) {
            throw new InvalidBadgeConfig('The badge has to be an array.');
        }

        if (null === Frequency::ofBadge($badge)) {
            throw new InvalidBadgeConfig('Unknown frequency. Allowed are: '.Frequency::list().'.');
        }

        foreach (['label', 'color', 'scope'] as $key) {
            if (isset($badge[$key]) && ! is_string($badge[$key])) {
                throw new InvalidBadgeConfig("\"{$key}\" has to be a string.");
            }
        }

        $value = $this->value($badge);

        return [
            'value' => $value->value,
            'text'  => $value->text,
            'label' => $badge['label'] ?? null,
            'color' => $value->color ?? $badge['color'] ?? null,
        ];
    }

    private function value(array $badge): BadgeValue
    {
        $sources = array_values(array_filter(['source', 'value', 'text'], fn (string $key) => isset($badge[$key])));

        if (1 !== count($sources)) {
            throw new InvalidBadgeConfig(
                'Exactly one of "source", "value" and "text" has to be set, found '
                .([] === $sources ? 'none' : implode(', ', $sources)).'.'
            );
        }

        if (isset($badge['scope']) && 'source' !== $sources[0]) {
            throw new InvalidBadgeConfig('"scope" only works with an Eloquent model as "source".');
        }

        return match ($sources[0]) {
            'source' => $this->fromSource($badge['source'], $badge['scope'] ?? null),
            'value'  => $this->fromNumber($badge['value']),
            'text'   => $this->fromText($badge['text']),
        };
    }

    private function fromSource(mixed $class, ?string $scope): BadgeValue
    {
        if (! is_string($class)) {
            throw new InvalidBadgeConfig('"source" has to be a class name.');
        }

        if (! class_exists($class)) {
            throw new InvalidBadgeConfig("Unknown class [{$class}].");
        }

        if (is_subclass_of($class, BadgeSource::class)) {
            if (null !== $scope) {
                throw new InvalidBadgeConfig('"scope" only works with an Eloquent model as "source".');
            }

            return $this->container->make($class)->resolve();
        }

        if (is_subclass_of($class, Model::class)) {
            return $this->fromModel(new $class, $scope);
        }

        throw new InvalidBadgeConfig("[{$class}] is neither an Eloquent model nor a BadgeSource.");
    }

    private function fromModel(Model $model, ?string $scope): BadgeValue
    {
        if (null === $scope) {
            return BadgeValue::number($model->newQuery()->count());
        }

        if (! $model->hasNamedScope($scope)) {
            throw new InvalidBadgeConfig('Unknown scope ['.$scope.'] on ['.$model::class.'].');
        }

        return BadgeValue::number($model->newQuery()->scopes([$scope])->count());
    }

    private function fromNumber(mixed $value): BadgeValue
    {
        // Values from .env are strings.
        $number = is_int($value) || is_string($value)
            ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]])
            : false;

        if (false === $number) {
            throw new InvalidBadgeConfig('"value" has to be a whole number from 0.');
        }

        return BadgeValue::number($number);
    }

    private function fromText(mixed $text): BadgeValue
    {
        if (! is_string($text) && ! is_int($text) && ! is_float($text)) {
            throw new InvalidBadgeConfig('"text" has to be a string.');
        }

        return BadgeValue::text((string) $text);
    }
}
