<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Service;

final readonly class SourceValue
{
    public function __construct(
        public bool $readable,
        public mixed $value = null
    ) {}
}
