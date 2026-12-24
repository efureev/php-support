<?php

declare(strict_types=1);

namespace Php\Support\Tests;

use Php\Support\Interfaces\Arrayable;
use Php\Support\Storage;
use Php\Support\Structures\Collections\ArrayCollection;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class StorageTest extends TestCase
{
    #[Test]
    public function init(): void
    {
        $storage = new Storage();

        self::assertEquals([], $storage->jsonSerialize());
    }

    #[Test]
    public function setSimpleProp(): void
    {
        $storage       = new Storage();
        $storage->test = 'name';

        self::assertEquals(['test' => 'name'], $storage->jsonSerialize());
    }

    #[Test]
    public function getSimpleProp(): void
    {
        $storage       = new Storage();
        $storage->test = 'name';

        self::assertEquals('name', $storage->test);
    }

    #[Test]
    public function setPathProp(): void
    {
        $storage = new Storage();
        $storage->{'first.second'} = 'name';

        self::assertEquals(['first' => ['second' => 'name']], $storage->jsonSerialize());
    }

    #[Test]
    public function getPathProp(): void
    {
        $storage = new Storage();
        $storage->{'first.second'}  = 'name';
        $storage->{'first.second2'} = 'test';

        self::assertEquals(['second' => 'name', 'second2' => 'test'], $storage->{'first'});
        self::assertEquals('name', $storage->{'first.second'});
        self::assertEquals('test', $storage->{'first.second2'});
    }

    #[Test]
    public function setFn(): void
    {
        $storage = new Storage();
        $storage->set('first.second', 'name');

        self::assertEquals(['first' => ['second' => 'name']], $storage->jsonSerialize());
    }

    #[Test]
    public function getFn(): void
    {
        $storage = new Storage();
        $storage->set('first.second', 'name');
        $storage->set('first.second2', 1);

        self::assertEquals(['second' => 'name', 'second2' => 1], $storage->get('first'));
        self::assertEquals('name', $storage->get('first.second'));
        self::assertEquals(1, $storage->get('first.second2'));
    }

    #[Test]
    public function remove(): void
    {
        $storage = new Storage();
        $storage->set('first.second', 'name');
        $storage->set('first.second2', 1);

        $storage->remove('first');
        self::assertEquals([], $storage->jsonSerialize());

        $storage->set('first.second', 'name');
        $storage->set('first.second2', 1);

        $storage->remove('first.second');

        self::assertEquals(['second2' => 1], $storage->get('first'));
        self::assertEquals(1, $storage->get('first.second2'));
        self::assertNull($storage->get('first.second'));
    }

    #[Test]
    public function unsetFn(): void
    {
        $storage = new Storage();
        $storage->set('first.second', 'name');
        $storage->set('first.second2', 1);

        unset($storage->{'first.second'});

        self::assertEquals(['second2' => 1], $storage->get('first'));
        self::assertEquals(1, $storage->get('first.second2'));
        self::assertNull($storage->get('first.second'));
    }

    #[Test]
    public function exist(): void
    {
        $storage = new Storage();
        self::assertFalse($storage->exist('first'));
        $storage->set('first', 1);

        self::assertTrue($storage->exist('first'));
    }

    #[Test]
    public function issetFn(): void
    {
        $storage = new Storage();
        self::assertFalse(isset($storage->first));
        $storage->set('first', 1);

        self::assertTrue(isset($storage->first));
    }

    #[Test]
    public function offsets(): void
    {
        /** @var Storage<string, mixed> $storage */
        $storage = new Storage();
        self::assertFalse(isset($storage['first']));
        $storage['first'] = 1;

        self::assertTrue(isset($storage['first']));
        self::assertEquals(1, $storage['first']);

        unset($storage['first']);
        self::assertNull($storage['first']);
        self::assertEquals([], $storage->jsonSerialize());
    }

    #[Test]
    public function iteratesOverStoredData(): void
    {
        $storage = new Storage(
            [
                'a' => 1,
                'b' => 2,
            ]
        );

        $seen = [];
        foreach ($storage as $key => $value) {
            $seen[$key] = $value;
        }

        self::assertSame(
            [
                'a' => 1,
                'b' => 2,
            ],
            $seen
        );
        self::assertInstanceOf(\IteratorAggregate::class, $storage);
    }

    #[Test]
    public function allAndToArrayAndArrayable(): void
    {
        $storage = new Storage(['a' => 1]);

        self::assertSame(['a' => 1], $storage->all());
        self::assertSame(['a' => 1], $storage->toArray());
        self::assertInstanceOf(Arrayable::class, $storage);
    }

    #[Test]
    public function emptinessAndClear(): void
    {
        $storage = new Storage();
        self::assertTrue($storage->isEmpty());

        $storage->set('a', 1);
        self::assertFalse($storage->isEmpty());

        $storage->clear();
        self::assertTrue($storage->isEmpty());
        self::assertSame([], $storage->all());
    }

    #[Test]
    public function countIsTopLevelAndCountRecursiveIsNot(): void
    {
        $storage = new Storage();
        $storage->set('a.b', 1);
        $storage->set('a.c', 2);
        $storage->set('d', 3);

        self::assertCount(2, $storage);
        self::assertSame(3, $storage->countRecursive());
    }

    #[Test]
    public function honoursACustomSeparator(): void
    {
        $storage = new Storage();

        $storage->set('x/y', 1, '/');

        self::assertSame(['x' => ['y' => 1]], $storage->all());
        self::assertSame(1, $storage->get('x/y', null, '/'));
        self::assertTrue($storage->exist('x/y', '/'));

        $storage->remove('x/y', '/');

        self::assertFalse($storage->exist('x/y', '/'));
    }

    #[Test]
    public function mergeOnlyExcept(): void
    {
        $storage = new Storage(['a' => 1, 'b' => 2]);

        self::assertSame(['a' => 1], $storage->only('a')->all());
        self::assertSame(['b' => 2], $storage->except(['a'])->all());
        // the source is untouched
        self::assertSame(['a' => 1, 'b' => 2], $storage->all());

        $merged = (new Storage(['a' => 1]))->merge(['b' => 2]);
        self::assertSame(['a' => 1, 'b' => 2], $merged->all());
        self::assertSame(['a' => 9, 'b' => 2], $merged->merge(new Storage(['a' => 9]))->all());
    }

    #[Test]
    public function stringRepresentationIsJson(): void
    {
        self::assertSame('{"a":1}', (string)new Storage(['a' => 1]));
        self::assertSame('[]', (string)new Storage());
    }

    #[Test]
    public function integerOffsets(): void
    {
        // set() cast the offset and the other three did not, so reading back was a TypeError
        $storage = new Storage(['a', 'b']);

        self::assertTrue(isset($storage[0]));
        self::assertFalse(isset($storage[5]));
        self::assertSame('b', $storage[1]);

        unset($storage[0]);
        self::assertSame([1 => 'b'], $storage->all());
    }

    #[Test]
    public function appendingAddsAnElement(): void
    {
        // every append used to land on the '' key and overwrite the previous one
        /** @var Storage<int, string> $storage */
        $storage   = new Storage();
        $storage[] = 'a';
        $storage[] = 'b';

        self::assertSame(['a', 'b'], $storage->all());
    }

    #[Test]
    public function mergeIsRecursive(): void
    {
        $storage = new Storage(['db' => ['host' => 'a', 'port' => 1]]);

        $storage->merge(['db' => ['host' => 'b']]);

        self::assertSame(['db' => ['host' => 'b', 'port' => 1]], $storage->all());
    }

    #[Test]
    public function mergeKeepsTheKeysOfNestedMapsAndReplacesLists(): void
    {
        $storage = new Storage(
            [
                'errors' => [
                    404 => 'Not found',
                    500 => 'Oops',
                ],
                'mw'     => ['auth'],
                'db'     => ['port' => 1],
            ]
        );

        $storage->merge(['errors' => [404 => 'Nope'], 'mw' => ['auth', 'csrf'], 'db' => []]);

        self::assertSame(
            [
                'errors' => [
                    404 => 'Nope',
                    500 => 'Oops',
                ],
                'mw'     => [
                    'auth',
                    'csrf',
                ],
                'db'     => ['port' => 1],
            ],
            $storage->all()
        );
        self::assertSame([], $storage->merge(['mw' => []])->get('mw'), 'an empty list empties a list');
        self::assertSame(['a', 'b'], (new Storage(['a']))->merge(['b'])->all(), 'the top level still appends');
    }

    #[Test]
    public function setReachesIntoAStoredCollection(): void
    {
        $users   = new ArrayCollection(['ada' => 1]);
        $storage = new Storage(['users' => $users]);

        $storage->set('users.linus', 2);

        self::assertSame($users, $storage->get('users'));
        self::assertSame(['ada' => 1, 'linus' => 2], $users->all());
    }

    #[Test]
    public function mergeDoesNotMixAListWithAMap(): void
    {
        $storage = new Storage(['error' => ['code' => 5], 'tags' => ['a', 'b']]);

        $storage->merge(['error' => ['first', 'second'], 'tags' => ['x' => 1]]);

        self::assertSame(['error' => ['first', 'second'], 'tags' => ['x' => 1]], $storage->all());
    }

    #[Test]
    public function writesAreReadBackWhenAKeyHasADot(): void
    {
        /** @var Storage<string, string> $storage */
        $storage = new Storage(['db.host' => 'a']);

        $storage['db.host'] = 'b';

        self::assertSame('b', $storage['db.host']);
        self::assertSame(['db.host' => 'b'], $storage->all());
    }

    #[Test]
    #[TestWith([1.5])]
    public function fractionalOffsetIsNotAPath(mixed $offset): void
    {
        $storage = new Storage([1 => 'one']);

        $storage->offsetSet($offset, 'x');

        self::assertSame('x', $storage->offsetGet($offset));
        self::assertTrue($storage->offsetExists($offset));
        self::assertSame([1 => 'one', '1.5' => 'x'], $storage->all());

        $storage->offsetUnset($offset);

        self::assertSame([1 => 'one'], $storage->all());
    }

    #[Test]
    public function doesNotChangeTheArrayItWasGiven(): void
    {
        $source = [
            'x' => ['y' => 1],
            'z' => ['q' => 1],
        ];

        foreach ($source as &$branch) {
            // the last element stays a reference after the loop
        }

        $storage = new Storage($source);
        $storage->merge(['z' => ['q' => 2]]);
        $storage->set('z.q', 3);

        self::assertSame(3, $storage->get('z.q'));
        self::assertSame(['x' => ['y' => 1], 'z' => ['q' => 1]], $source);
    }

    #[Test]
    public function mergeDoesNotTouchNestedReferences(): void
    {
        $source = ['db' => ['main' => ['host' => 'a']]];

        foreach ($source['db'] as &$connection) {
            // likewise, one level deeper
        }

        $storage = (new Storage($source))->merge(['db' => ['main' => ['host' => 'b']]]);

        self::assertSame('b', $storage->get('db.main.host'));
        self::assertSame(['db' => ['main' => ['host' => 'a']]], $source);
    }

    #[Test]
    #[TestWith([1.5])]
    public function fractionalOffsetDoesNotReachANestedValue(mixed $offset): void
    {
        $storage = new Storage([1 => [5 => 'x']]);

        self::assertFalse($storage->offsetExists($offset));
        self::assertNull($storage->offsetGet($offset));

        $storage->offsetUnset($offset);

        self::assertSame([1 => [5 => 'x']], $storage->all());
    }
}
