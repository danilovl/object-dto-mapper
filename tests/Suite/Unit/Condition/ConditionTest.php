<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\Condition;

use ArrayIterator;
use ArrayObject;
use Danilovl\ObjectDtoMapper\Condition\{
    ContextEquals,
    IsInitialized,
    NotEmpty,
    NotNull
};
use Danilovl\ObjectDtoMapper\Service\MappingContext;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Builtin\{
    FakeDoctrineProxy,
    FakeLazyCollection,
    ProfileEntity
};
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use stdClass;

final class ConditionTest extends TestCase
{
    #[DataProvider('provideNotNullCases')]
    public function testNotNull(mixed $value, bool $expected): void
    {
        $notNull = new NotNull;

        $this->assertSame($expected, $notNull($value));
    }

    #[DataProvider('provideNotEmptyCases')]
    public function testNotEmpty(mixed $value, bool $expected): void
    {
        $notEmpty = new NotEmpty;

        $this->assertSame($expected, $notEmpty($value));
    }

    public function testNotEmptyDoesNotConsumeGenerator(): void
    {
        $notEmpty = new NotEmpty;
        $generator = (static function (): Generator {
            yield 1;
            yield 2;
        })();

        $this->assertTrue($notEmpty($generator));
        $this->assertSame([1, 2], iterator_to_array($generator));
    }

    #[DataProvider('provideIsInitializedCases')]
    public function testIsInitialized(mixed $value, bool $expected): void
    {
        $isInitialized = new IsInitialized;

        $this->assertSame($expected, $isInitialized($value));
    }

    public function testIsInitializedWithNativeLazyObjects(): void
    {
        $isInitialized = new IsInitialized;
        $reflection = new ReflectionClass(ProfileEntity::class);
        $initializer = static function (ProfileEntity $profile): void {
            $profile->__construct('Prague');
        };

        $ghost = $reflection->newLazyGhost($initializer);
        $this->assertFalse($isInitialized($ghost));
        $this->assertTrue($reflection->isUninitializedLazyObject($ghost), 'check must not initialize the object');

        $reflection->initializeLazyObject($ghost);
        $this->assertTrue($isInitialized($ghost));

        $proxy = $reflection->newLazyProxy(static fn (): ProfileEntity => new ProfileEntity('Brno'));
        $this->assertFalse($isInitialized($proxy));

        $reflection->initializeLazyObject($proxy);
        $this->assertTrue($isInitialized($proxy));
    }

    #[DataProvider('provideContextEqualsCases')]
    public function testContextEquals(ContextEquals $condition, array $context, bool $expected): void
    {
        $mappingContext = new MappingContext([], [], 1, $context);
        $result = $condition('value', new stdClass, stdClass::class, $mappingContext);

        $this->assertSame($expected, $result);
    }

    public function testContextEqualsExposesConfiguration(): void
    {
        $condition = new ContextEquals('locale', 'cs');

        $this->assertSame('locale', $condition->key);
        $this->assertSame('cs', $condition->expected);
    }

    public static function provideNotNullCases(): Generator
    {
        yield 'null' => [null, false];
        yield 'zero' => [0, true];
        yield 'empty string' => ['', true];
        yield 'false' => [false, true];
        yield 'empty array' => [[], true];
        yield 'object' => [new stdClass, true];
    }

    public static function provideNotEmptyCases(): Generator
    {
        yield 'null' => [null, false];
        yield 'empty string' => ['', false];
        yield 'empty array' => [[], false];
        yield 'empty countable' => [new ArrayObject, false];
        yield 'empty iterator' => [new ArrayIterator([]), false];
        yield 'zero' => [0, true];
        yield 'float zero' => [0.0, true];
        yield 'string zero' => ['0', true];
        yield 'false' => [false, true];
        yield 'whitespace' => [' ', true];
        yield 'non-empty array' => [[null], true];
        yield 'non-empty countable' => [new ArrayObject([1]), true];
        yield 'plain object' => [new stdClass, true];
    }

    public static function provideIsInitializedCases(): Generator
    {
        yield 'null' => [null, true];
        yield 'scalar' => ['value', true];
        yield 'array' => [[1, 2], true];
        yield 'plain object' => [new ProfileEntity('Prague'), true];
        yield 'initialized doctrine proxy' => [new FakeDoctrineProxy('Prague', true), true];
        yield 'uninitialized doctrine proxy' => [new FakeDoctrineProxy('Prague', false), false];
        yield 'initialized lazy collection' => [new FakeLazyCollection([], true), true];
        yield 'uninitialized lazy collection' => [new FakeLazyCollection([], false), false];
    }

    public static function provideContextEqualsCases(): Generator
    {
        yield 'missing key' => [new ContextEquals('admin'), [], false];
        yield 'default expected true' => [new ContextEquals('admin'), ['admin' => true], true];
        yield 'truthy is not true' => [new ContextEquals('admin'), ['admin' => 1], false];
        yield 'custom expected' => [new ContextEquals('version', 2), ['version' => 2], true];
        yield 'strict comparison' => [new ContextEquals('version', 2), ['version' => '2'], false];
        yield 'expected null with null value' => [new ContextEquals('tenant', null), ['tenant' => null], true];
        yield 'expected null with missing key' => [new ContextEquals('tenant', null), [], false];
        yield 'array value' => [new ContextEquals('roles', ['ROLE_ADMIN']), ['roles' => ['ROLE_ADMIN']], true];
        yield 'other key' => [new ContextEquals('admin'), ['other' => true], false];
    }
}
