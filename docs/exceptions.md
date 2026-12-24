# Exceptions

The exceptions are in `Php\Support\Exceptions`. They extend different classes of PHP, but all of
them implement `ExceptionInterface`, so one `catch` covers them:

```php
use Php\Support\Exceptions\ExceptionInterface;
use Php\Support\Helpers\Str;

try {
    Str::random(0);
} catch (ExceptionInterface $e) {
    $message = $e->getMessage();
}

$message;  // 'Length must be a positive integer, 0 given'
```

What PHP itself throws is not covered: a `TypeError` for an argument of a wrong type, a `ValueError`
for a number out of range, as in `Arr::random($list, -1)`, or the `JsonException` of
[`Json::encode`](./json.md#encode-encodeorthrow) with the flag `JSON_THROW_ON_ERROR`.

## The ones the package throws

| Exception                  | Extends                     | When                                                             |
|----------------------------|-----------------------------|------------------------------------------------------------------|
| `InvalidParamException`    | `\LogicException`           | an argument has a wrong value; `$e->name` may tell which one     |
| `InvalidArgumentException` | `\InvalidArgumentException` | more random elements are asked for than there are                |
| `InvalidValueException`    | `\UnexpectedValueException` | JSON cannot be encoded or decoded, a target to call is absent    |
| `RecursionException`       | `InvalidValueException`     | an object or an array contains itself                            |
| `MissingPropertyException` | `ConfigException`           | a field or a property does not exist; `$e->property` is its name |
| `MissingMethodException`   | `\BadMethodCallException`   | `Func::remoteStaticCallOrThrow` finds no such method             |
| `Exception`                | `\Exception`                | a singleton is unserialized                                      |

## The ones for your code

The package does not throw these itself. The message is built from the arguments.

| Exception                   | Extends                   | Constructor                                        | Message                      |
|-----------------------------|---------------------------|----------------------------------------------------|------------------------------|
| `ConfigException`           | `Exception`               | `string $message, array $config`                   | `Config Exception`           |
| `InvalidConfigException`    | `ConfigException`         | `array $config, string $message`                   | `Invalid Configuration`      |
| `MissingConfigException`    | `ConfigException`         | `array $config, ?string $needKey, string $message` | `Missing Config: dsn`        |
| `MissingClassException`     | `Exception`               | `string $class, string $message`                   | `Missing Class: Foo`         |
| `MethodNotAllowedException` | `Exception`               | `string $reason, string $message`                  | `Method Not Allowed: reason` |
| `NotSupportedException`     | `Exception`               | `?string $className, string $message`              | `Not Supported: Foo`         |
| `UnknownPropertyException`  | `Exception`               | `string $property, ?string $message`               | `Unknown property: foo`      |
| `UnknownMethodException`    | `\BadMethodCallException` | `string $method, ?string $message`                 | `Unknown method: foo`        |
| `InvalidCallException`      | `\BadMethodCallException` | as in PHP                                          | none                         |

What you pass to `ConfigException` and its children can be read back from `$e->config`, and the
missing key from `$e->needKey`:

```php
use Php\Support\Exceptions\MissingConfigException;

$e = new MissingConfigException(['host' => 'localhost'], 'dsn');

$e->getMessage();  // 'Missing Config: dsn'
$e->config;        // ['host' => 'localhost']
$e->needKey;       // 'dsn'
```

Every exception also has `getName()`, a short name for a log or a heading. The children of
`Exception` that have no name of their own return `'Exception'`.

`Exception` and its children, and `MissingMethodException`, have the methods of the trait
[`Thrower`](./traits.md#thrower):

```php
use Php\Support\Exceptions\NotSupportedException;

NotSupportedException::throwIf(true, 'Foo');  // throws NotSupportedException: Not Supported: Foo
```
