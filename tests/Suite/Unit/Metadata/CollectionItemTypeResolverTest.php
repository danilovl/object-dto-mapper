<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\Metadata;

use Danilovl\ObjectDtoMapper\Metadata\CollectionItemTypeResolver;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemDto;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Conversion\Status;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference\{
    NonPromotedPropertyDocDto,
    OtherItemDto
};
use Generator;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionParameter;
use ReflectionProperty;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\TypeResolver\TypeResolverInterface;

final class CollectionItemTypeResolverTest extends TestCase
{
    private ReflectionParameter $parameter;

    private ReflectionProperty $property;

    protected function setUp(): void
    {
        $this->parameter = new ReflectionParameter([NonPromotedPropertyDocDto::class, '__construct'], 'value');
        $this->property = new ReflectionProperty(NonPromotedPropertyDocDto::class, 'value');
    }

    public function testIsSupported(): void
    {
        $this->assertTrue(CollectionItemTypeResolver::isSupported());
    }

    /**
     * @param Type<mixed> $type
     */
    #[DataProvider('provideItemClassCases')]
    public function testItemClass(Type $type, ?string $expected): void
    {
        $typeResolver = $this->createStub(TypeResolverInterface::class);
        $typeResolver->method('resolve')->willReturn($type);

        $resolver = new CollectionItemTypeResolver($typeResolver);

        $this->assertSame($expected, $resolver->resolve($this->parameter, null));
    }

    public function testFallsBackToProperty(): void
    {
        $parameterType = Type::list(Type::mixed());
        $propertyType = Type::list(Type::object(ItemDto::class));

        $typeResolver = $this->createStub(TypeResolverInterface::class);
        $typeResolver->method('resolve')->willReturnCallback(
            static fn (mixed $subject): Type => $subject instanceof ReflectionProperty ? $propertyType : $parameterType
        );

        $resolver = new CollectionItemTypeResolver($typeResolver);

        $this->assertSame(ItemDto::class, $resolver->resolve($this->parameter, $this->property));
        $this->assertNull($resolver->resolve($this->parameter, null));
    }

    public function testParameterWinsOverProperty(): void
    {
        $parameterType = Type::list(Type::object(OtherItemDto::class));
        $propertyType = Type::list(Type::object(ItemDto::class));

        $typeResolver = $this->createStub(TypeResolverInterface::class);
        $typeResolver->method('resolve')->willReturnCallback(
            static fn (mixed $subject): Type => $subject instanceof ReflectionProperty ? $propertyType : $parameterType
        );

        $resolver = new CollectionItemTypeResolver($typeResolver);

        $this->assertSame(OtherItemDto::class, $resolver->resolve($this->parameter, $this->property));
    }

    public function testResolverFailureIsIgnored(): void
    {
        $typeResolver = $this->createStub(TypeResolverInterface::class);
        $typeResolver->method('resolve')->willThrowException(new LogicException('broken docblock'));

        $resolver = new CollectionItemTypeResolver($typeResolver);

        $this->assertNull($resolver->resolve($this->parameter, $this->property));
    }

    public function testDefaultResolverReadsDocBlocks(): void
    {
        $resolver = new CollectionItemTypeResolver;

        $this->assertSame(ItemDto::class, $resolver->resolve($this->parameter, $this->property));
        $this->assertNull($resolver->resolve($this->parameter, null));
    }

    public static function provideItemClassCases(): Generator
    {
        yield 'list' => [Type::list(Type::object(ItemDto::class)), ItemDto::class];
        yield 'array with string keys' => [Type::dict(Type::object(ItemDto::class)), ItemDto::class];
        yield 'iterable' => [Type::iterable(Type::object(ItemDto::class)), ItemDto::class];
        yield 'nullable list' => [Type::nullable(Type::list(Type::object(ItemDto::class))), ItemDto::class];
        yield 'nullable items' => [Type::list(Type::nullable(Type::object(ItemDto::class))), ItemDto::class];
        yield 'same class twice in a union' => [Type::union(Type::list(Type::object(ItemDto::class)), Type::object(ItemDto::class)), ItemDto::class];
        yield 'several item classes' => [Type::list(Type::union(Type::object(ItemDto::class), Type::object(OtherItemDto::class))), null];
        yield 'nested list' => [Type::list(Type::list(Type::object(ItemDto::class))), null];
        yield 'enum items' => [Type::list(Type::enum(Status::class)), null];
        yield 'scalar items' => [Type::list(Type::string()), null];
        yield 'mixed items' => [Type::list(Type::mixed()), null];
        yield 'not a collection' => [Type::object(ItemDto::class), null];
        yield 'scalar' => [Type::int(), null];
    }
}
