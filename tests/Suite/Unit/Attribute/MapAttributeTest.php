<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\Attribute;

use Danilovl\ObjectDtoMapper\Attribute\Map;
use Danilovl\ObjectDtoMapper\Condition\NotNull;
use Danilovl\ObjectDtoMapper\Exception\{
    MappingIfException,
    MappingTransformException
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\MapIf\NotInvokable;
use Danilovl\ObjectDtoMapper\Transformer\FormatDateTime;
use PHPUnit\Framework\TestCase;
use stdClass;

final class MapAttributeTest extends TestCase
{
    public function testConstructMinimal(): void
    {
        $attribute = new Map;

        $this->assertNull($attribute->target);
        $this->assertNull($attribute->source);
        $this->assertNull($attribute->if);
        $this->assertNull($attribute->ifContainer);
        $this->assertNull($attribute->transform);
        $this->assertNull($attribute->transformContainer);
    }

    public function testIfAndIfContainerTogetherThrows(): void
    {
        $this->expectException(MappingIfException::class);
        $this->expectExceptionMessage('Map(if) configuration invalid: cannot set both if and ifContainer at the same time');

        new Map(if: true, ifContainer: 'service.id');
    }

    public function testTransformWithContainerThrows(): void
    {
        $this->expectException(MappingTransformException::class);
        $this->expectExceptionMessage('Map(transform) configuration invalid: cannot set both transform and transformContainer at the same time');

        new Map(transform: static fn ($v) => $v, transformContainer: 'service.id');
    }

    public function testIfContainerEmptyStringThrows(): void
    {
        $this->expectException(MappingIfException::class);
        $this->expectExceptionMessage('Map(if) container definition must be a non-empty string');

        new Map(ifContainer: '');
    }

    public function testIfContainerWhitespaceStringThrows(): void
    {
        $this->expectException(MappingIfException::class);
        $this->expectExceptionMessage('Map(if) container definition must be a non-empty string');

        new Map(ifContainer: "  \t\n ");
    }

    public function testTransformContainerEmptyStringThrows(): void
    {
        $this->expectException(MappingTransformException::class);
        $this->expectExceptionMessage('Map(transformContainer) container definition must be a non-empty string');

        new Map(transformContainer: '');
    }

    public function testTransformContainerWhitespace(): void
    {
        $this->expectException(MappingTransformException::class);
        $this->expectExceptionMessage('Map(transformContainer) container definition must be a non-empty string');

        new Map(transformContainer: "  \t\n ");
    }

    public function testIfInvalidTypeThrows(): void
    {
        $this->expectException(MappingIfException::class);
        $this->expectExceptionMessage('Map(if) definition must be bool, string, array, Closure or invokable object, int given');

        new Map(if: 1);
    }

    public function testTransformBoolThrows(): void
    {
        $this->expectException(MappingTransformException::class);
        $this->expectExceptionMessage('Map(transform) definition must be string, array, Closure or invokable object, bool given');

        new Map(transform: true);
    }

    public function testValidDefinitionsAreAccepted(): void
    {
        $closure = static fn (mixed $value): mixed => $value;

        $this->assertSame($closure, new Map(if: $closure)->if);
        $this->assertSame($closure, new Map(transform: $closure)->transform);
        $this->assertSame('trim', new Map(transform: 'trim')->transform);
        $this->assertSame(['A', 'b'], new Map(if: ['A', 'b'])->if);
        $this->assertFalse(new Map(if: false)->if);
    }

    public function testInvokableObjectsAreAccepted(): void
    {
        $condition = new NotNull;
        $transformer = new FormatDateTime('Y-m-d');

        $this->assertSame($condition, new Map(if: $condition)->if);
        $this->assertSame($transformer, new Map(transform: $transformer)->transform);
    }

    public function testNotInvokableObjectInIfThrows(): void
    {
        $this->expectException(MappingIfException::class);
        $message = sprintf('Map(if) definition must be bool, string, array, Closure or invokable object, %s given', NotInvokable::class);
        $this->expectExceptionMessage($message);

        new Map(if: new NotInvokable);
    }

    public function testNotInvokableObjectInTransformThrows(): void
    {
        $this->expectException(MappingTransformException::class);
        $this->expectExceptionMessage('Map(transform) definition must be string, array, Closure or invokable object, stdClass given');

        new Map(transform: new stdClass);
    }

    public function testIfObjectAndIfContainerTogetherThrows(): void
    {
        $this->expectException(MappingIfException::class);
        $this->expectExceptionMessage('cannot set both if and ifContainer');

        new Map(if: new NotNull, ifContainer: 'service.id');
    }
}
