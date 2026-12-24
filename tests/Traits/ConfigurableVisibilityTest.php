<?php

declare(strict_types=1);

namespace Php\Support\Tests\Traits;

use Php\Support\Exceptions\InvalidParamException;
use PHPUnit\Framework\TestCase;

final class ConfigurableVisibilityTest extends TestCase
{
    public function testWhatIsPrivateToAChildIsMissing(): void
    {
        $subject = new class extends ConfigurableParentFixture {
            private int $secret       = 1;
            public static int $shared = 1;
            public int $open          = 1;

            public function secret(): int
            {
                return $this->secret;
            }

            public function hide(): void
            {
                $this->setHidden(0);
            }

            private function setHidden(int $value): void
            {
                $this->secret = $value;
            }
        };

        $subject->configurable(['secret' => 2, 'shared' => 2, 'hidden' => 2, 'open' => 2], false);

        self::assertSame(1, $subject->secret());
        self::assertSame(1, $subject::$shared);
        self::assertSame(2, $subject->open);

        $this->expectException(InvalidParamException::class);

        $subject->configurable(['secret' => 2]);
    }
}
