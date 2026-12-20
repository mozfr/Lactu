<?php

declare(strict_types=1);

class PlanetError
{
    public const LEVELS = [
        1 => 'notice',
        2 => 'warning',
        3 => 'error',
    ];

    public function __construct(
        public readonly int $level,
        public readonly string $message,
    ) {
    }

    public function toString(string $format = '%1$s: %2$s'): string
    {
        return sprintf($format, self::LEVELS[$this->level], $this->message);
    }
}
