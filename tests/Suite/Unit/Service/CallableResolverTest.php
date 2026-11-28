<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\Service;

use Danilovl\ObjectDtoMapper\Condition\NotNull;
use Danilovl\ObjectDtoMapper\Exception\{
    MappingIfException,
    MappingTransformException,
    NoSuchClassException
};
use Danilovl\ObjectDtoMapper\Service\{
    CallableResolver,
    MappingContext
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\MapIf\{
    IfCallable,
    NotInvokable
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\MapTransform\PrefixTransformer;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Service\{
    ArrayContainer,
    EmailNotEmptyMapIfService,
    UppercaseMapTransformService
};
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Throwable;

final class CallableResolverTest extends TestCase
{
    private ArrayContainer $container;

    private CallableResolver $resolver;

    protected function setUp(): void
    {
        $this->container = new ArrayContainer(
            [
                EmailNotEmptyMapIfService::class => new EmailNotEmptyMapIfService,
                UppercaseMapTransformService::class => new UppercaseMapTransformService,
                PrefixTransformer::class => new PrefixTransformer('container-')
            ],
            ['broken.service']
        );

        $this->resolver = new CallableResolver($this->container);
    }

    #[DataProvider('provideResolveCases')]
    public function testResolve(mixed $definition, string $description, mixed $expected): void
    {
        $callable = $this->resolver->resolve($definition, CallableResolver::TYPE_TRANSFORM, 'name');
        $context = new MappingContext([], [], 1);

        $this->assertSame($description, $callable->describe());
        $this->assertSame($expected, $callable('john', new stdClass, stdClass::class, $context));
    }

    public function testClassStringFromContainerWins(): void
    {
        $callable = $this->resolver->resolve(PrefixTransformer::class, CallableResolver::TYPE_TRANSFORM, 'name');
        $context = new MappingContext([], [], 1);

        $this->assertSame('container-john', $callable('john', new stdClass, stdClass::class, $context));
        $this->assertSame(1, $this->container->getCalls[PrefixTransformer::class]);
    }

    /**
     * @param CallableResolver::TYPE_* $type
     * @param class-string<Throwable> $exception
     */
    #[DataProvider('provideInvalidDefinitionCases')]
    public function testInvalidDefinition(mixed $definition, string $type, string $exception, string $message): void
    {
        $this->expectException($exception);
        $this->expectExceptionMessage($message);

        $this->resolver->resolve($definition, $type, 'name');
    }

    public function testClassWithArgumentsWithoutContainer(): void
    {
        $resolver = new CallableResolver;

        $this->expectException(MappingTransformException::class);
        $this->expectExceptionMessage('cannot be instantiated without arguments; register it as a container service');

        $resolver->resolve(PrefixTransformer::class, CallableResolver::TYPE_TRANSFORM, 'name');
    }

    public function testContainerServiceIsCached(): void
    {
        $first = $this->resolver->resolveIfContainer(EmailNotEmptyMapIfService::class);
        $second = $this->resolver->resolveIfContainer(EmailNotEmptyMapIfService::class);

        $this->assertSame($first, $second);
        $this->assertSame(1, $this->container->getCalls[EmailNotEmptyMapIfService::class]);
    }

    public function testTransformContainerService(): void
    {
        $callable = $this->resolver->resolveTransformContainer(UppercaseMapTransformService::class);
        $context = new MappingContext([], [], 1);

        $this->assertSame('JOHN', $callable('john', new stdClass, stdClass::class, $context));
    }

    #[DataProvider('provideInvalidContainerServiceCases')]
    public function testInvalidContainerService(bool $isIf, string $serviceId, string $message): void
    {
        $this->expectException($isIf ? MappingIfException::class : MappingTransformException::class);
        $this->expectExceptionMessage($message);

        if ($isIf) {
            $this->resolver->resolveIfContainer($serviceId);
        } else {
            $this->resolver->resolveTransformContainer($serviceId);
        }
    }

    public function testContainerServiceWithoutContainer(): void
    {
        $resolver = new CallableResolver;

        $this->expectException(MappingIfException::class);
        $this->expectExceptionMessage('Map(if) container service not found: "app.guard" (no container configured in the mapper)');

        $resolver->resolveIfContainer('app.guard');
    }

    public static function provideResolveCases(): Generator
    {
        yield 'closure' => [static fn (string $value): string => $value . '!', 'Closure', 'john!'];
        yield 'invokable object' => [new NotNull, NotNull::class, true];
        yield 'function name' => ['mb_strtoupper', 'mb_strtoupper', 'JOHN'];
        yield 'static method string' => [IfCallable::class . '::allowIfValueNotEmpty', IfCallable::class . '::allowIfValueNotEmpty', true];
        yield 'static method array' => [[IfCallable::class, 'allowIfValueNotEmpty'], IfCallable::class . '::allowIfValueNotEmpty', true];
        yield 'invokable class from container' => [UppercaseMapTransformService::class, UppercaseMapTransformService::class, 'JOHN'];
        yield 'invokable class created with new' => [NotNull::class, NotNull::class, true];
    }

    public static function provideInvalidDefinitionCases(): Generator
    {
        yield 'not invokable object' => [new stdClass, CallableResolver::TYPE_IF, MappingIfException::class, 'Map(if) definition for property "name" is not callable'];
        yield 'empty string' => ['', CallableResolver::TYPE_TRANSFORM, MappingTransformException::class, 'Map(transform) definition for property "name" is not callable'];
        yield 'integer' => [1, CallableResolver::TYPE_IF, MappingIfException::class, 'Map(if) definition for property "name" is not callable'];
        yield 'non-static method array' => [[NotInvokable::class, 'check'], CallableResolver::TYPE_IF, MappingIfException::class, 'array definitions must reference an existing public static method'];
        yield 'missing class' => ['App\Missing\Handler', CallableResolver::TYPE_IF, NoSuchClassException::class, 'Class "App\Missing\Handler" does not exist for property name'];
        yield 'not invokable class' => [NotInvokable::class, CallableResolver::TYPE_TRANSFORM, MappingTransformException::class, 'is not a valid callable for property name'];
        yield 'broken service' => ['broken.service', CallableResolver::TYPE_IF, MappingIfException::class, 'Service "broken.service" cannot be retrieved from container'];
    }

    public static function provideInvalidContainerServiceCases(): Generator
    {
        yield 'if service not found' => [true, 'app.missing', 'Map(if) container service not found: "app.missing"'];
        yield 'transform service not found' => [false, 'app.missing', 'Map(transformContainer) service not found: "app.missing"'];
        yield 'if service of transform type' => [true, UppercaseMapTransformService::class, 'must implement Danilovl\ObjectDtoMapper\Attribute\MapIfCallableInterface'];
        yield 'transform service of if type' => [false, EmailNotEmptyMapIfService::class, 'must implement Danilovl\ObjectDtoMapper\Attribute\MapTransformCallableInterface'];
        yield 'broken if service' => [true, 'broken.service', 'Service "broken.service" cannot be retrieved from container: Service is broken'];
        yield 'broken transform service' => [false, 'broken.service', 'Service "broken.service" cannot be retrieved from container: Service is broken'];
    }
}
