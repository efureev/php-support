<?php

declare(strict_types=1);

namespace Php\Support\Tests\Helpers;

use Php\Support\Exceptions\InvalidParamException;
use Php\Support\Helpers\Bit;
use PHPUnit\Framework\TestCase;

/**
 * Class BitTest
 */
final class BitTest extends TestCase
{
    public const LOGIN  = 1 << 0;
    public const READ   = 1 << 1;
    public const CREATE = 1 << 2;
    public const UPDATE = 1 << 3;
    public const DELETE = 1 << 4;

    /**
     * @return array
     */
    private static function permissions(): array
    {
        return [
            self::LOGIN,
            self::READ,
            self::CREATE,
            self::UPDATE,
            self::DELETE,
        ];
    }

    public function testGrant(): void
    {
        $sum = Bit::grant(self::permissions());
        static::assertEquals(31, $sum);

        $val =
            self::LOGIN |
            self::READ |
            self::CREATE |
            self::UPDATE |
            self::DELETE;

        static::assertEquals(31, $val);
        static::assertEquals(31, bindec(b'11111'));
    }

    public function testAddFlag(): void
    {
        $val = Bit::addFlag(0, self::LOGIN);
        static::assertEquals(1, $val);
        static::assertTrue(($val & self::LOGIN) > 0);
        static::assertTrue(Bit::checkFlag($val, self::LOGIN));

        $val = Bit::addFlag(Bit::decBinPad($val, count(self::permissions())), self::READ);
        static::assertEquals(3, $val);
        static::assertTrue(($val & self::READ) > 0);
        static::assertTrue(Bit::checkFlag($val, self::READ));

        static::assertSame(($val & self::CREATE), 0);
        static::assertSame(($val & self::UPDATE), 0);
        static::assertSame(($val & self::DELETE), 0);
        static::assertFalse(Bit::checkFlag($val, self::CREATE));
        static::assertFalse(Bit::checkFlag($val, self::UPDATE));
        static::assertFalse(Bit::checkFlag($val, self::DELETE));
    }

    public function testRemoveFlag(): void
    {
        $val = Bit::removeFlag(0, self::CREATE);
        static::assertEquals(0, $val);

        $val = Bit::addFlag(Bit::decBinPad($val, count(self::permissions())), self::LOGIN);
        static::assertTrue(Bit::checkFlag($val, self::LOGIN));

        $val1 = Bit::removeFlag($val, self::CREATE);
        static::assertEquals($val1, $val);

        $val = Bit::removeFlag($val1, self::LOGIN);
        static::assertEquals(0, $val);

        $val = Bit::addFlag(
            $val,
            self::READ | self::READ | self::DELETE
        );

        static::assertTrue(Bit::checkFlag($val, self::READ));
        static::assertTrue(Bit::checkFlag($val, self::DELETE));
        static::assertEquals(bindec(b'10010'), $val);

        $val = Bit::removeFlag($val, self::READ | self::DELETE);
        static::assertEquals(0, $val);
        foreach (self::permissions() as $permission) {
            static::assertFalse(Bit::checkFlag($val, $permission));
        }

        $val = Bit::addFlag(
            $val,
            self::READ | self::CREATE | self::DELETE
        );

        $val = Bit::removeFlag($val, self::READ);
        static::assertEquals(bindec(b'10100'), $val);
    }


    public function testHasFlagIn(): void
    {
        foreach (self::permissions() as $permission) {
            static::assertTrue(Bit::hasFlagIn(self::permissions(), $permission));
        }

        for ($i = 5; $i <= 20; $i++) {
            static::assertFalse(Bit::hasFlagIn(self::permissions(), 1 << $i));
        }
    }

    public function testDecBinPad(): void
    {
        $perms = [
            self::LOGIN  => '00001',
            self::READ   => '00010',
            self::CREATE => '00100',
            self::UPDATE => '01000',
            self::DELETE => '10000',
        ];

        $padLength = count($perms);

        foreach ($perms as $flag => $expected) {
            static::assertEquals($expected, Bit::decBinPad($flag, $padLength));
        }
    }

    public function testNonBinaryStringIsRejected(): void
    {
        $this->expectException(\Php\Support\Exceptions\InvalidParamException::class);
        Bit::addFlag('abc', 1);
    }

    public function testBinaryStringIsAccepted(): void
    {
        static::assertSame(3, Bit::addFlag('00001', 2));
    }

    public function testDecBinPadRejectsNegativeValues(): void
    {
        $this->expectException(\Php\Support\Exceptions\InvalidParamException::class);
        Bit::decBinPad(-1, 8);
    }

    public function testDecBinPadRejectsNegativeLength(): void
    {
        $this->expectException(\Php\Support\Exceptions\InvalidParamException::class);
        Bit::decBinPad(1, -1);
    }

    public function testDecBinPadLengthIsAMinimumNotAWidth(): void
    {
        static::assertSame('00001', Bit::decBinPad(1, 5));
        static::assertSame('1111', Bit::decBinPad(15, 2));
    }

    public function testToggleFlag(): void
    {
        static::assertSame(0b0100, Bit::toggleFlag(0b0101, 0b0001));
        static::assertSame(0b0101, Bit::toggleFlag(0b0100, 0b0001));
        static::assertSame(0b0101, Bit::toggleFlag(Bit::toggleFlag(0b0101, 0b0001), 0b0001));
    }

    public function testFlags(): void
    {
        static::assertSame([1, 2, 8], Bit::flags(0b1011));
        static::assertSame([], Bit::flags(0));
        static::assertSame([1], Bit::flags(1));
        static::assertSame([1, 2, 8], Bit::flags('1011'));

        // a probe that doubles overflows to 0 for the top mask and never terminates
        static::assertCount(PHP_INT_SIZE * 8 - 1, Bit::flags(PHP_INT_MAX));
    }

    public function testHasAllAndHasAny(): void
    {
        static::assertTrue(Bit::hasAll(0b0111, [1, 2]));
        static::assertFalse(Bit::hasAll(0b0101, [1, 2]));
        static::assertFalse(Bit::hasAll(0b0101, []), 'an empty list matches nothing');

        static::assertTrue(Bit::hasAny(0b0101, [2, 4]));
        static::assertFalse(Bit::hasAny(0b0001, [2, 4]));
        static::assertFalse(Bit::hasAny(0b0101, []));
    }

    public function testABinaryStringWiderThanAnIntegerIsRejected(): void
    {
        self::assertSame(PHP_INT_MAX, Bit::addFlag('0' . str_repeat('1', 63), 0));

        $this->expectException(\LogicException::class);
        Bit::addFlag(str_repeat('1', 64), 0);
    }

    public function testATrailingNewlineIsNotBinary(): void
    {
        $this->expectException(\LogicException::class);
        Bit::addFlag("101\n", 0);
    }

    public function testFlagsIncludeTheHighestBit(): void
    {
        self::assertSame([PHP_INT_MIN], Bit::flags(PHP_INT_MIN));
        self::assertSame(-1, Bit::grant(Bit::flags(-1)));
    }

    public function testABinaryStringHasNothingElseInIt(): void
    {
        $this->expectException(InvalidParamException::class);

        Bit::addFlag('2101', 1);
    }

    public function testDecBinPadAcceptsNoLength(): void
    {
        self::assertSame('101', Bit::decBinPad(5, 0));
    }
}
