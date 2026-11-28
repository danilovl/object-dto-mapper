# AGENTS.md

## Project

`danilovl/object-dto-mapper` is a Symfony bundle that maps an object (usually a Doctrine entity) to a DTO.
The target DTO's constructor signature drives the mapping.

Features:
- `#[Map]` on constructor parameters/properties: `source` (property path), `if`/`ifContainer`, `transform`/`transformContainer`, `target`
- filtering by `#[Groups]` (`allowGroups`/`ignoreGroups`) and `#[Ignore]` from Symfony Serializer
- collection item type read from PHPDoc (`@param list<ItemDto> $items`) when `Map(target)` is not set
- custom context for handlers (`map(..., context: [...])`), lazy `mapIterable()` returning a `Generator`
- built-in handlers: `Condition\{IsInitialized, NotNull, NotEmpty, ContextEquals}`, `Transformer\FormatDateTime`
- unmapped-object protection, circular reference and max depth detection
- `debug:object-dto-mapper <class>` console command

Requirements: PHP 8.5+, Symfony 8.0+ (`property-access`, `dependency-injection`, `config`, `http-kernel`, `yaml`), `psr/container`.
Optional dependencies:
- `symfony/serializer`: groups and `#[Ignore]`
- `symfony/type-info` + `phpstan/phpdoc-parser`: PHPDoc collection types
- `symfony/console`: the debug command

## Commands

```bash
composer tests            # vendor/bin/phpunit tests/Suite
composer phpstan          # level 9, includes the custom app.* rules
composer cs-fixer         # fix code style
composer cs-fixer-check   # dry run (used in CI)
```

Docker: `docker-compose up -d`, then run the commands in the `php` service (`docker-compose exec php composer tests`).

## Structure

```
src/
  Attribute/            Map, MapIfCallableInterface, MapTransformCallableInterface
  Command/              DebugMapperCommand (registered only when symfony/console exists)
  Condition/            built-in Map(if) handlers
  DependencyInjection/  Configuration, ObjectDtoMapperExtension
    Compiler/           MapHandlerCompilerPass
  Exception/            MappingException and its subclasses
  Metadata/             ClassMetadata, ParameterMetadata, ParameterTypes, MetadataFactory, CollectionItemTypeResolver
  Resources/config/     services.yaml, console.yaml
  Service/              ObjectToDtoMapper(+Interface), MappingContext, CallableResolver, ResolvedCallable, SourceValue
  Transformer/          built-in Map(transform) handlers
  ObjectDtoMapperBundle.php
tests/
  Suite/                tests only
    Unit/               mirrors src/ (Attribute, Command, Condition, DependencyInjection, Exception, Metadata, Service, Transformer)
    Functional/         boots the real kernel
    PHPStan/Rule/       RuleTestCase tests of the custom PHPStan rules
  Support/              helper code only
    Kernel/TestKernel.php
    Mock/<Feature>/     DTOs, entities, handlers, containers used by tests
    PHPStan/Rule/       custom PHPStan rules (registered in phpstan.neon)
    PHPStan/Fixture/    code analysed by the rule tests, excluded from `composer phpstan`
```

## Architecture

- For every constructor parameter the pipeline is:
  1. `#[Ignore]` / groups (the source is not read)
  2. `Map(if: false)`
  3. read via PropertyAccess
  4. `if`/`ifContainer`
  5. `transform`/`transformContainer`
  6. null handling
  7. type conversion / nested or collection mapping
- A skipped or unreadable value falls back to the default value, then `null`, then an exception.
- `MetadataFactory` builds the metadata once per DTO class and caches it. It covers reflection, attributes, resolved callables and the inferred item type.
- `CallableResolver` turns closures, callables, invokable class strings, invokable objects and container services into a `ResolvedCallable`. Container services are cached.
- Handlers are called with up to four arguments: `(mixed $value, object $source, string $target, MappingContext $context)`. They receive as many as they declare. Built-in PHP functions get the value only.
- DI: `MapHandlerCompilerPass` tags every service implementing `MapIfCallableInterface`/`MapTransformCallableInterface`. The mapper receives those services through a service locator (`!tagged_locator`), never through `service_container`.
- Bundle options:
  - `allow_object_passthrough` (false)
  - `max_depth` (32)
  - `infer_collection_types` (true)
  - `datetime_format` (ATOM)
- Every exception extends `MappingException` and includes the property path, e.g. `(path: "items[2].author.name")`.
- Handler exceptions are wrapped in `MappingIfException`/`MappingTransformException`.

## Code style

- PHP 8.5+. Every file starts with `<?php declare(strict_types=1);` on one line.
- Strict types for all properties, parameters and return types; typed constants (`private const int LIMIT = 15;`).
- `readonly class` for stateless value objects and handlers. `ObjectToDtoMapper` stays a non-readonly, non-final class for backward compatibility.
- Group imports from one namespace: `use Symfony\Component\TypeInfo\Type\{CollectionType, ObjectType};`. Global classes are imported via `use` (`use DateTime;`).
- `new` without empty parentheses: `new ArrayCollection`.
  - Never write `new X()($value)`: php-cs-fixer turns it into `new X($value)`. Assign the object to a variable and invoke the variable.
- `static fn` only for short one-line expressions. Otherwise use a regular (`static`) closure; move multi-line logic into a method.
- Named arguments where they make multi-parameter calls easier to read.
- No array shapes `array{...}` in `src`: pass structured data as objects (`ParameterTypes`, `SourceValue`). Data provider rows in tests are allowed.
- No nested array functions (`array_values(array_unique($x))`): one operation per statement.
- Conditions:
  - Keep conditions simple.
  - A method call with arguments is not allowed directly in `if`/`elseif`/`while`/`do`/ternary/`foreach`/`match`/`switch`: assign it to a variable first.
  - Built-in functions (`is_string()`, `count()`, `in_array()`) are allowed.
- Array index: only a variable, constant or literal inside `[...]`.
- Arguments of a call:
  - no `sprintf()` result passed directly as an argument; assign it to `$message` first;
  - no object created with several arguments passed directly as an argument (also `throw new X(new Y($a, $b))`); attribute arguments are not affected;
  - no chain of two or more calls passed as an argument.
- A constructor with a single parameter is declared on one line: `public function __construct(private Foo $foo) {}`.
- Comments only explain a non-obvious "why"; nothing that restates the code.
- Property docblocks are multi-line (`/**\n * @var ...\n */`). Single-line `/** @var */` is allowed only inside function bodies.
- PSR-12 and `.php-cs-fixer.dist.php`.
- PHPStan level 9. Fix errors in code. Never add baseline entries or `ignoreErrors` without explicit user confirmation. The only intentional ignore is for `tests/Support/Mock/Inference/MissingClassDocDto.php`.

The rules marked with an identifier are enforced by `tests/Support/PHPStan/Rule/*`:

| Identifier | Rule |
|---|---|
| `app.noArrayShape` | no `array{...}` in src |
| `app.nestedArrayFunction` | no `array_*()` as argument of another function |
| `app.callInCondition` | no method call with arguments in a control structure |
| `app.computedArrayKey` | only variable/constant/literal as array key |
| `app.sprintfArgument` | no `sprintf()` as argument |
| `app.newArgument` | no multi-argument `new` as argument |
| `app.callChainArgument` | no call chain as argument |
| `app.singleParameterConstructor` | single-parameter constructor on one line |
| `app.testMethodOrder` | method order in test classes |
| `app.testMethodName` | test name max 40 characters |

## Tests

- `tests/Suite` contains only tests and `tests/Support` only helper code. Do not leave empty directories. The structure of `tests/Suite/Unit` mirrors `src/`.
- Unit tests: `PHPUnit\Framework\TestCase`, no kernel, dependencies via `createStub()`.
- Functional tests boot `Support/Kernel/TestKernel`, passing the bundle config to its constructor.
- Method order in a test class:
  1. properties
  2. `setUp`/`tearDown`
  3. test methods
  4. data providers (`public static function provide...Cases(): Generator`), after all tests
  5. private/protected helpers
- Test name: describe the behaviour in 3–5 words, max 40 characters including `test` (`testNullInPathUsesDefaultOrNull`). Details go into the body and assertions.
- Data provider name: `provide<Test>Cases` (`php_unit_data_provider_name`).
- Assertions are called via `$this->` (`php_unit_test_case_static_method_calls`). `self::` only in static data providers.
- The code style rules apply to tests too: assign expected objects, `sprintf()` messages and call chains to variables before asserting:

  ```php
  $message = sprintf('Non-nullable property "name" of "%s" is null', UserDto::class);
  $this->expectExceptionMessage($message);

  $entity = new MockEntity('John', 30);
  $result = $this->mapper->map($entity, UserDto::class);

  $expected = new UserDto('John', 30);
  $this->assertEquals($expected, $result);
  ```

- A new custom PHPStan rule gets a test in `tests/Suite/PHPStan/Rule/` and a fixture in `tests/Support/PHPStan/Fixture/` (one class per file, lines expected to fail are marked with `// error`).
- Fixtures live in `tests/Support/Mock/<Feature>/`. Every test is independent: reset static recorders in `setUp()`.
- A test that catches a found bug is never weakened to match the current behaviour: fix the code.
- No external services. Filesystem only in temporary directories.
- Cover new behaviour with many use cases: valid input, invalid input, edge cases, exact error messages including the path.
- Run the checks once at the end of a task, not after every change: `composer tests`, `composer phpstan`, `composer cs-fixer-check`.
