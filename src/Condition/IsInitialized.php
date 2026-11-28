<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Condition;

use ReflectionClass;

/**
 * Prevents lazy loading (N+1 queries): an uninitialized PHP lazy object, Doctrine proxy or
 * Doctrine PersistentCollection is skipped instead of being loaded just to be mapped.
 */
final readonly class IsInitialized
{
    public function __invoke(mixed $value): bool
    {
        if (!is_object($value)) {
            return true;
        }

        $isUninitializedLazyObject = new ReflectionClass($value)->isUninitializedLazyObject($value);
        if ($isUninitializedLazyObject) {
            return false;
        }

        // duck typing keeps doctrine/persistence and doctrine/collections optional
        if (method_exists($value, '__isInitialized') && $value->__isInitialized() === false) {
            return false;
        }

        $isUninitializedCollection = method_exists($value, 'isInitialized') && $value->isInitialized() === false;

        return !$isUninitializedCollection;
    }
}
