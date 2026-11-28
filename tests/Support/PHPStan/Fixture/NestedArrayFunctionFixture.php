<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Fixture;

final class NestedArrayFunctionFixture
{
    /**
     * @param list<string> $items
     */
    public function run(array $items): int
    {
        $unique = array_unique($items);
        $values = array_values($unique);
        $this->take(array_filter($values));
        $joined = implode(',', $values);
        $values = array_values(array_unique($items)); // error
        $count = count(array_filter($items)); // error

        return $count + mb_strlen($joined) + count($values);
    }

    /**
     * @param array<string> $items
     */
    private function take(array $items): void {}
}
