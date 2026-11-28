<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Context;

use Danilovl\ObjectDtoMapper\Attribute\MapIfCallableInterface;
use Danilovl\ObjectDtoMapper\Service\MappingContext;

/**
 * @implements MapIfCallableInterface<object>
 */
final class AdminOnlyIfService implements MapIfCallableInterface
{
    public function __invoke(mixed $value, object $source, string $target, ?MappingContext $context = null): bool
    {
        return $context?->get('admin') === true;
    }
}
