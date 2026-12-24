<?php

declare(strict_types=1);

namespace Php\Support\Tests\Helpers;

use Php\Support\Exceptions\InvalidParamException;
use Php\Support\Helpers\Number;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Class NumberTest
 */
final class NumberTest extends TestCase
{
    public static function providerSafeInt(): array
    {
        return [
            [
                '1',
                1,
            ],
            [
                1,
                1,
            ],
            [
                0,
                0,
            ],
            [
                -1,
                -1,
            ],
            [
                9007199254740991,
                9007199254740991,
            ],
            [
                9007199254740992,
                '9007199254740992',
            ],
            [
                9007199254740990,
                9007199254740990,
            ],
            [
                -9007199254740991,
                -9007199254740991,
            ],
            [
                -9007199254740992,
                '-9007199254740992',
            ],
            [
                -9007199254740990,
                -9007199254740990,
            ],
            [
                -9007199254740992,
                '-9007199254740992',
            ],
            [
                '9007199254740990',
                9007199254740990,
            ],
            [
                '9007199254740991',
                9007199254740991,
            ],
            [
                '9007199254740992',
                '9007199254740992',
            ],
            [
                '900719925474099123',
                '900719925474099123',
            ],
            [
                '-900719925474099123',
                '-900719925474099123',
            ],
            [
                '66ede6f7-1b11-4d01-8bbb-c6412b12eac3',
                '66ede6f7-1b11-4d01-8bbb-c6412b12eac3',
            ],
            [
                'test',
                'test',
            ],
        ];
    }

    #[DataProvider('providerSafeInt')]
    public function testSafeInt(int|string $value, int|string $exp): void
    {
        self::assertTrue($exp === Number::safeInt($value));
    }


    public static function providerIsInteger(): array
    {
        return [
            [
                '1',
                true,
            ],
            [
                1,
                true,
            ],
            [
                0,
                true,
            ],
            [
                -1,
                true,
            ],
            [
                9007199254740991,
                true,
            ],
            [
                9007199254740992,
                true,
            ],
            [
                9007199254740990,
                true,
            ],
            [
                -9007199254740991,
                true,
            ],
            [
                -9007199254740992,
                true,
            ],
            [
                -9007199254740990,
                true,
            ],
            [
                -9007199254740992,
                true,
            ],
            [
                '66ede6f7-1b11-4d01-8bbb-c6412b12eac3',
                false,
            ],
            [
                'test',
                false,
            ],

            [
                23,
                true,
            ],
            [
                '-23',
                true,
            ],
            [
                '23',
                true,
            ],
            [
                23.3,
                false,
            ],
            [
                '23.3',
                false,
            ],
            [
                '23.3',
                false,
            ],
            [
                '23,2',
                false,
            ],
            [
                'null',
                false,
            ],
            [
                null,
                false,
            ],
            [
                '',
                false,
            ],
        ];
    }

    #[DataProvider('providerIsInteger')]
    #[Test]
    public function isInteger(mixed $value, bool $exp): void
    {
        self::assertEquals($exp, Number::isInteger($value));
    }

    public function testSafeIntKeepsNonIntegerValuesAsStrings(): void
    {
        // '1.9' used to come back as int 1, silently dropping the fraction
        self::assertSame('1.9', Number::safeInt('1.9'));
        self::assertSame('-0.5', Number::safeInt('-0.5'));
        self::assertSame('1e3', Number::safeInt('1e3'));
        self::assertSame('  42  ', Number::safeInt('  42  '));
    }

    public function testFormat(): void
    {
        self::assertSame('1 234 567.89', Number::format(1234567.891, 2));
        self::assertSame('1 235', Number::format(1234.5));
        self::assertSame('1,234.50', Number::format(1234.5, 2, '.', ','));
        self::assertSame('0', Number::format(0));
    }

    public function testClamp(): void
    {
        self::assertSame(10, Number::clamp(15, 0, 10));
        self::assertSame(0, Number::clamp(-5, 0, 10));
        self::assertSame(5, Number::clamp(5, 0, 10));
        self::assertSame(1.5, Number::clamp(1.5, 0.0, 10.0));
    }

    public function testClampRejectsAnInvertedRange(): void
    {
        $this->expectException(InvalidParamException::class);
        Number::clamp(1, 10, 0);
    }

    public function testPercentage(): void
    {
        self::assertSame(12.5, Number::percentage(25, 200));
        self::assertSame(33.33, Number::percentage(1, 3));
        self::assertSame(33.333, Number::percentage(1, 3, 3));
        self::assertNull(Number::percentage(1, 0), 'division by zero returns null, not INF');
    }

    public function testHumanize(): void
    {
        // the integer part must survive: an early version returned "5 B" for 500
        self::assertSame('0 B', Number::humanize(0));
        self::assertSame('500 B', Number::humanize(500));
        self::assertSame('1023 B', Number::humanize(1023));
        self::assertSame('1 KB', Number::humanize(1024));
        self::assertSame('1.5 KB', Number::humanize(1536));
        self::assertSame('1 MB', Number::humanize(1048576));
        self::assertSame('1 GB', Number::humanize(1073741824));
    }

    public function testHumanizeRejectsNegativeSizes(): void
    {
        $this->expectException(InvalidParamException::class);
        Number::humanize(-1);
    }

    public function testOrdinal(): void
    {
        self::assertSame('1st', Number::ordinal(1));
        self::assertSame('2nd', Number::ordinal(2));
        self::assertSame('3rd', Number::ordinal(3));
        self::assertSame('4th', Number::ordinal(4));
        // the teens are the exception
        self::assertSame('11th', Number::ordinal(11));
        self::assertSame('12th', Number::ordinal(12));
        self::assertSame('13th', Number::ordinal(13));
        self::assertSame('21st', Number::ordinal(21));
        self::assertSame('111th', Number::ordinal(111));
        self::assertSame('-1st', Number::ordinal(-1));
        self::assertSame('0th', Number::ordinal(0));
    }

    public function testIsIntegerHandlesFloatsBeyondTheIntRange(): void
    {
        // the round trip through (int) warns on these from PHP 8.5 on
        self::assertFalse(Number::isInteger(1.0e20));
        self::assertFalse(Number::isInteger(NAN));
        self::assertFalse(Number::isInteger(INF));
        self::assertFalse(Number::isInteger('99999999999999999999'));

        self::assertTrue(Number::isInteger(5.0));
        self::assertTrue(Number::isInteger(1.0e15), 'the string form "1.0E+15" used to make this false');
        self::assertTrue(Number::isInteger((float)PHP_INT_MIN));
        self::assertFalse(Number::isInteger((float)PHP_INT_MAX), 'rounds up to 2^63, one past the range');
    }

    public function testFormatKeepsLargeIntegersExact(): void
    {
        self::assertSame('9 007 199 254 740 993', Number::format(9007199254740993));
        self::assertSame('9 223 372 036 854 775 807.00', Number::format(PHP_INT_MAX, 2));
    }

    public function testHumanizeEdges(): void
    {
        self::assertSame('1 B', Number::humanize(0.5));
        self::assertSame('1 MB', Number::humanize(1048575), 'rounds up to 1024 KB, which is 1 MB');
        self::assertSame('1023 B', Number::humanize(1023));

        foreach (['KB', 'MB', 'GB', 'TB', 'PB'] as $power => $unit) {
            self::assertSame("1 $unit", Number::humanize(1024 ** ($power + 1)));
        }

        self::assertSame('2048 PB', Number::humanize(1024 ** 5 * 2048));
    }

    public function testSafeIntDoesNotAcceptATrailingNewline(): void
    {
        self::assertSame("5\n", Number::safeInt("5\n"));
    }

    #[Test]
    public function ordinalOfTheSmallestInteger(): void
    {
        self::assertSame(PHP_INT_MIN . 'th', Number::ordinal(PHP_INT_MIN));
        self::assertSame('-111th', Number::ordinal(-111));
        self::assertSame('-1st', Number::ordinal(-1));
    }

    #[Test]
    public function safeIntReadsSignsAndLeadingZeros(): void
    {
        self::assertSame(12, Number::safeInt('0000000000000000000012'));
        self::assertSame(-9007199254740991, Number::safeInt('-9007199254740991'));
        self::assertSame(95, Number::safeInt('95'));
        // longer than the limit, though its first digits are smaller
        self::assertSame('10000000000000000', Number::safeInt('10000000000000000'));
    }

    #[Test]
    public function formatTakesNegativeDecimalsForNone(): void
    {
        self::assertSame('1 235', Number::format(1234.5));
        self::assertSame('1 234', Number::format(1234, -2));
    }

    #[Test]
    public function clampAcceptsARangeOfOneValue(): void
    {
        self::assertSame(3, Number::clamp(5, 3, 3));
    }

    #[Test]
    public function humanizeRoundsToThePrecision(): void
    {
        self::assertSame('1.6 KB', Number::humanize(1590));
        self::assertSame('2 KB', Number::humanize(1590, 0));
        self::assertSame('2 KB', Number::humanize(1590, -1));
        // bytes have no fraction: these two are rounded before the unit is chosen
        self::assertSame('1023 B', Number::humanize(1023.2));
        self::assertSame('1 KB', Number::humanize(1023.6));
    }

    #[Test]
    public function ordinalLooksAtTheLastTwoDigits(): void
    {
        self::assertSame('100th', Number::ordinal(100));
        self::assertSame('101st', Number::ordinal(101));
        self::assertSame('111th', Number::ordinal(111));
        self::assertSame('122nd', Number::ordinal(122));
    }
}
