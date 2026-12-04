<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\Service;

use Danilovl\ObjectDtoMapper\Exception\MappingIfException;
use Danilovl\ObjectDtoMapper\Service\{
    MappingContext,
    ObjectToDtoMapper
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Entity\{
    MockEntity,
    MockEntityWithFlags
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\MapIf\{
    ArgumentRecorder,
    MockDtoIfBoolean,
    MockDtoIfCallable,
    MockDtoIfCallableStringBuiltin,
    MockDtoIfClosure,
    MockDtoIfContainerEmail,
    MockDtoIfContainerFalseNonNullable,
    MockDtoIfFalseWithDefault,
    MockDtoIfNonStaticMethod,
    MockDtoIfNotInvokable,
    MockDtoIfStaticMethodString,
    MockDtoIfString,
    MockDtoIfStringNullable,
    MockDtoIfThrowing,
    MockDtoIfTwoArgsRecorder,
    MockDtoIfVariadicRecorder
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Service\{
    ArrayContainer,
    BadMapIfService,
    EmailNotEmptyMapIfService
};
use LogicException;
use PHPUnit\Framework\TestCase;

class ObjectToDtoMapperAttributeIfTest extends TestCase
{
    private ArrayContainer $container;

    private ObjectToDtoMapper $mapper;

    protected function setUp(): void
    {
        $services = [
            EmailNotEmptyMapIfService::class => new EmailNotEmptyMapIfService,
            BadMapIfService::class => new BadMapIfService,
        ];
        $this->container = new ArrayContainer($services);

        $this->mapper = new ObjectToDtoMapper($this->container);
        ArgumentRecorder::$calls = [];
    }

    public function testIfBooleanTrueAndFalseNullable(): void
    {
        $entity = new MockEntity('John Doe', 30, 'john@example.com');
        $result = $this->mapper->map($entity, MockDtoIfBoolean::class);

        $expected = new MockDtoIfBoolean('John Doe', null, 'john@example.com');
        $this->assertEquals($expected, $result);
    }

    public function testIfFalseUsesDefaultValue(): void
    {
        $entity = new MockEntity('John Doe', 30);
        $result = $this->mapper->map($entity, MockDtoIfFalseWithDefault::class);

        $this->assertSame('hidden', $result->name);
    }

    public function testIfStringTrueMaps(): void
    {
        $entity = new MockEntityWithFlags('John Doe', 30, 'john@example.com', mapName: true);
        $result = $this->mapper->map($entity, MockDtoIfString::class);

        $expected = new MockDtoIfString('John Doe', 30, 'john@example.com');
        $this->assertEquals($expected, $result);
    }

    public function testIfStringFalseNullableBecomesNull(): void
    {
        $entity = new MockEntityWithFlags('John Doe', 30, 'john@example.com', mapName: false);
        $result = $this->mapper->map($entity, MockDtoIfStringNullable::class);

        $expected = new MockDtoIfStringNullable(null, 30, 'john@example.com');
        $this->assertEquals($expected, $result);
    }

    public function testIfStringFalseNonNullableThrows(): void
    {
        $entity = new MockEntityWithFlags('John Doe', 30, 'john@example.com', mapName: false);

        $this->expectException(MappingIfException::class);
        $message = sprintf('Non-nullable property "name" of "%s" skipped by Map(if) condition (path: "name")', MockDtoIfString::class);
        $this->expectExceptionMessage($message);

        $this->mapper->map($entity, MockDtoIfString::class);
    }

    public function testIfCallableSkipsWhenEmpty(): void
    {
        $entity = new MockEntity('John Doe', 30, null);
        $result = $this->mapper->map($entity, MockDtoIfCallable::class);

        $expected = new MockDtoIfCallable('John Doe', 30, null);
        $this->assertEquals($expected, $result);
    }

    public function testIfCallableAllowsWhenNotEmpty(): void
    {
        $entity = new MockEntity('John Doe', 30, 'john@example.com');
        $result = $this->mapper->map($entity, MockDtoIfCallable::class);

        $expected = new MockDtoIfCallable('John Doe', 30, 'john@example.com');
        $this->assertEquals($expected, $result);
    }

    public function testIfBuiltinFunctionResultIsCastToBool(): void
    {
        $named = new MockEntity('John', 20);
        $unnamed = new MockEntity('', 20);

        $this->assertSame('John', $this->mapper->map($named, MockDtoIfCallableStringBuiltin::class)->name);
        $this->assertNull($this->mapper->map($unnamed, MockDtoIfCallableStringBuiltin::class)->name);
    }

    public function testIfStaticMethodString(): void
    {
        $withEmail = new MockEntity('John', 1, 'a@b.c');
        $withoutEmail = new MockEntity('John', 1, '');

        $this->assertSame('a@b.c', $this->mapper->map($withEmail, MockDtoIfStaticMethodString::class)->email);
        $this->assertNull($this->mapper->map($withoutEmail, MockDtoIfStaticMethodString::class)->email);
    }

    public function testIfClosureInAttribute(): void
    {
        $validEmail = new MockEntity('John', 1, 'john@example.com');
        $invalidEmail = new MockEntity('John', 1, 'not-an-email');

        $this->assertSame('john@example.com', $this->mapper->map($validEmail, MockDtoIfClosure::class)->email);
        $this->assertNull($this->mapper->map($invalidEmail, MockDtoIfClosure::class)->email);
    }

    public function testIfContainerSkipsWhenEmpty(): void
    {
        $entity = new MockEntity('John Doe', 30, null);
        $result = $this->mapper->map($entity, MockDtoIfContainerEmail::class);

        $expected = new MockDtoIfContainerEmail('John Doe', 30, null);
        $this->assertEquals($expected, $result);
    }

    public function testIfContainerAllowsWhenNotEmpty(): void
    {
        $entity = new MockEntity('John Doe', 30, 'john@example.com');
        $result = $this->mapper->map($entity, MockDtoIfContainerEmail::class);

        $expected = new MockDtoIfContainerEmail('John Doe', 30, 'john@example.com');
        $this->assertEquals($expected, $result);
    }

    public function testIfContainerFalseNonNullableThrows(): void
    {
        $this->expectException(MappingIfException::class);
        $this->expectExceptionMessage('skipped by Map(if) condition');

        $entity = new MockEntity('John Doe', 30, '');
        $this->mapper->map($entity, MockDtoIfContainerFalseNonNullable::class);
    }

    public function testIfContainerServiceIsResolvedOnce(): void
    {
        $first = new MockEntity('A', 1, 'a@a.a');
        $second = new MockEntity('B', 1, 'b@b.b');

        $this->mapper->map($first, MockDtoIfContainerEmail::class);
        $this->mapper->map($second, MockDtoIfContainerEmail::class);

        $this->assertSame(1, $this->container->getCalls[EmailNotEmptyMapIfService::class]);
    }

    public function testHandlerReceivesValueSourceAndTarget(): void
    {
        $entity = new MockEntity('John', 1);

        $this->mapper->map($entity, MockDtoIfVariadicRecorder::class);
        $this->mapper->map($entity, MockDtoIfTwoArgsRecorder::class);

        $this->assertCount(2, ArgumentRecorder::$calls);

        [$variadicCall, $twoArgsCall] = ArgumentRecorder::$calls;
        $this->assertCount(4, $variadicCall);
        $this->assertSame(['John', $entity, MockDtoIfVariadicRecorder::class], array_slice($variadicCall, 0, 3));
        $this->assertInstanceOf(MappingContext::class, $variadicCall[3]);
        $this->assertSame(['John', $entity], $twoArgsCall);
    }

    public function testNonStaticMethodArrayThrows(): void
    {
        $this->expectException(MappingIfException::class);
        $this->expectExceptionMessage('Map(if) definition for property "name" is not a valid callable');

        $entity = new MockEntity('John', 1);
        $this->mapper->map($entity, MockDtoIfNonStaticMethod::class);
    }

    public function testNotInvokableClassThrows(): void
    {
        $this->expectException(MappingIfException::class);
        $this->expectExceptionMessage('is not a valid callable for property name');

        $entity = new MockEntity('John', 1);
        $this->mapper->map($entity, MockDtoIfNotInvokable::class);
    }

    public function testHandlerExceptionIsWrapped(): void
    {
        $entity = new MockEntity('John', 1);

        try {
            $this->mapper->map($entity, MockDtoIfThrowing::class);
            $this->fail('Exception expected');
        } catch (MappingIfException $exception) {
            $message = sprintf('Map(if) handler failed for property "name" of "%s": handler exploded (path: "name")', MockDtoIfThrowing::class);
            $this->assertSame($message, $exception->getMessage());
            $this->assertInstanceOf(LogicException::class, $exception->getPrevious());
        }
    }
}
