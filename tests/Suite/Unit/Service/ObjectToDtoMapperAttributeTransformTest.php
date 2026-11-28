<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\Service;

use Danilovl\ObjectDtoMapper\Exception\{
    MappingTransformException,
    NoSuchClassException,
    RuntimeException
};
use Danilovl\ObjectDtoMapper\Service\ObjectToDtoMapper;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Entity\MockEntity;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\MapTransform\{
    MockDtoTransformClosure,
    MockDtoTransformContainerBroken,
    MockDtoTransformFromContainerClassString,
    MockDtoTransformMissingClass,
    MockDtoTransformNotInvokable,
    MockDtoTransformSourceAware,
    MockDtoTransformThrowing,
    MockDtoTransformToDateTime,
    MockDtoTransformToNull,
    MockDtoWithTransform,
    MockDtoWithTransformStringCallable,
    PrefixTransformer
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Service\{
    ArrayContainer,
    TrimMapTransformService,
    TrimUppercaseMapTransformService,
    UppercaseMapTransformService
};
use LogicException;
use PHPUnit\Framework\TestCase;

class ObjectToDtoMapperAttributeTransformTest extends TestCase
{
    private ObjectToDtoMapper $mapper;

    protected function setUp(): void
    {
        $container = new ArrayContainer(
            [
                UppercaseMapTransformService::class => new UppercaseMapTransformService,
                TrimMapTransformService::class => new TrimMapTransformService,
                TrimUppercaseMapTransformService::class => new TrimUppercaseMapTransformService,
                PrefixTransformer::class => new PrefixTransformer('prefix-'),
            ],
            ['broken.service']
        );

        $this->mapper = new ObjectToDtoMapper($container);
    }

    public function testTransformInvokableFromContainer(): void
    {
        $entity = new MockEntity('john', 30, 'john@example.com');
        $result = $this->mapper->map($entity, MockDtoWithTransform::class);

        $this->assertSame('JOHN', $result->name);
        $this->assertSame(30, $result->age);
        $this->assertSame('JOHN@EXAMPLE.COM', $result->email);
    }

    public function testTransformComposedInSingleTransformer(): void
    {
        $entity = new MockEntity('john', 30, '  john@example.com  ');
        $result = $this->mapper->map($entity, MockDtoWithTransform::class);

        $this->assertSame('JOHN', $result->name);
        $this->assertSame('JOHN@EXAMPLE.COM', $result->email);
    }

    public function testBuiltinFunctionGetsOnlyValue(): void
    {
        $entity = new MockEntity('  John  ', 20, '  john@example.com  ');
        $result = $this->mapper->map($entity, MockDtoWithTransformStringCallable::class);

        $this->assertSame('  John  ', $result->name);
        $this->assertSame('john@example.com', $result->email);
    }

    public function testClosureAndFirstClassCallable(): void
    {
        $entity = new MockEntity('john', 20, 'JOHN@EXAMPLE.COM');
        $result = $this->mapper->map($entity, MockDtoTransformClosure::class);

        $this->assertSame('JOHN', $result->name);
        $this->assertSame('john@example.com', $result->email);
    }

    public function testNullValueIsPassedToHandler(): void
    {
        $this->expectException(MappingTransformException::class);
        $this->expectExceptionMessage('mb_strtolower(): Argument #1 ($string) must be of type string, null given (path: "email")');

        $entity = new MockEntity('john', 20, null);
        $this->mapper->map($entity, MockDtoTransformClosure::class);
    }

    public function testClassStringFromContainer(): void
    {
        $entity = new MockEntity('john', 20);
        $result = $this->mapper->map($entity, MockDtoTransformFromContainerClassString::class);

        $this->assertSame('prefix-john', $result->name);
    }

    public function testClassWithArgumentsNeedsContainer(): void
    {
        $this->expectException(MappingTransformException::class);
        $message = sprintf('Map(transform) definition "%s" for property name cannot be instantiated without arguments', PrefixTransformer::class);
        $this->expectExceptionMessage($message);

        $mapperWithoutContainer = new ObjectToDtoMapper;
        $entity = new MockEntity('john', 20);
        $mapperWithoutContainer->map($entity, MockDtoTransformFromContainerClassString::class);
    }

    public function testTransformReceivesSourceAndTarget(): void
    {
        $entity = new MockEntity('john', 20);
        $result = $this->mapper->map($entity, MockDtoTransformSourceAware::class);

        $expected = sprintf('john|%s|%s', MockEntity::class, MockDtoTransformSourceAware::class);
        $this->assertSame($expected, $result->name);
    }

    public function testTransformResultIsConverted(): void
    {
        $entity = new MockEntity('john', 20);
        $result = $this->mapper->map($entity, MockDtoTransformToDateTime::class);

        $this->assertSame('2021-05-06T07:08:09+00:00', $result->name);
    }

    public function testTransformToNullForNonNullableThrows(): void
    {
        $this->expectException(RuntimeException::class);
        $message = sprintf('Non-nullable property "name" of "%s" is null (path: "name")', MockDtoTransformToNull::class);
        $this->expectExceptionMessage($message);

        $entity = new MockEntity('john', 20);
        $this->mapper->map($entity, MockDtoTransformToNull::class);
    }

    public function testTransformHandlerExceptionIsWrapped(): void
    {
        try {
            $entity = new MockEntity('john', 20);
            $this->mapper->map($entity, MockDtoTransformThrowing::class);
            $this->fail('Exception expected');
        } catch (MappingTransformException $exception) {
            $this->assertStringStartsWith('Map(transform) handler failed for property "name"', $exception->getMessage());
            $this->assertInstanceOf(LogicException::class, $exception->getPrevious());
        }
    }

    public function testNotInvokableTransformThrows(): void
    {
        $this->expectException(MappingTransformException::class);
        $this->expectExceptionMessage('Map(transform) definition');

        $entity = new MockEntity('john', 20);
        $this->mapper->map($entity, MockDtoTransformNotInvokable::class);
    }

    public function testTransformMissingClassThrows(): void
    {
        $this->expectException(NoSuchClassException::class);
        $this->expectExceptionMessage('Map(transform) definition error: Class "Danilovl\Missing\Transformer" does not exist for property name');

        $entity = new MockEntity('john', 20);
        $this->mapper->map($entity, MockDtoTransformMissingClass::class);
    }

    public function testBrokenContainerServiceIsWrapped(): void
    {
        $this->expectException(MappingTransformException::class);
        $this->expectExceptionMessage('Service "broken.service" cannot be retrieved from container: Service is broken: broken.service');

        $entity = new MockEntity('john', 20);
        $this->mapper->map($entity, MockDtoTransformContainerBroken::class);
    }
}
