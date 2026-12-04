<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\Service;

use Danilovl\ObjectDtoMapper\Exception\RuntimeException;
use Danilovl\ObjectDtoMapper\Service\ObjectToDtoMapper;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\DTO\MockDtoWithGroups;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Entity\MockEntity;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Group\{
    ChildDto,
    ChildEntity,
    GroupedIfDto,
    MultiGroupDto,
    ParentDto,
    ParentEntity,
    SpyEntity,
    WithoutGroupDto
};
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ObjectToDtoMapperGroupTest extends TestCase
{
    private ObjectToDtoMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new ObjectToDtoMapper;
    }

    /**
     * @param string[] $allowGroups
     * @param string[] $ignoreGroups
     */
    #[DataProvider('provideGroupsFilteringCases')]
    public function testGroupsFiltering(array $allowGroups, array $ignoreGroups, object $expectedDto): void
    {
        $entity = new MockEntity('John Doe', 30, 'john@example.com');

        $result = $this->mapper->map($entity, MockDtoWithGroups::class, $allowGroups, $ignoreGroups);

        $this->assertEquals($expectedDto, $result);
    }

    /**
     * @param string[] $allowGroups
     * @param string[] $ignoreGroups
     */
    #[DataProvider('provideGroupsFilteringFailsCases')]
    public function testGroupsFilteringFails(
        array $allowGroups,
        array $ignoreGroups,
        string $expectedExceptionMessage
    ): void {
        $entity = new MockEntity('John Doe', 30, 'john@example.com');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($expectedExceptionMessage);

        $this->mapper->map($entity, MockDtoWithGroups::class, $allowGroups, $ignoreGroups);
    }

    public function testUngroupedExcludedByAllowGroups(): void
    {
        $entity = new MockEntity('John Doe', 30, 'john@example.com');

        $result = $this->mapper->map($entity, WithoutGroupDto::class, allowGroups: ['public']);

        $expected = new WithoutGroupDto('John Doe', null);
        $this->assertEquals($expected, $result);
    }

    public function testUngroupedMappedWithIgnoreGroups(): void
    {
        $entity = new MockEntity('John Doe', 30, 'john@example.com');

        $result = $this->mapper->map($entity, WithoutGroupDto::class, ignoreGroups: ['admin']);

        $expected = new WithoutGroupDto('John Doe', 30);
        $this->assertEquals($expected, $result);
    }

    public function testPropertyInMultipleGroups(): void
    {
        $entity = new MockEntity('John Doe', 30, 'john@example.com');

        $list = $this->mapper->map($entity, MultiGroupDto::class, allowGroups: ['list']);
        $public = $this->mapper->map($entity, MultiGroupDto::class, allowGroups: ['public']);
        $listWithoutAdmin = $this->mapper->map($entity, MultiGroupDto::class, allowGroups: ['list'], ignoreGroups: ['admin']);

        $expectedList = new MultiGroupDto('John Doe', 30);
        $this->assertEquals($expectedList, $list);
        $this->assertEquals(new MultiGroupDto('John Doe'), $public);
        $this->assertEquals(new MultiGroupDto('John Doe'), $listWithoutAdmin);
    }

    public function testGroupsArePropagatedToNestedObjects(): void
    {
        $child = new ChildEntity('Prague', 'top-secret');
        $entity = new ParentEntity('Parent', $child);
        $publicChild = new ChildDto('Prague');
        $adminChild = new ChildDto('Prague', 'top-secret');

        $expectedPublic = new ParentDto('Parent', $publicChild);
        $expectedAdmin = new ParentDto('Parent', $adminChild);

        $public = $this->mapper->map($entity, ParentDto::class, allowGroups: ['public']);
        $this->assertEquals($expectedPublic, $public);

        $admin = $this->mapper->map($entity, ParentDto::class, allowGroups: ['public', 'admin']);
        $this->assertEquals($expectedAdmin, $admin);

        $ignored = $this->mapper->map($entity, ParentDto::class, ignoreGroups: ['admin']);
        $this->assertEquals($expectedPublic, $ignored);
    }

    public function testExcludedPropertyGetterIsNeverCalled(): void
    {
        $entity = new SpyEntity;

        $result = $this->mapper->map($entity, MockDtoWithGroups::class, ignoreGroups: ['private']);

        $this->assertNull($result->email);
        $this->assertArrayNotHasKey('email', $entity->calls);
    }

    public function testGetterIsCalledExactlyOnce(): void
    {
        $entity = new SpyEntity;

        $this->mapper->map($entity, MockDtoWithGroups::class);

        $this->assertSame(['name' => 1, 'age' => 1, 'email' => 1], $entity->calls);
    }

    public function testIfIsSkippedForExcludedProperty(): void
    {
        $entity = new MockEntity('John Doe', 30, 'john@example.com');

        $result = $this->mapper->map($entity, GroupedIfDto::class, ignoreGroups: ['admin']);

        $expected = new GroupedIfDto('John Doe', null);
        $this->assertEquals($expected, $result);
    }

    public static function provideGroupsFilteringCases(): Generator
    {
        yield 'no groups -> everything mapped' => [
            [],
            [],
            new MockDtoWithGroups('John Doe', 30, 'john@example.com')
        ];

        yield 'ignoreGroups only (private) -> email null' => [
            [],
            ['private'],
            new MockDtoWithGroups('John Doe', 30, null)
        ];

        yield 'allowGroups only (public,admin) -> email excluded' => [
            ['public', 'admin'],
            [],
            new MockDtoWithGroups('John Doe', 30, null)
        ];

        yield 'allowGroups all groups -> everything mapped' => [
            ['public', 'admin', 'private'],
            [],
            new MockDtoWithGroups('John Doe', 30, 'john@example.com')
        ];

        yield 'allowGroups(public,admin) + ignoreGroups(private) -> OK with email null' => [
            ['public', 'admin'],
            ['private'],
            new MockDtoWithGroups('John Doe', 30, null)
        ];
    }

    public static function provideGroupsFilteringFailsCases(): Generator
    {
        $msgIgnoreAge = sprintf('Non-nullable property "%s" of "%s" is restricted by ignoreGroups filter', 'age', MockDtoWithGroups::class);
        $msgAllowAge = sprintf('Non-nullable property "%s" of "%s" is restricted by allowGroups filter', 'age', MockDtoWithGroups::class);

        yield 'ignoreGroups only (admin) -> exception because age non-nullable' => [
            [],
            ['admin'],
            $msgIgnoreAge
        ];

        yield 'allowGroups only (public) -> age excluded -> exception' => [
            ['public'],
            [],
            $msgAllowAge
        ];

        yield 'allowGroups(public) + ignoreGroups(dummy) -> age excluded -> exception' => [
            ['public'],
            ['dummy'],
            $msgAllowAge
        ];

        yield 'allowGroups(public) + ignoreGroups(private) -> exception on age' => [
            ['public'],
            ['private'],
            $msgAllowAge
        ];

        yield 'ignoreGroups wins over allowGroups' => [
            ['public', 'admin', 'private'],
            ['admin'],
            $msgIgnoreAge
        ];

        yield 'unknown allow group -> name excluded first' => [
            ['unknown'],
            [],
            sprintf('Non-nullable property "%s" of "%s" is restricted by allowGroups filter', 'name', MockDtoWithGroups::class)
        ];
    }
}
