<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Builtin;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * Mimics Doctrine\ORM\PersistentCollection without requiring doctrine/collections.
 *
 * @implements IteratorAggregate<int, object>
 */
final class FakeLazyCollection implements IteratorAggregate, Countable
{
    public int $loads = 0;

    /**
     * @param list<object> $items
     */
    public function __construct(
        private readonly array $items,
        private readonly bool $initialized
    ) {}

    public function isInitialized(): bool
    {
        return $this->initialized;
    }

    public function getIterator(): Traversable
    {
        $this->loads++;

        return new ArrayIterator($this->items);
    }

    public function count(): int
    {
        return count($this->items);
    }
}
