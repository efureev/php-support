<?php

declare(strict_types=1);

namespace Php\Support\Tests\Helpers;

use ArrayObject;
use Php\Support\Exceptions\InvalidParamException;
use Php\Support\Exceptions\InvalidValueException;
use Php\Support\Exceptions\RecursionException;
use Php\Support\Helpers\Arr;
use Php\Support\Helpers\Json;
use Php\Support\Interfaces\Jsonable;
use Php\Support\Storage;
use Php\Support\Structures\Collections\ArrayCollection;
use Php\Support\Structures\Collections\HashCollection;
use Php\Support\Tests\Enums\data\ArrayableEnum;
use Php\Support\Tests\Enums\data\IntEnum;
use Php\Support\Tests\Enums\data\LevelEnum;
use Php\Support\Tests\Enums\data\PureEnum;
use Php\Support\Tests\Enums\data\StringsEnum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Class ArrTest
 */
final class ArrTest extends TestCase
{
    public function testMerge(): void
    {
        $array1 = [

            'key11' => 'value11',
            'key12' => [
                'value121',
                'value122',
            ],
            'key13' => [
                'key11' => 'value',
                'key12' => [
                    'value121',
                    'value122',
                ],
                'key13' => 'value13',
            ],

        ];

        $array2 = [

            'key11' => 'replace_value11',
            'key12' => [
                'replace_value121',
                'replace_value122',
            ],
            'key13' => [
                'key11' => 'replace_value',
                'key12' => [
                    'replace_value121',
                    'replace_value122',
                ],
                'key13' => 'replace_value13',
            ],
        ];

        $except_replace = [
            'key11' => 'replace_value11',
            'key12' => [
                'replace_value121',
                'replace_value122',
            ],
            'key13' => [
                'key11' => 'replace_value',
                'key12' => [
                    'replace_value121',
                    'replace_value122',
                ],
                'key13' => 'replace_value13',
            ],
        ];

        $except_add = [
            'key11' => 'replace_value11',
            'key12' => [
                'value121',
                'value122',
                'replace_value121',
                'replace_value122',
            ],
            'key13' => [
                'key11' => 'replace_value',
                'key12' => [
                    'value121',
                    'value122',
                    'replace_value121',
                    'replace_value122',
                ],
                'key13' => 'replace_value13',
            ],
        ];

        $result = Arr::merge($array1, $array2);

        static::assertTrue(
            empty(array_diff_key($except_replace, $result)) && empty(array_diff_key($result, $except_replace))
        );
        $this->assertEquals($except_replace, $result);


        $result_add = Arr::merge($array1, $array2, false);

        static::assertTrue(
            empty(array_diff_key($except_add, $result_add)) && empty(array_diff_key($result_add, $except_add))
        );
        $this->assertEquals($except_add, $result_add);
    }


    public static function providerDataToArray(): array
    {
        $arrayableClass = new class () implements \Php\Support\Interfaces\Arrayable {
            private $data = [
                '1',
                2,
                'test',
            ];

            public function toArray(): array
            {
                return $this->data;
            }
        };
        $jsonableClass  = new class () implements \Php\Support\Interfaces\Jsonable {
            private $data = [
                '32',
                12,
                'test',
            ];

            public static function fromJson(string $json): Jsonable
            {
                return new self();
            }

            public function toJson($options = 320): ?string
            {
                return Json::encode($this->data, $options);
            }
        };

        return [
            [
                [
                    1,
                    2,
                    3,
                ],
                [
                    1,
                    2,
                    3,
                ],
            ],
            [
                [],
                [],
            ],
            [
                [null],
                [null],
            ],
            [
                [
                    'test'   => 1,
                    0        => 14,
                    'nested' => [
                        'cl'  => $arrayableClass,
                        'cl2' => $arrayableClass,
                        '1'   => [
                            1,
                            2,
                            $jsonableClass,
                        ],
                    ],
                    'csl'    => $arrayableClass,
                ],
                [
                    'test'   => 1,
                    0        => 14,
                    'nested' => [
                        'cl'  => [
                            '1',
                            2,
                            'test',
                        ],
                        'cl2' => [
                            '1',
                            2,
                            'test',
                        ],
                        '1'   => [
                            1,
                            2,
                            [
                                '32',
                                12,
                                'test',
                            ],
                        ],
                    ],
                    'csl'    => [
                        '1',
                        2,
                        'test',
                    ],
                ],
            ],
            [
                $arrayableClass,
                [
                    '1',
                    2,
                    'test',
                ],
            ],
            [
                $jsonableClass,
                [
                    '32',
                    12,
                    'test',
                ],
            ],
            [
                new class () implements \JsonSerializable {
                    private $data =
                        [

                            '132',
                            12,
                            'test',
                        ];

                    public function jsonSerialize(): mixed
                    {
                        return $this->data;
                    }
                },
                [
                    '132',
                    12,
                    'test',
                ],
            ],
            [
                new ArrayObject([12, 'test 1']),
                [
                    12,
                    'test 1',
                ],
            ],
        ];
    }

    #[DataProvider('providerDataToArray')]
    public function testDataToArray($items, $exp): void
    {
        $result = Arr::dataToArray($items);

        static::assertEquals($exp, $result);
    }

    public static function providerToArray(): array
    {
        $arrayableClass = new class () implements \Php\Support\Interfaces\Arrayable {
            private $data = [
                '1',
                2,
                'test',
            ];

            public function toArray(): array
            {
                return $this->data;
            }
        };
        $jsonableClass  = new class () implements \Php\Support\Interfaces\Jsonable {
            private $data = [
                '32',
                12,
                'test',
            ];

            public static function fromJson(string $json): Jsonable
            {
                return new self();
            }

            public function toJson($options = 320): ?string
            {
                return Json::encode($this->data, $options);
            }
        };

        return [
            [
                [
                    1,
                    2,
                    3,
                ],
                [
                    1,
                    2,
                    3,
                ],
            ],
            [
                [],
                [],
            ],
            [
                [null],
                [null],
            ],
            [
                1,
                [1],
            ],
            [
                'test',
                ['test'],
            ],
            [
                $arrayableClass,
                [
                    '1',
                    2,
                    'test',
                ],
            ],
            [
                $jsonableClass,
                [
                    '32',
                    12,
                    'test',
                ],
            ],
            [
                new class () implements \JsonSerializable {
                    private $data =
                        [

                            '132',
                            12,
                            'test',
                        ];

                    public function jsonSerialize(): mixed
                    {
                        return $this->data;
                    }
                },
                [
                    '132',
                    12,
                    'test',
                ],
            ],
            [
                new ArrayObject([12, 'test 1']),
                [
                    12,
                    'test 1',
                ],
            ],
        ];
    }

    #[DataProvider('providerToArray')]
    public function testToArray($items, $exp): void
    {
        $result = Arr::toArray($items);

        static::assertEquals($exp, $result);
    }


    public function testAccessible(): void
    {
        static::assertTrue(Arr::accessible([]));
        static::assertTrue(Arr::accessible([1, 2]));
        static::assertTrue(Arr::accessible([1, []]));
        static::assertTrue(Arr::accessible(new ArrayObject([12, 'test 1'])));

        static::assertFalse(Arr::accessible(1));
        static::assertFalse(Arr::accessible('test'));
        static::assertFalse(Arr::accessible('0'));
        static::assertFalse(Arr::accessible(null));
        static::assertFalse(Arr::accessible(12.3));
        static::assertFalse(
            Arr::accessible(
                function () {
                }
            )
        );
        static::assertFalse(
            Arr::accessible(
                new class () {
                }
            )
        );
        static::assertFalse(Arr::accessible(new \stdClass()));
    }


    public function testExists(): void
    {
        $array = [
            'key1' => 'val1',
            2      => 'val2',
            0      => 'val0',
            'test' => 'test',
        ];

        static::assertTrue(Arr::exists($array, 'key1'));
        static::assertTrue(Arr::exists($array, 2));
        static::assertTrue(Arr::exists($array, 0));
        static::assertTrue(Arr::exists($array, 'test'));
        static::assertFalse(Arr::exists($array, 'test.key1'));
        static::assertFalse(Arr::exists($array, 'te'));
        static::assertFalse(Arr::exists($array, ''));
        static::assertFalse(Arr::exists($array, 1));


        $array = new ArrayObject($array);

        static::assertTrue(Arr::exists($array, 'key1'));
        static::assertTrue(Arr::exists($array, 2));
        static::assertTrue(Arr::exists($array, 0));
        static::assertTrue(Arr::exists($array, 'test'));
        static::assertFalse(Arr::exists($array, 'test.key1'));
        static::assertFalse(Arr::exists($array, 'te'));
        static::assertFalse(Arr::exists($array, ''));
        static::assertFalse(Arr::exists($array, 1));
    }


    public function testToIndexedArray(): void
    {
        $array = [
            'key1'     => 'val1',
            'test'     => 'test',
            'nested'   => [
                'n1' => 'test1',
                'n2' => 'test2',
            ],
            'indexed1' => [
                1,
                2,
                3,
                4,
            ],
            'indexed2' => [
                'val1',
                'val2',
                'val3',
                'val4',
            ],
        ];

        $res = Arr::toIndexedArray($array);

        $expected = [
            'val1',
            'test',
            [
                'test1',
                'test2',
            ],
            [
                1,
                2,
                3,
                4,
            ],
            [
                'val1',
                'val2',
                'val3',
                'val4',
            ],
        ];

        static::assertEquals($expected, $res);
    }

    public function testToPostgresArray(): void
    {
        // NULL is written as the SQL keyword and an empty string is quoted, so the two are
        // no longer indistinguishable in the literal
        static::assertEquals(
            '{val1,test,NULL,"",NULL}',
            Arr::ToPostgresArray(
                [
                    'key1'     => 'val1',
                    'test'     => 'test',
                    'nested'   => null,
                    'indexed1' => '',
                    'indexed2' => null,
                ]
            )
        );
        static::assertEquals(
            '{val1,test,indexed2}',
            Arr::ToPostgresArray(
                [
                    'val1',
                    'test',
                    'indexed2',
                ]
            )
        );
        static::assertEquals(
            '{1,12,32323}',
            Arr::ToPostgresArray(
                [
                    1,
                    12,
                    32323,
                ]
            )
        );

        static::assertEquals(
            '{1,NULL,0,"",NULL}',
            Arr::ToPostgresArray(
                [
                    1,
                    null,
                    0,
                    '',
                    null,
                ]
            )
        );

        static::assertEquals('{}', Arr::ToPostgresArray([]));
    }

    public function testToPostgresPoint(): void
    {
        static::assertEquals('(123,0.332)', Arr::ToPostgresPoint([123.00, 0.332]));
        static::assertEquals('(123.012,10.332)', Arr::ToPostgresPoint([123.012, 10.332]));

        static::assertNull(Arr::ToPostgresPoint([]));
        static::assertNull(Arr::ToPostgresPoint([1]));
        static::assertNull(Arr::ToPostgresPoint([1, 2, 3]));
    }


    public function testFromPostgresArray(): void
    {
        static::assertEquals(['val1', 'test', 'null', '', 'null'], Arr::fromPostgresArray('{val1,test,null,,null}'));
        static::assertEquals(
            [
                'val1',
                '1',
                '',
                '3',
                'null',
                '',
                'null',
            ],
            Arr::fromPostgresArray('{val1,1,,3,null,,null}')
        );
        static::assertEquals([], Arr::fromPostgresArray('{}'));
    }

    public function testFromPostgresPoint(): void
    {
        static::assertEquals([32.323, 2342342.0], Arr::fromPostgresPoint('(32.323,2342342)'));
        static::assertEquals([12.3223, 0.3223], Arr::fromPostgresPoint('(12.3223,0.3223)'));
        static::assertNull(Arr::fromPostgresPoint('()'));
        static::assertNull(Arr::fromPostgresPoint(null));
        static::assertNull(Arr::fromPostgresPoint(''));
    }

    public static function providerRemoveByValue(): array
    {
        return [
            [
                [
                    0 => 1,
                    2 => 3,
                ],
                1,
                [
                    1,
                    2,
                    3,
                ],
                2,
            ],
            [
                [
                    1 => 'val 21',
                    2 => 'vat',
                    3 => 'test',
                ],
                0,
                [
                    'val 2',
                    'val 21',
                    'vat',
                    'test',
                ],
                'val 2',
            ],
            [
                [
                    1 => 'val 2',
                    2 => 'val 21',
                    3 => 'vat',
                    4 => 'test',
                ],
                0,
                [
                    'val 2',
                    'val 2',
                    'val 21',
                    'vat',
                    'test',
                ],
                'val 2',
            ],
            [
                [
                    'val 2',
                    'val 21',
                    'vat',
                ],
                3,
                [
                    'val 2',
                    'val 21',
                    'vat',
                    null,
                ],
                null,
            ],
            [
                [
                    'val 2',
                    'val 21',
                    'vat',
                    null,
                ],
                null,
                [
                    'val 2',
                    'val 21',
                    'vat',
                    null,
                ],
                1,
            ],
            [
                [
                    'key 1' => 'val 1',
                    'key 2' => 'val 2',
                ],
                'key 4',
                [
                    'key 1' => 'val 1',
                    'key 2' => 'val 2',
                    'key 4' => 'val 4',
                ],
                'val 4',
            ],
            [
                ['a'],
                null,
                ['a'],
                'c',
            ],
            [
                ['a'],
                null,
                ['a'],
                null,
            ],
            [
                ['a'],
                null,
                ['a'],
                '',
            ],
            [
                ['a'],
                null,
                ['a'],
                '1',
            ],
            [
                ['a'],
                null,
                ['a'],
                1,
            ],
            [
                [2],
                null,
                [2],
                1,
            ],
            [
                [],
                null,
                [],
                'c',
            ],
            [
                [],
                null,
                [],
                null,
            ],
        ];
    }

    #[DataProvider('providerRemoveByValue')]
    #[Test]
    public function removeByValue($expArray, $expIdx, $array, $val): void
    {
        $idx = Arr::removeByValue($array, $val);
        static::assertEquals($expArray, $array);
        static::assertEquals($expIdx, $idx);
    }

    public static function providerRemoveByValueAndReindex(): array
    {
        return [
            [
                [
                    1,
                    3,
                ],
                1,
                [
                    1,
                    2,
                    3,
                ],
                2,
            ],
            [
                [
                    'val 21',
                    'vat',
                    'test',
                ],
                0,
                [
                    'val 2',
                    'val 21',
                    'vat',
                    'test',
                ],
                'val 2',
            ],
            [
                [
                    'val 2',
                    'val 21',
                    'vat',
                    'test',
                ],
                0,
                [
                    'val 2',
                    'val 2',
                    'val 21',
                    'vat',
                    'test',
                ],
                'val 2',
            ],
            [
                [
                    'val 2',
                    'val 21',
                    'vat',
                ],
                3,
                [
                    'val 2',
                    'val 21',
                    'vat',
                    null,
                ],
                null,
            ],
            [
                [
                    'val 2',
                    'val 21',
                    'vat',
                    null,
                ],
                null,
                [
                    'val 2',
                    'val 21',
                    'vat',
                    null,
                ],
                1,
            ],
            [
                [
                    'val 1',
                    'val 2',
                ],
                'key 4',
                [
                    'key 1' => 'val 1',
                    'key 2' => 'val 2',
                    'key 4' => 'val 4',
                ],
                'val 4',
            ],

            [
                ['a'],
                null,
                ['a'],
                'c',
            ],
            [
                ['a'],
                null,
                ['a'],
                null,
            ],
            [
                ['a'],
                null,
                ['a'],
                '',
            ],
            [
                ['a'],
                null,
                ['a'],
                '1',
            ],
            [
                ['a'],
                null,
                ['a'],
                1,
            ],
            [
                [2],
                null,
                [2],
                1,
            ],
            [
                [],
                null,
                [],
                'c',
            ],
            [
                [],
                null,
                [],
                null,
            ],
        ];
    }

    #[DataProvider('providerRemoveByValueAndReindex')]
    public function testRemoveByValueAndReindex($expArray, $expIdx, $array, $val): void
    {
        $idx = Arr::removeByValue($array, $val, true);

        static::assertEquals($expArray, $array);
        static::assertEquals($expIdx, $idx);
    }

    /**
     * @return array
     */
    public static function providerGet(): array
    {
        $array = [
            'key'  => [
                'sub1' => 'val1',
                'sub2' => [
                    'val2',
                    'val3',
                ],
                'sub4' => ['sub4sub' => 'val3'],
            ],
            'key2' => 2,
            'key4' => 1,
        ];

        return [
            [
                2,
                $array,
                'key2',
            ],
            [
                1,
                $array,
                'key4',
            ],
            [
                'val1',
                $array,
                'key.sub1',
            ],
            [
                [
                    'val2',
                    'val3',
                ],
                $array,
                'key.sub2',
            ],
            [
                'val3',
                $array,
                'key.sub4.sub4sub',
            ],
            [
                null,
                $array,
                'key.sub3.sub4sub',
            ],
            [
                'val3',
                new ArrayObject($array),
                'key.sub4.sub4sub',
            ],

            [
                $array,
                $array,
                null,
            ],

            [
                null,
                $array,
                'key3',
            ],

            [
                null,
                1,
                '1',
            ],
            [
                null,
                1,
                '2',
            ],
            [
                null,
                null,
                '2',
            ],
            [
                null,
                null,
                null,
            ],
        ];
    }

    #[DataProvider('providerGet')]
    public function testGet($expVal, $array, $key): void
    {
        $val = Arr::get($array, $key);

        static::assertEquals($expVal, $val);

        $val = Arr::get($array, $key, 'test');

        static::assertEquals($expVal ?? 'test', $val);
    }

    public static function providerHas(): array
    {
        $array = [
            'key'  => [
                'sub1' => 'val1',
                'sub2' => [
                    'val2',
                    'val3',
                ],
                'sub4' => ['sub4sub' => 'val3'],
            ],
            'key2' => 2,
            'key4' => 1,
        ];

        return [
            [
                true,
                $array,
                'key2',
            ],
            [
                true,
                $array,
                'key4',
            ],
            [
                false,
                $array,
                'key3',
            ],
            [
                true,
                $array,
                'key.sub1',
            ],
            [
                true,
                $array,
                'key.sub2',
            ],
            [
                false,
                $array,
                'key.sub12',
            ],
            [
                true,
                $array,
                'key.sub4.sub4sub',
            ],
            [
                false,
                $array,
                'key.sub3.sub4sub',
            ],
        ];
    }

    #[DataProvider('providerHas')]
    public function testHas($expVal, $array, $key): void
    {
        static::assertEquals($expVal, Arr::has($array, $key));
    }

    public static function providerSet(): array
    {
        $array = [];

        return [
            [
                2,
                $array,
                'key2',
            ],
            [
                1,
                $array,
                'key4',
            ],
            [
                'val1',
                $array,
                'key.sub1',
            ],
            [
                [
                    'val2',
                    'val3',
                ],
                $array,
                'key.sub2',
            ],
            [
                'val3',
                $array,
                'key.sub4.sub4sub',
            ],
            [
                null,
                $array,
                'key.sub3.sub4sub',
            ],
            [
                'val3',
                new ArrayObject($array),
                'key.sub4.sub4sub',
            ],
            [
                null,
                $array,
                'key3',
            ],
        ];
    }

    #[DataProvider('providerSet')]
    public function testSet($expVal, $array, $key): void
    {
        Arr::set($array, $key, $expVal);

        static::assertEquals($expVal, Arr::get($array, $key));
    }

    public function testSet2(): void
    {
        $array = [];
        static::assertEquals(['' => 1], Arr::set($array, '', 1));
    }

    public function testSetWithDivider(): void
    {
        $array  = ['key' => ['sub2' => 1]];
        $expVal = 121;
        Arr::set($array, 'key/sub3/sub4sub', $expVal, '/');

        static::assertEquals(['key' => ['sub2' => 1, 'sub3' => ['sub4sub' => 121]]], $array);
    }

    public static function providerRemove(): array
    {
        $array = [
            'key'  => [
                'sub1' => 'val1',
                'sub2' => [
                    'val2',
                    'val3',
                ],
                'sub4' => ['sub4sub' => 'val3'],
            ],
            'key2' => 2,
            'key4' => 1,
        ];

        return [
            [
                $array,
                'key2',
            ],
            [
                $array,
                'key4',
            ],
            [
                $array,
                'key.sub1',
            ],
            [
                $array,
                'key.sub2',
            ],
            [
                $array,
                'test',
            ],
            [
                $array,
                'key.sub4.sub4sub',
            ],
            [
                $array,
                'key.sub3.sub4sub',
            ],
            [
                new ArrayObject($array),
                'key.sub4.sub4sub',
            ],
        ];
    }

    #[DataProvider('providerRemove')]
    public function testRemove($array, $key): void
    {
        Arr::remove($array, $key);

        static::assertNull(Arr::get($array, $key));
    }

    public function testRemove2(): void
    {
        $array = [
            'key2' => 2,
            'key4' => 1,
        ];
        Arr::remove($array, []);

        static::assertEquals($array, Arr::get($array, null));
    }

    public static function dataReplaceByTemplate(): array
    {
        return [
            [
                ['text {{%TOKEN%}} value'],
                ['{{%TOKEN%}}' => 'token'],
                ['text token value'],
            ],
            [
                [
                    'key'   => '{{%KEY%}}',
                    'token' => '{{%TOKEN%}}',
                ],
                [
                    '{{%KEY%}}'   => 'vKey',
                    '{{%TOKEN%}}' => 'vToken',
                ],
                [
                    'key'   => 'vKey',
                    'token' => 'vToken',
                ],
            ],
            [
                [
                    'key'   => '{{%KEY%}}',
                    'token' => '{{%TOKEN%}}',
                ],
                ['{{%KEY%}}' => 'vKey'],
                [
                    'key'   => 'vKey',
                    'token' => '{{%TOKEN%}}',
                ],
            ],
            [
                [
                    'key'   => '{{%KEY%}}',
                    'token' => '{{%TOKEN%}}',
                ],
                ['{{%KEY%}}' => ''],
                [
                    'key'   => '',
                    'token' => '{{%TOKEN%}}',
                ],
            ],
            [
                [
                    'key'   => '{{%KEY%}}',
                    'token' => '{{%TOKEN%}}',
                ],
                ['{{%KEY%}}' => null],
                [
                    'key'   => '',
                    'token' => '{{%TOKEN%}}',
                ],
            ],
            [
                [
                    'step1' => [
                        'key'   => '{{%KEY%}}',
                        'token' => '{{%TOKEN%}}',
                    ],
                    'step2' => [
                        'subStep2' => [
                            'token' => '{{%TOKEN%}}',
                            'key'   => '{{%KEY%}}',
                        ],
                    ],
                    'step3' => ['val' => '{{%VALUE%}}'],
                ],
                [
                    '{{%KEY%}}'   => 'vKey',
                    '{{%TOKEN%}}' => 'vToken',
                    '{{%VALUE%}}' => 12,
                ],
                [
                    'step1' => [
                        'key'   => 'vKey',
                        'token' => 'vToken',
                    ],
                    'step2' => [
                        'subStep2' => [
                            'token' => 'vToken',
                            'key'   => 'vKey',
                        ],
                    ],
                    'step3' => ['val' => '12'],
                ],
            ],
            [
                ['sdasdas'],
                [
                    '{{%KEY%}}'   => 'key',
                    '{{%TOKEN%}}' => 'token',
                ],
                ['sdasdas'],
            ],
            [
                ['sdaas'],
                [],
                ['sdaas'],
            ],
        ];
    }

    #[DataProvider('dataReplaceByTemplate')]
    public function testReplaceByTemplate(array $array, array $replace, array $exp): void
    {
        $res = Arr::replaceByTemplate($array, $replace);

        //        var_dump($res);
        //        var_dump($exp);
        //        static::assertEquals($exp, $res);
        static::assertJsonStringEqualsJsonString(\json_encode($exp), \json_encode($res));
        //        static::assertEquals($exp, $res);
    }

    #[Test]
    public function collapse(): void
    {
        $list = [
            new ArrayCollection([1, 2, 3]),
            4,
            5,
            6,
            [
                7,
                8,
                9,
            ],
        ];

        self::assertEquals([1, 2, 3, 7, 8, 9], Arr::collapse($list));
    }

    #[Test]
    public function prepend(): void
    {
        $list = [
            1,
            2,
            3,
        ];
        self::assertEquals([5, 1, 2, 3], Arr::prepend($list, 5));

        $list = [
            'One' => 1,
            'Two' => 2,
        ];
        self::assertEquals(['Five' => 5, 'One' => 1, 'Two' => 2], Arr::prepend($list, 5, 'Five'));
    }

    #[Test]
    public function toPostgresArrayKeepsPlainValuesUnquoted(): void
    {
        self::assertSame('{}', Arr::toPostgresArray([]));
        self::assertSame(
            '{a,b}',
            Arr::toPostgresArray(
                [
                    'a',
                    'b',
                ]
            )
        );
        self::assertSame(
            '{1,2.5,true,false}',
            Arr::toPostgresArray(
                [
                    1,
                    2.5,
                    true,
                    false,
                ]
            )
        );
        // string keys are dropped
        self::assertSame(
            '{a,b}',
            Arr::toPostgresArray(
                [
                    'first'  => 'a',
                    'second' => 'b',
                ]
            )
        );
    }

    #[Test]
    public function toPostgresArrayQuotesWhenRequired(): void
    {
        // a comma inside an element must not split it into two elements
        self::assertSame(
            '{"a,b",c}',
            Arr::toPostgresArray(
                [
                    'a,b',
                    'c',
                ]
            )
        );
        self::assertSame('{"a b"}', Arr::toPostgresArray(['a b']));
        self::assertSame('{""}', Arr::toPostgresArray(['']));
        self::assertSame('{"{brace}"}', Arr::toPostgresArray(['{brace}']));

        // the word NULL as a string is quoted, otherwise Postgres reads it back as SQL NULL
        self::assertSame(
            '{"NULL","null"}',
            Arr::toPostgresArray(
                [
                    'NULL',
                    'null',
                ]
            )
        );
    }

    #[Test]
    public function toPostgresArrayEscapesQuotesAndBackslashes(): void
    {
        self::assertSame('{"he said \\"hi\\""}', Arr::toPostgresArray(['he said "hi"']));
        self::assertSame('{"back\\\\slash"}', Arr::toPostgresArray(['back\\slash']));
    }

    #[Test]
    public function toPostgresArrayWritesNullAndNestedArrays(): void
    {
        self::assertSame(
            '{NULL,x}',
            Arr::toPostgresArray(
                [
                    null,
                    'x',
                ]
            )
        );
        self::assertSame(
            '{{a,b},{c}}',
            Arr::toPostgresArray(
                [
                    [
                        'a',
                        'b',
                    ],
                    ['c'],
                ]
            )
        );
    }

    #[Test]
    public function postgresArrayRoundTrip(): void
    {
        $cases = [
            [
                'a',
                'b',
            ],
            [
                'a,b',
                'c',
            ],
            ['he said "hi"'],
            [''],
            [
                'NULL',
                'null',
            ],
            ['a b'],
            ['back\\slash'],
            ['{brace}'],
            [],
            [
                [
                    'a',
                    'b',
                ],
                ['c'],
            ],
        ];

        foreach ($cases as $case) {
            self::assertSame(
                $case,
                Arr::fromPostgresArray(Arr::toPostgresArray($case)),
                'round trip failed for ' . var_export($case, true)
            );
        }
    }

    #[Test]
    public function fromPostgresArrayKeepsQuotedEmptyString(): void
    {
        self::assertSame([''], Arr::fromPostgresArray('{""}'));
        self::assertSame([], Arr::fromPostgresArray('{}'));
    }

    #[Test]
    public function fromPostgresPointRejectsMalformedInput(): void
    {
        $malformed = [
            'garbage',
            '(1,2,3)',
            '(1,)',
            '1,2',
            '(a,b)',
            '(',
            '(1;2)',
        ];

        foreach ($malformed as $value) {
            self::assertNull(Arr::fromPostgresPoint($value), "expected null for '$value'");
        }
    }

    #[Test]
    public function fromPostgresPointAcceptsSpacesAndSigns(): void
    {
        self::assertSame(
            [
                1.0,
                2.0,
            ],
            Arr::fromPostgresPoint('( 1 , 2 )')
        );
        self::assertSame(
            [
                -1.5,
                2.0,
            ],
            Arr::fromPostgresPoint('(-1.5,+2)')
        );
        self::assertSame(
            [
                1000.0,
                2.0,
            ],
            Arr::fromPostgresPoint('(1e3,2)')
        );
    }

    #[Test]
    public function mergeAppendsWhenIntKeyHoldsNull(): void
    {
        self::assertSame(
            [
                null,
                'x',
            ],
            Arr::merge([0 => null], [0 => 'x'])
        );
    }

    #[Test]
    public function fillKeysByValuesMatchesPositionally(): void
    {
        self::assertSame(
            [
                'a' => 'x',
                'b' => 'y',
            ],
            Arr::fillKeysByValues(
                [
                    'k1' => 'a',
                    'k2' => 'b',
                ],
                [
                    'x',
                    'y',
                ]
            )
        );

        // a missing value still becomes null
        self::assertSame(
            [
                'a' => 'x',
                'b' => null,
            ],
            Arr::fillKeysByValues(
                [
                    'a',
                    'b',
                ],
                ['x']
            )
        );
    }

    #[Test]
    public function setReturnsTheWholeArray(): void
    {
        $array = [];

        self::assertSame(['a' => ['b' => 1]], Arr::set($array, 'a.b', 1));
        self::assertSame(['a' => ['b' => 1]], $array);
    }

    #[Test]
    public function removeHonoursCustomSeparator(): void
    {
        $array = [
            'key' => [
                'sub'  => 1,
                'keep' => 2,
            ],
        ];

        Arr::remove($array, 'key/sub', '/');

        self::assertSame(['key' => ['keep' => 2]], $array);
    }

    #[Test]
    public function randomThrowsPackageException(): void
    {
        $this->expectException(\Php\Support\Exceptions\InvalidArgumentException::class);
        Arr::random([1, 2], 5);
    }

    #[Test]
    public function onlyAndExcept(): void
    {
        $source = [
            'a' => 1,
            'b' => 2,
            'c' => 3,
        ];

        self::assertSame(['a' => 1, 'c' => 3], Arr::only($source, ['a', 'c']));
        self::assertSame(['b' => 2], Arr::only($source, 'b'));
        self::assertSame([], Arr::only($source, 'missing'));

        self::assertSame(['a' => 1, 'c' => 3], Arr::except($source, 'b'));
        self::assertSame(['a' => 1], Arr::except($source, ['b', 'c']));
        self::assertSame($source, Arr::except($source, []));
    }

    #[Test]
    public function pluck(): void
    {
        $people = [
            [
                'id'   => 1,
                'name' => 'a',
            ],
            [
                'id'   => 2,
                'name' => 'b',
            ],
        ];

        self::assertSame(['a', 'b'], Arr::pluck($people, 'name'));
        self::assertSame([1 => 'a', 2 => 'b'], Arr::pluck($people, 'name', 'id'));
        self::assertSame([1, 2], Arr::pluck([1, 2], null));
        self::assertSame([null, null], Arr::pluck($people, 'missing'));
    }

    #[Test]
    public function firstAndLast(): void
    {
        self::assertSame(1, Arr::first([1, 2, 3]));
        self::assertSame(2, Arr::first([1, 2, 3], static fn($v) => $v > 1));
        self::assertSame('def', Arr::first([], null, 'def'));
        self::assertSame('def', Arr::first([1, 2], static fn($v) => $v > 5, 'def'));

        self::assertSame(3, Arr::last([1, 2, 3]));
        self::assertSame(2, Arr::last([1, 2, 3], static fn($v) => $v < 3));
        self::assertSame('def', Arr::last([], null, 'def'));
    }

    #[Test]
    public function flattenAndWrap(): void
    {
        self::assertSame([1, 2, 3, 4], Arr::flatten([1, [2, [3, [4]]]]));
        self::assertSame([1, 2, [3]], Arr::flatten([1, [2, [3]]], 1));
        self::assertSame([], Arr::flatten([]));

        self::assertSame(['x'], Arr::wrap('x'));
        self::assertSame([], Arr::wrap(null));
        self::assertSame([1], Arr::wrap([1]));
    }

    #[Test]
    public function dotAndUndotAreInverse(): void
    {
        $nested = [
            'a' => [
                'b' => 1,
                'c' => ['d' => 2],
            ],
            'e' => 3,
        ];
        $dotted = [
            'a.b'   => 1,
            'a.c.d' => 2,
            'e'     => 3,
        ];

        self::assertSame($dotted, Arr::dot($nested));
        self::assertSame($nested, Arr::undot($dotted));
        self::assertSame($nested, Arr::undot(Arr::dot($nested)));

        self::assertSame(['a/b' => 1], Arr::dot(['a' => ['b' => 1]], '', '/'));
        self::assertSame(['a' => ['b' => 1]], Arr::undot(['a/b' => 1], '/'));
    }

    #[Test]
    public function keyByAndWhere(): void
    {
        $people = [
            [
                'id'   => 1,
                'name' => 'a',
            ],
            [
                'id'   => 2,
                'name' => 'b',
            ],
        ];

        self::assertSame([1, 2], array_keys(Arr::keyBy($people, 'id')));
        self::assertSame(['k1', 'k2'], array_keys(Arr::keyBy($people, static fn($p) => 'k' . $p['id'])));

        self::assertSame(['a' => 1], Arr::where(['a' => 1, 'b' => 2], static fn($v, $k) => $k === 'a'));
    }

    #[Test]
    public function isAssocAndIsList(): void
    {
        self::assertTrue(Arr::isAssoc(['a' => 1]));
        self::assertFalse(Arr::isAssoc([1, 2]));
        self::assertTrue(Arr::isList([1, 2]));
        self::assertFalse(Arr::isList(['a' => 1]));
        self::assertTrue(Arr::isList([]));
    }

    #[Test]
    public function removeByValueStrictComparison(): void
    {
        // loose by default, kept for backward compatibility
        $loose = [
            '1',
            '2',
        ];
        self::assertSame(0, Arr::removeByValue($loose, 1));
        self::assertSame([1 => '2'], $loose);

        $strict = [
            '1',
            '2',
        ];
        self::assertNull(Arr::removeByValue($strict, 1, false, true));
        self::assertSame(['1', '2'], $strict);

        $exact = [
            1,
            2,
        ];
        self::assertSame(0, Arr::removeByValue($exact, 1, false, true));
    }

    #[Test]
    public function sortRecursive(): void
    {
        self::assertSame([1, 3, [2, 9]], Arr::sortRecursive([3, 1, [9, 2]]));
        self::assertSame(
            [
                'a' => [
                    'c' => 2,
                    'd' => 1,
                ],
                'b' => 1,
            ],
            Arr::sortRecursive(['b' => 1, 'a' => ['d' => 1, 'c' => 2]])
        );
        self::assertSame([3, 2, 1], Arr::sortRecursive([1, 3, 2], SORT_REGULAR, true));
        self::assertSame([], Arr::sortRecursive([]));
    }

    #[Test]
    public function divideAndCrossJoin(): void
    {
        self::assertSame([['a', 'b'], [1, 2]], Arr::divide(['a' => 1, 'b' => 2]));
        self::assertSame([[], []], Arr::divide([]));

        self::assertSame(
            [
                [
                    1,
                    'a',
                ],
                [
                    1,
                    'b',
                ],
                [
                    2,
                    'a',
                ],
                [
                    2,
                    'b',
                ],
            ],
            Arr::crossJoin([1, 2], ['a', 'b'])
        );
        self::assertCount(8, Arr::crossJoin([1, 2], [3, 4], [5, 6]));
        self::assertSame([[]], Arr::crossJoin());
    }

    #[Test]
    public function shufflePreservesTheElements(): void
    {
        $source   = [
            1,
            2,
            3,
            4,
            5,
        ];
        $shuffled = Arr::shuffle($source);

        self::assertCount(5, $shuffled);
        self::assertTrue(array_is_list($shuffled), 'keys are not preserved');

        sort($shuffled);
        self::assertSame($source, $shuffled);
        self::assertSame([], Arr::shuffle([]));
    }

    #[Test]
    public function whereNotNullKeepsFalsyValues(): void
    {
        self::assertSame(
            [
                'a' => 1,
                'c' => 0,
                'd' => '',
            ],
            Arr::whereNotNull(['a' => 1, 'b' => null, 'c' => 0, 'd' => ''])
        );
    }

    #[Test]
    public function dataToArrayWalksAPlainTraversable(): void
    {
        $iterator = new class implements \IteratorAggregate {
            public function getIterator(): \Traversable
            {
                yield 'a' => 1;
                yield 'b' => ['c' => 2];
            }
        };

        self::assertSame(['a' => 1, 'b' => ['c' => 2]], Arr::dataToArray($iterator));
        self::assertSame('scalar', Arr::dataToArray('scalar'));
    }

    #[Test]
    public function fromPostgresArrayRejectsInputWithoutTheOpeningBrace(): void
    {
        self::assertSame([], Arr::fromPostgresArray('no-brace'));
        self::assertSame([], Arr::fromPostgresArray(null));
        self::assertSame([], Arr::fromPostgresArray(''));
    }

    #[Test]
    public function replaceByTemplateLeavesNonStringsAlone(): void
    {
        self::assertSame(
            [
                'a' => 'X',
                'n' => 5,
                'b' => true,
            ],
            Arr::replaceByTemplate(['a' => 'A', 'n' => 5, 'b' => true], ['A' => 'X'])
        );
    }

    #[Test]
    public function mapReceivesValueAndKey(): void
    {
        self::assertSame(
            [
                'a' => 'a1',
                'b' => 'b2',
            ],
            Arr::map(['a' => 1, 'b' => 2], static fn($value, $key) => $key . $value)
        );
        self::assertSame([], Arr::map([], static fn($value) => $value));
    }

    #[Test]
    public function dataToArrayWalksAPlainIterableObject(): void
    {
        // an object that is iterable but neither Arrayable, Jsonable nor Traversable-backed
        $object = new class implements \Iterator {
            /** @var array<string, mixed> */
            private array $items = [
                'a' => 1,
                'b' => 2,
            ];

            public function current(): mixed
            {
                return current($this->items);
            }

            public function next(): void
            {
                next($this->items);
            }

            public function key(): mixed
            {
                return key($this->items);
            }

            public function valid(): bool
            {
                return key($this->items) !== null;
            }

            public function rewind(): void
            {
                reset($this->items);
            }
        };

        self::assertSame(['a' => 1, 'b' => 2], Arr::dataToArray($object));
    }

    #[Test]
    public function mergeAddsAnUnseenIntegerKey(): void
    {
        self::assertSame([5 => 'x'], Arr::merge([], [5 => 'x']));
    }

    #[Test]
    public function fromPostgresArrayReadsFloats(): void
    {
        self::assertSame([1.5, 2.25], Arr::fromPostgresArray('{1.5,2.25}'));
    }

    #[Test]
    public function duplicates(): void
    {
        self::assertSame([2 => 'a'], Arr::duplicates(['a', 'b', 'a']));
        self::assertSame([], Arr::duplicates(['a', 'b']));
    }

    #[Test]
    public function randomReturnsAnEmptyArrayForZero(): void
    {
        self::assertSame([], Arr::random([1, 2, 3], 0));
    }

    #[Test]
    public function dataToArrayKeepsPublicPropertiesOfAPlainObject(): void
    {
        // this used to return [], and Json::encode() inherited it: any stdClass became "[]"
        $object    = new \stdClass();
        $object->a = 1;
        $object->b = ['c' => 2];

        self::assertSame(['a' => 1, 'b' => ['c' => 2]], Arr::dataToArray($object));

        $nested        = new \stdClass();
        $nested->inner = $object;
        self::assertSame(['inner' => ['a' => 1, 'b' => ['c' => 2]]], Arr::dataToArray($nested));

        $visibility = new class {
            public int $shown     = 1;
            protected int $hidden = 2;
            private int $secret   = 3; // @phpstan-ignore property.onlyWritten
        };
        self::assertSame(['shown' => 1], Arr::dataToArray($visibility), 'only public properties');

        self::assertSame([], Arr::dataToArray(new \stdClass()));
    }

    #[Test]
    public function randomCanPreserveKeys(): void
    {
        $source = [
            'a' => 1,
            'b' => 2,
            'c' => 3,
        ];
        $picked = Arr::random($source, 2, true);

        self::assertCount(2, $picked);
        foreach ($picked as $key => $value) {
            self::assertSame($source[$key], $value);
        }
    }

    #[Test]
    public function removeLooksUpEveryKeyFromTheTop(): void
    {
        // after a nested key the lookup stayed inside that branch: 'z' used to remove 'x.z'
        $array = [
            'x' => [
                'y' => 1,
                'z' => 2,
            ],
            'z' => 3,
        ];

        Arr::remove($array, ['x.y', 'z']);

        self::assertSame(['x' => ['z' => 2]], $array);
    }

    #[Test]
    public function hasAcceptsIntegerKeys(): void
    {
        self::assertTrue(Arr::has(['a'], [0]));
        self::assertFalse(Arr::has(['a'], [5]));
    }

    #[Test]
    public function keyByTreatsAStringAsAFieldEvenWhenAFunctionHasThatName(): void
    {
        // is_callable('date') is true, so these used to call date() and key() with the row
        self::assertSame(['d1'], array_keys(Arr::keyBy([['date' => 'd1']], 'date')));
        self::assertSame(['k1'], array_keys(Arr::keyBy([['key' => 'k1']], 'key')));
        self::assertSame(['v1'], array_keys(Arr::keyBy([['value' => 'v1']], 'value')));
    }

    /**
     * @return array<string, array{mixed, int|string}>
     */
    public static function providerFieldAsKey(): array
    {
        return [
            'null'        => [
                null,
                '',
            ],
            'true'        => [
                true,
                1,
            ],
            'whole float' => [
                2.0,
                2,
            ],
            'fraction'    => [
                1.9,
                '1.9',
            ],
            'backed enum' => [
                StringsEnum::SHORT,
                'short',
            ],
            'int enum'    => [
                IntEnum::TWO,
                2,
            ],
            'pure enum'   => [
                PureEnum::First,
                'First',
            ],
            'stringable'  => [
                new StringableValue('s'),
                's',
            ],
        ];
    }

    #[DataProvider('providerFieldAsKey')]
    #[Test]
    public function anyFieldValueCanBecomeAKey(mixed $value, int|string $expected): void
    {
        $rows = [
            [
                'k' => $value,
                'v' => 'x',
            ],
        ];

        self::assertSame([$expected => 'x'], Arr::pluck($rows, 'v', 'k'));
        self::assertSame([$expected], array_keys(Arr::keyBy($rows, 'k')));
    }

    #[Test]
    public function aValueThatCannotBeAKeyIsRejected(): void
    {
        $this->expectException(InvalidParamException::class);

        Arr::keyBy([['k' => ['nested']]], 'k');
    }

    #[Test]
    public function prependAcceptsANullKey(): void
    {
        self::assertSame(['' => 'b', 0 => 'a'], Arr::prepend(['a'], 'b', null));
    }

    #[Test]
    public function flattenByZeroLevelsLeavesTheNestingAlone(): void
    {
        self::assertSame([1, [2, [3]]], Arr::flatten(['a' => 1, 'b' => [2, [3]]], 0));
        self::assertSame([1, 2, [3]], Arr::flatten([1, [2, [3]]], 1.0));
    }

    #[Test]
    public function readingHelpersDoNotWriteThroughReferences(): void
    {
        // `foreach ($rows as &$row)` leaves the last element a reference, and a by-reference loop
        // inside a helper then wrote its result into the caller's array
        $source = [
            'object' => new ArrayCollection([1]),
            'list'   => [
                'b' => 3,
                'a' => [
                    2,
                    1,
                ],
            ],
        ];
        $data   = $source;
        foreach ($data as &$slot) {
            $keep[] = &$slot;
        }
        unset($slot);

        Arr::dataToArray($data);
        Arr::toIndexedArray($data);
        Arr::sortRecursive(['x' => &$data['list']]);

        self::assertSame($source, $data);
    }

    #[Test]
    public function dataToArrayConvertsEnumsToTheirValue(): void
    {
        self::assertSame(
            [
                'string' => 'short',
                'int'    => 2,
                'pure'   => 'First',
            ],
            Arr::dataToArray(
                [
                    'string' => StringsEnum::SHORT,
                    'int'    => IntEnum::TWO,
                    'pure'   => PureEnum::First,
                ]
            )
        );
    }

    #[Test]
    public function dataToArrayKeepsDates(): void
    {
        self::assertSame(
            [
                'date'          => '2026-01-02 03:04:05.000000',
                'timezone_type' => 3,
                'timezone'      => 'UTC',
            ],
            Arr::dataToArray(new \DateTimeImmutable('2026-01-02 03:04:05', new \DateTimeZone('UTC')))
        );
    }

    #[Test]
    public function dataToArrayRejectsACycleInsteadOfExhaustingTheMemory(): void
    {
        $parent        = new \stdClass();
        $child         = new \stdClass();
        $parent->child = $child;
        $child->parent = $parent;

        $this->expectException(InvalidValueException::class);

        Arr::dataToArray($parent);
    }

    #[Test]
    public function dataToArrayAllowsTheSameObjectTwice(): void
    {
        $shared    = new \stdClass();
        $shared->a = 1;

        self::assertSame([['a' => 1], ['a' => 1]], Arr::dataToArray([$shared, $shared]));
    }

    #[Test]
    public function postgresArrayKeepsApostrophes(): void
    {
        // PostgreSQL quotes with `"` only, and the parser took an apostrophe for an opening quote
        self::assertSame(["it's", 'ok'], Arr::fromPostgresArray("{it's,ok}"));
        self::assertSame(["'tis", "that'"], Arr::fromPostgresArray("{'tis,that'}"));
        self::assertSame(["rock'n'roll"], Arr::fromPostgresArray("{rock'n'roll}"));

        foreach ([["it's", 'ok'], ["'quoted'"], ["'"], ["''", "a'"], ["'a, b'"]] as $case) {
            self::assertSame($case, Arr::fromPostgresArray(Arr::toPostgresArray($case)));
        }
    }

    #[Test]
    public function postgresArrayKeepsIntegersIntact(): void
    {
        self::assertSame([-5, 0, 12], Arr::fromPostgresArray('{-5,0,12}'));
        self::assertSame(
            [
                PHP_INT_MIN,
                PHP_INT_MAX,
            ],
            Arr::fromPostgresArray('{' . PHP_INT_MIN . ',' . PHP_INT_MAX . '}')
        );

        // these used to come back as PHP_INT_MAX and as 7
        self::assertSame(['99999999999999999999', '007'], Arr::fromPostgresArray('{99999999999999999999,007}'));
        self::assertSame([1.5, -0.25, 1000.0], Arr::fromPostgresArray('{1.5,-0.25,1e3}'));
    }

    #[Test]
    public function postgresFloatsAreWrittenWithoutRounding(): void
    {
        $floats = [
            123456789012.345,
            0.1 + 0.2,
            1 / 3,
            1.0e25,
            -2.5e-10,
        ];

        foreach ($floats as $float) {
            self::assertSame($float, (float)trim(Arr::toPostgresArray([$float]), '{}'));
        }

        self::assertSame('{1,0.1,1.0E+25}', Arr::toPostgresArray([1.0, 0.1, 1.0e25]));
        self::assertSame('(37.61729990000001,1)', Arr::toPostgresPoint([37.61729990000001, 1.0]));
    }

    #[Test]
    public function postgresPointIgnoresTheKeys(): void
    {
        self::assertSame('(1.5,2)', Arr::toPostgresPoint(['x' => 1.5, 'y' => 2]));
    }

    #[Test]
    public function postgresArrayWritesEnums(): void
    {
        self::assertSame('{short,2,First}', Arr::toPostgresArray([StringsEnum::SHORT, IntEnum::TWO, PureEnum::First]));
    }

    #[Test]
    public function customBracesApplyToNestedArrays(): void
    {
        self::assertSame([[1, 2], [3]], Arr::fromPostgresArrayWithBraces('[[1,2],[3]]', braces: ['[', ']']));
    }

    #[Test]
    public function dataToArrayDoesNotTakeAReusedObjectIdForACycle(): void
    {
        // jsonSerialize() returns a temporary: once it is freed, PHP gives its id to the next one
        $node = static fn(mixed $child) => new class ($child) implements \JsonSerializable {
            public function __construct(private readonly mixed $child)
            {
            }

            public function jsonSerialize(): object
            {
                return (object)['child' => $this->child];
            }
        };

        self::assertSame(
            [
                'child' => [
                    ['child' => ['child' => 1]],
                    ['child' => 2],
                ],
            ],
            Arr::dataToArray($node([$node($node(1)), $node(2)]))
        );
    }

    #[Test]
    public function dataToArrayOfADateSubclassKeepsItsPrivateFieldsPrivate(): void
    {
        $date = new class ('2026-01-02 UTC') extends \DateTimeImmutable {
            public int $shown     = 1;
            protected int $hidden = 2;
        };

        self::assertSame(['shown', 'date', 'timezone_type', 'timezone'], array_keys((array)Arr::dataToArray($date)));
    }

    #[Test]
    public function aTraversableWithRepeatedKeysLosesNothing(): void
    {
        $generator = static function (): \Generator {
            yield 1;
            yield from [
                2,
                3,
            ];
            yield 'k' => 4;
            yield 'k' => 5;
        };

        self::assertSame([1, 2, 3, 'k' => 5], Arr::toArray($generator()));
        self::assertSame([1, 2, 3, 'k' => 5], Arr::dataToArray($generator()));
    }

    #[Test]
    public function closeFloatsStayApartAsKeys(): void
    {
        self::assertSame(
            [
                '1234567890.12345',
                '1234567890.12346',
            ],
            array_keys(Arr::keyBy([['k' => 1234567890.12345], ['k' => 1234567890.12346]], 'k'))
        );
    }

    #[Test]
    public function nanIsWrittenWithoutAWarning(): void
    {
        self::assertSame('{NaN,INF,-INF}', Arr::toPostgresArray([NAN, INF, -INF]));
        self::assertSame(['NaN'], array_keys(Arr::keyBy([['k' => NAN]], 'k')));
    }

    #[Test]
    public function removeAcceptsAnAbsentIntegerKey(): void
    {
        $array = [
            'a',
            'b',
        ];

        Arr::remove($array, [5, 0]);

        self::assertSame([1 => 'b'], $array);
    }

    #[Test]
    public function setAndRemoveGoIntoANestedArrayAccess(): void
    {
        // get() and has() always could; set() used to replace the object with an array
        $collection = new ArrayCollection(['b' => 1, 'deep' => ['x' => 1, 'y' => 2]]);
        $array      = ['a' => $collection];

        Arr::set($array, 'a.c', 5);
        Arr::set($array, 'a.deep.z', 3);
        Arr::remove($array, ['a.b', 'a.deep.x']);

        self::assertSame($collection, $array['a']);
        self::assertSame(['deep' => ['y' => 2, 'z' => 3], 'c' => 5], $collection->all());
    }

    #[Test]
    public function removeOfAnAbsentPathDoesNotTouchANestedObject(): void
    {
        $readOnly = new class (['b' => ['c' => 1]]) extends \ArrayObject {
            public function offsetSet(mixed $key, mixed $value): void
            {
                throw new \LogicException('read-only');
            }

            public function offsetUnset(mixed $key): void
            {
                throw new \LogicException('read-only');
            }
        };

        $array = [
            'a' => $readOnly,
            'z' => 1,
        ];

        Arr::remove($array, ['a.zz', 'a.b.zz', 'a.b.c.d', 'z']);

        self::assertSame(['a' => $readOnly], $array);

        $this->expectException(\LogicException::class);
        Arr::remove($array, 'a.b.c');
    }

    #[Test]
    public function removeFindsANullInsideANestedObject(): void
    {
        // isset() is false for it, while has() goes by offsetExists() and finds the key
        $array = ['u' => new \ArrayObject(['nick' => null, 'id' => 1])];

        self::assertTrue(Arr::has($array, 'u.nick'));
        Arr::remove($array, 'u.nick');
        self::assertFalse(Arr::has($array, 'u.nick'));
        self::assertTrue(Arr::has($array, 'u.id'));
    }

    #[Test]
    public function anEnumWithItsOwnArrayFormKeepsIt(): void
    {
        $expected = [
            'id'    => 'draft',
            'label' => 'A draft',
        ];

        self::assertSame(['s' => $expected], Arr::dataToArray(['s' => ArrayableEnum::Draft]));
        self::assertSame('{{draft,"A draft"}}', Arr::toPostgresArray([ArrayableEnum::Draft]));
    }

    #[Test]
    public function customBracesStillAllowSingleQuotes(): void
    {
        $end = null;

        self::assertSame(
            [
                'a',
                'b,c',
                "it's",
                ['d]'],
            ],
            Arr::fromPostgresArrayWithBraces("['a','b,c',\"it's\",['d]']]", 0, $end, ['[', ']'])
        );
    }

    #[Test]
    public function dataToArrayDetectsAnArrayThatContainsItself(): void
    {
        $shared = ['v' => 1];
        $twice  = [
            'a' => &$shared,
            'b' => &$shared,
        ];

        self::assertSame(['a' => ['v' => 1], 'b' => ['v' => 1]], Arr::dataToArray($twice));

        $cycle         = ['x' => 1];
        $cycle['self'] = &$cycle;

        $this->expectException(RecursionException::class);
        Arr::dataToArray($cycle);
    }

    #[Test]
    public function aFieldNameWithADotIsFoundByItsExactKey(): void
    {
        $rows = [
            [
                'a.b' => 2,
                'n'   => 'x',
            ],
            [
                'a.b' => 1,
                'n'   => 'y',
            ],
        ];

        self::assertSame([2, 1], array_keys(Arr::keyBy($rows, 'a.b')));
        self::assertSame([2, 1], Arr::pluck($rows, 'a.b'));
        self::assertSame([2 => 'x', 1 => 'y'], Arr::pluck($rows, 'n', 'a.b'));
        self::assertSame(
            [
                'y',
                'x',
            ],
            (new ArrayCollection($rows))->sortBy([['a.b', 'asc']])->pluck('n')->all()
        );
    }

    #[Test]
    public function fillKeysByValuesKeepsKeysApart(): void
    {
        self::assertSame(
            [
                ''      => 'a',
                '1.2'   => 'b',
                '1.9'   => 'c',
                'First' => 'd',
            ],
            Arr::fillKeysByValues([null, 1.2, 1.9, PureEnum::First], ['a', 'b', 'c', 'd'])
        );
    }

    #[Test]
    public function duplicatesOfEnums(): void
    {
        self::assertSame(
            [1 => PureEnum::First],
            Arr::duplicates([PureEnum::First, PureEnum::First, PureEnum::Second, 'First'])
        );
    }

    #[Test]
    public function mergeDoesNotTouchElementsThatAreReferences(): void
    {
        $source = [
            'x' => ['y' => 1],
            'z' => ['q' => 1],
        ];

        foreach ($source as &$branch) {
            // the last element stays a reference after the loop
        }

        $merged = Arr::merge($source, ['z' => ['q' => 2]]);

        self::assertSame(['x' => ['y' => 1], 'z' => ['q' => 2]], $merged);
        self::assertSame(['x' => ['y' => 1], 'z' => ['q' => 1]], $source);

        $merged = Arr::merge($source, ['z' => ['q' => 3]], false);

        self::assertSame(['x' => ['y' => 1], 'z' => ['q' => 3]], $merged);
        self::assertSame(['x' => ['y' => 1], 'z' => ['q' => 1]], $source);
    }

    #[Test]
    public function setWritesToTheKeyGetReads(): void
    {
        $array = [
            'db.host' => 'a',
            'db'      => ['host' => 'nested'],
        ];

        Arr::set($array, 'db.host', 'b');

        self::assertSame(['db.host' => 'b', 'db' => ['host' => 'nested']], $array);
        self::assertSame('b', Arr::get($array, 'db.host'));

        $object = new \ArrayObject(['db.host' => 'a']);

        Arr::set($object, 'db.host', 'b');

        self::assertSame(['db.host' => 'b'], $object->getArrayCopy());
    }

    #[Test]
    public function xmlKeepsItsContent(): void
    {
        $xml = simplexml_load_string('<rss><item>1</item><item>2</item><title>hi</title><a><b>3</b></a></rss>');

        self::assertSame(['item' => ['1', '2'], 'title' => 'hi', 'a' => ['b' => '3']], Arr::dataToArray($xml));
        self::assertSame(['1', '2'], Arr::toArray($xml)['item']);
    }

    #[Test]
    public function duplicatesTellsRowsAndObjectsApart(): void
    {
        $object = new \stdClass();

        self::assertSame([], Arr::duplicates([['id' => 1], ['id' => 2]]));
        self::assertSame([2 => ['id' => 1]], Arr::duplicates([['id' => 1], ['id' => 2], ['id' => 1]]));
        self::assertSame([2 => $object], Arr::duplicates([$object, new \stdClass(), $object]));
        self::assertCount(1, Arr::duplicates([NAN, 1.5, NAN]));
    }

    #[Test]
    public function toArrayFollowsWhatJsonSerializeReturns(): void
    {
        $wrap = static fn(mixed $data) => new class ($data) implements \JsonSerializable {
            public string $open = 'yes';

            public function __construct(private readonly mixed $data)
            {
            }

            public function jsonSerialize(): mixed
            {
                return $this->data ?? $this;
            }
        };

        self::assertSame([1, 2], Arr::toArray($wrap(new ArrayCollection([1, 2]))));
        self::assertSame(['a' => 1], Arr::toArray($wrap(new Storage(['a' => 1]))));
        self::assertSame(['open' => 'yes'], Arr::toArray($wrap(null)));
        self::assertSame(['a' => 1], Arr::toArray($wrap(['a' => 1])));
        self::assertSame(['x'], Arr::toArray($wrap('x')));
    }

    #[Test]
    public function collapseTakesEveryIterable(): void
    {
        self::assertSame(
            [
                'a' => 1,
                'b' => 2,
                'c' => 3,
                'd' => 4,
                0   => 5,
            ],
            Arr::collapse(
                [
                    ['a' => 1],
                    new Storage(['b' => 2]),
                    'skipped',
                    new \ArrayObject(['c' => 3]),
                    new HashCollection(['d' => 4]),
                    (static fn() => yield 5)(),
                ]
            )
        );
    }

    #[Test]
    public function fromPostgresArrayReadsExplicitBounds(): void
    {
        self::assertSame([10, 20], Arr::fromPostgresArray('[0:1]={10,20}'));
        self::assertSame([[1, 2], [3, 4]], Arr::fromPostgresArray('[-1:0][2:3]={{1,2},{3,4}}'));
        self::assertSame(['[0:1]=x'], Arr::fromPostgresArray('{[0:1]=x}'));
    }

    #[Test]
    public function fromPostgresArrayRejectsAMalformedLiteral(): void
    {
        $malformed = [
            // cut off: the last element used to disappear
            '{1,2',
            '{',
            '{"a',
            '{"a"',
            '{{1,2}',
            '{{1,2},{3',
            '[0:1]={1,2',
            // something next to a nested array
            '{{1}x}',
            '{x{1}}',
            '{{1}{2}}',
            '{{1}"a"}',
            // each brace used to double the time
            str_repeat('{', 5000),
            // and took memory until there was none
            str_repeat('{', 513) . str_repeat('}', 513),
        ];

        foreach ($malformed as $literal) {
            try {
                $result = Arr::fromPostgresArray($literal);
            } catch (InvalidParamException $e) {
                self::assertSame('s', $e->name);
                continue;
            }

            self::fail(substr($literal, 0, 20) . ' was read as ' . json_encode($result));
        }

        // the same parser with other braces
        $this->expectException(InvalidParamException::class);
        Arr::fromPostgresArrayWithBraces("['a','b'", braces: ['[', ']']);
    }

    #[Test]
    public function fromPostgresArrayAllowsSpacesAroundNestedArrays(): void
    {
        self::assertSame([[1], [2, 3]], Arr::fromPostgresArray('{ {1} , {2,3} }'));
        self::assertSame([[[1]], [[2]]], Arr::fromPostgresArray("{{{1}},\n{{2}}}"));
        self::assertCount(1, Arr::fromPostgresArray(str_repeat('{', 512) . '1' . str_repeat('}', 512)));
    }

    #[Test]
    public function pointOfSpecialNumbersSurvivesTheRoundTrip(): void
    {
        self::assertSame([INF, -INF], Arr::fromPostgresPoint(Arr::toPostgresPoint([INF, -INF])));
        self::assertSame([INF, -INF], Arr::fromPostgresPoint('(Infinity,-Infinity)'));
        self::assertNan(Arr::fromPostgresPoint(Arr::toPostgresPoint([NAN, 1.5]))[0]);
        self::assertNull(Arr::fromPostgresPoint('(Info,1)'));
    }

    #[Test]
    public function pluckAndKeyByReadADottedProperty(): void
    {
        $row = (object)[
            'a.b' => 1,
            'c'   => (object)['d' => 2],
        ];

        self::assertSame([1], Arr::pluck([$row], 'a.b'));
        self::assertSame([2], Arr::pluck([$row], 'c.d'));
        self::assertSame([1 => $row], Arr::keyBy([$row], 'a.b'));
    }

    #[Test]
    public function dataToArrayDoesNotSpendMemoryOnDepth(): void
    {
        $chain = null;

        for ($i = 0; $i < 2000; $i++) {
            $link       = new \stdClass();
            $link->next = $chain;
            $chain      = $link;
        }

        memory_reset_peak_usage();
        $before = memory_get_usage();

        Arr::dataToArray($chain);

        self::assertLessThan(20 * 1024 * 1024, memory_get_peak_usage() - $before);
    }

    #[Test]
    public function dataToArrayStopsOnAnEndlessJsonSerialize(): void
    {
        $this->expectException(RecursionException::class);

        Arr::dataToArray(new EndlessJsonFixture());
    }

    #[Test]
    public function sortRecursiveOrdersEnumsByTheirValues(): void
    {
        $levels = [
            'levels' => [
                LevelEnum::Mid,
                LevelEnum::High,
                LevelEnum::Low,
            ],
        ];

        self::assertSame(
            [
                'levels' => [
                    LevelEnum::Low,
                    LevelEnum::Mid,
                    LevelEnum::High,
                ],
            ],
            Arr::sortRecursive($levels)
        );
        self::assertSame(
            [
                'levels' => [
                    LevelEnum::High,
                    LevelEnum::Mid,
                    LevelEnum::Low,
                ],
            ],
            Arr::sortRecursive($levels, descending: true)
        );
    }

    #[Test]
    public function toArrayGivesOnlyThePublicFieldsOfAnObject(): void
    {
        $dto     = new class {
            public int $open       = 1;
            protected int $guarded = 2;
            private int $secret    = 3;

            public function sum(): int
            {
                return $this->guarded + $this->secret;
            }
        };
        $wrapper = new class ($dto) implements \JsonSerializable {
            public function __construct(private readonly object $dto)
            {
            }

            public function jsonSerialize(): object
            {
                return $this->dto;
            }
        };

        self::assertSame(['open' => 1], Arr::toArray($wrapper));
        self::assertSame(['open' => 1], Arr::toArray($dto));

        // the fields of a date are not declared
        $date = new \DateTimeImmutable('2024-01-02', new \DateTimeZone('UTC'));
        self::assertSame('UTC', Arr::toArray($date)['timezone']);
        // a closure has none and is wrapped
        self::assertCount(1, Arr::toArray(static fn() => 1));
    }

    #[Test]
    public function toPostgresArrayWritesAFloatWithAsFewDigitsAsItNeeds(): void
    {
        self::assertSame('{9.95,0.30000000000000004}', Arr::toPostgresArray([9.95, 0.1 + 0.2]));
    }

    #[Test]
    public function fromPostgresArrayTellsWhereAnArrayWithBoundsEnds(): void
    {
        $end = null;

        self::assertSame([10, 20], Arr::fromPostgresArray('[0:1]={10,20} tail', 0, $end));
        self::assertSame(12, $end);
    }

    #[Test]
    public function fromPostgresArrayReadsAnExponentAsAFloat(): void
    {
        self::assertSame([1200000.0, 12.5], Arr::fromPostgresArray('{12e5,12.5}'));
    }

    #[Test]
    public function fromPostgresArrayRejectsATextThatEndsWithABackslash(): void
    {
        $this->expectException(InvalidParamException::class);

        Arr::fromPostgresArray('{"a\\');
    }

    #[Test]
    public function fromPostgresPointReadsASignedInfinity(): void
    {
        self::assertSame([INF, -INF], Arr::fromPostgresPoint('(+inf,-Infinity)'));
    }

    #[Test]
    public function hasAndRemoveLookAtEveryKey(): void
    {
        $array = [
            'a' => 1,
            'b' => 2,
            'c' => 3,
        ];

        self::assertTrue(Arr::has($array, ['a', 'b']));
        self::assertFalse(Arr::has($array, ['a', 'missing']));

        Arr::remove($array, ['a', 'b']);

        self::assertSame(['c' => 3], $array);
    }

    #[Test]
    public function duplicatesTellsNestedValuesApart(): void
    {
        self::assertSame([], Arr::duplicates([[1, 2], [3, 2]]));
        self::assertSame([], Arr::duplicates([['a' => 1], ['b' => 1]]));
        self::assertSame([1 => [1, 2]], Arr::duplicates([[1, 2], [1, 2], [1, 2]]));

        // cases of different enums, one of them inside an array
        self::assertSame([], Arr::duplicates([IntEnum::ONE, PureEnum::First, [IntEnum::ONE], [PureEnum::First]]));
        self::assertSame([1 => PureEnum::First], Arr::duplicates([PureEnum::First, PureEnum::First]));
    }

    #[Test]
    public function fillKeysByValuesTakesValuesInTheirOrder(): void
    {
        self::assertSame(['a' => 1, 'b' => 2], Arr::fillKeysByValues(['a', 'b'], ['x' => 1, 'y' => 2]));
    }

    #[Test]
    public function randomTakesUpToTheWholeArray(): void
    {
        $array = [
            'a' => 1,
            'b' => 2,
        ];

        self::assertSame([1, 2], Arr::random($array, 2));
        self::assertSame($array, Arr::random($array, 2, true));
        self::assertSame([5], Arr::random(['a' => 5], 1));
        self::assertSame(['a' => 5], Arr::random(['a' => 5], 1, true));
        self::assertSame(5, Arr::random(['a' => 5]));
    }

    #[Test]
    public function pluckTakesAnAsteriskForAKeyWhenThereIsOne(): void
    {
        self::assertSame([1], Arr::pluck([['*' => 1, 'a' => 2]], '*'));
    }

    #[Test]
    public function flattenStopsAtTheGivenDepth(): void
    {
        $nested = [
            1,
            [
                2,
                [
                    3,
                    [
                        4,
                        [5],
                    ],
                ],
            ],
        ];

        self::assertSame([1, 2, [3, [4, [5]]]], Arr::flatten($nested, 1));
        self::assertSame([1, 2, 3, [4, [5]]], Arr::flatten($nested, 2));
    }

    #[Test]
    public function sortRecursiveOrdersEnumsOfAList(): void
    {
        self::assertSame(
            [
                LevelEnum::Low,
                LevelEnum::Mid,
                LevelEnum::High,
            ],
            Arr::sortRecursive([LevelEnum::High, LevelEnum::Low, LevelEnum::Mid])
        );
    }
}
