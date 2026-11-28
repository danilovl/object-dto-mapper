<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\Service;

use ArrayObject;
use Danilovl\ObjectDtoMapper\Exception\{
    MappingTransformException,
    RuntimeException
};
use Danilovl\ObjectDtoMapper\Service\ObjectToDtoMapper;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Builtin\{
    ConditionDto,
    FakeDoctrineProxy,
    FakeLazyCollection,
    FormatDateDto,
    FormatInvalidValueDto,
    InvalidTimezoneDto,
    LazyAwareDto,
    NestedFormatParentDto,
    ProfileDto,
    ProfileEntity,
    UserEntity
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Conversion\{
    DateTimeDto,
    DateTimeEntity
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Entity\Holder;
use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class ObjectToDtoMapperBuiltinHandlerTest extends TestCase
{
    private ObjectToDtoMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new ObjectToDtoMapper;
    }

    public function testIsInitializedMapsLoadedRelations(): void
    {
        $tags = new FakeLazyCollection([new ProfileEntity('tag')], true);
        $source = new UserEntity(profile: new ProfileEntity('Prague'), tags: $tags);

        $result = $this->mapper->map($source, LazyAwareDto::class);

        $expected = new LazyAwareDto('John', new ProfileDto('Prague'), [new ProfileDto('tag')]);
        $this->assertEquals($expected, $result);
        $this->assertSame(1, $tags->loads);
    }

    public function testSkipsUninitializedDoctrineRelations(): void
    {
        $tags = new FakeLazyCollection([new ProfileEntity('tag')], false);
        $profile = new FakeDoctrineProxy('Prague', false);
        $source = new UserEntity(profile: $profile, tags: $tags);

        $result = $this->mapper->map($source, LazyAwareDto::class);

        $this->assertEquals(new LazyAwareDto('John'), $result);
        $this->assertSame(0, $tags->loads);
    }

    public function testMapsInitializedDoctrineProxy(): void
    {
        $profile = new FakeDoctrineProxy('Brno', true);
        $source = new UserEntity(profile: $profile);

        $this->assertEquals(new ProfileDto('Brno'), $this->mapper->map($source, LazyAwareDto::class)->profile);
    }

    public function testSkipsLazyGhostWithoutLoading(): void
    {
        $loads = 0;
        $ghost = new ReflectionClass(ProfileEntity::class)->newLazyGhost(static function (ProfileEntity $profile) use (&$loads): void {
            $loads++;
            $profile->__construct('Lazy City');
        });

        $result = $this->mapper->map(new UserEntity(profile: $ghost), LazyAwareDto::class);

        $this->assertNull($result->profile);
        $this->assertSame(0, $loads);
    }

    public function testMapsInitializedLazyGhost(): void
    {
        $reflection = new ReflectionClass(ProfileEntity::class);
        $ghost = $reflection->newLazyGhost(static function (ProfileEntity $profile): void {
            $profile->__construct('Lazy City');
        });
        $reflection->initializeLazyObject($ghost);

        $result = $this->mapper->map(new UserEntity(profile: $ghost), LazyAwareDto::class);

        $this->assertEquals(new ProfileDto('Lazy City'), $result->profile);
    }

    public function testIsInitializedSkipsNativeLazyProxy(): void
    {
        $proxy = new ReflectionClass(ProfileEntity::class)->newLazyProxy(static fn (): ProfileEntity => new ProfileEntity('Proxy City'));

        $this->assertNull($this->mapper->map(new UserEntity(profile: $proxy), LazyAwareDto::class)->profile);
    }

    public function testIsInitializedKeepsNullRelation(): void
    {
        $this->assertNull($this->mapper->map(new UserEntity, LazyAwareDto::class)->profile);
    }

    /**
     * @param array{0: mixed, 1: string} $expected
     */
    #[DataProvider('provideNotEmptyAndNotNullConditionsCases')]
    public function testNotEmptyAndNotNullConditions(mixed $nickname, ?string $status, array $expected): void
    {
        $entity = new UserEntity(nickname: $nickname, status: $status);
        $result = $this->mapper->map($entity, ConditionDto::class);

        $this->assertSame($expected, [$result->nickname, $result->status]);
    }

    public function testNotEmptyWithCountable(): void
    {
        $this->assertSame('anonymous', $this->mapper->map(new UserEntity(nickname: new ArrayObject), ConditionDto::class)->nickname);

        $mapper = new ObjectToDtoMapper(allowObjectPassthrough: true);
        $nickname = new ArrayObject(['john']);
        $this->assertSame($nickname, $mapper->map(new UserEntity(nickname: $nickname), ConditionDto::class)->nickname);
    }

    public function testFormatDateTimeTransformer(): void
    {
        $createdAt = new DateTimeImmutable('2026-03-15 10:30:00', new DateTimeZone('UTC'));

        $result = $this->mapper->map(new UserEntity(createdAt: $createdAt), FormatDateDto::class);

        $this->assertSame('15.03.2026', $result->date);
        $this->assertSame('2026-03-15 11:30', $result->prague);
        $this->assertSame('2026-03-15T10:30:00+00:00', $result->global);
        $this->assertSame('2026', $result->year);
    }

    public function testFormatKeepsMutableSource(): void
    {
        $createdAt = new DateTime('2026-07-01 12:00:00', new DateTimeZone('UTC'));

        $result = $this->mapper->map(new UserEntity(createdAt: $createdAt), FormatDateDto::class);

        $this->assertSame('2026-07-01 14:00', $result->prague);
        $timezone = $createdAt->getTimezone()->getName();
        $this->assertSame('UTC', $timezone);
        $this->assertSame('12:00', $createdAt->format('H:i'));
    }

    public function testFormatDateTimeWithNull(): void
    {
        $result = $this->mapper->map(new UserEntity, FormatDateDto::class);

        $this->assertNull($result->date);
        $this->assertNull($result->prague);
        $this->assertNull($result->global);
        $this->assertSame('n/a', $result->year);
    }

    public function testFormatInvalidValueThrows(): void
    {
        $this->expectException(MappingTransformException::class);
        $message = sprintf(
            'Map(transform) handler failed for property "name" of "%s": FormatDateTime expects DateTimeInterface or null, string given (path: "child.name")',
            FormatInvalidValueDto::class
        );
        $this->expectExceptionMessage($message);

        $this->mapper->map(new Holder(new UserEntity), NestedFormatParentDto::class);
    }

    public function testFormatInvalidTimezoneThrows(): void
    {
        $this->expectException(MappingTransformException::class);
        $this->expectExceptionMessage('FormatDateTime timezone "Mars/Olympus" is invalid');

        $this->mapper->map(new UserEntity, InvalidTimezoneDto::class);
    }

    public function testHandlerIsCreatedOncePerDto(): void
    {
        $first = $this->mapper->getMetadata(FormatDateDto::class)->parameters[0]->transformCallable;
        $this->mapper->map(new UserEntity, FormatDateDto::class);
        $second = $this->mapper->getMetadata(FormatDateDto::class)->parameters[0]->transformCallable;

        $this->assertNotNull($first);
        $this->assertSame($first, $second);
    }

    #[DataProvider('provideGlobalDateTimeFormatCases')]
    public function testGlobalDateTimeFormat(string $format, string $expected): void
    {
        $date = new DateTimeImmutable('2026-01-02 03:04:05', new DateTimeZone('UTC'));
        $mapper = new ObjectToDtoMapper(dateTimeFormat: $format);

        $entity = new DateTimeEntity($date, DateTime::createFromImmutable($date));
        $result = $mapper->map($entity, DateTimeDto::class);

        $this->assertSame($expected, $result->asString);
        $this->assertSame($expected, $result->asMixed);
        $this->assertSame($expected, $result->untyped);
        $this->assertSame($expected, $result->asNullableString);
        $this->assertInstanceOf(DateTimeImmutable::class, $result->toImmutable);
        $this->assertInstanceOf(DateTimeInterface::class, $result->asInterface);
    }

    public function testTransformWinsOverGlobalFormat(): void
    {
        $mapper = new ObjectToDtoMapper(dateTimeFormat: 'U');
        $createdAt = new DateTimeImmutable('2026-03-15 10:30:00', new DateTimeZone('UTC'));

        $result = $mapper->map(new UserEntity(createdAt: $createdAt), FormatDateDto::class);

        $this->assertSame('15.03.2026', $result->date);
        $this->assertSame((string) $createdAt->getTimestamp(), $result->global);
    }

    #[DataProvider('provideEmptyGlobalDateTimeFormatThrowsCases')]
    public function testEmptyGlobalDateTimeFormatThrows(string $format): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('DateTime format must be a non-empty string');

        new ObjectToDtoMapper(dateTimeFormat: $format);
    }

    public static function provideNotEmptyAndNotNullConditionsCases(): Generator
    {
        yield 'null values use defaults' => [null, null, ['anonymous', 'unknown']];
        yield 'empty string is empty' => ['', 'active', ['anonymous', 'active']];
        yield 'empty array is empty' => [[], 'active', ['anonymous', 'active']];
        yield 'zero is not empty' => [0, 'active', [0, 'active']];
        yield 'string zero is not empty' => ['0', 'active', ['0', 'active']];
        yield 'false is not empty' => [false, 'active', [false, 'active']];
        yield 'whitespace is not empty' => [' ', 'active', [' ', 'active']];
        yield 'empty string is not null' => ['john', '', ['john', '']];
    }

    public static function provideGlobalDateTimeFormatCases(): Generator
    {
        yield 'default ATOM' => [DateTimeInterface::ATOM, '2026-01-02T03:04:05+00:00'];
        yield 'date only' => ['Y-m-d', '2026-01-02'];
        yield 'RFC 3339 extended' => [DateTimeInterface::RFC3339_EXTENDED, '2026-01-02T03:04:05.000+00:00'];
        yield 'unix timestamp' => ['U', '1767323045'];
    }

    public static function provideEmptyGlobalDateTimeFormatThrowsCases(): Generator
    {
        yield 'empty' => [''];
        yield 'whitespace' => ["  \t"];
    }
}
