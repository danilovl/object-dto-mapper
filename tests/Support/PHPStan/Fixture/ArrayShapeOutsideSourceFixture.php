<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Fixture;

final class ArrayShapeOutsideSourceFixture
{
    /**
     * @param array{0: string, 1: int} $row
     */
    public function run(array $row): string
    {
        return $row[0];
    }
}
