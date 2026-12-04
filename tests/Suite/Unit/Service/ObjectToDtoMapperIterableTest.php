<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\Service;

use ArrayIterator;
use Danilovl\ObjectDtoMapper\Exception\{
    NoSuchClassException,
    RuntimeException
};
use Danilovl\ObjectDtoMapper\Service\ObjectToDtoMapper;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\{
    ItemDto,
    ItemEntity
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\DTO\MockDto;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Entity\MockEntity;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Group\{
    MultiGroupDto,
    SpyEntity
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Shape\AbstractBaseDto;
use Generator;
use PHPUnit\Framework\TestCase;
use stdClass;

class ObjectToDtoMapperIterableTest extends TestCase
{
    private ObjectToDtoMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new ObjectToDtoMapper;
    }

    public function testReturnsGenerator(): void
    {
        $this->assertInstanceOf(Generator::class, $this->mapper->mapIterable([], ItemDto::class));
    }

    public function testMapsItems(): void
    {
        $result = $this->mapper->mapIterable([new ItemEntity('A'), new ItemEntity('B')], ItemDto::class);

        $this->assertEquals([new ItemDto('A'), new ItemDto('B')], iterator_to_array($result));
    }

    public function testEmptyIterable(): void
    {
        $this->assertSame([], iterator_to_array($this->mapper->mapIterable(new ArrayIterator([]), ItemDto::class)));
    }

    public function testKeysAreYieldedAsIs(): void
    {
        $source = [3 => new ItemEntity('A'), 'key' => new ItemEntity('B'), 10 => null];

        $result = iterator_to_array($this->mapper->mapIterable($source, ItemDto::class));

        $this->assertEquals([3 => new ItemDto('A'), 'key' => new ItemDto('B'), 10 => null], $result);
    }

    public function testObjectKeysAreYieldedAsIs(): void
    {
        $key = new stdClass;
        $source = (static function () use ($key): Generator {
            yield $key => new ItemEntity('A');
        })();

        $result = $this->mapper->mapIterable($source, ItemDto::class);
        foreach ($result as $resultKey => $dto) {
            $this->assertSame($key, $resultKey);
            $this->assertEquals(new ItemDto('A'), $dto);
        }
    }

    public function testDuplicateGeneratorKeysAreAllYielded(): void
    {
        $source = (static function (): Generator {
            yield 0 => new ItemEntity('A');
            yield 0 => new ItemEntity('B');
        })();

        $result = $this->mapper->mapIterable($source, ItemDto::class);

        $titles = [];
        foreach ($result as $dto) {
            $this->assertInstanceOf(ItemDto::class, $dto);
            $titles[] = $dto->title;
        }

        $this->assertSame(['A', 'B'], $titles);
    }

    public function testItemsAreMappedLazily(): void
    {
        $produced = 0;
        $source = (static function () use (&$produced): Generator {
            foreach (['A', 'B', 'C'] as $title) {
                $produced++;

                yield new ItemEntity($title);
            }
        })();

        $result = $this->mapper->mapIterable($source, ItemDto::class);
        $this->assertSame(0, $produced);

        $this->assertEquals(new ItemDto('A'), $result->current());
        $this->assertSame(1, $produced);

        $result->next();
        $this->assertEquals(new ItemDto('B'), $result->current());
        $this->assertSame(2, $produced);
    }

    public function testItemsAlreadyOfTargetTypeAreKept(): void
    {
        $dto = new ItemDto('ready');

        $result = iterator_to_array($this->mapper->mapIterable([$dto], ItemDto::class));

        $this->assertSame($dto, $result[0]);
    }

    public function testInvalidTargetFailsEagerly(): void
    {
        $this->expectException(NoSuchClassException::class);

        /** @phpstan-ignore argument.type */
        $this->mapper->mapIterable([], 'Danilovl\Missing\Dto');
    }

    public function testNotInstantiableTargetFailsEagerly(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Target class must be a concrete instantiable class');

        $this->mapper->mapIterable([], AbstractBaseDto::class);
    }

    public function testScalarItemThrowsWithPath(): void
    {
        /** @phpstan-ignore argument.type */
        $result = $this->mapper->mapIterable(['first' => new ItemEntity('A'), 'second' => 'scalar'], ItemDto::class);

        $this->assertEquals(new ItemDto('A'), $result->current());

        $this->expectException(RuntimeException::class);
        $message = sprintf('Collection item must be an object to be mapped to "%s", string given (path: "[second]")', ItemDto::class);
        $this->expectExceptionMessage($message);

        $result->next();
    }

    public function testFailureDoesNotCorruptLaterMappings(): void
    {
        try {
            /** @phpstan-ignore argument.type */
            iterator_to_array($this->mapper->mapIterable(['scalar'], ItemDto::class));
            $this->fail('Exception expected');
        } catch (RuntimeException) {
        }

        $result = iterator_to_array($this->mapper->mapIterable([new ItemEntity('A')], ItemDto::class));

        $this->assertEquals([new ItemDto('A')], $result);
    }

    public function testEarlyBreakStopsReadingTheSource(): void
    {
        $produced = 0;
        $source = (static function () use (&$produced): Generator {
            for ($i = 0; $i < 1_000; $i++) {
                $produced++;

                $name = 'item' . $i;

                yield new ItemEntity($name);
            }
        })();

        $result = $this->mapper->mapIterable($source, ItemDto::class);
        foreach ($result as $index => $dto) {
            if ($index === 4) {
                break;
            }
        }

        $this->assertSame(5, $produced);
    }

    public function testGroupsAreApplied(): void
    {
        $spy = new SpyEntity;

        $result = iterator_to_array($this->mapper->mapIterable([$spy], MultiGroupDto::class, allowGroups: ['public']));

        $this->assertEquals([new MultiGroupDto('John Doe')], $result);
        $this->assertSame(['name' => 1], $spy->calls);
    }

    public function testSameResultAsMapCollectionForLists(): void
    {
        $source = [new MockEntity('A', 1), new MockEntity('B', 2, 'b@b.b')];

        $this->assertEquals(
            $this->mapper->mapCollection($source, MockDto::class),
            iterator_to_array($this->mapper->mapIterable($source, MockDto::class))
        );
    }
}
