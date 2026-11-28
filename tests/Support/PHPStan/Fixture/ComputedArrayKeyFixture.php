<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Fixture;

final class ComputedArrayKeyFixture
{
    private const string KEY = 'key';

    private string $key = 'key';

    /**
     * @param array<int|string, int> $items
     */
    public function run(array $items, string $key): int
    {
        $items[] = 1;
        $sum = $items[$key] + $items['a'] + $items[0] + $items[-1] + $items[self::KEY] + $items[PHP_INT_MAX];
        $sum += $items[$key . 'x']; // error
        $sum += $items[count($items)]; // error
        $sum += $items[$this->key]; // error

        return $sum;
    }
}
