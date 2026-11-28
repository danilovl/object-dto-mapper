<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\DependencyInjection\Compiler;

use Danilovl\ObjectDtoMapper\DependencyInjection\Compiler\MapHandlerCompilerPass;
use Danilovl\ObjectDtoMapper\DependencyInjection\ObjectDtoMapperExtension;
use Danilovl\ObjectDtoMapper\Service\ObjectToDtoMapper;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Entity\MockEntity;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\MapIf\MockDtoIfContainerEmail;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Service\{
    EmailNotEmptyMapIfService,
    UppercaseMapTransformService
};
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\DependencyInjection\{
    ChildDefinition,
    ContainerBuilder,
    Definition
};

final class MapHandlerCompilerPassTest extends TestCase
{
    private const string TAG = ObjectDtoMapperExtension::HANDLER_TAG;

    public function testHandlersAreTagged(): void
    {
        $container = new ContainerBuilder;
        $container->register(EmailNotEmptyMapIfService::class, EmailNotEmptyMapIfService::class);
        $container->register(UppercaseMapTransformService::class, UppercaseMapTransformService::class);
        $container->register('unrelated', stdClass::class);

        $this->process($container);

        $this->assertTrue($this->isTagged($container, EmailNotEmptyMapIfService::class));
        $this->assertTrue($this->isTagged($container, UppercaseMapTransformService::class));
        $this->assertFalse($this->isTagged($container, 'unrelated'));
    }

    public function testClassIsResolvedFromServiceId(): void
    {
        $container = new ContainerBuilder;
        $container->setDefinition(EmailNotEmptyMapIfService::class, new Definition);

        $this->process($container);

        $this->assertTrue($this->isTagged($container, EmailNotEmptyMapIfService::class));
    }

    public function testClassIsResolvedFromParameter(): void
    {
        $container = new ContainerBuilder;
        $container->setParameter('guard.class', EmailNotEmptyMapIfService::class);
        $container->register('guard', '%guard.class%');

        $this->process($container);

        $this->assertTrue($this->isTagged($container, 'guard'));
    }

    public function testClassIsResolvedFromParentDefinition(): void
    {
        $container = new ContainerBuilder;
        $container->register('parent', EmailNotEmptyMapIfService::class)->setAbstract(true);
        $container->setDefinition('child', new ChildDefinition('parent'));

        $this->process($container);

        $this->assertTrue($this->isTagged($container, 'child'));
        $this->assertFalse($this->isTagged($container, 'parent'));
    }

    public function testCircularParentChainIsIgnored(): void
    {
        $container = new ContainerBuilder;
        $container->setDefinition('a', new ChildDefinition('b'));
        $container->setDefinition('b', new ChildDefinition('a'));

        $this->process($container);

        $this->assertFalse($this->isTagged($container, 'a'));
    }

    public function testUnresolvableDefinitionsAreIgnored(): void
    {
        $container = new ContainerBuilder;
        $container->register('missing.class', 'App\Missing\Handler');
        $container->register('missing.parameter', '%missing.parameter%');
        $container->register('synthetic', EmailNotEmptyMapIfService::class)->setSynthetic(true);
        $container->setDefinition('orphan', new ChildDefinition('not.existing'));
        $container->setDefinition('no.class', new Definition);

        $this->process($container);

        foreach (['missing.class', 'missing.parameter', 'synthetic', 'orphan', 'no.class'] as $id) {
            $this->assertFalse($this->isTagged($container, $id), $id);
        }
    }

    public function testTagIsNotDuplicated(): void
    {
        $container = new ContainerBuilder;
        $container->register(EmailNotEmptyMapIfService::class, EmailNotEmptyMapIfService::class)->addTag(self::TAG);

        $this->process($container);

        $tags = $container->getDefinition(EmailNotEmptyMapIfService::class)->getTag(self::TAG);
        $this->assertCount(1, $tags);
    }

    public function testPrivateHandlerReachesMapper(): void
    {
        $container = new ContainerBuilder;
        new ObjectDtoMapperExtension()->load([], $container);
        $container->register(EmailNotEmptyMapIfService::class, EmailNotEmptyMapIfService::class);
        $container->addCompilerPass(new MapHandlerCompilerPass);
        $container->compile();

        /** @var ObjectToDtoMapper $mapper */
        $mapper = $container->get(ObjectToDtoMapper::class);

        $withoutEmail = new MockEntity('John', 1, '');
        $withEmail = new MockEntity('John', 1, 'a@b.c');

        $this->assertNull($mapper->map($withoutEmail, MockDtoIfContainerEmail::class)->email);
        $this->assertSame('a@b.c', $mapper->map($withEmail, MockDtoIfContainerEmail::class)->email);
    }

    private function process(ContainerBuilder $container): void
    {
        new MapHandlerCompilerPass()->process($container);
    }

    private function isTagged(ContainerBuilder $container, string $id): bool
    {
        return $container->getDefinition($id)->hasTag(self::TAG);
    }
}
