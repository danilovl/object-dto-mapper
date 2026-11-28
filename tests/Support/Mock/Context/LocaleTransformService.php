<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Context;

use Danilovl\ObjectDtoMapper\Attribute\MapTransformCallableInterface;
use Danilovl\ObjectDtoMapper\Service\MappingContext;

/**
 * @implements MapTransformCallableInterface<object>
 */
final class LocaleTransformService implements MapTransformCallableInterface
{
    public function __invoke(mixed $value, object $source, string $target, ?MappingContext $context = null): mixed
    {
        $locale = $context?->get('locale', 'none');

        return sprintf('%s@%s', is_string($value) ? $value : '', is_string($locale) ? $locale : 'none');
    }
}
