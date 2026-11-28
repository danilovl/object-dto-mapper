<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\Service;

use Closure;
use Danilovl\ObjectDtoMapper\Condition\NotNull;
use Danilovl\ObjectDtoMapper\Service\{
    MappingContext,
    ResolvedCallable
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\MapIf\ArgumentRecorder;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\MapTransform\PrefixTransformer;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

final class ResolvedCallableTest extends TestCase
{
    public function testArgumentsLimitedByParameters(): void
    {
        $context = new MappingContext([], [], 1);
        $source = new stdClass;

        $this->assertSame([], $this->invoke(static fn (): array => func_get_args(), $context, $source));
        $this->assertSame(['value'], $this->invoke(static fn (mixed $a): array => func_get_args(), $context, $source));
        $this->assertSame(['value', $source], $this->invoke(static fn (mixed $a, object $b): array => func_get_args(), $context, $source));
        $this->assertSame(['value', $source, stdClass::class], $this->invoke(static fn (mixed $a, object $b, string $c): array => func_get_args(), $context, $source));
        $this->assertSame(
            ['value', $source, stdClass::class, $context],
            $this->invoke(static fn (mixed $a, object $b, string $c, MappingContext $d): array => func_get_args(), $context, $source)
        );
    }

    public function testFifthParameterGetsNoArgument(): void
    {
        $callable = new ResolvedCallable(static fn (mixed $a, object $b, string $c, MappingContext $d, string $e = 'default'): string => $e);

        $context = new MappingContext([], [], 1);

        $this->assertSame('default', $callable('value', new stdClass, stdClass::class, $context));
    }

    public function testVariadicReceivesAllFourArguments(): void
    {
        $context = new MappingContext([], [], 1);
        $source = new stdClass;

        $result = $this->invoke(static fn (mixed ...$args): array => $args, $context, $source);

        $this->assertSame(['value', $source, stdClass::class, $context], $result);
    }

    public function testInternalFunctionReceivesOnlyValue(): void
    {
        $callable = new ResolvedCallable(Closure::fromCallable('trim'));

        $context = new MappingContext([], [], 1);

        $this->assertSame('value', $callable('  value  ', new stdClass, stdClass::class, $context));
    }

    #[DataProvider('provideDescribeCases')]
    public function testDescribe(Closure $closure, string $expected): void
    {
        $callable = new ResolvedCallable($closure);

        $this->assertSame($expected, $callable->describe());
    }

    public static function provideDescribeCases(): Generator
    {
        yield 'closure' => [static fn (): bool => true, 'Closure'];
        yield 'function' => [Closure::fromCallable('trim'), 'trim'];
        yield 'static method' => [Closure::fromCallable([ArgumentRecorder::class, 'record']), ArgumentRecorder::class . '::record'];
        yield 'invokable object' => [Closure::fromCallable(new NotNull), NotNull::class];
        yield 'invokable object with arguments' => [Closure::fromCallable(new PrefixTransformer('x-')), PrefixTransformer::class];
        yield 'first-class callable of a method' => [new ArgumentRecorder()->recordTwo(...), ArgumentRecorder::class . '::recordTwo'];
    }

    /**
     * @return list<mixed>
     */
    private function invoke(Closure $closure, MappingContext $context, object $source): array
    {
        /** @var list<mixed> $result */
        $result = new ResolvedCallable($closure)('value', $source, stdClass::class, $context);

        return $result;
    }
}
