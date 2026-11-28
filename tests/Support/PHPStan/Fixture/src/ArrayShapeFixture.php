<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Fixture\src;

final class ArrayShapeFixture
{
    /**
     * @var array{name: string}
     */
    public array $shape = ['name' => '']; // error

    /**
     * @var array<string, int>
     */
    public array $map = [];

    /**
     * @param array{int, int} $pair
     */
    public function run(array $pair): int // error
    {
        /** @var array{total: int} $result */
        $result = ['total' => $pair[0] + $pair[1]]; // error

        return $result['total'];
    }
}
