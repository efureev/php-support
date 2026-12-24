<?php

declare(strict_types=1);

namespace Php\Support\Tests\Helpers;

/**
 * One property of every kind a reader may trip over.
 */
final class PropertyVisibility
{
    public static int $static = 1;

    public ?string $nullable = null;

    public int $uninitialised;

    protected string $protected = 'protected';

    private string $private = 'private';

    // phpcs:disable PSR2.Classes.PropertyDeclaration -- PHPCS 4.0 does not support property hooks yet
    public string $hooked {
        get => $this->protected . '/' . $this->private;
    }
    // phpcs:enable PSR2.Classes.PropertyDeclaration
}
