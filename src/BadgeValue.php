<?php

namespace Zhylon\BadgesLaravel;

final readonly class BadgeValue
{
    private function __construct(
        public ?int $value = null,
        public ?string $text = null,
        public ?string $color = null,
    ) {}

    public static function number(int $value): self
    {
        return new self(value: $value);
    }

    public static function text(string $text): self
    {
        return new self(text: $text);
    }

    /**
     * Takes precedence over the color in the config.
     */
    public function color(string $color): self
    {
        return new self($this->value, $this->text, $color);
    }
}
