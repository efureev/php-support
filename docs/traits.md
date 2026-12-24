# Traits

All of them are in `Php\Support\Traits`.

| Trait                                               | What it gives                                               |
|-----------------------------------------------------|-------------------------------------------------------------|
| [`Maker`](#maker)                                   | a static constructor, `Report::make(…)`                     |
| [`Singleton`](#singleton)                           | one instance per class, `getInstance()`                     |
| [`Whener`](#whener)                                 | `when()` for fluent chains                                  |
| [`Thrower`](#thrower)                               | `throw()` and `throwIf()` for your exceptions               |
| [`UseErrorsBox`](#useerrorsbox)                     | a list of errors on an object                               |
| [`Metable`](#metable)                               | an array of metadata on an object                           |
| [`HasPrePostActions`](#hasprepostactions)           | named groups of callbacks to run around an operation        |
| [`UseStorage`](#usestorage)                         | a `Storage` behind the properties of an object              |
| [`ConfigurableTrait`](#configurabletrait)           | filling an object from an array, an unknown key is an error |
| [`UseConfigurableStorage`](#useconfigurablestorage) | the same, an unknown key goes to the storage                |
| [`ReadOnlyProperties`](#readonlyproperties)         | reading of chosen non-public properties from outside        |
| [`ConsolePrint`](#consoleprint)                     | printing to stdout and stderr                               |
| [`TraitBooter`](#traitbooter)                       | a `bootXxx()` hook for every trait of a class               |
| [`TraitInitializer`](#traitinitializer)             | the same, and an `initializeXxx()` hook for every instance  |

## Creating objects

### Maker

```php
static make(mixed ...$arguments): static
```

Calls the constructor, so that a chain can start without parentheses around `new`.

```php
use Php\Support\Traits\Maker;

final class Money
{
    use Maker;

    public function __construct(public int $amount, public string $currency = 'EUR')
    {
    }
}

Money::make(5)->currency;         // 'EUR'
Money::make(5, 'USD')->currency;  // 'USD'
```

### Singleton

```php
static getInstance(): static
```

Every class that uses the trait, subclasses included, has an instance of its own. `new` and `clone`
do not work from outside, and unserializing throws `Php\Support\Exceptions\Exception`.

```php
use Php\Support\Traits\Singleton;

final class Registry
{
    use Singleton;
}

Registry::getInstance() === Registry::getInstance();  // true
```

## Chains and errors

### Whener

```php
when(mixed $value, callable $callback, ?callable $default = null): mixed
```

Calls the callback if the value is truthy and the default one otherwise. Both receive the object and
the value. The result is what the callback returns, or the object itself if that is `null`.

```php
use Php\Support\Traits\Whener;

final class Query
{
    use Whener;

    public array $parts = [];

    public function add(string $part): static
    {
        $this->parts[] = $part;

        return $this;
    }
}

$limit = 10;

(new Query())
    ->add('select')
    ->when($limit, static fn(Query $query, int $limit) => $query->add("limit $limit"))
    ->parts;  // ['select', 'limit 10']
```

### Thrower

```php
static throw(mixed ...$arguments): never
static throwIf(mixed $value, mixed ...$arguments): void
static throwIfReturn(mixed $value, mixed ...$arguments): bool
```

For exception classes. The arguments go to the constructor. `throwIfReturn` returns `true` when it
does not throw, so it can be a part of an expression.

```php
use Php\Support\Traits\Thrower;

final class OutOfStock extends RuntimeException
{
    use Thrower;
}

OutOfStock::throwIf(false, 'Nothing left');        // null
OutOfStock::throwIfReturn(false, 'Nothing left');  // true
OutOfStock::throw('Nothing left');                 // throws OutOfStock: Nothing left
```

### UseErrorsBox

```php
addError(string|\Throwable $message, ?string $key = null): static
errors(): array
error(string $key): ?string
firstError(): ?string
hasErrors(): bool
errorsCount(): int
clearErrors(): static
```

Collects messages. An exception adds its message. An error with a key replaces the previous one
under the same key.

```php
use Php\Support\Traits\UseErrorsBox;

final class Import
{
    use UseErrorsBox;
}

$import = new Import();
$import->addError('row 12 is malformed')->addError(new RuntimeException('disk is full'), 'disk');

$import->errors();       // [0 => 'row 12 is malformed', 'disk' => 'disk is full']
$import->firstError();   // 'row 12 is malformed'
$import->error('disk');  // 'disk is full'
$import->error('net');   // null
```

### Metable

```php
meta(): array
withMeta(array $meta): static
metaAttribute(string $key, mixed $default = null): mixed
setMetaAttribute(string $key, mixed $value, bool $removeNull = false): static
```

An array of metadata next to the fields of an object. `metaAttribute` and `setMetaAttribute` take
[paths](./arrays.md#paths).

`withMeta` adds to what is there already, but replaces nested arrays as a whole. `$removeNull` makes
`setMetaAttribute` ignore a `null` value: the old one stays.

```php
use Php\Support\Traits\Metable;

final class Report
{
    use Metable;
}

$report = (new Report())->withMeta(['source' => 'cron'])->setMetaAttribute('page.size', 50);

$report->meta();                      // ['source' => 'cron', 'page' => ['size' => 50]]
$report->metaAttribute('page.size');  // 50
```

### HasPrePostActions

```php
addCallbackAction(string $key, callable $action): self
getCallbackActions(?string $key = null): array
protected runActions(string $actionGroup, ...$arguments): bool
```

Named groups of callbacks. The object decides when to run a group and what to pass to it. A callback
that returns exactly `false` stops the group, and `runActions` returns `false`: this is how a
listener forbids the operation. A group without callbacks gives `true`.

```php
use Php\Support\Traits\HasPrePostActions;

final class Importer
{
    use HasPrePostActions;

    public function import(array $rows): bool
    {
        if (!$this->runActions('before', $rows)) {
            return false;
        }

        // the work itself goes here

        $this->runActions('after', count($rows));

        return true;
    }
}

$log = new ArrayObject();

$importer = (new Importer())
    ->addCallbackAction('before', static fn(array $rows) => $rows !== [])
    ->addCallbackAction('after', static fn(int $count) => $log->append("imported $count"));

$importer->import([]);             // false — forbidden by the first callback
$importer->import([['id' => 1]]);  // true
$log->getArrayCopy();              // ['imported 1']
```

## Data behind an object

### UseStorage

```php
get(string $name, mixed $default = null): mixed
set(string $name, mixed $value): void
propExists(string $name): bool
```

A private [`Storage`](./storage.md) that answers for everything the class does not declare. A name
is first looked for among the declared properties, then in the storage. Add `implements ArrayAccess`
for the bracket syntax, the methods are in the trait.

```php
use Php\Support\Traits\UseStorage;

final class Account implements ArrayAccess
{
    use UseStorage;

    public string $name = 'Ada';

    public function __clone(): void
    {
        $this->storage = clone $this->storage;
    }
}

$account = new Account();
$account->set('settings.theme', 'dark');

$account->get('settings.theme');  // 'dark'
$account['settings.theme'];       // 'dark'
$account->settings;               // ['theme' => 'dark']
$account->get('name');            // 'Ada'
$account->unknown;                // null
```

- **A clone shares the storage** unless the class has a `__clone()` like the one above. It has to be
  in the class with the `use UseStorage` line, because the property is private to it.
- **Private and protected properties are not hidden**: `get` and `set` reach every property of the
  class, so do not pass a name from user input to them.
- A declared property without a value yet is written to directly, so its type is checked.

### ConfigurableTrait

```php
configurable(array|ArrayAccess $attributes, bool $throwOnMissingProp = true): static
```

Fills an object from an array. For every key it calls the setter, `setTimeout()` for `timeout`, or
writes to the property of that name, private and protected ones included. A key with neither throws
`InvalidParamException`, or is skipped if the second argument is `false`. Names are taken as they
are: `time_out` does not find `setTimeOut()`.

```php
use Php\Support\Traits\ConfigurableTrait;

final class Client
{
    use ConfigurableTrait;

    public string $host = '';
    public int $timeout = 0;

    public function setTimeout(int|string $seconds): void
    {
        $this->timeout = (int)$seconds;
    }
}

$client = (new Client())->configurable(['host' => 'example.com', 'timeout' => '30']);

$client->host;     // 'example.com'
$client->timeout;  // 30
(new Client())->configurable(['port' => 80]);
// throws InvalidParamException: Property port is absent at class: Client
```

### UseConfigurableStorage

`ConfigurableTrait` and `UseStorage` together: a key with neither a setter nor a property goes to
the storage, so there are no unknown keys. It has the methods of both.

```php
use Php\Support\Traits\UseConfigurableStorage;

final class Widget
{
    use UseConfigurableStorage;

    public string $title = '';
}

$widget = (new Widget())->configurable(['title' => 'Sales', 'chart' => ['type' => 'bar']]);

$widget->title;              // 'Sales'
$widget->get('chart.type');  // 'bar'
```

### ReadOnlyProperties

```php
protected readOnlyProperties(): array
```

Makes the listed properties readable from outside. Nothing is listed until you override the method.
Any other name throws `MissingPropertyException`. For a new class consider `public private(set)`,
which PHP has since 8.4.

```php
use Php\Support\Traits\ReadOnlyProperties;

final class User
{
    use ReadOnlyProperties;

    protected string $name     = 'Ada';
    protected string $password = 'secret';

    protected function readOnlyProperties(): array
    {
        return ['name'];
    }
}

(new User())->name;             // 'Ada'
isset((new User())->password);  // false
(new User())->password;         // throws MissingPropertyException: Missing property: password
```

## Output

### ConsolePrint

```php
print(mixed $msg, bool $newLine = true): void
printError(mixed $msg, bool $newLine = true): void
```

Write to stdout and stderr. A value that is not a string is written as `print_r()` shows it. They
work outside of the command line too, where the constants `STDOUT` and `STDERR` do not exist.

```php
use Php\Support\Traits\ConsolePrint;

final class Command
{
    use ConsolePrint;
}

(new Command())->printError('Nothing to do');
```

## Hooks for traits

### TraitBooter

```php
static clearBooted(): void
protected bootIfNotBooted(): void
protected static bootTraits(): array
protected static booting(): void
protected static boot(): void
protected static booted(): void
```

Lets a trait run code once per class, the way Eloquent does. Call `bootIfNotBooted()` in the
constructor. When the first instance of a class is created, `bootXxx()` is called for every trait
`Xxx` that has it, inherited traits and traits of traits included.

`booting` and `booted` run before and after that, override them in the class. If booting throws, the
class counts as not booted, and the next instance tries again. `clearBooted` makes all classes boot
anew, for tests.

### TraitInitializer

```php
protected initializeTraits(): void
```

`TraitBooter` with one more hook: `initializeXxx()` runs for every instance. Use one of the two, not
both.

```php
use Php\Support\Traits\TraitInitializer;

trait HasTags
{
    public static int $boots = 0;
    public array $tags = [];

    protected static function bootHasTags(): void
    {
        self::$boots++;
    }

    protected function initializeHasTags(): void
    {
        $this->tags = ['new'];
    }
}

class Article
{
    use TraitInitializer;
    use HasTags;

    public function __construct()
    {
        $this->bootIfNotBooted();
    }
}

$first  = new Article();
$second = new Article();

$second->tags;    // ['new']
Article::$boots;  // 1
```
