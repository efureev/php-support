<?php

declare(strict_types=1);

namespace Php\Support\Tests\Traits;

use ArrayAccess;
use Php\Support\Traits\UseStorage;
use PHPUnit\Framework\TestCase;

final class UseStorageTest extends TestCase
{
    private function makeSubject(): object
    {
        return new class implements ArrayAccess {
            use UseStorage;

            public ?string $title = null;
        };
    }

    public function testSetAndGetRealProperty(): void
    {
        $subject = $this->makeSubject();

        $subject->set('title', 'hello');

        self::assertSame('hello', $subject->get('title'));
        self::assertSame('hello', $subject->title);
    }

    public function testSetAndGetStorageValue(): void
    {
        $subject = $this->makeSubject();

        $subject->set('extra', 42);

        self::assertSame(42, $subject->get('extra'));
        self::assertSame(42, $subject->extra);
    }

    public function testGetReturnsDefaultForMissing(): void
    {
        $subject = $this->makeSubject();

        self::assertNull($subject->get('missing'));
        self::assertSame('def', $subject->get('missing', 'def'));
    }

    public function testMagicSetAndGet(): void
    {
        $subject = $this->makeSubject();

        $subject->extra = 'value';

        self::assertSame('value', $subject->extra);
    }

    public function testIssetForStorageAndProperty(): void
    {
        $subject = $this->makeSubject();

        self::assertFalse(isset($subject->extra));

        $subject->extra = 'value';
        $subject->title = 'real';

        self::assertTrue(isset($subject->extra));
        self::assertTrue(isset($subject->title));
    }

    public function testUnsetStorageValue(): void
    {
        $subject = $this->makeSubject();

        $subject->extra = 'value';
        unset($subject->extra);

        self::assertFalse(isset($subject->extra));
    }

    public function testArrayAccess(): void
    {
        $subject = $this->makeSubject();

        $subject['extra'] = 'value';

        self::assertTrue(isset($subject['extra']));
        self::assertSame('value', $subject['extra']);

        unset($subject['extra']);

        self::assertFalse(isset($subject['extra']));
    }

    public function testStorageDoesNotExposeStorageProperty(): void
    {
        $subject = $this->makeSubject();

        self::assertFalse($subject->propExists('storage'));
    }

    public function testUnsetDeclaredPropertyFallsBackToStorage(): void
    {
        $subject = new class {
            use UseStorage;

            public string $name = 'initial';
        };

        unset($subject->name);

        // an uninitialized typed property must not shadow the storage any more
        self::assertFalse(isset($subject->name));
        self::assertSame('default', $subject->get('name', 'default'));

        $subject->name = 'from-storage';

        self::assertSame('from-storage', $subject->name);
    }

    public function testUnsetNullableDeclaredPropertyReadsAsNull(): void
    {
        $subject = new class {
            use UseStorage;

            public ?string $name = 'initial';
        };

        unset($subject->name);

        self::assertNull($subject->name);
        self::assertFalse(isset($subject->name));
    }

    public function testUnsetOfAnInaccessiblePropertyGoesThroughTheMagicMethod(): void
    {
        // __unset() only fires for a property the caller cannot reach directly
        $subject = new class {
            use UseStorage;

            protected ?string $hidden = 'value';

            public function hidden(): ?string
            {
                return $this->hidden;
            }
        };

        self::assertSame('value', $subject->hidden());

        unset($subject->hidden);

        self::assertNull($subject->hidden());
    }

    public function testIntegerOffsets(): void
    {
        $subject = $this->makeSubject();

        $subject[7] = 'seven';

        self::assertTrue(isset($subject[7]));
        self::assertSame('seven', $subject[7]);

        unset($subject[7]);
        self::assertFalse(isset($subject[7]));
    }

    public function testAppending(): void
    {
        $subject = $this->makeSubject();

        $subject[] = 'a';
        $subject[] = 'b';

        self::assertSame('a', $subject[0]);
        self::assertSame('b', $subject[1]);
    }

    public function testUnsetOfAKeyNamedLikeTheInternalProperty(): void
    {
        $subject = $this->makeSubject();

        $subject['storage'] = 1;
        unset($subject['storage']);

        self::assertFalse(isset($subject['storage']));
    }

    public function testACloneCanBeGivenAStorageOfItsOwn(): void
    {
        // the recipe from the readme: a trait cannot ship __clone() without colliding with others
        $subject = new class {
            use UseStorage;

            public function __clone(): void
            {
                $this->storage = clone $this->storage;
            }
        };

        $subject->set('role', 'user');
        $copy = clone $subject;
        $copy->set('role', 'admin');

        self::assertSame('user', $subject->get('role'));
        self::assertSame('admin', $copy->get('role'));
    }
}
