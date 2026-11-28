<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Condition;

final readonly class NotNull
{
    public function __invoke(mixed $value): bool
    {
        return $value !== null;
    }
}
