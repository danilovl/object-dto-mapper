<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\Transformer;

use Danilovl\ObjectDtoMapper\Exception\MappingTransformException;
use Danilovl\ObjectDtoMapper\Transformer\FormatDateTime;
use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Generator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

final class FormatDateTimeTest extends TestCase
{
    public function testDefaultFormatIsAtom(): void
    {
        $transformer = new FormatDateTime;

        $this->assertSame(DateTimeInterface::ATOM, $transformer->format);
        $value = new DateTimeImmutable('2026-05-01 08:00:00', new DateTimeZone('Europe/Prague'));

        $this->assertSame('2026-05-01T08:00:00+02:00', $transformer($value));
    }

    #[DataProvider('provideFormatCases')]
    public function testFormat(string $format, ?string $timezone, DateTimeInterface $value, string $expected): void
    {
        $this->assertSame($expected, new FormatDateTime($format, $timezone)($value));
    }

    public function testNullIsKept(): void
    {
        $this->assertNull(new FormatDateTime('Y')(null));
    }

    public function testMutableSourceIsNotChanged(): void
    {
        $value = new DateTime('2026-01-01 00:00:00', new DateTimeZone('UTC'));

        $transformer = new FormatDateTime('H:i', 'Asia/Tokyo');
        $transformer($value);

        $timezone = $value->getTimezone()->getName();
        $this->assertSame('UTC', $timezone);
    }

    #[DataProvider('provideInvalidValueThrowsCases')]
    public function testInvalidValueThrows(mixed $value, string $type): void
    {
        $this->expectException(InvalidArgumentException::class);
        $message = sprintf('FormatDateTime expects DateTimeInterface or null, %s given', $type);
        $this->expectExceptionMessage($message);

        $transformer = new FormatDateTime;
        $transformer($value);
    }

    public function testInvalidTimezoneThrows(): void
    {
        $this->expectException(MappingTransformException::class);
        $this->expectExceptionMessage('FormatDateTime timezone "Nowhere/City" is invalid');

        new FormatDateTime('Y', 'Nowhere/City');
    }

    #[DataProvider('provideEmptyFormatThrowsCases')]
    public function testEmptyFormatThrows(string $format): void
    {
        $this->expectException(MappingTransformException::class);
        $this->expectExceptionMessage('FormatDateTime format must be a non-empty string');

        new FormatDateTime($format);
    }

    public static function provideFormatCases(): Generator
    {
        $utc = new DateTimeImmutable('2026-12-31 23:30:00', new DateTimeZone('UTC'));

        yield 'date' => ['Y-m-d', null, $utc, '2026-12-31'];
        yield 'keeps source timezone' => ['H:i T', null, $utc, '23:30 UTC'];
        yield 'converts timezone across a day boundary' => ['Y-m-d H:i', 'Europe/Prague', $utc, '2027-01-01 00:30'];
        yield 'offset timezone' => ['H:i P', '+05:00', $utc, '04:30 +05:00'];
        yield 'mutable DateTime' => ['d.m.Y', null, new DateTime('2026-02-03'), '03.02.2026'];
    }

    public static function provideInvalidValueThrowsCases(): Generator
    {
        yield 'string' => ['2026-01-01', 'string'];
        yield 'int' => [1_767_225_600, 'int'];
        yield 'object' => [new stdClass, 'stdClass'];
    }

    public static function provideEmptyFormatThrowsCases(): Generator
    {
        yield 'empty' => [''];
        yield 'whitespace' => [' '];
    }
}
