[![phpunit](https://github.com/danilovl/object-dto-mapper/actions/workflows/phpunit.yml/badge.svg)](https://github.com/danilovl/object-dto-mapper/actions/workflows/phpunit.yml)
[![downloads](https://img.shields.io/packagist/dt/danilovl/object-dto-mapper)](https://packagist.org/packages/danilovl/object-dto-mapper)
[![latest Stable Version](https://img.shields.io/packagist/v/danilovl/object-dto-mapper)](https://packagist.org/packages/danilovl/object-dto-mapper)
[![license](https://img.shields.io/packagist/l/danilovl/object-dto-mapper)](https://packagist.org/packages/danilovl/object-dto-mapper)

# Object to DTO mapper

## Description
A lightweight mapper that converts an object (Entity/model) to a DTO based on the DTO constructor signature.

Mapping is controlled via the `#[Map]` attribute on DTO constructor parameters / properties.

It supports conditional mapping (`if`), value transformations (`transform`), collections, nested objects,
enums, dates and filtering by Symfony Serializer `#[Groups]` — and it is safe by default: entities never leak into a DTO unmapped.

### Key features
- Map by matching a property name or from any property path via `Map(source)` (`profile.address.city`, `settings[theme]`)
- Conditional mapping: bool, callable, closure or container service (`Map(if)` / `Map(ifContainer)`)
- Transformations: callable, closure or container service (`Map(transform)` / `Map(transformContainer)`)
- Nested objects are mapped recursively based on the constructor parameter type (union types supported)
- Collections (arrays, `Traversable`, generators, Doctrine collections) are mapped item by item via `Map(target)`
  or the item type from PHPDoc (`@param list<ItemDto> $items`)
- Lazy mapping of big result sets with `mapIterable()` (returns a `Generator`)
- Custom context (`locale`, current user, API version, …) passed to every `if`/`transform` handler
- Built-in handlers: `IsInitialized` (no lazy loading / N+1), `NotNull`, `NotEmpty`, `ContextEquals`, `FormatDateTime`
- Automatic conversion of `DateTimeInterface` and enums (see [Type conversion](#type-conversion))
- Filter DTO properties by groups (`allowGroups`/`ignoreGroups`) and `#[Ignore]`, nested DTOs included
- Protection against leaking unmapped objects, circular references and too deep graphs
- Every error is a `MappingException` with the property path, e.g. `(path: "posts[3].author.name")`
- Metadata (reflection, attributes, resolved callables) is built once per DTO class and cached
- `debug:object-dto-mapper` console command shows how a DTO is mapped

## Requirements
- PHP 8.5+
- symfony/property-access 8.0+
- symfony/dependency-injection, symfony/config, symfony/http-kernel, symfony/yaml 8.0+
- psr/container 1.1+ or 2.0+
- symfony/serializer 8.0+ (optional, only for `#[Groups]` / `#[Ignore]`)
- symfony/type-info 8.0+ and phpstan/phpdoc-parser 2.0+ (optional, only for collection item types from PHPDoc)
- symfony/console 8.0+ (optional, only for the debug command)

## Installation

```bash
composer require danilovl/object-dto-mapper
```

With Symfony Flex the bundle is registered automatically. Otherwise add it to `config/bundles.php`:

```php
// config/bundles.php

return [
    // ...
    Danilovl\ObjectDtoMapper\ObjectDtoMapperBundle::class => ['all' => true]
];
```

That is all: `ObjectToDtoMapperInterface` can be injected right away, no service configuration is needed.

Optional features:

```bash
composer require symfony/serializer                      # #[Groups] and #[Ignore]
composer require symfony/type-info phpstan/phpdoc-parser  # collection item types from PHPDoc
```

## Quick start

```php
<?php declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'user')]
class UserEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    public int $id;

    #[ORM\Column(type: Types::STRING, length: 255)]
    public string $name;

    #[ORM\Column(type: Types::STRING, length: 255)]
    public string $password;

    #[ORM\Column(type: Types::INTEGER)]
    public int $age;

    #[ORM\Column(type: Types::STRING, enumType: UserStatus::class)]
    public UserStatus $status;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    public ?DateTimeImmutable $registeredAt = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    public ?string $email = null;
}
```

```php
<?php declare(strict_types=1);

namespace App\Dto;

final readonly class UserDto
{
    public function __construct(
        public string $name,
        public int $age,
        public string $status,          // backed enum -> its value
        public ?string $registeredAt,   // DateTimeInterface -> ATOM string
        public ?string $email,
    ) {}
}
```

```php
<?php declare(strict_types=1);

namespace App\Controller;

use App\Dto\UserDto;
use App\Entity\UserEntity;
use Danilovl\ObjectDtoMapper\Service\ObjectToDtoMapperInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class UserController
{
    public function __construct(private readonly ObjectToDtoMapperInterface $mapper) {}

    #[Route('/api/users/{id}', name: 'api_user', methods: ['GET'])]
    public function show(UserEntity $user): JsonResponse
    {
        return new JsonResponse($this->mapper->map($user, UserDto::class));
    }

    #[Route('/api/users', name: 'api_users', methods: ['GET'])]
    public function list(UserRepository $repository): JsonResponse
    {
        return new JsonResponse($this->mapper->mapCollection($repository->findAll(), UserDto::class));
    }
}
```

## Mapper API

```php
interface ObjectToDtoMapperInterface
{
    public function map(object $source, string $target, array $allowGroups = [], array $ignoreGroups = [], array $context = []): object;

    public function mapCollection(iterable $collection, string $target, array $allowGroups = [], array $ignoreGroups = [], array $context = []): array;

    public function mapIterable(iterable $collection, string $target, array $allowGroups = [], array $ignoreGroups = [], array $context = []): Generator;
}
```

| Method | Result |
|---|---|
| `map()` | one DTO |
| `mapCollection()` | array of DTOs; integer keys are re-indexed into a list, string keys are preserved |
| `mapIterable()` | `Generator` mapping items one by one while you iterate; source keys are yielded as is |

`ObjectToDtoMapper::getMetadata(string $class)` returns the cached mapping metadata of a DTO (used by the debug command).

Constructor options of `ObjectToDtoMapper`:

| Option | Default | Description |
|---|---|---|
| `$container` | `null` | PSR container (preferably a service locator) for `Map(ifContainer)`, `Map(transformContainer)` and invokable class-strings |
| `$propertyAccessor` | new accessor | Inject the cached `property_accessor` service in Symfony |
| `$allowObjectPassthrough` | `false` | Allow unmapped objects inside `array`/`mixed`/`object` parameters (see [Security](#security-unmapped-objects)) |
| `$maxDepth` | `32` | Maximum nesting depth of mapped objects |
| `$inferCollectionTypes` | `true` | Read the collection item type from PHPDoc when `Map(target)` is not set (see [Collections](#7-collections)) |
| `$dateTimeFormat` | `DateTimeInterface::ATOM` | Format used when a `DateTimeInterface` is mapped into a `string`/`mixed`/untyped parameter |

## Symfony integration

The bundle registers everything automatically:

- `ObjectToDtoMapper` service with the `ObjectToDtoMapperInterface` alias (autowiring works out of the box);
- the cached `property_accessor` service of the framework is injected when available;
- every service implementing `MapIfCallableInterface` or `MapTransformCallableInterface` is found by a compiler pass
  and is available to the mapper by its service id (class name) through a service locator — with or without
  `autoconfigure`, private services included; no tags are needed and the whole `service_container` is never exposed.

A handler only has to be a registered service (e.g. via the default `App\` resource of `services.yaml`)
and implement the interface:

```php
final class EmailGuardService implements MapIfCallableInterface
{
    public function __invoke(mixed $value, object $source, string $target): bool
    {
        return !empty($value);
    }
}

final class UserDto
{
    public function __construct(
        #[Map(ifContainer: EmailGuardService::class)]
        public ?string $email = null,
    ) {}
}
```

The service is looked up by the id used in the attribute, so for a service registered under a custom id
use that id: `#[Map(ifContainer: 'app.email_guard')]`.

### Configuration (optional)

```yaml
# config/packages/danilovl_object_dto_mapper.yaml
danilovl_object_dto_mapper:
    allow_object_passthrough: false # see "Security: unmapped objects"
    max_depth: 32                   # maximum nesting depth of mapped objects
    infer_collection_types: true    # collection item type from PHPDoc (list<ItemDto>, ItemDto[])
    datetime_format: 'Y-m-d\TH:i:sP' # DateTimeInterface -> string format (ATOM by default)
```

### Debug command

With `symfony/console` installed the bundle registers `debug:object-dto-mapper`:

```bash
bin/console debug:object-dto-mapper 'App\Dto\UserDto'
```

```
 ----------- --------- -------------- ----------------------------- --------------- --------------------------------------- ----------- ---------
  Parameter   Type      Source         Target                        Groups          If                                      Transform   Default
 ----------- --------- -------------- ----------------------------- --------------- --------------------------------------- ----------- ---------
  $name       string    name           -                             public          -                                       trim        -
  $city       ?string   profile.city   -                             -               -                                       -           NULL
  $posts      array     posts          App\Dto\PostDto (PHPDoc)      public, admin   Danilovl\...\Condition\IsInitialized   -           []
  $password   ?string   password       -                             #[Ignore]       -                                       -           NULL
 ----------- --------- -------------- ----------------------------- --------------- --------------------------------------- ----------- ---------
```

It validates the DTO the same way the mapper does: an invalid `Map(source)`, a missing class or callable is reported as an error.

### Without Symfony

The mapper can be created manually; pass any PSR-11 container for container handlers:

```php
$mapper = new ObjectToDtoMapper(container: $psrContainer);
```

## Where to put `#[Map]`

The mapper reads the target constructor. For every constructor parameter the `#[Map]` attribute is looked up:

1. on the constructor-promoted property (the usual case);
2. on a regular (non-promoted) constructor parameter;
3. on a class property with the same name as the parameter.

```php
final class ArticleDto
{
    #[Map(source: 'headline')]
    public string $title;

    public string $slug;

    public function __construct(string $title, #[Map(source: 'name')] string $slug)
    {
        $this->title = $title;
        $this->slug = mb_strtolower($slug);
    }
}
```

Inherited constructors (also with `private` promoted properties) and variadic parameters (`string ...$tags`) are supported.
The target must be a concrete class with a public constructor.

## #[Map] attribute

```php
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
readonly class Map
{
    public function __construct(
        public ?string $target = null,             // DTO class for collection items / nested object
        public ?string $source = null,             // property path in the source object
        public mixed $if = null,                   // bool | callable | Closure | invokable object
        public ?string $ifContainer = null,        // service id (MapIfCallableInterface)
        public mixed $transform = null,            // callable | Closure | invokable object
        public ?string $transformContainer = null  // service id (MapTransformCallableInterface)
    ) {}
}
```

Configuration is validated when the attribute is instantiated:
- `if` and `ifContainer` cannot be used together — `MappingIfException`
- `transform` and `transformContainer` cannot be used together — `MappingTransformException`
- `ifContainer`/`transformContainer` must be non-empty strings
- `if` must be bool, string, array, Closure or invokable object; `transform` must be string, array, Closure or invokable object

### Supported callable forms for `if` and `transform`

| Form | Example |
|---|---|
| Closure (PHP 8.5) | `#[Map(transform: static function (string $v): string { return trim($v); })]` |
| First-class callable (PHP 8.5) | `#[Map(transform: mb_strtoupper(...))]` |
| Function name | `#[Map(transform: 'trim')]` |
| Static method string | `#[Map(if: EmailGuard::class . '::notEmpty')]` |
| Static method array | `#[Map(if: [EmailGuard::class, 'notEmpty'])]` |
| Invokable class | `#[Map(transform: Uppercase::class)]` |
| Invokable object (with arguments) | `#[Map(transform: new FormatDateTime('d.m.Y'))]` |

An invokable class-string is taken from the container when the container has it, otherwise it is instantiated
with `new` (it must not have required constructor arguments). Resolved callables are cached per DTO class.

Handlers receive up to four arguments: `(mixed $value, object $source, string $target, MappingContext $context)`,
where `$target` is the DTO class being created and `$context` gives access to the [custom context](#10-custom-context).
A handler declaring fewer parameters receives fewer arguments; built-in PHP functions (`trim`, `strlen`, …)
receive only the value. An invokable object (`new X(...)`) is created once together with the DTO metadata,
so it must be stateless.

## Mapping pipeline

For every constructor parameter the mapper performs these steps in this order:

1. **Ignore / groups** — if the property has `#[Ignore]` or is excluded by `allowGroups`/`ignoreGroups`, the source is not touched at all (getters are not called).
2. **`Map(if: false)`** — skips the property without reading the source.
3. **Read** the value once from `source` (property name by default) using Symfony PropertyAccess (public property, getter `getX()`/`isX()`/`hasX()`, array index, nested path).
4. **Condition** `if`/`ifContainer` — the result is cast to bool.
5. **Transform** `transform`/`transformContainer`.
6. **Null handling** and **type conversion** / nested mapping.

### Skipped or unreadable values

When a property is excluded by groups, skipped by a condition or the source path cannot be read
(missing or private property, uninitialized typed property, `null` in the middle of a path):

1. the constructor default value is used, if any;
2. otherwise `null`, if the parameter is nullable;
3. otherwise an exception is thrown:

| Reason | Exception |
|---|---|
| `#[Ignore]` | `RuntimeException` (`... is excluded by #[Ignore]`) |
| excluded by `ignoreGroups` / `allowGroups` | `RuntimeException` (`... is restricted by ignoreGroups filter`) |
| `if` / `ifContainer` returned false | `MappingIfException` (`... skipped by Map(if) condition`) |
| source path cannot be read | `NoSuchPropertyException` |

### Null values

When the read (or transformed) value is `null`:
- nullable parameter → `null` (an explicit `null` from the source wins over the default value);
- non-nullable parameter with a default value → the default value;
- otherwise → `RuntimeException` (`Non-nullable property "x" of "Dto" is null`).

Object default values (`public Options $options = new Options`) are created fresh for every DTO.

## Type conversion

| Source value | Parameter type | Result |
|---|---|---|
| object | class/interface the object already is an instance of | the object as is |
| `DateTimeInterface` | `string`, `mixed`, untyped | string in `datetime_format` (`DateTimeInterface::ATOM` by default) |
| `DateTimeInterface` | `DateTimeImmutable` / `DateTime` (or subclass) | converted via `createFromInterface()` |
| `BackedEnum` | `string` / `int` | `->value` (int-backed enum to `string` is cast) |
| `UnitEnum` | `string` | `->name` |
| enum | `mixed`, `object`, untyped | the enum as is |
| `int`/`string` | `BackedEnum` | `Enum::tryFrom()`; invalid value → `RuntimeException` |
| object | concrete DTO class (also inside a union type) | mapped recursively |
| object | interface / abstract class it does not implement | `RuntimeException` — use `Map(target)` |
| iterable | `array` / `iterable` with `Map(target)` or PHPDoc item type | every item mapped to the target |
| `Traversable` | `array` / `iterable` without `Map(target)` | converted to array |
| scalar | scalar | passed as is (PHP coercion applies) |

## Usage examples

### 1) Map from another field or a nested path (source)
```php
final class UserDto
{
    public function __construct(
        #[Map(source: 'altName')]
        public string $name,
        #[Map(source: 'profile.address.city')]
        public ?string $city,          // null when profile or address is null
        #[Map(source: 'settings[theme]')]
        public string $theme = 'light',
    ) {}
}
```

### 2) Conditional mapping: simple flags
```php
final class DtoIfBool
{
    public function __construct(
        #[Map(if: true)]
        public string $name,
        #[Map(if: false)]
        public ?int $age = null,
    ) {}
}
```

### 3) Conditional mapping: callable or closure
```php
final class DtoIfCallable
{
    public function __construct(
        public string $name,
        #[Map(if: [EmailGuard::class, 'allowIfNotEmpty'])]
        public ?string $email = null,
        #[Map(if: static function (mixed $value, UserEntity $source): bool {
            return $source->isPhonePublic();
        })]
        public ?string $phone = null,
    ) {}
}

final class EmailGuard
{
    public static function allowIfNotEmpty(?string $value): bool
    {
        return !empty($value);
    }
}
```

### 4) Conditional mapping via container (ifContainer)
```php
final class DtoIfContainer
{
    public function __construct(
        public string $name,
        #[Map(ifContainer: EmailGuardService::class)]
        public ?string $email = null,
    ) {}
}

final class EmailGuardService implements MapIfCallableInterface
{
    public function __construct(private readonly Security $security) {}

    public function __invoke(mixed $value, object $source, string $target): bool
    {
        return $this->security->isGranted('ROLE_ADMIN');
    }
}
```

### 5) Transform
```php
final class DtoTransform
{
    public function __construct(
        #[Map(transform: Uppercase::class)]
        public string $name,
        #[Map(transform: mb_strtolower(...))]
        public string $login,
        #[Map(transform: static function (?string $v): ?string {
            return $v === null ? null : mb_strtoupper(mb_trim($v));
        })]
        public ?string $email = null,
    ) {}
}

final class Uppercase
{
    public function __invoke(string $value): string
    {
        return mb_strtoupper($value);
    }
}
```

The value is passed to the transformer as is, including `null`: make the transformer null-safe for nullable sources.
The transformer result goes through the normal [type conversion](#type-conversion), so returning a `DateTimeInterface`
into a `string` parameter produces an ATOM string. A transformer result is trusted: it is not checked by the
unmapped-object protection.

### 6) Transform using a service (transformContainer)
```php
final class DtoTransformService
{
    public function __construct(
        #[Map(transformContainer: PriceFormatter::class)]
        public string $price,
    ) {}
}

final class PriceFormatter implements MapTransformCallableInterface
{
    public function __construct(private readonly NumberFormatter $formatter) {}

    public function __invoke(mixed $value, object $source, string $target): mixed
    {
        return $this->formatter->formatCurrency((float) $value, 'EUR');
    }
}
```

### 7) Collections
```php
final class OrderDto
{
    /**
     * @param OrderItemDto[] $items
     */
    public function __construct(
        #[Map(target: OrderItemDto::class)]
        public array $items,
    ) {}
}
```

With `symfony/type-info` and `phpstan/phpdoc-parser` installed `Map(target)` is not needed: the item class is read
from the PHPDoc you already write for static analysis:

```php
final class OrderDto
{
    /**
     * @param list<OrderItemDto> $items
     * @param array<string, TagDto> $tags
     * @param list<self> $children
     */
    public function __construct(
        public array $items,
        public array $tags,
        public array $children = [],
    ) {}
}
```

- Supported: `list<X>`, `X[]`, `array<K, X>`, `iterable<K, X>`, `non-empty-list<X>`, nullable forms (`list<X>|null`, `array<X|null>`),
  short names resolved via `use` statements (aliases included), fully qualified names and `self`.
- The type is read from `@param` of the constructor, then from `@var` of the property with the same name (promoted or not).
- The parameter must be typed `array` or `iterable`; `Map(target)` always wins over PHPDoc.
- Only a single concrete DTO class is inferred. Unions of several classes (`list<A|B>`), interfaces, enums, scalars
  and unknown classes are not inferred — objects in such collections are still protected by
  [unmapped-object protection](#security-unmapped-objects).
- Disable with `infer_collection_types: false` (or `new ObjectToDtoMapper(inferCollectionTypes: false)`).

- Works with arrays, `Traversable` (Doctrine `Collection`), generators.
- Integer keys are re-indexed into a list (a Doctrine collection after `removeElement()` still serializes as a JSON array); string keys are preserved.
- `null` items are kept as `null`; scalar items throw `RuntimeException`.
- Items that already are instances of the target are kept.
- `$mapper->mapCollection($entities, OrderItemDto::class)` maps a top-level collection.
- `$mapper->mapIterable($query->toIterable(), OrderItemDto::class)` maps lazily, see [Lazy iteration](#12-lazy-iteration-of-big-result-sets).

### 8) Nested objects
If the parameter type is a concrete class, the source object is mapped recursively:
```php
final class UserDto
{
    public function __construct(
        public string $name,
        public ProfileDto $profile,
        public ?AddressDto $address,          // null stays null
        public AddressDto|string $location,   // union types are supported
    ) {}
}
```

For an interface or abstract parameter type specify the class with `Map(target)`:
```php
#[Map(target: PostalAddressDto::class)]
public AddressInterface $address,
```

### 9) Groups (allowGroups/ignoreGroups)
Mark DTO properties with `Symfony\Component\Serializer\Attribute\Groups`:
```php
final class UserDto
{
    public function __construct(
        #[Groups(['public'])]
        public string $name,
        #[Groups(['admin'])]
        public ?string $email = null,
        public ?int $age = null,           // no group
    ) {}
}

$mapper->map($user, UserDto::class, allowGroups: ['public']);                       // name
$mapper->map($user, UserDto::class, allowGroups: ['public', 'admin']);              // name, email
$mapper->map($user, UserDto::class, ignoreGroups: ['admin']);                       // name, age
$mapper->map($user, UserDto::class, allowGroups: ['public'], ignoreGroups: ['x']);  // name
```

Rules (same as Symfony Serializer):
- `allowGroups` not empty → only properties belonging to at least one of the groups are mapped; properties without groups are excluded.
- `ignoreGroups` → properties belonging to any of the groups are excluded; `ignoreGroups` wins over `allowGroups`.
- Groups are applied to nested DTOs and collection items as well.
- An excluded property gets its default value or `null`; a non-nullable property without default throws `RuntimeException`.

`Symfony\Component\Serializer\Attribute\Ignore` excludes a property always, independent of groups:

```php
final class UserDto
{
    public function __construct(
        public string $name,
        #[Ignore]
        public ?string $passwordHash = null,   // never read from the source
    ) {}
}
```

### 10) Custom context

Pass any data the handlers need — locale, current user, API version, feature flags — as `context`.
It is available in every handler of the whole graph (nested DTOs and collection items included) via the fourth argument:

```php
final class ProductDto
{
    public function __construct(
        #[Map(transform: [Translator::class, 'translate'])]
        public string $title,
        #[Map(if: new ContextEquals('admin'))]
        public ?float $purchasePrice = null,
        #[Map(source: 'stock', if: new ContextEquals('version', 2))]
        public ?int $stock = null,
    ) {}
}

final class Translator
{
    public static function translate(string $value, object $source, string $target, MappingContext $context): string
    {
        return $context->get('locale', 'en') === 'cs' ? self::toCzech($value) : $value;
    }
}

$mapper->map($product, ProductDto::class, context: ['locale' => 'cs', 'admin' => $this->isGranted('ROLE_ADMIN'), 'version' => 2]);
```

`MappingContext` methods for handlers: `has(string $key)`, `get(string $key, mixed $default = null)`, `$context` (the whole array),
`getPath()` (current property path, e.g. `items[2].title`) and `getDepth()`. The context is not shared between `map()` calls.

Container services keep implementing `MapIfCallableInterface`/`MapTransformCallableInterface` and may declare
the context as an optional fourth parameter:

```php
final class PriceFormatter implements MapTransformCallableInterface
{
    public function __invoke(mixed $value, object $source, string $target, ?MappingContext $context = null): mixed
    {
        return $this->formatter->formatCurrency((float) $value, $context?->get('currency', 'EUR') ?? 'EUR');
    }
}
```

### 11) Built-in conditions and transformers

| Handler | Use | Result |
|---|---|---|
| `Condition\IsInitialized` | `#[Map(if: new IsInitialized)]` | skips an uninitialized PHP lazy object (ghost or proxy), Doctrine proxy (`__isInitialized()`) or Doctrine `PersistentCollection` (`isInitialized()`); the relation is **not loaded** |
| `Condition\NotNull` | `#[Map(if: new NotNull)]` | skips `null` (useful for a non-nullable parameter with a default value) |
| `Condition\NotEmpty` | `#[Map(if: new NotEmpty)]` | skips `null`, `''`, `[]` and an empty `Countable`; unlike `empty()`, `0`, `'0'` and `false` are mapped |
| `Condition\ContextEquals` | `#[Map(if: new ContextEquals('admin'))]`, `new ContextEquals('version', 2)` | maps only when the context key exists and is strictly equal to the expected value (`true` by default) |
| `Transformer\FormatDateTime` | `#[Map(transform: new FormatDateTime('d.m.Y', 'Europe/Prague'))]` | formats a `DateTimeInterface` (optionally converted to a timezone, the source is not modified); `null` stays `null` |

Avoid N+1 queries — map relations only when they were already fetched (e.g. with a `JOIN`):

```php
final class OrderDto
{
    /**
     * @param list<OrderItemDto> $items
     */
    public function __construct(
        public int $id,
        #[Map(if: new IsInitialized)]
        public ?CustomerDto $customer = null,
        #[Map(if: new IsInitialized)]
        public array $items = [],
        #[Map(source: 'createdAt', transform: new FormatDateTime('Y-m-d'))]
        public ?string $createdDate = null,
    ) {}
}
```

Invalid `FormatDateTime` configuration (empty format, unknown timezone) throws `MappingTransformException`
when the DTO metadata is built; a non-date value throws `MappingTransformException` with the property path.

### 12) Lazy iteration of big result sets

`mapIterable()` maps one item per iteration step, so an export over a large Doctrine query does not keep every DTO in memory:

```php
$query = $em->createQuery('SELECT u FROM App\Entity\User u');

foreach ($mapper->mapIterable($query->toIterable(), UserDto::class, allowGroups: ['export']) as $index => $dto) {
    $csv->insertOne((array) $dto);

    if ($index % 500 === 0) {
        $em->clear();
    }
}
```

- The target class is validated immediately, before the first item is read.
- Keys of the source are yielded as is (also duplicated and object keys of generators).
- Mapping errors are thrown during the iteration step of the broken item, with its key in the path (`[42].email`).

## Security: unmapped objects

An object that is not mapped to a DTO is never put into the DTO as is. Without this protection an entity inside
an `array`, `mixed`, `object` or untyped parameter would be serialized with all its public fields (password hash, tokens, …):

```php
final class UserListDto
{
    public function __construct(public array $users) {}  // no Map(target)
}

$mapper->map($group, UserListDto::class);
// UnmappedObjectException: Refusing to pass unmapped object of class "App\Entity\UserEntity" into property "users" ...
```

Allowed without mapping:
- scalars, arrays of scalars;
- `DateTimeInterface` and enums;
- an object whose class is **explicitly** declared as the parameter type (`public UserEntity $user`);
- the result of a transformer.

Fix the DTO by declaring a DTO type / `Map(target)` / `Map(transform)`, or disable the check globally with
`new ObjectToDtoMapper(allowObjectPassthrough: true)`.

## Recursion

- Circular references (`Author → posts → Post → author → Author`) throw `CircularReferenceException`
  with the path where the cycle was found. Break the cycle with a separate summary DTO, groups or `Map(if)`.
- The same object used in several non-cyclic places (one author of several posts) is fine.
- Graphs deeper than `maxDepth` (default 32) throw `MaxDepthException`.

## Exceptions

All exceptions extend `Danilovl\ObjectDtoMapper\Exception\MappingException` (which extends `\RuntimeException`),
so a single `catch (MappingException)` is enough. Messages contain the property path, e.g. `(path: "items[2].author.name")`.

| Exception | When |
|---|---|
| `NoSuchClassException` | target class or `Map(target)` class or invokable class does not exist |
| `NoSuchPropertyException` | source cannot be read for a non-nullable property without default |
| `MappingIfException` | invalid `if`/`ifContainer` definition, handler failed, non-nullable property skipped |
| `MappingTransformException` | invalid `transform`/`transformContainer` definition or handler failed |
| `UnmappedObjectException` | an unmapped object would be put into the DTO |
| `CircularReferenceException` | circular reference in the source graph |
| `MaxDepthException` | graph deeper than `maxDepth` |
| `RuntimeException` | invalid target class, null for non-nullable, group restriction, invalid enum value, type mismatch (`TypeError` is attached as previous) |

Exceptions thrown by `if`/`transform` handlers are wrapped into `MappingIfException`/`MappingTransformException`;
the original exception is available via `getPrevious()`.

## Upgrade notes

### Custom context, PHPDoc collections, built-in handlers

- `ObjectToDtoMapperInterface` got the `$context` parameter in `map()`/`mapCollection()` and a new method `mapIterable()`.
  Only your own implementations or decorators of the interface have to be updated; calls stay compatible.
- Handlers may receive a fourth argument `MappingContext`. Closures/functions with up to three parameters
  are called exactly as before; variadic handlers now receive four arguments.
- `Map(if)`/`Map(transform)` accept invokable objects (`new FormatDateTime('Y-m-d')`); the validation messages
  now mention "invokable object".
- An `array`/`iterable` parameter whose PHPDoc names a single concrete DTO class (`list<ItemDto>`) is now mapped
  item by item. Previously such a collection of entities threw `UnmappedObjectException`
  (or was passed as is with `allow_object_passthrough`). Set `infer_collection_types: false` to keep the old behaviour.
- `#[Ignore]` of Symfony Serializer is respected.
- New bundle options: `infer_collection_types`, `datetime_format`; new console command `debug:object-dto-mapper`.

### Previous versions

- **`allowGroups` now works on its own.** Previously it was ignored unless `ignoreGroups` was also set, so
  `map($e, Dto::class, allowGroups: ['public'])` mapped every property.
- Unmapped objects inside `array`/`mixed`/`object`/untyped parameters now throw `UnmappedObjectException`
  (use `allowObjectPassthrough: true` to restore the old behaviour).
- Collections keep `null` items and string keys; scalar items throw instead of being silently dropped.
- A `null` source value for a non-nullable parameter with a default value now uses the default instead of throwing.
- A non-readable source for a non-nullable parameter without default throws `NoSuchPropertyException` instead of a `TypeError`.
- Errors in transform definitions throw `MappingTransformException` (previously `MappingIfException`).
- `#[Map]` targets properties and parameters only (`TARGET_CLASS` and `IS_REPEATABLE` were never used).
- `symfony/serializer` is optional, `psr/container` is now a declared dependency.
- New method `mapCollection()` in `ObjectToDtoMapperInterface`.
- The package is now a Symfony bundle (`ObjectDtoMapperBundle`): remove the manual service definition of the mapper
  (and the `$container: '@service_container'` argument) from your `services.yaml`.

## License
This package is open-sourced software licensed under the [MIT](https://opensource.org/licenses/MIT).
