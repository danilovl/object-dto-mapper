<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\Service;

use Danilovl\ObjectDtoMapper\Exception\{
    CircularReferenceException,
    MaxDepthException
};
use Danilovl\ObjectDtoMapper\Service\MappingContext;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemDto;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\DTO\MockDto;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

final class MappingContextTest extends TestCase
{
    /**
     * @param list<string> $segments
     */
    #[DataProvider('providePathCases')]
    public function testPath(array $segments, string $path, string $description): void
    {
        $context = new MappingContext([], [], 5);
        foreach ($segments as $segment) {
            $context->pushPath($segment);
        }

        $this->assertSame($path, $context->getPath());
        $this->assertSame($description, $context->describePath());
    }

    public function testPopPathRestoresParent(): void
    {
        $context = new MappingContext([], [], 5);
        $context->pushPath('items');
        $context->pushPath('[0]');
        $context->popPath();

        $this->assertSame('items', $context->getPath());
    }

    public function testDepthFollowsEnterAndLeave(): void
    {
        $context = new MappingContext([], [], 5);
        $parent = new stdClass;
        $child = new stdClass;

        $context->enter($parent, MockDto::class);
        $context->enter($child, ItemDto::class);
        $this->assertSame(2, $context->getDepth());

        $context->leave($child, ItemDto::class);
        $context->leave($parent, MockDto::class);
        $this->assertSame(0, $context->getDepth());
    }

    public function testSameObjectTwiceIsCircular(): void
    {
        $context = new MappingContext([], [], 5);
        $source = new stdClass;
        $context->enter($source, MockDto::class);
        $context->pushPath('parent');

        $this->expectException(CircularReferenceException::class);
        $expectedMessage = 'Circular reference detected: object of class "stdClass" is already being mapped to "' . MockDto::class . '" (path: "parent")';
        $this->expectExceptionMessage($expectedMessage);

        $context->enter($source, MockDto::class);
    }

    public function testSameObjectToOtherTargetIsAllowed(): void
    {
        $context = new MappingContext([], [], 5);
        $source = new stdClass;

        $context->enter($source, MockDto::class);
        $context->enter($source, ItemDto::class);

        $this->assertSame(2, $context->getDepth());
    }

    public function testObjectCanBeEnteredAfterLeave(): void
    {
        $context = new MappingContext([], [], 5);
        $source = new stdClass;

        $context->enter($source, MockDto::class);
        $context->leave($source, MockDto::class);
        $context->enter($source, MockDto::class);

        $this->assertSame(1, $context->getDepth());
    }

    public function testMaxDepthExceeded(): void
    {
        // active sources stay referenced during mapping, otherwise spl_object_id() could be reused
        $sources = [new stdClass, new stdClass, new stdClass];
        $context = new MappingContext([], [], 2);
        $context->enter($sources[0], MockDto::class);
        $context->enter($sources[1], MockDto::class);

        $this->expectException(MaxDepthException::class);
        $expectedMessage = 'Maximum mapping depth of 2 exceeded while mapping "stdClass" to "' . ItemDto::class . '"';
        $this->expectExceptionMessage($expectedMessage);

        $context->enter($sources[2], ItemDto::class);
    }

    /**
     * @param string[] $allowGroups
     * @param string[] $ignoreGroups
     * @param string[] $propertyGroups
     */
    #[DataProvider('provideGroupFilterCases')]
    public function testGroupFilter(
        array $allowGroups,
        array $ignoreGroups,
        array $propertyGroups,
        ?string $expected
    ): void {
        $context = new MappingContext($allowGroups, $ignoreGroups, 5);

        $this->assertSame($expected, $context->getGroupFilterViolation($propertyGroups));
    }

    public static function providePathCases(): Generator
    {
        yield 'empty' => [[], '', ''];
        yield 'property' => [['name'], 'name', ' (path: "name")'];
        yield 'nested properties' => [['author', 'name'], 'author.name', ' (path: "author.name")'];
        yield 'collection item' => [['items', '[0]', 'title'], 'items[0].title', ' (path: "items[0].title")'];
        yield 'top-level collection' => [['[key]', 'title'], '[key].title', ' (path: "[key].title")'];
        yield 'nested collections' => [['rows', '[1]', '[2]'], 'rows[1][2]', ' (path: "rows[1][2]")'];
    }

    public static function provideGroupFilterCases(): Generator
    {
        yield 'no filters' => [[], [], ['public'], null];
        yield 'no filters, no groups' => [[], [], [], null];
        yield 'allowed group' => [['public'], [], ['public', 'admin'], null];
        yield 'not allowed group' => [['public'], [], ['admin'], MappingContext::FILTER_ALLOW];
        yield 'no groups with allow filter' => [['public'], [], [], MappingContext::FILTER_ALLOW];
        yield 'ignored group' => [[], ['admin'], ['public', 'admin'], MappingContext::FILTER_IGNORE];
        yield 'not ignored group' => [[], ['admin'], ['public'], null];
        yield 'no groups with ignore filter' => [[], ['admin'], [], null];
        yield 'ignore wins over allow' => [['admin'], ['admin'], ['admin'], MappingContext::FILTER_IGNORE];
    }
}
