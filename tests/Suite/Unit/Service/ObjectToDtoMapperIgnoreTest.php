<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\Service;

use Danilovl\ObjectDtoMapper\Exception\RuntimeException;
use Danilovl\ObjectDtoMapper\Service\ObjectToDtoMapper;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Entity\{
    Holder,
    MockEntity
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Group\SpyEntity;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Ignore\{
    IgnoreDto,
    IgnoreNestedParentDto,
    IgnoreNonPromotedDto,
    IgnoreNullableWithoutDefaultDto,
    IgnoreRequiredDto,
    IgnoreWithMapDto
};
use PHPUnit\Framework\TestCase;

class ObjectToDtoMapperIgnoreTest extends TestCase
{
    private ObjectToDtoMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new ObjectToDtoMapper;
    }

    public function testIgnoredPropertiesUseDefaultValues(): void
    {
        $entity = new MockEntity('John', 30, 'john@example.com');
        $result = $this->mapper->map($entity, IgnoreDto::class);

        $this->assertEquals(new IgnoreDto('John'), $result);
        $this->assertNull($result->email);
        $this->assertSame(99, $result->age);
    }

    public function testIgnoredPropertiesAreNeverRead(): void
    {
        $spy = new SpyEntity;

        $this->mapper->map($spy, IgnoreDto::class);

        $this->assertSame(['name' => 1], $spy->calls);
    }

    public function testIgnoredNullableWithoutDefaultIsNull(): void
    {
        $entity = new MockEntity('John', 30, 'john@example.com');
        $result = $this->mapper->map($entity, IgnoreNullableWithoutDefaultDto::class);

        $this->assertNull($result->email);
    }

    public function testIgnoredRequiredPropertyThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $message = sprintf('Non-nullable property "name" of "%s" is excluded by #[Ignore] (path: "name")', IgnoreRequiredDto::class);
        $this->expectExceptionMessage($message);

        $entity = new MockEntity('John', 30);
        $this->mapper->map($entity, IgnoreRequiredDto::class);
    }

    public function testNestedIgnoredRequiredThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('(path: "child.name")');

        $entity = new MockEntity('John', 30);
        $this->mapper->map(new Holder($entity), IgnoreNestedParentDto::class);
    }

    public function testIgnoreWinsOverMapAndGroups(): void
    {
        $entity = new MockEntity('John', 30);

        $this->assertNull($this->mapper->map($entity, IgnoreWithMapDto::class)->years);
        $this->assertNull($this->mapper->map($entity, IgnoreWithMapDto::class, allowGroups: ['public'])->years);
    }

    public function testIgnoreOnNonPromotedProperty(): void
    {
        $entity = new MockEntity('John', 30, 'john@example.com');
        $result = $this->mapper->map($entity, IgnoreNonPromotedDto::class);

        $this->assertSame('hidden', $result->email);
    }

    public function testIgnoreFlagIsStoredInMetadata(): void
    {
        $parameters = $this->mapper->getMetadata(IgnoreDto::class)->parameters;

        $this->assertFalse($parameters[0]->ignored);
        $this->assertTrue($parameters[1]->ignored);
        $this->assertTrue($parameters[2]->ignored);
    }
}
