<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Metadata;

final readonly class ParameterTypes
{
    /**
     * @param list<string> $builtinTypes
     * @param list<class-string> $classTypes
     */
    public function __construct(
        public array $builtinTypes,
        public array $classTypes
    ) {}
}
