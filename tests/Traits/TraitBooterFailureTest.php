<?php

declare(strict_types=1);

namespace Php\Support\Tests\Traits;

use LogicException;
use Php\Support\Traits\TraitBooter;
use PHPUnit\Framework\TestCase;

final class TraitBooterFailureTest extends TestCase
{
    public function testFailedBootIsTriedAgain(): void
    {
        $class = new class (false) {
            use TraitBooter;

            public static int $attempts = 0;

            public function __construct(bool $boot = true)
            {
                if ($boot) {
                    $this->bootIfNotBooted();
                }
            }

            protected static function booting(): void
            {
                if (++self::$attempts === 1) {
                    throw new LogicException('not ready');
                }
            }
        };

        try {
            new $class();
            self::fail('The first boot has to fail');
        } catch (LogicException) {
            // as planned
        }

        new $class();
        new $class();

        self::assertSame(2, $class::$attempts);
    }
}
