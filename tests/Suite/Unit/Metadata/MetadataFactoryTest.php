<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\Metadata;

use ArrayIterator;
use Countable;
use Danilovl\ObjectDtoMapper\Metadata\{
    MetadataFactory,
    ParameterMetadata
};
use Danilovl\ObjectDtoMapper\Service\CallableResolver;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemDto;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Conversion\{
    AddressInterface,
    Status
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\DTO\MockDtoWithoutConstructor;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Metadata\{
    BaseTypesDto,
    TypesDto
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Shape\{
    AbstractBaseDto,
    PrivateConstructorDto
};
use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Traversable;

final class MetadataFactoryTest extends TestCase
{
    private MetadataFactory $factory;

    protected function setUp(): void
    {
        $this->factory = new MetadataFactory(new CallableResolver);
    }

    #[DataProvider('provideIsMappableClassCases')]
    public function testIsMappableClass(string $class, bool $expected): void
    {
        $this->assertSame($expected, $this->factory->isMappableClass($class));
    }

    public function testMetadataIsCached(): void
    {
        $first = $this->factory->getMetadata(TypesDto::class);
        $second = $this->factory->getMetadata(TypesDto::class);

        $this->assertSame($first, $second);
        $this->assertSame(TypesDto::class, $first->class);
        $this->assertCount(9, $first->parameters);
    }

    /**
     * @param list<string> $builtinTypes
     * @param list<class-string> $classTypes
     */
    #[DataProvider('provideParameterTypesCases')]
    public function testParameterTypes(int $index, array $builtinTypes, array $classTypes, bool $allowsNull): void
    {
        $parameter = $this->parameter($index);

        $this->assertSame($builtinTypes, $parameter->builtinTypes);
        $this->assertSame($classTypes, $parameter->classTypes);
        $this->assertSame($allowsNull, $parameter->allowsNull);
    }

    public function testUntypedParameterIsLoose(): void
    {
        $untyped = $this->parameter(0);
        $nullable = $this->parameter(1);

        $this->assertTrue($untyped->isLoose());
        $this->assertNull($untyped->type);
        $this->assertFalse($nullable->isLoose());
        $this->assertTrue($nullable->acceptsBuiltin('string'));
        $this->assertFalse($nullable->acceptsBuiltin('int'));
    }

    public function testAttributesAreRead(): void
    {
        $grouped = $this->parameter(7);

        $this->assertSame(['public', 'admin'], $grouped->groups);
        $this->assertSame('profile.city', (string) $grouped->sourcePath);
        $this->assertTrue($grouped->hasDefault);
        $this->assertSame('default', $grouped->getDefaultValue());
        $this->assertFalse($grouped->ignored);
    }

    public function testDefaultsWithoutAttributes(): void
    {
        $nullable = $this->parameter(1);

        $this->assertSame('nullable', (string) $nullable->sourcePath);
        $this->assertSame([], $nullable->groups);
        $this->assertFalse($nullable->hasDefault);
        $this->assertNull($nullable->mapTarget);
        $this->assertNull($nullable->inferredItemTarget);
        $this->assertNull($nullable->ifConstant);
        $this->assertNull($nullable->ifCallable);
        $this->assertNull($nullable->transformCallable);
    }

    public function testVariadicParameter(): void
    {
        $numbers = $this->parameter(8);

        $this->assertTrue($numbers->isVariadic);
        $this->assertFalse($numbers->hasDefault);
        $this->assertSame(['int'], $numbers->builtinTypes);
    }

    public function testNoInferenceWithoutResolver(): void
    {
        $parameter = $this->factory->getMetadata(TypesDto::class)->parameters[0];

        $this->assertNull($parameter->inferredItemTarget);
    }

    public static function provideIsMappableClassCases(): Generator
    {
        yield 'concrete DTO' => [ItemDto::class, true];
        yield 'internal class' => [DateTimeImmutable::class, false];
        yield 'enum' => [Status::class, false];
        yield 'abstract class' => [AbstractBaseDto::class, false];
        yield 'interface' => [AddressInterface::class, false];
        yield 'private constructor' => [PrivateConstructorDto::class, false];
        yield 'no constructor' => [MockDtoWithoutConstructor::class, false];
        yield 'missing class' => ['App\Missing\Dto', false];
    }

    public static function provideParameterTypesCases(): Generator
    {
        yield 'untyped' => [0, ['mixed'], [], true];
        yield 'nullable' => [1, ['string'], [], true];
        yield 'union' => [2, ['string', 'int', 'null'], [], true];
        yield 'self is resolved' => [3, [], [TypesDto::class, ItemDto::class], false];
        yield 'nullable parent is resolved' => [4, [], [BaseTypesDto::class], true];
        yield 'intersection' => [5, [], [Countable::class, Traversable::class], false];
        yield 'DNF type' => [6, ['null'], [Countable::class, Traversable::class, ArrayIterator::class], true];
    }

    private function parameter(int $index): ParameterMetadata
    {
        return $this->factory->getMetadata(TypesDto::class)->parameters[$index];
    }
}
