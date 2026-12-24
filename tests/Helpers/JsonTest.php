<?php

declare(strict_types=1);

namespace Php\Support\Tests\Helpers;

use JsonException;
use Php\Support\Exceptions\ExceptionInterface;
use Php\Support\Exceptions\InvalidValueException;
use Php\Support\Exceptions\RecursionException;
use Php\Support\Helpers\Json;
use Php\Support\Tests\Enums\data\IntEnum;
use Php\Support\Tests\Enums\data\StringsEnum;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Class JsonTest
 */
final class JsonTest extends TestCase
{
    /**
     * @throws \ReflectionException
     */
    public function testEncode(): void
    {
        // Arrayable data encoding
        $data_arrayable = $this->createStub(\Php\Support\Interfaces\Arrayable::class);
        $data_arrayable->method('toArray')->willReturn([]);

        $actual = Json::encode($data_arrayable);
        self::assertSame('[]', $actual);
        // basic data encoding
        $data = '1';
        self::assertSame('"1"', Json::encode($data));
        // simple array encoding
        $data = [
            1,
            2,
        ];
        self::assertSame('[1,2]', Json::encode($data));
        $data = [
            'a' => 1,
            'b' => 2,
        ];
        self::assertSame('{"a":1,"b":2}', Json::encode($data));
        // simple object encoding: public properties are kept
        $data    = new \stdClass();
        $data->a = 1;
        $data->b = 2;
        self::assertSame('{"a":1,"b":2}', Json::encode($data));
        // empty data encoding
        $data = [];
        self::assertSame('[]', Json::encode($data));
        $data = new \stdClass();
        self::assertSame('[]', Json::encode($data));

        $data = (object)null;
        self::assertSame('[]', Json::encode($data));
        // JsonSerializable
        $data = new JsonModel();
        self::assertSame('{"json":"serializable"}', Json::encode($data));

        $data       = new JsonModel();
        $data->data = [];
        self::assertSame('[]', Json::encode($data));
        $data       = new JsonModel();
        $data->data = (object)null;
        self::assertSame('[]', Json::encode($data));
    }

    /**
     */
    public function testHtmlEncode(): void
    {
        // HTML escaped chars
        $data = '&<>"\'/';
        self::assertSame('"\u0026\u003C\u003E\u0022\u0027\/"', Json::htmlEncode($data));
        // basic data encoding
        $data = '1';
        self::assertSame('"1"', Json::htmlEncode($data));
        // simple array encoding
        $data = [
            1,
            2,
        ];
        self::assertSame('[1,2]', Json::htmlEncode($data));
        $data = [
            'a' => 1,
            'b' => 2,
        ];
        self::assertSame('{"a":1,"b":2}', Json::htmlEncode($data));
        // simple object encoding: public properties are kept
        $data    = new \stdClass();
        $data->a = 1;
        $data->b = 2;
        self::assertSame('{"a":1,"b":2}', Json::htmlEncode($data));

        $data = (object)null;
        self::assertSame('[]', Json::htmlEncode($data));
        // JsonSerializable
        $data = new JsonModel();
        self::assertSame('{"json":"serializable"}', Json::htmlEncode($data));
    }

    /**
     */
    public function testDecode(): void
    {
        // empty value
        $json   = '';
        $actual = Json::decode($json);
        self::assertNull($actual);
        // basic data decoding
        $json = '"1"';
        self::assertSame('1', Json::decode($json));
        self::assertSame('1', Json::decode($json, true, JSON_INVALID_UTF8_IGNORE));
        // array decoding
        $json = '{"a":1,"b":2}';
        self::assertSame(['a' => 1, 'b' => 2], Json::decode($json));

        self::assertEquals([], Json::decode('{}', true, JSON_THROW_ON_ERROR, 2));
        self::assertEquals([], Json::decode("{}", true, JSON_THROW_ON_ERROR, 2));
        self::assertEquals([], Json::decode("[]", true, JSON_THROW_ON_ERROR, 2));
        // exception
        $json = '{"a":1,"b":2';
//        $this->expectException(JsonException::class);
        self::assertNull(Json::decode($json, true, JSON_THROW_ON_ERROR));
    }

    /**
     */
    public function testDecodeInvalidParamException(): void
    {
//        $this->expectException(JsonException::class);
//        $this->expectExceptionMessage('Syntax error');

        $res = Json::decode('sa', true, JSON_THROW_ON_ERROR);
        self::assertNull($res);
    }

    public function testDecodeInvalidParamException2(): void
    {
        $res = Json::decode('sa');
        self::assertNull($res);
        self::assertEquals(JSON_ERROR_SYNTAX, json_last_error());
    }


    /**
     *
     */
    public function testHandleJsonError(): void
    {
        $json = "{'a': '1'}";
        static::assertNull(Json::decode($json));
        static::assertNull(Json::decode($json, true, JSON_THROW_ON_ERROR));
    }


    /**
     * @return array
     */
    /*public function providerToArray(): array
    {
        return [
            [[1, 2, 3], [1, 2, 3]],
            [[], []],
            [[null], [null]],
            [1, [1]],
            ['test', ['test']],
            [new class () implements \Php\Support\Interfaces\Arrayable
            {
                private $data = ['1', 2, 'test'];

                public function toArray(): array
                {
                    return $this->data;
                }

            }, ['1', 2, 'test']],
            [new class () implements \Php\Support\Interfaces\Jsonable
            {
                private $data = ['32', 12, 'test'];

                public static function fromJson(string $json): ?Jsonable
                {
                    return new self;
                }

                public function toJson($options = 320): ?string
                {
                    return Json::encode($this->data, $options);
                }

            }, ['32', 12, 'test']],
            [new class () implements \JsonSerializable
            {
                private $data = ['132', 12, 'test'];

                public function jsonSerialize()
                {
                    return $this->data;
                }

            }, ['132', 12, 'test']],
            [new ArrayObject([12, 'test 1']), [12, 'test 1']],
        ];
    }*/

    /**
     *  dataProvider providerToArray
     *
     * @param $items
     * @param $exp
     *
     * @throws JsonException
     */
    /*public function testDataToArray($items, $exp): void
    {
        $result = Arr::toArray($items);

        static::assertTrue(
            empty(array_diff_key($exp, $result)) && empty(array_diff_key($result, $exp))
        );
    }*/

    public function testDecodeOrThrowSeparatesNullFromFailure(): void
    {
        // the valid document "null" decodes to null instead of looking like a failure
        self::assertNull(Json::decodeOrThrow('null'));
        self::assertSame(['a' => 1], Json::decodeOrThrow('{"a":1}'));
    }

    public function testDecodeOrThrowRejectsInvalidJson(): void
    {
        $this->expectException(InvalidValueException::class);
        Json::decodeOrThrow('{bad');
    }

    public function testDecodeOrThrowRejectsEmptyInput(): void
    {
        $this->expectException(InvalidValueException::class);
        Json::decodeOrThrow('');
    }

    public function testDecodeFailureIsCatchableThroughTheMarker(): void
    {
        try {
            Json::decodeOrThrow('{bad');
            self::fail('expected an exception');
        } catch (ExceptionInterface $e) {
            self::assertInstanceOf(InvalidValueException::class, $e);
            self::assertInstanceOf(\JsonException::class, $e->getPrevious());
        }
    }

    public function testEncodeOrThrow(): void
    {
        self::assertSame('[1,2]', Json::encodeOrThrow([1, 2]));

        $this->expectException(InvalidValueException::class);
        Json::encodeOrThrow(NAN);
    }

    public function testIsValid(): void
    {
        self::assertTrue(Json::isValid('{"a":1}'));
        self::assertTrue(Json::isValid('null'));
        self::assertFalse(Json::isValid('{bad'));
        self::assertFalse(Json::isValid(''));
        self::assertFalse(Json::isValid(null));
    }

    public function testPrettyPrint(): void
    {
        self::assertSame("{\n    \"a\": 1\n}", Json::prettyPrint(['a' => 1]));
        self::assertSame('[]', Json::prettyPrint([]));
        self::assertNull(Json::prettyPrint(NAN));
    }

    public function testEncodeWritesEnumsAndDates(): void
    {
        self::assertSame('{"s":"short","i":2}', Json::encode(['s' => StringsEnum::SHORT, 'i' => IntEnum::TWO]));

        // this used to be {"at":[]}: the date was lost without a word
        $date = new \DateTimeImmutable('2026-01-02 03:04:05', new \DateTimeZone('UTC'));
        self::assertSame(json_encode(['at' => $date]), Json::encode(['at' => $date]));
    }

    public function testEncodeFailsOnACycle(): void
    {
        $node       = new \stdClass();
        $node->self = $node;

        self::assertNull(Json::encode($node));

        $this->expectException(InvalidValueException::class);
        Json::encodeOrThrow($node);
    }

    public function testEncodeOrThrowSaysWhyWhateverTheOptions(): void
    {
        $this->expectException(InvalidValueException::class);
        $this->expectExceptionMessage('Malformed UTF-8');

        Json::encodeOrThrow("\xB1\x31", JSON_THROW_ON_ERROR);
    }

    public function testDecodeReturnsNullWhateverTheOptions(): void
    {
        self::assertNull(Json::decode('{oops', options: JSON_THROW_ON_ERROR));
        self::assertNull(Json::decode("\"\xB1\x31\""));
        self::assertSame('1', Json::decode("\"\xB1\x31\"", options: JSON_INVALID_UTF8_IGNORE));
    }

    public function testEncodeLetsTheExceptionsOfTheValueThrough(): void
    {
        $value = new class implements \JsonSerializable {
            public function jsonSerialize(): never
            {
                throw new InvalidValueException('from the value');
            }
        };

        $this->expectExceptionMessage('from the value');
        Json::encode($value);
    }

    public function testEncodeOfACycleHonoursTheThrowOption(): void
    {
        $node       = new \stdClass();
        $node->self = $node;

        $this->expectException(JsonException::class);
        $this->expectExceptionCode(JSON_ERROR_RECURSION);
        Json::encode($node, JSON_THROW_ON_ERROR);
    }

    public function testEncodeOrThrowGoesThroughAnOverriddenEncode(): void
    {
        $json = new class extends Json {
            public static function encode($value, int $options = 0, int $depth = 512): string
            {
                return 'custom';
            }
        };

        self::assertSame('custom', $json::encodeOrThrow(1));
    }

    public function testEncodeOfAnArrayThatContainsItself(): void
    {
        $cycle         = ['x' => 1];
        $cycle['self'] = &$cycle;

        self::assertNull(Json::encode($cycle));
    }

    public function testEncodeOfAnObjectThatSerializesToItself(): void
    {
        $value = new class implements \JsonSerializable {
            public int $shown     = 1;
            protected int $hidden = 2;

            public function jsonSerialize(): static
            {
                return $this;
            }
        };

        self::assertSame('{"shown":1}', json_encode($value));
        self::assertSame('{"shown":1}', Json::encode($value));
    }

    #[Test]
    public function encodeStopsWhereTheDepthEnds(): void
    {
        // each step gives a new object: only the depth can stop it
        self::assertNull(Json::encode(new EndlessJsonFixture()));
        self::assertNull(Json::encode(new EndlessJsonFixture(1)));
        // two at each level make a tree of 2^depth nodes: it has to stop at the first branch
        self::assertNull(Json::encode(new EndlessJsonFixture(2)));

        self::assertSame('[[1]]', Json::encode([[1]], depth: 2));
        self::assertNull(Json::encode([[1]], depth: 1));
        self::assertSame('1', Json::encode(1, depth: 1));

        $this->expectException(\JsonException::class);
        $this->expectExceptionCode(JSON_ERROR_DEPTH);

        Json::encode(new EndlessJsonFixture(2), JSON_THROW_ON_ERROR);
    }

    #[Test]
    public function encodeKeepsTheContentOfXml(): void
    {
        self::assertSame(
            '{"item":["1","2"],"title":"hi"}',
            Json::encode(simplexml_load_string('<rss><item>1</item><item>2</item><title>hi</title></rss>'))
        );
    }

    #[Test]
    public function encodeLetsAnExceptionOfTheCallerThrough(): void
    {
        $value = new class implements \JsonSerializable {
            public function jsonSerialize(): mixed
            {
                throw new RecursionException('mine');
            }
        };

        $this->expectException(RecursionException::class);
        $this->expectExceptionMessage('mine');

        Json::encode($value);
    }

    #[Test]
    public function encodeLeavesTheReasonOfAFailureInJsonLastError(): void
    {
        $cycle       = new \stdClass();
        $cycle->self = $cycle;

        json_encode(1);

        self::assertNull(Json::encode(['a' => ['b' => 1]], depth: 1));
        self::assertSame(JSON_ERROR_DEPTH, json_last_error());

        self::assertNull(Json::encode($cycle));
        self::assertSame(JSON_ERROR_RECURSION, json_last_error());

        self::assertSame('1', Json::encode(1));
        self::assertSame(JSON_ERROR_NONE, json_last_error());
    }

    #[Test]
    public function partialOutputIsNotCutAtTheDepth(): void
    {
        $data = ['a' => ['b' => ['c' => 1]]];

        self::assertSame(
            json_encode($data, JSON_PARTIAL_OUTPUT_ON_ERROR, 1),
            Json::encode($data, JSON_PARTIAL_OUTPUT_ON_ERROR, 1)
        );
        self::assertSame('{"a":{"b":{"c":1}}}', Json::encode($data, JSON_PARTIAL_OUTPUT_ON_ERROR, 1));
    }

    #[Test]
    public function slashesAndLettersAreNotEscapedByDefault(): void
    {
        self::assertSame('"a/я"', Json::encode('a/я'));
        self::assertSame('"a/я"', Json::encodeOrThrow('a/я'));
        self::assertSame("[\n    \"a/я\"\n]", Json::prettyPrint(['a/я']));
    }

    #[Test]
    public function theDepthByDefaultIsThatOfTheBuiltInFunctions(): void
    {
        $outcome = static function (callable $call): mixed {
            try {
                return $call();
            } catch (InvalidValueException) {
                return null;
            }
        };

        foreach ([510, 511, 512, 513] as $levels) {
            $json  = str_repeat('[', $levels) . str_repeat(']', $levels);
            $array = json_decode($json, true, 1000);

            $encoded = json_encode($array) ?: null;
            $decoded = json_decode($json, true);

            self::assertSame($encoded, Json::encode($array), "$levels levels");
            self::assertSame($encoded, $outcome(static fn() => Json::encodeOrThrow($array)), "$levels levels");
            self::assertSame(json_encode($array, JSON_PRETTY_PRINT) ?: null, Json::prettyPrint($array));

            self::assertSame($decoded, Json::decode($json), "$levels levels");
            self::assertSame($decoded, $outcome(static fn() => Json::decodeOrThrow($json)), "$levels levels");
            self::assertSame($decoded !== null, Json::isValid($json), "$levels levels");
        }

        // the limits are between these numbers of levels
        self::assertNotFalse(json_encode(json_decode(str_repeat('[', 511) . str_repeat(']', 511))));
        self::assertNull(json_decode(str_repeat('[', 513) . str_repeat(']', 513)));
    }

    #[Test]
    public function objectsCountAsLevelsLikeInJsonEncode(): void
    {
        $itself = new class implements \JsonSerializable {
            public mixed $child = null;

            public function jsonSerialize(): static
            {
                return $this;
            }
        };

        foreach ([new \stdClass(), $itself] as $prototype) {
            foreach ([510, 511, 512, 513, 514] as $levels) {
                $value = [];

                for ($i = 1; $i < $levels; $i++) {
                    $object        = clone $prototype;
                    $object->child = $value;
                    $value         = $object;
                }

                self::assertSame(json_encode($value) ?: null, Json::encode($value), "$levels levels");
            }
        }
    }

    #[Test]
    public function datesAreWrittenAsJsonEncodeWritesThem(): void
    {
        foreach ([new \DateTimeZone('UTC'), new \DateTimeImmutable('2026-01-02'), new \DateInterval('P1D')] as $date) {
            self::assertSame(json_encode($date), Json::encode($date));
        }
    }

    #[Test]
    public function exceptionsTellWhatWentWrong(): void
    {
        try {
            Json::encodeOrThrow(NAN);
            self::fail('NAN has no JSON');
        } catch (InvalidValueException $e) {
            self::assertSame('Unable to encode value as JSON: ' . $e->getPrevious()?->getMessage(), $e->getMessage());
        }

        try {
            Json::decodeOrThrow('{');
            self::fail('The JSON is cut off');
        } catch (InvalidValueException $e) {
            self::assertSame('Unable to decode JSON: ' . $e->getPrevious()?->getMessage(), $e->getMessage());
            self::assertNotSame('', $e->getPrevious()?->getMessage());
        }

        try {
            Json::decodeOrThrow('');
            self::fail('An empty string is not JSON');
        } catch (InvalidValueException $e) {
            self::assertSame('Unable to decode an empty string as JSON', $e->getMessage());
        }

        $cycle       = new \stdClass();
        $cycle->self = $cycle;

        $this->expectExceptionMessageMatches('/Recursion detected: stdClass contains itself$/');

        Json::encodeOrThrow($cycle);
    }
}
