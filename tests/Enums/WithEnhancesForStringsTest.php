<?php

declare(strict_types=1);

namespace Php\Support\Tests\Enums;

use Php\Support\Tests\Enums\data\QuotedEnum;
use Php\Support\Tests\Enums\data\StringsEnum;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * trait WithEnhancesForStrings
 */
final class WithEnhancesForStringsTest extends TestCase
{
    #[Test]
    public function casesToEscapeString(): void
    {
        self::assertEquals("'short', 'long', 'empty'", StringsEnum::casesToEscapeString());
    }

    #[Test]
    public function casesToString(): void
    {
        self::assertEquals('short, long, empty', StringsEnum::casesToString());
    }

    #[Test]
    public function values(): void
    {
        self::assertEquals(['short', 'long', 'empty'], StringsEnum::values());
    }

    #[Test]
    public function names(): void
    {
        self::assertEquals(['SHORT', 'LONG', 'EMPTY'], StringsEnum::names());
    }

    #[Test]
    public function hasValue(): void
    {
        self::assertFalse(StringsEnum::hasValue('---'));
        self::assertFalse(StringsEnum::hasValue('value'));
        self::assertFalse(StringsEnum::hasValue('EMPTY'));
        self::assertFalse(StringsEnum::hasValue('SHORT'));
        self::assertFalse(StringsEnum::hasValue('LONG'));

        self::assertTrue(StringsEnum::hasValue('long'));
        self::assertTrue(StringsEnum::hasValue('short'));
        self::assertTrue(StringsEnum::hasValue('empty'));
    }

    #[Test]
    public function hasName(): void
    {
        self::assertFalse(StringsEnum::hasName('---'));
        self::assertFalse(StringsEnum::hasName('value'));

        self::assertTrue(StringsEnum::hasName('EMPTY'));
        self::assertTrue(StringsEnum::hasName('SHORT'));
        self::assertTrue(StringsEnum::hasName('LONG'));

        self::assertFalse(StringsEnum::hasName('long'));
        self::assertFalse(StringsEnum::hasName('short'));
        self::assertFalse(StringsEnum::hasName('empty'));
    }

    #[Test]
    public function casesToStringHasTheSameSignatureAsWithEnhances(): void
    {
        // until 6.0 this trait took ($delimiter, $decorator) while WithEnhances took
        // ($decorator, $delimiter), so the same call meant different things
        self::assertSame('short, long, empty', StringsEnum::casesToString());
        self::assertSame('short|long|empty', StringsEnum::casesToString(null, '|'));
        self::assertSame(
            'SHORT, LONG, EMPTY',
            StringsEnum::casesToString(static fn(StringsEnum $item) => strtoupper($item->value))
        );
    }

    #[Test]
    public function casesToEscapeStringHonoursTheDelimiter(): void
    {
        self::assertSame("'short'|'long'|'empty'", StringsEnum::casesToEscapeString('|'));
    }

    #[Test]
    public function casesToEscapeStringDoublesTheApostrophe(): void
    {
        self::assertSame("'O''Brien'", QuotedEnum::casesToEscapeString());
    }
}
