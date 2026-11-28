<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\MapTransform;

final class NullTransformer
{
    public function __invoke(mixed $value): mixed
    {
        return null;
    }
}
