<?php

declare(strict_types=1);

namespace Php\Support\Exceptions;

/**
 * A value that contains itself, directly or through its fields, where only a finite one makes sense.
 */
class RecursionException extends InvalidValueException
{
    #[\Override]
    public function getName(): string
    {
        return 'Recursion detected';
    }
}
