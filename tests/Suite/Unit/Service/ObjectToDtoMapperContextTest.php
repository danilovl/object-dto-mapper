<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\Service;

use Danilovl\ObjectDtoMapper\Service\{
    MappingContext,
    ObjectToDtoMapper
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemEntity;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Context\{
    AdminOnlyIfService,
    ContainerContextDto,
    ContextHandlers,
    InvokableContextDto,
    LocaleTransformService,
    RecordedItemDto,
    RecordedParentDto,
    RecordedParentEntity,
    TranslatedDto
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Entity\MockEntity;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Service\ArrayContainer;
use PHPUnit\Framework\TestCase;

class ObjectToDtoMapperContextTest extends TestCase
{
    private ObjectToDtoMapper $mapper;

    protected function setUp(): void
    {
        $services = [
            LocaleTransformService::class => new LocaleTransformService,
            AdminOnlyIfService::class => new AdminOnlyIfService
        ];
        $container = new ArrayContainer($services);

        $this->mapper = new ObjectToDtoMapper($container);
        ContextHandlers::$calls = [];
    }

    public function testTransformReceivesContext(): void
    {
        $entity = new MockEntity('John', 30);
        $result = $this->mapper->map($entity, TranslatedDto::class, context: ['locale' => 'cs']);

        $this->assertSame('cs:John', $result->name);
    }

    public function testTransformUsesDefaultWhenKeyIsMissing(): void
    {
        $entity = new MockEntity('John', 30);
        $result = $this->mapper->map($entity, TranslatedDto::class);

        $this->assertSame('en:John', $result->name);
    }

    public function testContextEqualsConditionInAttribute(): void
    {
        $entity = new MockEntity('John', 30, 'john@example.com');

        $guest = $this->mapper->map($entity, TranslatedDto::class);
        $this->assertNull($guest->email);
        $this->assertSame(0, $guest->age);

        $admin = $this->mapper->map($entity, TranslatedDto::class, context: ['admin' => true, 'version' => 2]);
        $this->assertSame('john@example.com', $admin->email);
        $this->assertSame(30, $admin->age);
    }

    public function testContextEqualsIsStrict(): void
    {
        $entity = new MockEntity('John', 30, 'john@example.com');

        $result = $this->mapper->map($entity, TranslatedDto::class, context: ['admin' => 1, 'version' => '2']);

        $this->assertNull($result->email);
        $this->assertSame(0, $result->age);
    }

    public function testContextDoesNotLeakBetweenCalls(): void
    {
        $entity = new MockEntity('John', 30, 'john@example.com');

        $this->mapper->map($entity, TranslatedDto::class, context: ['admin' => true, 'locale' => 'cs']);
        $result = $this->mapper->map($entity, TranslatedDto::class);

        $this->assertSame('en:John', $result->name);
        $this->assertNull($result->email);
    }

    public function testContextReachesNestedObjects(): void
    {
        $source = new RecordedParentEntity('parent', new ItemEntity('child'), [new ItemEntity('first'), new ItemEntity('second')]);
        $context = ['locale' => 'de'];

        $this->mapper->map($source, RecordedParentDto::class, context: $context);

        $expected = [
            ['path' => 'title', 'depth' => 1, 'context' => $context],
            ['path' => 'child.title', 'depth' => 2, 'context' => $context],
            ['path' => 'items[0].title', 'depth' => 2, 'context' => $context],
            ['path' => 'items[1].title', 'depth' => 2, 'context' => $context]
        ];
        $this->assertSame($expected, ContextHandlers::$calls);
    }

    public function testMapCollectionPassesContext(): void
    {
        $context = ['tenant' => 'acme'];

        $this->mapper->mapCollection([new ItemEntity('A'), new ItemEntity('B')], RecordedItemDto::class, context: $context);

        $expected = [
            ['path' => '[0].title', 'depth' => 1, 'context' => $context],
            ['path' => '[1].title', 'depth' => 1, 'context' => $context]
        ];
        $this->assertSame($expected, ContextHandlers::$calls);
    }

    public function testMapIterablePassesContext(): void
    {
        $context = ['tenant' => 'acme'];

        iterator_to_array($this->mapper->mapIterable(['x' => new ItemEntity('A')], RecordedItemDto::class, context: $context));

        $this->assertSame([['path' => '[x].title', 'depth' => 1, 'context' => $context]], ContextHandlers::$calls);
    }

    public function testContainerServicesReceiveContext(): void
    {
        $entity = new MockEntity('John', 30, 'john@example.com');

        $guest = $this->mapper->map($entity, ContainerContextDto::class, context: ['locale' => 'fr']);
        $expected = new ContainerContextDto('John@fr', null);
        $this->assertEquals($expected, $guest);

        $admin = $this->mapper->map($entity, ContainerContextDto::class, context: ['admin' => true]);
        $expectedAdmin = new ContainerContextDto('John@none', 'john@example.com');
        $this->assertEquals($expectedAdmin, $admin);
    }

    public function testInvokableClassStringReceivesContext(): void
    {
        $entity = new MockEntity('John', 30);
        $result = $this->mapper->map($entity, InvokableContextDto::class, context: ['locale' => 'sk']);

        $this->assertSame('John@sk', $result->name);
    }

    public function testContextWorksTogetherWithGroups(): void
    {
        $entity = new MockEntity('John', 30, 'john@example.com');
        $result = $this->mapper->map($entity, TranslatedDto::class, [], [], ['admin' => true]);

        $this->assertSame('john@example.com', $result->email);
    }

    public function testMappingContextAccessors(): void
    {
        $context = new MappingContext([], [], 5, ['key' => 'value', 'nullable' => null]);

        $this->assertTrue($context->has('key'));
        $this->assertTrue($context->has('nullable'));
        $this->assertFalse($context->has('missing'));
        $this->assertSame('value', $context->get('key'));
        $this->assertNull($context->get('nullable', 'default'));
        $this->assertSame('default', $context->get('missing', 'default'));
        $this->assertNull($context->get('missing'));
        $this->assertSame(['key' => 'value', 'nullable' => null], $context->context);
        $this->assertSame(0, $context->getDepth());
    }

    public function testMappingContextDefaultsToEmptyContext(): void
    {
        $context = new MappingContext([], [], 5);

        $this->assertSame([], $context->context);
        $this->assertFalse($context->has('anything'));
    }
}
