<?php

declare(strict_types=1);

namespace Php\Support\Tests\Enums\data;

enum LevelEnum: int
{
    case High = 30;
    case Low  = 10;
    case Mid  = 20;
}
