<?php

declare(strict_types=1);

namespace Php\Support\Tests\Traits;

use Php\Support\Traits\ConfigurableTrait;
use PHPUnit\Framework\TestCase;

final class ConfigurablePropertyTest extends TestCase
{
    public function testAPropertyIsSetWithoutAnError(): void
    {
        $subject = new class () {
            use ConfigurableTrait;

            public int $port = 0;
        };

        self::assertSame(80, $subject->configurable(['port' => 80])->port);

        $this->expectExceptionMessageMatches('/^Property host is absent at class: .+/');

        $subject->configurable(['host' => 'a']);
    }
}
