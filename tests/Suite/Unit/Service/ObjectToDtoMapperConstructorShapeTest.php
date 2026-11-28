<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\Service;

use Danilovl\ObjectDtoMapper\Exception\{
    NoSuchPropertyException,
    RuntimeException
};
use Danilovl\ObjectDtoMapper\Service\ObjectToDtoMapper;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Conversion\{
    AddressEntity,
    AddressInterface,
    Status
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Entity\{
    Holder,
    MockEntity
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Shape\{
    AbstractBaseDto,
    DefaultObjectDto,
    GetterDto,
    GetterEntity,
    InheritedConstructorDto,
    InvalidPathDto,
    NonPromotedParameterAttributeDto,
    NonPromotedPropertyAttributeDto,
    NonPromotedWithoutPropertyDto,
    NullableNameDto,
    NullWithDefaultDto,
    PrivateConstructorDto,
    ProfileEntity,
    PropertyPathDto,
    RequiredNameDto,
    TagsEntity,
    TypeMismatchDto,
    UninitializedEntity,
    UserWithProfileEntity,
    VariadicDto
};
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TypeError;

class ObjectToDtoMapperConstructorShapeTest extends TestCase
{
    private ObjectToDtoMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new ObjectToDtoMapper;
    }

    public function testAttributeOnNonPromotedParameter(): void
    {
        $entity = new MockEntity('John', 1);
        $result = $this->mapper->map($entity, NonPromotedParameterAttributeDto::class);

        $this->assertSame('John', $result->title);
    }

    public function testAttributeOnSameNamedProperty(): void
    {
        $entity = new MockEntity('John', 1);
        $result = $this->mapper->map($entity, NonPromotedPropertyAttributeDto::class);

        $this->assertSame('John', $result->title);
    }

    public function testNonPromotedParameterWithoutProperty(): void
    {
        $entity = new MockEntity('John', 1);
        $result = $this->mapper->map($entity, NonPromotedWithoutPropertyDto::class);

        $this->assertSame('JOHN', $result->upperName);
    }

    public function testInheritedPrivatePromotedProperty(): void
    {
        $entity = new MockEntity('John', 33);
        $result = $this->mapper->map($entity, InheritedConstructorDto::class);

        $this->assertSame('John', $result->getName());
        $this->assertSame(33, $result->getYears());
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('provideVariadicParameterCases')]
    public function testVariadicParameter(object $source, array $expected): void
    {
        $result = $this->mapper->map($source, VariadicDto::class);

        $this->assertSame($expected, $result->tags);
    }

    public function testObjectDefaultValueIsFreshForEveryDto(): void
    {
        $firstEntity = new MockEntity('A', 1);
        $secondEntity = new MockEntity('B', 1);

        $first = $this->mapper->map($firstEntity, DefaultObjectDto::class);
        $second = $this->mapper->map($secondEntity, DefaultObjectDto::class);

        $this->assertTrue($first->options->enabled);
        $this->assertNotSame($first->options, $second->options);
    }

    /**
     * @param class-string $target
     */
    #[DataProvider('provideInvalidTargetClassCases')]
    public function testInvalidTargetClass(string $target, string $message): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($message);

        $entity = new MockEntity('A', 1);
        $this->mapper->map($entity, $target);
    }

    public function testPropertyPathSource(): void
    {
        $address = new AddressEntity('Prague', 'Wenceslas');
        $profile = new ProfileEntity($address);
        $entity = new UserWithProfileEntity('John', $profile, ['theme' => 'dark']);

        $result = $this->mapper->map($entity, PropertyPathDto::class);

        $expected = new PropertyPathDto('Prague', 'Wenceslas', 'dark');
        $this->assertEquals($expected, $result);
    }

    public function testNullInPathUsesDefaultOrNull(): void
    {
        $withoutProfile = new UserWithProfileEntity('John');
        $withoutAddress = new UserWithProfileEntity('John', new ProfileEntity);
        $expected = new PropertyPathDto(null, 'unknown', null);

        $this->assertEquals($expected, $this->mapper->map($withoutProfile, PropertyPathDto::class));
        $this->assertEquals($expected, $this->mapper->map($withoutAddress, PropertyPathDto::class));
    }

    public function testInvalidPropertyPathThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $message = sprintf('Map(source) "name[" of property "name" in "%s" is not a valid property path', InvalidPathDto::class);
        $this->expectExceptionMessage($message);

        $entity = new MockEntity('A', 1);
        $this->mapper->map($entity, InvalidPathDto::class);
    }

    public function testGettersAreUsed(): void
    {
        $entity = new GetterEntity('John', true, false);
        $result = $this->mapper->map($entity, GetterDto::class);

        $expected = new GetterDto('John', true, false);
        $this->assertEquals($expected, $result);
    }

    public function testUninitializedPropertyIsUnreadable(): void
    {
        $this->assertNull($this->mapper->map(new UninitializedEntity, NullableNameDto::class)->name);
    }

    public function testUnreadableRequiredPropertyThrows(): void
    {
        $this->expectException(NoSuchPropertyException::class);
        $message = sprintf(
            'Non-nullable property "name" of "%s" has no default value and source path "name" cannot be read from "%s" (path: "name")',
            RequiredNameDto::class,
            Holder::class
        );
        $this->expectExceptionMessage($message);

        $this->mapper->map(new Holder, RequiredNameDto::class);
    }

    public function testNullSourceUsesDefaultOrNull(): void
    {
        $result = $this->mapper->map(new Holder, NullWithDefaultDto::class);
        $this->assertSame('default@example.com', $result->email);
        $this->assertSame('nullable default', $result->name);

        $entity = new MockEntity('ignored', 1, null);
        $result = $this->mapper->map($entity, NullWithDefaultDto::class);
        $this->assertSame('default@example.com', $result->email);
    }

    public function testExplicitNullWinsOverDefault(): void
    {
        $entity = new class() {
            public ?string $name = null;
        };

        $result = $this->mapper->map($entity, NullWithDefaultDto::class);

        $this->assertNull($result->name);
    }

    public function testTypeErrorIsWrapped(): void
    {
        $entity = new MockEntity('John', 1);

        try {
            $this->mapper->map($entity, TypeMismatchDto::class);
            $this->fail('Exception expected');
        } catch (RuntimeException $exception) {
            $message = sprintf('Cannot create "%s"', TypeMismatchDto::class);
            $this->assertStringStartsWith($message, $exception->getMessage());
            $this->assertInstanceOf(TypeError::class, $exception->getPrevious());
        }
    }

    public static function provideVariadicParameterCases(): Generator
    {
        yield 'list' => [new TagsEntity('n', ['a', 'b']), ['a', 'b']];
        yield 'single value' => [new TagsEntity('n', 'single'), ['single']];
        yield 'null' => [new TagsEntity('n', null), []];
        yield 'string keys are dropped' => [new TagsEntity('n', ['x' => 'a', 'y' => 'b']), ['a', 'b']];
        yield 'unreadable source' => [new MockEntity('n', 1), []];
    }

    public static function provideInvalidTargetClassCases(): Generator
    {
        yield 'abstract class' => [AbstractBaseDto::class, 'must be a concrete instantiable class'];
        yield 'interface' => [AddressInterface::class, 'must be a concrete instantiable class'];
        yield 'enum' => [Status::class, 'must be a concrete instantiable class'];
        yield 'private constructor' => [PrivateConstructorDto::class, 'Target class constructor must be public'];
    }
}
