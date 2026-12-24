<?php

declare(strict_types=1);

namespace Php\Support\Tests\Helpers;

use Php\Support\Exceptions\InvalidParamException;
use Php\Support\Helpers\Str;
use Php\Support\Helpers\URLify;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Class StrTest
 */
final class StrTest extends TestCase
{
    use HasReflection;

    public static function providerDataSnake(): array
    {
        return [
            [
                '',
                '',
            ],
            [
                '    ',
                '',
            ],
            [
                'test',
                'test',
            ],
            [
                'testCase',
                'test_case',
            ],
            [
                'TestCase',
                'test_case',
            ],
            [
                'Test Case',
                'test_case',
            ],
            [
                'Ta C',
                'ta_c',
            ],
            [
                'T Ca',
                't_ca',
            ],
            [
                'Test   Case',
                'test_case',
            ],
            [
                'test_case',
                'test_case',
            ],
            [
                'Test   test_case',
                'test_test_case',
            ],
            [
                'test test',
                'test_test',
            ],
            [
                'test TEST 111',
                'test_test_111',
            ],
            [
                'TEST TEST TEST',
                'test_test_test',
            ],
            [
                '123 313 212',
                '123_313_212',
            ],
            [
                'testTestGrab12',
                'test_test_grab_12',
            ],
            [
                '  test Test grab12  ',
                'test_test_grab_12',
            ],
            [
                'AAbbb',
                'a_abbb',
            ],
            [
                'userID',
                'user_id',
            ],
            [
                'JSONData',
                'json_data',
            ],
            [
                'AnyKind of_string',
                'any_kind_of_string',
            ],
        ];
    }

    #[DataProvider('providerDataSnake')]
    public function testSnake($str, $exp): void
    {
        $result = Str::toSnake($str);

        static::assertEquals($exp, $result);
    }

    public static function providerToScreamingSnake(): array
    {
        return [
            [
                '',
                '',
            ],
            [
                '    ',
                '',
            ],
            [
                'test',
                'TEST',
            ],
            [
                'testCase',
                'TEST_CASE',
            ],
            [
                'TestCase',
                'TEST_CASE',
            ],
            [
                'Test Case',
                'TEST_CASE',
            ],
            [
                'Ta C',
                'TA_C',
            ],
            [
                'T Ca',
                'T_CA',
            ],
            [
                'Test   Case',
                'TEST_CASE',
            ],
            [
                'test_case',
                'TEST_CASE',
            ],
            [
                'Test   test_case',
                'TEST_TEST_CASE',
            ],
            [
                'test test',
                'TEST_TEST',
            ],
            [
                'test TEST 111',
                'TEST_TEST_111',
            ],
            [
                'TEST TEST TEST',
                'TEST_TEST_TEST',
            ],
            [
                '123 313 212',
                '123_313_212',
            ],
            [
                'testTestGrab12',
                'TEST_TEST_GRAB_12',
            ],
            [
                '  test Test grab12  ',
                'TEST_TEST_GRAB_12',
            ],
            [
                'AAbbb',
                'A_ABBB',
            ],
            [
                'userID',
                'USER_ID',
            ],
            [
                'JSONData',
                'JSON_DATA',
            ],
            [
                'AnyKind of_string',
                'ANY_KIND_OF_STRING',
            ],
        ];
    }

    #[DataProvider('providerToScreamingSnake')]
    public function testToScreamingSnake($str, $exp): void
    {
        $result = Str::toScreamingSnake($str);

        static::assertEquals($exp, $result);
    }

    public static function providerDataKebab(): array
    {
        return [
            [
                '',
                '',
            ],
            [
                '    ',
                '',
            ],
            [
                'test',
                'test',
            ],
            [
                'testCase',
                'test-case',
            ],
            [
                'TestCase',
                'test-case',
            ],
            [
                'Test Case',
                'test-case',
            ],
            [
                'Ta C',
                'ta-c',
            ],
            [
                'T Ca',
                't-ca',
            ],
            [
                'Test   Case',
                'test-case',
            ],
            [
                'test_case',
                'test-case',
            ],
            [
                'Test   test_case',
                'test-test-case',
            ],
            [
                'test test',
                'test-test',
            ],
            [
                'test TEST 111',
                'test-test-111',
            ],
            [
                'TEST TEST TEST',
                'test-test-test',
            ],
            [
                '123 313 212',
                '123-313-212',
            ],
            [
                'testTestGrab12',
                'test-test-grab-12',
            ],
            [
                '  test Test grab12  ',
                'test-test-grab-12',
            ],
            [
                'AAbbb',
                'a-abbb',
            ],
            [
                'userID',
                'user-id',
            ],
            [
                'JSONData',
                'json-data',
            ],
            [
                'AnyKind of_string',
                'any-kind-of-string',
            ],
        ];
    }

    #[DataProvider('providerDataKebab')]
    public function testToKebab($str, $exp): void
    {
        $result = Str::toKebab($str);

        static::assertEquals($exp, $result);
    }


    public static function providerCamel(): array
    {
        return [
            [
                '',
                '',
            ],
            [
                '    ',
                '',
            ],
            [
                'test_case',
                'TestCase',
            ],
            [
                'testCase',
                'TestCase',
            ],
            [
                'TestCase',
                'TestCase',
            ],
            [
                ' test  case ',
                'TestCase',
            ],
            [
                ' many_many_words',
                'ManyManyWords',
            ],
            [
                'AnyKind of_string',
                'AnyKindOfString',
            ],
            [
                'odd-fix',
                'OddFix',
            ],
            [
                'numbers2And55with000',
                'Numbers2And55With000',
            ],
            [
                'numbe-55w_it 000',
                'Numbe55wIt000',
            ],
            [
                '-55w_it 000',
                '55wIt000',
            ],
            [
                '55w_it 000',
                '55wIt000',
            ],
        ];
    }


    #[DataProvider('providerCamel')]
    public function testToCamel($str, $exp): void
    {
        $result = Str::toCamel($str);

        static::assertEquals($exp, $result);
    }

    public static function providerLowerCamel(): array
    {
        return [
            [
                '',
                '',
            ],
            [
                '    ',
                '',
            ],
            [
                'test_case',
                'testCase',
            ],
            [
                'testCase',
                'testCase',
            ],
            [
                'TestCase',
                'testCase',
            ],
            [
                ' test  case ',
                'testCase',
            ],
            [
                ' many_many_words',
                'manyManyWords',
            ],
            [
                'AnyKind of_string',
                'anyKindOfString',
            ],
            [
                'odd-fix',
                'oddFix',
            ],
            [
                'numbers2And55with000',
                'numbers2And55With000',
            ],
            [
                'numbe-55w_it 000',
                'numbe55wIt000',
            ],
            [
                '-55w_it 000',
                '55wIt000',
            ],
            [
                '55w_it 000',
                '55wIt000',
            ],
        ];
    }

    #[DataProvider('providerLowerCamel')]
    public function testToLowerCamel($str, $exp): void
    {
        $result = Str::toLowerCamel($str);

        static::assertEquals($exp, $result);
    }

    /**
     * @param $exp
     * @param $str
     */
    public function testToCache(): void
    {
        $result = Str::toSnake(' ets_Case12');
        static::assertEquals('ets_case_12', $result);

        $result = Str::toSnake('ets_Case  12');
        static::assertEquals('ets_case_12', $result);

        $result = Str::toSnake('  ets_Case 12 ');
        static::assertEquals('ets_case_12', $result);
    }


    /**
     * @return array
     */
    public static function dataReplaceStrTo(): array
    {
        return [
            [
                '1234567890',
                1,
                1,
                '*',
                '1********0',
            ],
            [
                '1234567890',
                5,
                3,
                '*',
                '12345**890',
            ],
            [
                '1234567890',
                3,
                2,
                '(*)',
                '123(*)(*)(*)(*)(*)90',
            ],
            [
                '1234567890',
                5,
                5,
                '*',
                '1234567890',
            ],
            [
                'eqwopcsvbamx',
                5,
                4,
                '*',
                'eqwop***bamx',
            ],
            [
                'карточка',
                3,
                3,
                '*',
                'кар**чка',
            ],
            [
                'карточка',
                -2,
                3,
                '*',
                '*****чка',
            ],
            [
                'карточка',
                0,
                0,
                '*',
                '********',
            ],
            [
                'карточка',
                3,
                -3,
                '*',
                'кар*****',
            ],
            [
                'карточка',
                -22,
                -3,
                '*',
                '********',
            ],
            [
                'карточка',
                3,
                20,
                '*',
                'карточка',
            ],
            [
                'карточка',
                32,
                3,
                '*',
                'карточка',
            ],
            [
                'карточка',
                32,
                20,
                '*',
                'карточка',
            ],
        ];
    }

    #[DataProvider('dataReplaceStrTo')]
    public function testReplaceStrTo(string $val, int $fromStart, int $fromEnd, string $to, string $exp): void
    {
        $result = Str::replaceStrTo($val, $fromStart, $fromEnd, $to);
        static::assertEquals($exp, $result);
    }

    /**
     * @return array
     */
    public static function dataReplaceByTemplate(): array
    {
        return [
            [
                'text {{%TOKEN%}} value',
                ['{{%TOKEN%}}' => 'token'],
                'text token value',
            ],
            [
                '"{{%KEY%}}-{{%TOKEN%}}" - test',
                [
                    '{{%KEY%}}'   => 'key',
                    '{{%TOKEN%}}' => 'token',
                ],
                '"key-token" - test',
            ],
            [
                'sdasdas',
                [
                    '{{%KEY%}}'   => 'key',
                    '{{%TOKEN%}}' => 'token',
                ],
                'sdasdas',
            ],
            [
                'sdaas',
                [],
                'sdaas',
            ],
        ];
    }


    #[DataProvider('dataReplaceByTemplate')]
    public function testReplaceByTemplate(string $str, array $replaced, string $exp): void
    {
        $result = Str::replaceByTemplate($str, $replaced);
        static::assertEquals($exp, $result);
    }

    public static function dataRegExps(): array
    {
        return [
            [
                '/^(\d+)$/',
                true,
            ],
            [
                '/([A-Z])\w+/',
                true,
            ],
            [
                '/\{(?<name>[\w]+?)(:(?<type>[\\\$^()+\w]+?))?}/',
                true,
            ],

            [
                '^(\d+)$',
                false,
            ],
            [
                '\d+)$',
                false,
            ],
            [
                '',
                false,
            ],
            [
                'test',
                false,
            ],
            [
                '/\{(?<name>[\w]+?)(:(?<type>[\\\$^()+\w]+?)?}/',
                false,
            ],
        ];
    }

    #[DataProvider('dataRegExps')]
    public function testIsRegExp(string $regexp, bool $result): void
    {
        self::assertEquals($result, Str::isRegExp($regexp));
    }


    #[Test]
    public function truncateKeepsALastWordThatFits(): void
    {
        self::assertSame('The quick...', Str::truncate('The quick brown fox', 9));
        self::assertSame('The quick brown...', Str::truncate('The quick brown fox', 15));
        self::assertSame('Привет мир...', Str::truncate('Привет мир всем', 10));

        // one character less, and the word does not fit
        self::assertSame('The...', Str::truncate('The quick brown fox', 8));
        self::assertSame('Привет...', Str::truncate('Привет мир всем', 9));
        // no space is left at the end
        self::assertSame('The...', Str::truncate('The quick', 4));
        self::assertSame('The...', Str::truncate('The  quick', 4));
    }

    #[Test]
    public function truncate(): void
    {
        self::assertEquals(
            'The quick brown fox...',
            Str::truncate('The quick brown fox jumps over the lazy dog', 24)
        );
        self::assertEquals(
            'The quick brown fox>',
            Str::truncate('The quick brown fox jumps over the lazy dog', 24, '>')
        );
        self::assertEquals(
            'The quick brown fox jumps over the lazy dog',
            Str::truncate('The quick brown fox jumps over the lazy dog', 55)
        );
        self::assertEquals('Th...', Str::truncate('The quick brown fox jumps over the lazy dog', 2));
        self::assertEquals('The...', Str::truncate('The quick brown fox jumps over the lazy dog', 3));
        self::assertEquals('The...', Str::truncate('The quick brown fox jumps over the lazy dog', 7));
    }

    #[Test]
    public function seemsUTF8(): void
    {
        // Test a valid UTF-8 sequence: "ÜTF-8 Fµñ".
        $validUTF8 = "\xC3\x9CTF-8 F\xC2\xB5\xC3\xB1";
        self::assertTrue(URLify::seemsUTF8($validUTF8));

        self::assertTrue(
            URLify::seemsUTF8("\xEF\xBF\xBD this has \xEF\xBF\xBD\xEF\xBF\xBD some invalid UTF-8 \xEF\xBF\xBD")
        );

        // Test invalid UTF-8 sequences
        $invalidUTF8 = "\xc3 this has \xe6\x9d some invalid UTF-8 \xe6";
        self::assertFalse(URLify::seemsUTF8($invalidUTF8));

        // And test some plain ASCII
        self::assertTrue(URLify::seemsUTF8('The quick brown fox jumps over the lazy dog'));

        // Test an invalid non-UTF-8 string.
        if (function_exists('mb_convert_encoding')) {
            mb_internal_encoding('UTF-8');
            // Converts the 'ç' UTF-8 character to UCS-2LE
            $utf8Char = pack('n', 50087);
            $ucsChar  = mb_convert_encoding($utf8Char, 'UCS-2LE', 'UTF-8');

            self::assertEquals(
                $utf8Char,
                'ç',
                'This PHP system\'s internal character set is not properly set as UTF-8.'
            );
            self::assertEquals($utf8Char, pack('n', 50087), 'Something is wrong with your ICU unicode library.');

            // Test for not UTF-8.
            self::assertFalse(URLify::seemsUTF8($ucsChar));
        }
    }

    #[Test]
    public function slugify(): void
    {
        $this->assertEquals('a-simple-title', Str::slugify('A simple title'));
        $this->assertEquals('this-post-it-has-a-dash', Str::slugify('This post -- it has a dash'));
        $this->assertEquals('123-1251251', Str::slugify('123----1251251'));
        $this->assertEquals('one23-1251251', Str::slugify('123----1251251', '-', true));

        $this->assertEquals('a-simple-title', Str::slugify('A simple title', '-'));
        $this->assertEquals('this-post-it-has-a-dash', Str::slugify('This post -- it has a dash', '-'));
        $this->assertEquals('123-1251251', Str::slugify('123----1251251', '-'));
        $this->assertEquals('one23-1251251', Str::slugify('123----1251251', '-', true));

        $this->assertEquals('a_simple_title', Str::slugify('A simple title', '_'));
        $this->assertEquals('this_post_it_has_a_dash', Str::slugify('This post -- it has a dash', '_'));
        $this->assertEquals('123_1251251', Str::slugify('123----1251251', '_'));
        $this->assertEquals('one23_1251251', Str::slugify('123----1251251', '_', true));

        // Blank separator test
        $this->assertEquals('asimpletitle', Str::slugify('A simple title', ''));
        $this->assertEquals('thispostithasadash', Str::slugify('This post -- it has a dash', ''));
        $this->assertEquals('1231251251', Str::slugify('123----1251251', ''));
        $this->assertEquals('one231251251', Str::slugify('123----1251251', '', true));
    }

    #[Test]
    public function trimPrefix(): void
    {
        $this->assertEquals('title', Str::trimPrefix('a-simple:title', 'a-simple:'));
        $this->assertEquals('a-simple:title', Str::trimPrefix('a-simple:title', ''));
        $this->assertEquals('a-simple:title', Str::trimPrefix('a-simple:title', 'asdas'));
        $this->assertEquals('a-simple:title', Str::trimPrefix('a-simple:title', 'a-sdas'));
        $this->assertEquals('', Str::trimPrefix('', 'a-simple:'));
    }

    #[Test]
    public function trimSuffix(): void
    {
        $this->assertEquals('a-simple:', Str::trimSuffix('a-simple:title', 'title'));
        $this->assertEquals('a-simple:title', Str::trimSuffix('a-simple:title', ''));
        $this->assertEquals('a-simple:title', Str::trimSuffix('a-simple:title', 'asdas'));
        $this->assertEquals('a-simple:title', Str::trimSuffix('a-simple:title', 'a-sdas'));
        $this->assertEquals('', Str::trimSuffix('', 'a-simple:'));
    }

    #[Test]
    public function truncateRejectsNonPositiveLength(): void
    {
        $this->expectException(InvalidParamException::class);
        Str::truncate('abc', 0);
    }

    #[Test]
    public function truncateRejectsNegativeLength(): void
    {
        $this->expectException(InvalidParamException::class);
        Str::truncate('abc', -1);
    }

    #[Test]
    public function slugifyWithFormatRejectsBrokenPattern(): void
    {
        $this->expectException(InvalidParamException::class);
        Str::slugifyWithFormat('a/b', '-', 'a/b');
    }

    #[Test]
    public function randomProducesRequestedLength(): void
    {
        self::assertSame(16, strlen(Str::random()));
        self::assertSame(1, strlen(Str::random(1)));
        self::assertSame(64, strlen(Str::random(64)));
        self::assertNotSame(Str::random(32), Str::random(32));
        self::assertMatchesRegularExpression('/^[A-Za-z0-9]+$/', Str::random(40));
    }

    #[Test]
    public function randomRejectsNonPositiveLength(): void
    {
        $this->expectException(InvalidParamException::class);
        Str::random(0);
    }

    #[Test]
    public function mask(): void
    {
        self::assertSame('1234********3456', Str::mask('1234567890123456', '*', 4, 8));
        self::assertSame('sec***', Str::mask('secret', '*', -3));
        self::assertSame('******', Str::mask('secret'));
        self::assertSame('abc', Str::mask('abc', ''));
        self::assertSame('', Str::mask('', '*'));
        self::assertSame('abc', Str::mask('abc', '*', 10));
        // multibyte aware
        self::assertSame('Пр***т', Str::mask('Привет', '*', 2, 3));
    }

    #[Test]
    public function limitCutsWithoutWordAwareness(): void
    {
        self::assertSame('The quick...', Str::limit('The quick brown fox', 9));
        self::assertSame('abc', Str::limit('abc', 9));
        self::assertSame('abc', Str::limit('abc', 3));
        self::assertSame('ab>', Str::limit('abc', 2, '>'));
    }

    #[Test]
    public function limitRejectsNonPositiveLength(): void
    {
        $this->expectException(InvalidParamException::class);
        Str::limit('abc', 0);
    }

    #[Test]
    public function containsStartsWithEndsWith(): void
    {
        self::assertTrue(Str::contains('Hello World', 'World'));
        self::assertTrue(Str::contains('Hello', ['x', 'ell']));
        self::assertFalse(Str::contains('Hello', ['x', 'y']));
        self::assertFalse(Str::contains('Hello', ''));
        self::assertTrue(Str::contains('Hello', 'HELLO', true));
        self::assertFalse(Str::contains('Hello', 'HELLO'));

        self::assertTrue(Str::startsWith('abc', 'a'));
        self::assertTrue(Str::startsWith('abc', ['x', 'ab']));
        self::assertFalse(Str::startsWith('abc', ''));

        self::assertTrue(Str::endsWith('abc', 'c'));
        self::assertTrue(Str::endsWith('abc', ['x', 'bc']));
        self::assertFalse(Str::endsWith('abc', ''));
    }

    #[Test]
    public function squishTrimsAndCollapses(): void
    {
        self::assertSame('a b c', Str::squish("  a   b \n c  "));
        self::assertSame('', Str::squish('   '));
        self::assertSame('abc', Str::squish('abc'));
    }

    #[Test]
    public function afterBeforeBetween(): void
    {
        self::assertSame('b', Str::after('a=b', '='));
        self::assertSame('abc', Str::after('abc', 'x'));
        self::assertSame('abc', Str::after('abc', ''));

        self::assertSame('a', Str::before('a=b', '='));
        self::assertSame('abc', Str::before('abc', 'x'));
        self::assertSame('abc', Str::before('abc', ''));

        self::assertSame('tag', Str::between('[tag]', '[', ']'));
        self::assertSame('', Str::between('abc', '[', ']'));
        self::assertSame('', Str::between('[tag]', '', ']'));
    }

    #[Test]
    public function ucFirstAndLcFirstAreMultibyte(): void
    {
        self::assertSame('Привет', Str::ucFirst('привет'));
        self::assertSame('привет', Str::lcFirst('Привет'));
        self::assertSame('', Str::ucFirst(''));
        self::assertSame('', Str::lcFirst(''));
    }

    #[Test]
    public function conversionCachesAreBounded(): void
    {
        Str::clearCache();

        $cache = new \ReflectionProperty(Str::class, 'delimitedCache');

        for ($i = 0; $i < Str::CACHE_LIMIT * 2; $i++) {
            Str::toSnake("CachedValue$i");
        }

        self::assertLessThanOrEqual(Str::CACHE_LIMIT, count($cache->getValue()));
        // eviction must not corrupt the result
        self::assertSame('some_value', Str::toSnake('SomeValue'));

        Str::clearCache();
        self::assertCount(0, $cache->getValue());
    }

    #[Test]
    public function slugifyTrimsAndCollapsesSeparators(): void
    {
        // used to keep a dangling separator wherever the string ended in punctuation
        self::assertSame('hello-world', Str::slugify('Hello World!'));
        self::assertSame('hello', Str::slugify('  --Hello--  '));
        self::assertSame('privet-mir', Str::slugify('Привет мир'));
        self::assertSame('a-b', Str::slugify('a!!!b'));
        self::assertSame('already-ok', Str::slugify('already-ok'));
        self::assertSame('', Str::slugify('!!!'));
        self::assertSame('', Str::slugify(''));

        self::assertSame('hello_world', Str::slugify('Hello World!', '_'));
        self::assertSame('helloworld', Str::slugify('Hello World!', ''));
    }

    #[Test]
    public function caseConversionsFindWordBoundariesInAnyScript(): void
    {
        // the boundary detection used to compare against the ASCII ranges, so a non-Latin
        // string was merely lower-cased and never split
        self::assertSame('привет_мир', Str::toSnake('ПриветМир'));
        self::assertSame('привет-мир', Str::toKebab('ПриветМир'));
        self::assertSame('ελλάδα_χώρα', Str::toSnake('ΕλλάδαΧώρα'));
        self::assertSame('über_straße', Str::toSnake('ÜberStraße'));
        self::assertSame('ПРИВЕТ_МИР', Str::toScreamingSnake('ПриветМир'));
    }

    #[Test]
    public function toCamelKeepsNonAsciiLetters(): void
    {
        // toCamel used to drop every character outside the ASCII ranges outright:
        // 'ÜberStraße' came back as 'berStrae' and Cyrillic as an empty string
        self::assertSame('ÜberStraße', Str::toCamel('über_straße'));
        self::assertSame('ПриветМир', Str::toCamel('привет_мир'));
        self::assertSame('ПриветМир', Str::toCamel('Привет Мир'));
        self::assertSame('ΕλλάδαΧώρα', Str::toCamel('ελλάδα-χώρα'));
        self::assertSame('приветМир', Str::toLowerCamel('привет_мир'));
    }

    #[Test]
    public function asciiCaseConversionsAreUnchanged(): void
    {
        self::assertSame('json_data', Str::toSnake('JSONData'));
        self::assertSame('some_value', Str::toSnake('someValue'));
        self::assertSame('user_123_name', Str::toSnake('user123Name'));
        self::assertSame('SomeValue', Str::toCamel('some_value'));
        self::assertSame('someValue', Str::toLowerCamel('some_value'));
    }

    #[Test]
    public function padding(): void
    {
        self::assertSame('---abc---', Str::padBoth('abc', 9, '-'));
        self::assertSame('abc', Str::padBoth('abc', 3));
        self::assertSame('abc', Str::padBoth('abc', 1));
        // an odd remainder goes to the right
        self::assertSame('-abc--', Str::padBoth('abc', 6, '-'));

        self::assertSame('007', Str::padLeft('7', 3, '0'));
        self::assertSame('700', Str::padRight('7', 3, '0'));
        self::assertSame('7', Str::padLeft('7', 1, '0'));

        // multibyte: the length is in characters, not bytes
        self::assertSame('——ы——', Str::padBoth('ы', 5, '—'));
        self::assertSame(5, mb_strlen(Str::padBoth('ы', 5, '—')));
        // a multi-character pad is cut to fit exactly
        self::assertSame('abab7', Str::padLeft('7', 5, 'ab'));
    }

    #[Test]
    public function paddingRejectsAnEmptyPad(): void
    {
        $this->expectException(InvalidParamException::class);
        Str::padBoth('abc', 9, '');
    }

    #[Test]
    public function wrapAndTitle(): void
    {
        self::assertSame('"x"', Str::wrap('x', '"'));
        self::assertSame('<x>', Str::wrap('x', '<', '>'));

        self::assertSame('Hello World', Str::title('hello world'));
        self::assertSame('Привет Мир', Str::title('привет мир'));
        self::assertSame('', Str::title(''));
    }

    #[Test]
    public function uuidIsAValidVersion4(): void
    {
        $uuid = Str::uuid();

        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            $uuid
        );
        self::assertNotSame($uuid, Str::uuid());
    }

    #[Test]
    public function ulidIsSortableByTime(): void
    {
        $earlier = Str::ulid(1_000);
        $later   = Str::ulid(2_000);

        self::assertSame(26, strlen($earlier));
        self::assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', $earlier);
        self::assertLessThan($later, $earlier, 'ULIDs must sort by creation time');
        self::assertNotSame(Str::ulid(1_000), Str::ulid(1_000), 'the random part must differ');
    }

    #[Test]
    public function padLeftAndPadRightRejectAnEmptyPad(): void
    {
        $caught = 0;

        foreach (['padLeft', 'padRight'] as $method) {
            try {
                Str::$method('abc', 9, '');
            } catch (InvalidParamException) {
                $caught++;
            }
        }

        self::assertSame(2, $caught);
    }

    #[Test]
    public function slugifyWithFormatReportsAPatternThatFailsToApply(): void
    {
        // a syntactically valid pattern that preg_replace still cannot run: catastrophic
        // backtracking trips the PCRE limit and returns null
        $this->expectException(InvalidParamException::class);

        Str::slugifyWithFormat(str_repeat('a', 100_000) . 'b', '-', '(a+)+$');
    }

    #[Test]
    public function slugifyReturnsEmptyWhenNothingSurvivesTheFormat(): void
    {
        self::assertSame('', Str::slugifyWithFormat('!!!', '-', '([^a-z\\d]+)'));
    }

    #[Test]
    public function padBothWithAnOddRemainderPadsOnlyOneSide(): void
    {
        // the left side gets zero characters, which exercises the empty-repeat path
        self::assertSame('ab-', Str::padBoth('ab', 3, '-'));
    }

    #[Test]
    public function delimiterOfSeveralCharactersIsNotDoubled(): void
    {
        self::assertSame('foo::bar', Str::toDelimited('fooBar', '::'));
        self::assertSame('foo::bar', Str::toDelimited('foo Bar', '::'));
        self::assertSame('FOO::BAR', Str::toScreamingDelimited('fooBar', '::', true));
        self::assertSame('foobar', Str::toDelimited('fooBar', ''));
    }

    #[Test]
    public function slugSeparatorIsTrimmedAsAWhole(): void
    {
        // trim() took the separator for a set of letters: 'dana-and-lee' lost its 'dana'
        self::assertSame('danaandlee', Str::slugify('Dana Lee', 'and'));
        self::assertSame('a--b', Str::slugify('  a b  ', '--'));
        self::assertSame('a..b', Str::slugify(' a b ', '..'));
    }

    #[Test]
    public function ulidRejectsATimestampItCannotHold(): void
    {
        self::assertSame('7ZZZZZZZZZ', substr(Str::ulid(2 ** 48 - 1), 0, 10));

        foreach ([-1, 2 ** 48] as $timestamp) {
            try {
                Str::ulid($timestamp);
                self::fail("$timestamp should be rejected");
            } catch (InvalidParamException $e) {
                self::assertSame('timestampMs', $e->name);
            }
        }
    }

    #[Test]
    public function trimsAnAffixByItsOwnLength(): void
    {
        self::assertSame('мир', Str::trimPrefix('привет-мир', 'привет-'));
        self::assertSame('привет', Str::trimSuffix('привет-мир', '-мир'));
        self::assertSame('abc', Str::trimPrefix('abc', ''));
        self::assertSame('abc', Str::trimSuffix('abc', ''));
    }

    #[Test]
    #[DataProvider('numbersBetweenWords')]
    public function numbersAreWordsOfTheirOwn(string $source, string $snake, string $camel): void
    {
        self::assertSame($snake, Str::toSnake($source));
        self::assertSame($camel, Str::toCamel($source));
        self::assertSame($snake, Str::toSnake($snake), 'converting twice changes nothing');
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function numbersBetweenWords(): array
    {
        return [
            'before a delimiter' => [
                'address1_line',
                'address_1_line',
                'Address1Line',
            ],
            'before a space'     => [
                'foo1 bar',
                'foo_1_bar',
                'Foo1Bar',
            ],
            'before a dash'      => [
                'line1-x',
                'line_1_x',
                'Line1X',
            ],
            'one after another'  => [
                'a1b2c3',
                'a_1_b_2_c_3',
                'A1B2C3',
            ],
            'at the end'         => [
                'sha256',
                'sha_256',
                'Sha256',
            ],
            'another script'     => [
                'Заказ1Итог',
                'заказ_1_итог',
                'Заказ1Итог',
            ],
        ];
    }

    #[Test]
    public function camelCaseKeepsLettersOfAnyScript(): void
    {
        self::assertSame('日本語Text', Str::toCamel('日本語_text'));
        self::assertSame('مرحباعالم', Str::toCamel('مرحبا_عالم'));
        self::assertSame("Cafe\u{301}X", Str::toCamel("cafe\u{301}_x"), 'a combining accent');
        self::assertSame('UserIdx', Str::toCamel('user_id!x'), 'punctuation still goes');
    }

    #[Test]
    public function lowerCamelStartsLowWhateverComesFirst(): void
    {
        self::assertSame('userId', Str::toLowerCamel('_user_id'));
        self::assertSame('userId', Str::toLowerCamel(' User id'));
        self::assertSame('user', Str::toLowerCamel('-User'));
        self::assertSame('userId', Str::toCamelInitCase('__user_id', false));
        self::assertSame('UserId', Str::toCamelInitCase('__user_id', true));
    }

    #[Test]
    public function containsIgnoresTheCaseOfAFinalSigma(): void
    {
        self::assertTrue(Str::contains('ΟΔΟΣΑΒ', 'ΟΔΟΣ', true));
        self::assertTrue(Str::contains('ΟΔΟΣ', 'Σ', true));
        self::assertTrue(Str::contains('İSTANBUL', 'i', true));
        self::assertFalse(Str::contains('ΟΔΟΣ', 'Α', true));
    }

    #[Test]
    public function truncateLeavesATextThatFitsAlone(): void
    {
        self::assertSame("caf\xe9", Str::truncate("caf\xe9", 100));
    }

    #[Test]
    public function replaceByTemplateDoesNotReplaceInsideInsertedValues(): void
    {
        self::assertSame(
            '{city}, Riga',
            Str::replaceByTemplate('{name}, {city}', ['{name}' => '{city}', '{city}' => 'Riga'])
        );
        self::assertSame('2', Str::replaceByTemplate('abc', ['a' => '1', 'abc' => '2', '' => 'x']));
    }

    #[Test]
    public function slugifyWithFormatCollapsesASeparatorOfOneRepeatedCharacter(): void
    {
        self::assertSame('foo', Str::slugifyWithFormat('---foo', '--', '[^a-z-]+'));
        self::assertSame('foo--bar--baz', Str::slugifyWithFormat('foo--bar - baz', '--', '[^a-z-]+'));
    }

    #[Test]
    public function slugifyOfDecomposedAccents(): void
    {
        self::assertSame('muller-cafes', Str::slugify("Mu\u{308}ller cafe\u{301}s"));
    }

    #[Test]
    public function removeAccentsKeepsTheCase(): void
    {
        self::assertSame('ISS KILIS UDENS', Str::removeAccents('ĪSS ĶĪLIS ŪDENS', 'lv'));
        self::assertSame('EDWARD', Str::removeAccents('ĘDWARD', 'pl'));
        self::assertSame('JOVAN', Str::removeAccents('ЈОВАН', 'sr'));
    }

    #[Test]
    public function lengthsAreCountedInCharacters(): void
    {
        self::assertSame('Привет', Str::truncate('Привет', 6));
        self::assertSame('Привет', Str::limit('Привет', 6));
        self::assertSame('Привет...', Str::limit('Привет, мир', 6));
        self::assertSame('Пр**ет', Str::mask('Привет', '*', 2, 2));
        self::assertSame('Прив**', Str::mask('Привет', '*', -2));
    }

    #[Test]
    public function lengthMayBeOne(): void
    {
        self::assertSame('a...', Str::truncate('ab cd', 1));
        self::assertSame('a...', Str::limit('ab', 1));
    }

    #[Test]
    public function limitTakesAHundredCharactersByDefault(): void
    {
        self::assertSame(str_repeat('a', 100), Str::limit(str_repeat('a', 100)));
        self::assertSame(str_repeat('a', 100) . '...', Str::limit(str_repeat('a', 101)));
    }

    #[Test]
    public function maskRepeatsTheFirstCharacter(): void
    {
        self::assertSame('•••', Str::mask('abc', '•'));
        self::assertSame('***', Str::mask('abc', '*-'));
        // an index before the start is the start
        self::assertSame('***', Str::mask('abc', '*', -10));
    }

    #[Test]
    public function partsAreCutByCharacters(): void
    {
        self::assertSame('мир → все', Str::after('Привет → мир → все', ' → '));
        self::assertSame('Привет', Str::before('Привет → мир → все', ' → '));
        self::assertSame('Анна', Str::between('имя: «Анна», да', '«', '»'));
        self::assertSame('c', Str::between('ab[c]d', '[', ']'));
    }

    #[Test]
    public function removeMultiSpaceLeavesOneSpace(): void
    {
        self::assertSame('a b c', Str::removeMultiSpace("a  \t b\nc"));
    }

    #[Test]
    public function slugWritesTheFirstDigitAsAWord(): void
    {
        self::assertSame('7-wonders', Str::slugifyWithFormat('7 wonders'));
        self::assertSame('seven-wonders', Str::slugifyWithFormat('7 wonders', firstLetterOnly: true));
        self::assertSame('seven', Str::slugifyWithFormat('7', firstLetterOnly: true));
        self::assertSame('a7', Str::slugifyWithFormat('a7', firstLetterOnly: true));
    }

    #[Test]
    public function slugCollapsesASeparatorThatTheFormatLetsThrough(): void
    {
        // a dot is a dot, not any character
        self::assertSame('a.b', Str::slugifyWithFormat('.a..b.', '.', '([^a-z.]+)'));
        // two different characters make one separator
        self::assertSame('a-=b', Str::slugifyWithFormat('a-=-=b', '-=', '([^a-z=\-]+)'));
        // a run of one character is trimmed even when it is shorter
        self::assertSame('a--b', Str::slugifyWithFormat('-a b-', '--', '([^a-z\-]+)'));
        // one made of letters cannot be told from the text
        self::assertSame('xaxxb', Str::slugifyWithFormat('xa xb', 'x'));
    }

    #[Test]
    public function uuidIsRandomInEveryBitThatIsFree(): void
    {
        $sixth  = [];
        $eighth = [];
        $pairs  = 0;

        for ($i = 0; $i < 3000; $i++) {
            $bytes = (string)hex2bin(str_replace('-', '', Str::uuid()));

            self::assertSame(16, strlen($bytes));

            $sixth[ord($bytes[6])]  = true;
            $eighth[ord($bytes[8])] = true;

            // a byte is not made of its neighbour
            $pairs += (int)((ord($bytes[6]) & 15) === (ord($bytes[5]) & 15));
            $pairs += (int)((ord($bytes[6]) & 15) === (ord($bytes[7]) & 15));
            $pairs += (int)((ord($bytes[8]) & 63) === (ord($bytes[7]) & 63));
            $pairs += (int)((ord($bytes[8]) & 63) === (ord($bytes[9]) & 63));
        }

        ksort($sixth);
        ksort($eighth);

        self::assertSame(range(0x40, 0x4F), array_keys($sixth));
        self::assertSame(range(0x80, 0xBF), array_keys($eighth));
        // about 470 by chance
        self::assertLessThan(1500, $pairs);
    }

    #[Test]
    public function ulidBeginsWithTheCurrentTime(): void
    {
        $before = substr(Str::ulid((int)floor(microtime(true) * 1000)), 0, 10);
        $ulid   = substr(Str::ulid(), 0, 10);
        $after  = substr(Str::ulid((int)ceil(microtime(true) * 1000)), 0, 10);

        self::assertGreaterThanOrEqual($before, $ulid);
        self::assertLessThanOrEqual($after, $ulid);
        self::assertStringStartsWith('0000000000', Str::ulid(0));
    }

    #[Test]
    public function cachesOfWordsStayWithinTheirLimit(): void
    {
        Str::clearCache();

        for ($i = 0; $i <= Str::CACHE_LIMIT + 1; $i++) {
            $word = 'word' . strtr((string)$i, '0123456789', 'abcdefghij');

            self::assertSame(ucfirst($word), Str::toCamel($word));
            self::assertSame($word, Str::toSnake($word));
        }

        foreach (['camelCache', 'delimitedCache'] as $name) {
            $cache = new \ReflectionProperty(Str::class, $name)->getValue();

            self::assertIsArray($cache);
            self::assertLessThanOrEqual(Str::CACHE_LIMIT, count($cache));
            // it makes room for more than one word, and keeps the newest
            self::assertGreaterThan(Str::CACHE_LIMIT / 3, count($cache));
        }

        Str::clearCache();
    }
}
