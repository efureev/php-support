# Enums

Two traits in `Php\Support\Enums` add what PHP's enums do not have: lists of names and values, and
lookup by name.

- `WithEnhances` is for any enum. The methods that deal with values need a backed one.
- `WithEnhancesForStrings` has the same methods and
  [`casesToEscapeString`](#casestostring-casestoescapestring), for enums with string values.

```php
use Php\Support\Enums\WithEnhancesForStrings;

enum Status: string
{
    use WithEnhancesForStrings;

    case Draft     = 'draft';
    case Published = 'published';
}
```

All methods are static.

### names, values

```php
static names(): array
static values(): array
```

```php
Status::names();   // ['Draft', 'Published']
Status::values();  // ['draft', 'published']
```

### hasName, hasValue

```php
static hasName(string $name): bool
static hasValue(string|int $value): bool
```

Both comparisons are strict: `'1'` is not a value of an enum that has the integer `1`.

```php
Status::hasValue('draft');  // true
Status::hasName('draft');   // false
```

### tryFromName, fromName

```php
static tryFromName(string $name): ?static
static fromName(string $name): static
```

`tryFrom()` and `from()` of PHP look for a value, these two for a name. `fromName` throws
`InvalidParamException` when there is no such case.

```php
Status::tryFromName('Draft');  // Status::Draft
Status::tryFromName('Trash');  // null
Status::fromName('Trash');     // throws InvalidParamException: "Trash" is not a valid name for enum Status
```

### labels, toValueKeyArray, toKeyValueArray

```php
static labels(): array
static toValueKeyArray(): array
static toKeyValueArray(): array
```

`labels` and `toValueKeyArray` both give the names under the values, ready for a select box.
`toKeyValueArray` gives the values under the names.

```php
Status::labels();           // ['draft' => 'Draft', 'published' => 'Published']
Status::toKeyValueArray();  // ['Draft' => 'draft', 'Published' => 'published']
```

### random

```php
static random(): static
```

A random case.

```php
Status::random() instanceof Status;  // true
```

### casesToString, casesToEscapeString

```php
static casesToString(?callable $decorator = null, string $delimiter = ', '): string
static casesToEscapeString(string $delimiter = ', '): string
```

`casesToString` joins the values, or what the callback returns for each case. `casesToEscapeString`,
only in `WithEnhancesForStrings`, writes every value as an SQL string, with the apostrophes doubled,
for an `IN` list or the definition of a type.

```php
Status::casesToString();                                       // 'draft, published'
Status::casesToString(static fn(Status $s) => $s->name, '|');  // 'Draft|Published'
Status::casesToEscapeString();                                 // "'draft', 'published'"
```
