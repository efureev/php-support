<?php

declare(strict_types=1);

namespace Php\Support\Tests\Enums\data;

use Php\Support\Enums\WithEnhancesForStrings;

enum QuotedEnum: string
{
    use WithEnhancesForStrings;

    case Name = "O'Brien";
}
