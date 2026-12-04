<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\Service;

use ArrayIterator;
use Danilovl\ObjectDtoMapper\Exception\{
    RuntimeException,
    UnmappedObjectException
};
use Danilovl\ObjectDtoMapper\Metadata\CollectionItemTypeResolver;
use Danilovl\ObjectDtoMapper\Service\ObjectToDtoMapper;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\{
    ItemDto,
    ItemEntity
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Conversion\Status;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Entity\Holder;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference\{
    AliasDocDto,
    AmbiguousDocDto,
    BracketDocDto,
    EnumDocDto,
    FqcnDocDto,
    GroupedItemDto,
    GroupedItemEntity,
    GroupedListDocDto,
    InterfaceDocDto,
    IterableDocDto,
    KeyedDocDto,
    ListDocDto,
    MapTargetWinsDto,
    MissingClassDocDto,
    MixedDocDto,
    NestedListDocDto,
    NodeDto,
    NonEmptyListDocDto,
    NodeEntity,
    NonPromotedPropertyDocDto,
    NullableDocDto,
    NullableItemsDocDto,
    ScalarDocDto,
    TransformedDocDto,
    UnionDocDto,
    VarDocDto
};
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ObjectToDtoMapperCollectionInferenceTest extends TestCase
{
    private ObjectToDtoMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new ObjectToDtoMapper;
    }

    public function testInferenceIsSupportedInDevEnvironment(): void
    {
        $this->assertTrue(CollectionItemTypeResolver::isSupported());
    }

    /**
     * @param class-string $target
     */
    #[DataProvider('provideDocBlockFormsCases')]
    public function testDocBlockForms(string $target): void
    {
        $result = $this->mapper->map(new Holder([new ItemEntity('A'), new ItemEntity('B')]), $target);

        $this->assertEquals([new ItemDto('A'), new ItemDto('B')], get_object_vars($result)['value'] ?? null);
    }

    public function testStringKeysArePreserved(): void
    {
        $result = $this->mapper->map(new Holder(['a' => new ItemEntity('A'), 'b' => new ItemEntity('B')]), KeyedDocDto::class);

        $this->assertEquals(['a' => new ItemDto('A'), 'b' => new ItemDto('B')], $result->value);
    }

    public function testTraversableSource(): void
    {
        $result = $this->mapper->map(new Holder(new ArrayIterator([new ItemEntity('A')])), ListDocDto::class);

        $this->assertEquals([new ItemDto('A')], $result->value);
    }

    public function testGeneratorSource(): void
    {
        $source = (static function (): Generator {
            yield new ItemEntity('A');
            yield new ItemEntity('B');
        })();

        $result = $this->mapper->map(new Holder($source), ListDocDto::class);

        $this->assertEquals([new ItemDto('A'), new ItemDto('B')], $result->value);
    }

    public function testEmptyCollection(): void
    {
        $this->assertSame([], $this->mapper->map(new Holder([]), ListDocDto::class)->value);
    }

    public function testNullCollectionForNullableParameter(): void
    {
        $this->assertNull($this->mapper->map(new Holder(null), NullableDocDto::class)->value);
    }

    public function testNullItemsAreKept(): void
    {
        $result = $this->mapper->map(new Holder([new ItemEntity('A'), null]), NullableItemsDocDto::class);

        $this->assertEquals([new ItemDto('A'), null], $result->value);
    }

    public function testItemsAlreadyOfTargetTypeAreKept(): void
    {
        $dto = new ItemDto('ready');

        $result = $this->mapper->map(new Holder([$dto, new ItemEntity('B')]), ListDocDto::class);

        $this->assertSame($dto, $result->value[0]);
        $this->assertEquals(new ItemDto('B'), $result->value[1]);
    }

    public function testScalarItemThrowsWithPath(): void
    {
        $this->expectException(RuntimeException::class);
        $message = sprintf('Collection item must be an object to be mapped to "%s", int given (path: "value[1]")', ItemDto::class);
        $this->expectExceptionMessage($message);

        $this->mapper->map(new Holder([new ItemEntity('A'), 5]), ListDocDto::class);
    }

    public function testMapTargetWinsOverDocBlock(): void
    {
        $result = $this->mapper->map(new Holder([new ItemEntity('A')]), MapTargetWinsDto::class);

        $this->assertEquals([new ItemDto('A')], $result->value);
    }

    public function testTransformedValueIsInferred(): void
    {
        $result = $this->mapper->map(new Holder([new ItemEntity('A'), new ItemEntity('B')]), TransformedDocDto::class);

        $this->assertEquals([new ItemDto('B'), new ItemDto('A')], $result->value);
    }

    public function testRecursiveTreeWithSelf(): void
    {
        $children = [
            new NodeEntity('a', [new NodeEntity('a1')]),
            new NodeEntity('b')
        ];
        $tree = new NodeEntity('root', $children);

        $result = $this->mapper->map($tree, NodeDto::class);

        $expectedChildren = [
            new NodeDto('a', [new NodeDto('a1')]),
            new NodeDto('b')
        ];
        $expected = new NodeDto('root', $expectedChildren);
        $this->assertEquals($expected, $result);
    }

    public function testGroupsAreAppliedToInferredItems(): void
    {
        $source = new Holder([new GroupedItemEntity('A', 'top-secret')]);

        $public = $this->mapper->map($source, GroupedListDocDto::class, allowGroups: ['public']);
        $this->assertEquals([new GroupedItemDto('A')], $public->value);

        $admin = $this->mapper->map($source, GroupedListDocDto::class, allowGroups: ['public', 'admin']);
        $this->assertEquals([new GroupedItemDto('A', 'top-secret')], $admin->value);
    }

    /**
     * @param class-string $target
     */
    #[DataProvider('provideNotInferredTypeKeepsProtectionCases')]
    public function testNotInferredTypeKeepsProtection(string $target): void
    {
        $this->expectException(UnmappedObjectException::class);
        $message = sprintf('Refusing to pass unmapped object of class "%s"', ItemEntity::class);
        $this->expectExceptionMessage($message);

        $this->mapper->map(new Holder([new ItemEntity('A')]), $target);
    }

    public function testUnionWithCollection(): void
    {
        $list = $this->mapper->map(new Holder([new ItemEntity('A')]), UnionDocDto::class);
        $single = $this->mapper->map(new Holder(new ItemEntity('B')), UnionDocDto::class);

        $this->assertEquals([new ItemDto('A')], $list->value);
        $this->assertEquals(new ItemDto('B'), $single->value);
    }

    public function testEnumItemsArePassedAsIs(): void
    {
        $value = [Status::Active, Status::Blocked];

        $this->assertSame($value, $this->mapper->map(new Holder($value), EnumDocDto::class)->value);
    }

    public function testScalarItemsArePassedAsIs(): void
    {
        $this->assertSame(['a', 'b'], $this->mapper->map(new Holder(['a', 'b']), ScalarDocDto::class)->value);
    }

    public function testInferenceCanBeDisabled(): void
    {
        $mapper = new ObjectToDtoMapper(inferCollectionTypes: false);

        $this->expectException(UnmappedObjectException::class);

        $mapper->map(new Holder([new ItemEntity('A')]), ListDocDto::class);
    }

    public function testDisabledInferenceWithPassthrough(): void
    {
        $item = new ItemEntity('A');
        $mapper = new ObjectToDtoMapper(allowObjectPassthrough: true, inferCollectionTypes: false);

        $this->assertSame([$item], $mapper->map(new Holder([$item]), ListDocDto::class)->value);
    }

    public function testInferenceWinsOverPassthrough(): void
    {
        $mapper = new ObjectToDtoMapper(allowObjectPassthrough: true);

        $this->assertEquals([new ItemDto('A')], $mapper->map(new Holder([new ItemEntity('A')]), ListDocDto::class)->value);
    }

    public function testInferredTargetIsStoredInMetadata(): void
    {
        $parameter = $this->mapper->getMetadata(ListDocDto::class)->parameters[0];

        $this->assertNull($parameter->mapTarget);
        $this->assertSame(ItemDto::class, $parameter->inferredItemTarget);
    }

    public function testNoInferredTargetWhenDisabled(): void
    {
        $mapper = new ObjectToDtoMapper(inferCollectionTypes: false);

        $this->assertNull($mapper->getMetadata(ListDocDto::class)->parameters[0]->inferredItemTarget);
    }

    public function testNoInferredTargetWhenMapTargetIsSet(): void
    {
        $parameter = $this->mapper->getMetadata(MapTargetWinsDto::class)->parameters[0];

        $this->assertSame(ItemDto::class, $parameter->mapTarget);
        $this->assertNull($parameter->inferredItemTarget);
    }

    public static function provideDocBlockFormsCases(): Generator
    {
        yield 'list<ItemDto>' => [ListDocDto::class];
        yield 'ItemDto[]' => [BracketDocDto::class];
        yield 'non-empty-list<ItemDto>' => [NonEmptyListDocDto::class];
        yield 'iterable<int, ItemDto>' => [IterableDocDto::class];
        yield 'list<ItemDto>|null' => [NullableDocDto::class];
        yield 'fully qualified class name' => [FqcnDocDto::class];
        yield 'imported alias' => [AliasDocDto::class];
        yield '@var on promoted property' => [VarDocDto::class];
        yield '@var on non-promoted property' => [NonPromotedPropertyDocDto::class];
    }

    public static function provideNotInferredTypeKeepsProtectionCases(): Generator
    {
        yield 'ambiguous union of item classes' => [AmbiguousDocDto::class];
        yield 'interface item type' => [InterfaceDocDto::class];
        yield 'item class does not exist' => [MissingClassDocDto::class];
        yield 'mixed parameter type' => [MixedDocDto::class];
        yield 'nested list' => [NestedListDocDto::class];
    }
}
