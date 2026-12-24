# Testing helpers

Two traits in `Php\Support\Testing` for your own PHPUnit tests. The package does not install
PHPUnit, your project needs it anyway.

```php
use Php\Support\Testing\{AdditionalAssertionsTrait, TestingHelper};
use Php\Support\Traits\{Maker, Whener};
use PHPUnit\Framework\TestCase;

class Report
{
    use Maker;

    private int $rows = 3;

    private function title(string $suffix): string
    {
        return "Report $suffix";
    }
}

final class ReportTest extends TestCase
{
    use AdditionalAssertionsTrait;
    use TestingHelper;

    public function testItIsMakeable(): void
    {
        static::assertClassUsesTraits(Report::class, Maker::class);
    }

    public function testItsInternals(): void
    {
        self::assertSame('Report 7', static::runProtectedMethod(new Report(), 'title', '7'));
        self::assertSame(3, static::getProperty(new Report(), 'rows'));
    }
}
```

## AdditionalAssertionsTrait

```php
static assertClassUsesTraits(object|string $class, string|array $expectedTraits, string $message = ''): void
```

Asserts that a class uses a trait, or every one of several. Traits of its parents and traits used by
other traits count too.

## TestingHelper

```php
protected static runProtectedMethod(string|object $class, string $method, ...$params): mixed
protected static getProperty(object|string $object, string $propertyName): mixed
```

Call a private or protected method, or read such a property. Give an object, or the name of a class
for something static. A method or a property that does not exist throws `ReflectionException`. A
property private to a parent class is not found either.
