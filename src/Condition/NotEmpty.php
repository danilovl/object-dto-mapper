<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Condition;

use Countable;

/**
 * Unlike empty(), 0, "0" and false are values worth mapping; only null, "", [] and an empty Countable are empty.
 */
final readonly class NotEmpty
{
    public function __invoke(mixed $value): bool
    {
        return match (true) {
            $value === null, $value === '', $value === [] => false,
            $value instanceof Countable => count($value) > 0,
            default => true
        };
    }
}
