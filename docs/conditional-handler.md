# Conditional handler

`Php\Support\ConditionalHandler` keeps a piece of work together with the condition for doing it.
Call it, and the handler runs if the condition holds. Otherwise the result is `null`, and the
handler is never called.

```php
use Php\Support\ConditionalHandler;

final readonly class User
{
    public function __construct(public string $name, public bool $isAdmin = false)
    {
    }
}

$audit = ConditionalHandler::make(static fn(User $user) => "audit log for $user->name")
    ->handleIf(static fn(User $user) => $user->isAdmin);

$audit(new User('Ada', isAdmin: true));  // 'audit log for Ada'
$audit(new User('Linus'));               // null
```

It suits lists where every entry knows for itself whether it belongs there: the items of a menu, the
fields of an API response, tabs.

```php
$profile = ConditionalHandler::make(static fn(User $user) => "profile of $user->name");
$user    = new User('Linus');

$menu = array_filter(array_map(static fn(ConditionalHandler $item) => $item($user), [$audit, $profile]));

array_values($menu);  // ['profile of Linus']
```

## Methods

```php
new ConditionalHandler(Closure $handler, bool|Closure $condition = true)
static make(Closure $fn, bool|Closure $condition = true): self
handleIf(Closure|bool $fn): self
resolve(mixed ...$params): mixed
```

- `make` is the constructor as a static method. Without a condition the handler always runs.
- `handleIf` sets the condition and returns a new object, the old one does not change. A second
  condition replaces the first.
- `resolve` does the same as calling the object. The condition and the handler receive the same
  arguments.
- The condition may be a plain boolean, or a closure. What the closure returns is judged by its
  truthiness.
- A handler that returns `null` itself cannot be told from one that did not run.
