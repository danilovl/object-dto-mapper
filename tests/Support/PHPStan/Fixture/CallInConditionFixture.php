<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Fixture;

final class CallInConditionFixture
{
    /**
     * @param list<string> $items
     */
    public function run(mixed $value, array $items): int
    {
        $has = $this->has('a');
        if ($has || $this->isReady() || is_string($value)) {
            return 0;
        }

        if ($this->has('a')) { // error
            return 1;
        }

        if (!$this->isReady() && self::check('a')) { // error
            return 2;
        }

        foreach ($this->items('a') as $item) { // error
            $value = $item;
        }

        while ($this->has('b')) { // error
            break;
        }

        $filtered = array_filter($items, fn (string $item): bool => $this->has($item));
        if (count($filtered) > 0) {
            return 3;
        }

        $result = $this->has('c') ? 4 : 5; // error

        return match ($this->items('d')) { // error
            [] => $result,
            default => 6
        };
    }

    public static function check(string $name): bool
    {
        return $name !== '';
    }

    public function isReady(): bool
    {
        return true;
    }

    public function has(string $name): bool
    {
        return $name !== '';
    }

    /**
     * @return list<string>
     */
    public function items(string $name): array
    {
        return [$name];
    }
}
