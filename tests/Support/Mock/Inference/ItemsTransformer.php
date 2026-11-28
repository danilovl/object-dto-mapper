<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

final class ItemsTransformer
{
    /**
     * @param array<mixed> $value
     * @return array<mixed>
     */
    public static function reverse(array $value): array
    {
        return array_reverse($value);
    }
}
