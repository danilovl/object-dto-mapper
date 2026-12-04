<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\DependencyInjection;

use Danilovl\ObjectDtoMapper\Attribute\{
    MapIfCallableInterface,
    MapTransformCallableInterface
};
use Danilovl\ObjectDtoMapper\Command\DebugMapperCommand;
use Danilovl\ObjectDtoMapper\DependencyInjection\Compiler\MapHandlerCompilerPass;
use Danilovl\ObjectDtoMapper\DependencyInjection\{
    Configuration,
    ObjectDtoMapperExtension
};
use Danilovl\ObjectDtoMapper\ObjectDtoMapperBundle;
use Danilovl\ObjectDtoMapper\Service\{
    ObjectToDtoMapper,
    ObjectToDtoMapperInterface
};
use DateTimeInterface;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\Argument\ServiceLocatorArgument;
use Symfony\Component\DependencyInjection\{
    ContainerBuilder,
    ContainerInterface,
    Reference
};

final class ObjectDtoMapperExtensionTest extends TestCase
{
    public function testBundleReturnsExtension(): void
    {
        $extension = new ObjectDtoMapperBundle()->getContainerExtension();

        $this->assertInstanceOf(ObjectDtoMapperExtension::class, $extension);
        $this->assertSame(Configuration::ALIAS, $extension->getAlias());
    }

    public function testMapperAndAliasAreRegistered(): void
    {
        $container = $this->load();

        $definition = $container->getDefinition(ObjectToDtoMapper::class);
        $this->assertTrue($definition->isPublic());

        $alias = $container->getAlias(ObjectToDtoMapperInterface::class);
        $this->assertSame(ObjectToDtoMapper::class, (string) $alias);
        $this->assertTrue($alias->isPublic());
    }

    public function testMapperArguments(): void
    {
        $arguments = $this->load()->getDefinition(ObjectToDtoMapper::class)->getArguments();

        $this->assertInstanceOf(ServiceLocatorArgument::class, $arguments['$container']);
        $handlerTag = $arguments['$container']->getTaggedIteratorArgument()?->getTag();
        $this->assertSame(ObjectDtoMapperExtension::HANDLER_TAG, $handlerTag);

        $propertyAccessor = $arguments['$propertyAccessor'];
        $this->assertInstanceOf(Reference::class, $propertyAccessor);
        $this->assertSame('property_accessor', (string) $propertyAccessor);
        $this->assertSame(ContainerInterface::IGNORE_ON_INVALID_REFERENCE, $propertyAccessor->getInvalidBehavior());

        $allowObjectPassthrough = '%' . ObjectDtoMapperExtension::PARAMETER_ALLOW_OBJECT_PASSTHROUGH . '%';
        $maxDepth = '%' . ObjectDtoMapperExtension::PARAMETER_MAX_DEPTH . '%';
        $inferCollectionTypes = '%' . ObjectDtoMapperExtension::PARAMETER_INFER_COLLECTION_TYPES . '%';
        $dateTimeFormat = '%' . ObjectDtoMapperExtension::PARAMETER_DATETIME_FORMAT . '%';

        $this->assertSame($allowObjectPassthrough, $arguments['$allowObjectPassthrough']);
        $this->assertSame($maxDepth, $arguments['$maxDepth']);
        $this->assertSame($inferCollectionTypes, $arguments['$inferCollectionTypes']);
        $this->assertSame($dateTimeFormat, $arguments['$dateTimeFormat']);
    }

    public function testBundleRegistersHandlerCompilerPass(): void
    {
        $container = new ContainerBuilder;
        new ObjectDtoMapperBundle()->build($container);

        $beforeOptimizationPasses = $container->getCompilerPassConfig()->getBeforeOptimizationPasses();
        $passes = array_map(static fn (object $pass): string => $pass::class, $beforeOptimizationPasses);

        $this->assertContains(MapHandlerCompilerPass::class, $passes);
    }

    public function testNoAutoconfigurationRequired(): void
    {
        $autoconfigured = $this->load()->getAutoconfiguredInstanceof();

        $this->assertArrayNotHasKey(MapIfCallableInterface::class, $autoconfigured);
        $this->assertArrayNotHasKey(MapTransformCallableInterface::class, $autoconfigured);
    }

    public function testDefaultParameters(): void
    {
        $container = $this->load();

        $this->assertFalse($container->getParameter(ObjectDtoMapperExtension::PARAMETER_ALLOW_OBJECT_PASSTHROUGH));
        $this->assertSame(ObjectToDtoMapper::DEFAULT_MAX_DEPTH, $container->getParameter(ObjectDtoMapperExtension::PARAMETER_MAX_DEPTH));
        $this->assertTrue($container->getParameter(ObjectDtoMapperExtension::PARAMETER_INFER_COLLECTION_TYPES));
        $this->assertSame(DateTimeInterface::ATOM, $container->getParameter(ObjectDtoMapperExtension::PARAMETER_DATETIME_FORMAT));
    }

    public function testCustomParameters(): void
    {
        $config = [
            'allow_object_passthrough' => true,
            'max_depth' => 5,
            'infer_collection_types' => false,
            'datetime_format' => 'Y-m-d'
        ];
        $container = $this->load([$config]);

        $this->assertTrue($container->getParameter(ObjectDtoMapperExtension::PARAMETER_ALLOW_OBJECT_PASSTHROUGH));
        $this->assertSame(5, $container->getParameter(ObjectDtoMapperExtension::PARAMETER_MAX_DEPTH));
        $this->assertFalse($container->getParameter(ObjectDtoMapperExtension::PARAMETER_INFER_COLLECTION_TYPES));
        $this->assertSame('Y-m-d', $container->getParameter(ObjectDtoMapperExtension::PARAMETER_DATETIME_FORMAT));
    }

    public function testConfigsAreMerged(): void
    {
        $container = $this->load([['datetime_format' => 'Y'], ['max_depth' => 3]]);

        $this->assertSame('Y', $container->getParameter(ObjectDtoMapperExtension::PARAMETER_DATETIME_FORMAT));
        $this->assertSame(3, $container->getParameter(ObjectDtoMapperExtension::PARAMETER_MAX_DEPTH));
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('provideInvalidConfigCases')]
    public function testInvalidConfig(array $config): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load([$config]);
    }

    public function testDebugCommandIsRegistered(): void
    {
        $definition = $this->load()->getDefinition(DebugMapperCommand::class);

        $this->assertSame([['command' => DebugMapperCommand::NAME]], $definition->getTag('console.command'));

        $mapper = $definition->getArgument('$mapper');
        $this->assertInstanceOf(Reference::class, $mapper);
        $this->assertSame(ObjectToDtoMapper::class, (string) $mapper);
    }

    public function testInvalidMaxDepth(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load([['max_depth' => 0]]);
    }

    public static function provideInvalidConfigCases(): Generator
    {
        yield 'empty datetime_format' => [['datetime_format' => '']];
        yield 'null datetime_format' => [['datetime_format' => null]];
        yield 'non-bool infer_collection_types' => [['infer_collection_types' => 'yes']];
        yield 'negative max_depth' => [['max_depth' => -1]];
        yield 'unknown option' => [['unknown' => true]];
    }

    /**
     * @param array<int, array<string, mixed>> $configs
     */
    private function load(array $configs = []): ContainerBuilder
    {
        $container = new ContainerBuilder;
        new ObjectDtoMapperExtension()->load($configs, $container);

        return $container;
    }
}
