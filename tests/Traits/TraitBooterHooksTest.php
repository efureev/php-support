<?php

declare(strict_types=1);

namespace Php\Support\Tests\Traits;

use Php\Support\Traits\TraitBooter;
use PHPUnit\Framework\TestCase;

final class TraitBooterHooksTest extends TestCase
{
    public function testHooksRunOnceAndInOrder(): void
    {
        $class = new class {
            use TraitBooter;

            /** @var list<string> */
            public static array $calls = [];

            public function __construct()
            {
                $this->bootIfNotBooted();
            }

            protected static function booting(): void
            {
                self::$calls[] = 'booting';
            }

            protected static function boot(): void
            {
                self::$calls[] = 'boot';
            }

            protected static function booted(): void
            {
                self::$calls[] = 'booted';
            }
        };

        new $class();

        self::assertSame(['booting', 'boot', 'booted'], $class::$calls);
    }
}
