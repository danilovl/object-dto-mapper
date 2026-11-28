<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Condition;

use Danilovl\ObjectDtoMapper\Service\MappingContext;

final readonly class ContextEquals
{
    public function __construct(
        public string $key,
        public mixed $expected = true
    ) {}

    public function __invoke(mixed $value, object $source, string $target, MappingContext $context): bool
    {
        return $context->has($this->key) && $context->get($this->key) === $this->expected;
    }
}
