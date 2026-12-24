<?php

declare(strict_types=1);

namespace Php\Support\Tests\Traits;

use Php\Support\Traits\Metable;
use PHPUnit\Framework\TestCase;

final class MetableNullTest extends TestCase
{
    public function testANullIsStoredUnlessItIsToBeLeftOut(): void
    {
        $subject = new class {
            use Metable;
        };

        self::assertSame(['a' => null], $subject->setMetaAttribute('a', null)->meta());
        self::assertSame(['a' => 1], $subject->setMetaAttribute('a', 1, true)->meta());
        self::assertSame(['a' => 1], $subject->setMetaAttribute('a', null, true)->meta());
    }
}
