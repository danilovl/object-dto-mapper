<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Functional;

use Danilovl\ObjectDtoMapper\Command\DebugMapperCommand;
use Danilovl\ObjectDtoMapper\Exception\{
    MaxDepthException,
    UnmappedObjectException
};
use Danilovl\ObjectDtoMapper\Service\{
    ObjectToDtoMapper,
    ObjectToDtoMapperInterface
};
use Danilovl\ObjectDtoMapper\Tests\Support\Kernel\TestKernel;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\{
    ItemDto,
    ItemEntity
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Context\ContainerContextDto;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Conversion\{
    DateTimeDto,
    DateTimeEntity
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Entity\{
    Holder,
    MockEntity
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference\ListDocDto;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\MapIf\MockDtoIfContainerEmail;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\MapTransform\MockDtoWithTransform;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Recursion\{
    CategoryDto,
    CategoryEntity
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Security\{
    MixedValueDto,
    UserEntity
};
use DateTime;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

final class ObjectDtoMapperBundleTest extends TestCase
{
    private ?TestKernel $kernel = null;

    protected function tearDown(): void
    {
        if ($this->kernel !== null) {
            $cacheDir = $this->kernel->getCacheDir();
            $this->kernel->shutdown();
            new Filesystem()->remove(dirname($cacheDir));
            $this->kernel = null;
        }
    }

    public function testMapperWorksWithoutAnyConfiguration(): void
    {
        $mapper = $this->getMapper();

        $this->assertInstanceOf(ObjectToDtoMapper::class, $mapper);
        $entity = new MockEntity('John', 30, null);
        $result = $mapper->map($entity, MockDtoIfContainerEmail::class);

        $expected = new MockDtoIfContainerEmail('John', 30, null);
        $this->assertEquals($expected, $result);
    }

    public function testPrivateHandlersAreAvailable(): void
    {
        $mapper = $this->getMapper();

        $entity = new MockEntity('John', 30, 'john@example.com');
        $if = $mapper->map($entity, MockDtoIfContainerEmail::class);
        $this->assertSame('john@example.com', $if->email);

        $untrimmed = new MockEntity('john', 30, ' john@example.com ');
        $transform = $mapper->map($untrimmed, MockDtoWithTransform::class);
        $this->assertSame('JOHN', $transform->name);
        $this->assertSame('JOHN@EXAMPLE.COM', $transform->email);
    }

    public function testDefaultsAreSafe(): void
    {
        $this->expectException(UnmappedObjectException::class);

        $this->getMapper()->map(new Holder(new UserEntity), MixedValueDto::class);
    }

    public function testBundleConfiguration(): void
    {
        $mapper = $this->getMapper(['allow_object_passthrough' => true, 'max_depth' => 2]);

        $entity = new UserEntity;
        $this->assertSame($entity, $mapper->map(new Holder($entity), MixedValueDto::class)->value);

        $this->expectException(MaxDepthException::class);
        $grandParent = new CategoryEntity('b', new CategoryEntity('a'));
        $category = new CategoryEntity('c', $grandParent);
        $mapper->map($category, CategoryDto::class);
    }

    public function testCollectionTypesAreInferredByDefault(): void
    {
        $result = $this->getMapper()->map(new Holder([new ItemEntity('A')]), ListDocDto::class);

        $this->assertEquals([new ItemDto('A')], $result->value);
    }

    public function testCollectionTypeInferenceCanBeDisabled(): void
    {
        $mapper = $this->getMapper(['infer_collection_types' => false]);

        $this->expectException(UnmappedObjectException::class);

        $mapper->map(new Holder([new ItemEntity('A')]), ListDocDto::class);
    }

    public function testDateTimeFormatConfiguration(): void
    {
        $mapper = $this->getMapper(['datetime_format' => 'Y-m-d']);
        $date = new DateTimeImmutable('2026-04-05 06:07:08');

        $entity = new DateTimeEntity($date, DateTime::createFromImmutable($date));
        $result = $mapper->map($entity, DateTimeDto::class);

        $this->assertSame('2026-04-05', $result->asString);
    }

    public function testContextReachesContainerServices(): void
    {
        $mapper = $this->getMapper();
        $entity = new MockEntity('John', 30, 'john@example.com');

        $result = $mapper->map($entity, ContainerContextDto::class, context: ['locale' => 'cs', 'admin' => true]);

        $expected = new ContainerContextDto('John@cs', 'john@example.com');
        $this->assertEquals($expected, $result);
    }

    public function testMapIterableFromContainer(): void
    {
        $result = $this->getMapper()->mapIterable(['a' => new ItemEntity('A')], ItemDto::class);

        $this->assertEquals(['a' => new ItemDto('A')], iterator_to_array($result));
    }

    public function testDebugCommandIsAvailable(): void
    {
        $this->getMapper();
        $this->assertNotNull($this->kernel);

        $application = new Application($this->kernel);
        $command = $application->find(DebugMapperCommand::NAME);
        $tester = new CommandTester($command);

        $this->assertSame(Command::SUCCESS, $tester->execute(['class' => ListDocDto::class]));
        $expected = ItemDto::class . ' (PHPDoc)';
        $this->assertStringContainsString($expected, $tester->getDisplay());
    }

    /**
     * @param array<string, mixed> $bundleConfig
     */
    private function getMapper(array $bundleConfig = []): ObjectToDtoMapperInterface
    {
        $this->kernel = new TestKernel('test', false, $bundleConfig);
        $this->kernel->boot();

        /** @var ObjectToDtoMapperInterface $mapper */
        $mapper = $this->kernel->getContainer()->get(ObjectToDtoMapperInterface::class);

        return $mapper;
    }
}
