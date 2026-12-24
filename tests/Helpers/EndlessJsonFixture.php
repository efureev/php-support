<?php

declare(strict_types=1);

namespace Php\Support\Tests\Helpers;

use JsonSerializable;

/**
 * Every step gives a new object, so there is no single one to come back to.
 */
final class EndlessJsonFixture implements JsonSerializable
{
    /**
     * @param int $children 0 returns the next object itself, more nest that many of them into an array.
     */
    public function __construct(private readonly int $children = 0)
    {
    }

    #[\Override]
    public function jsonSerialize(): mixed
    {
        return $this->children === 0
            ? new self()
            : array_map(fn() => new self($this->children), range(1, $this->children));
    }
}
