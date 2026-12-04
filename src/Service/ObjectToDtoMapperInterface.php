<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Service;

use Danilovl\ObjectDtoMapper\Exception\MappingException;
use Generator;

interface ObjectToDtoMapperInterface
{
    /**
     * @template T of object
     * @param class-string<T> $target
     * @param string[] $allowGroups
     * @param string[] $ignoreGroups
     * @param array<string, mixed> $context Custom data available to Map(if)/Map(transform) handlers via MappingContext
     * @return T
     * @throws MappingException
     */
    public function map(
        object $source,
        string $target,
        array $allowGroups = [],
        array $ignoreGroups = [],
        array $context = []
    ): object;

    /**
     * @template T of object
     * @param iterable<mixed, object|null> $collection
     * @param class-string<T> $target
     * @param string[] $allowGroups
     * @param string[] $ignoreGroups
     * @param array<string, mixed> $context
     * @return array<array-key, T|null>
     * @throws MappingException
     */
    public function mapCollection(
        iterable $collection,
        string $target,
        array $allowGroups = [],
        array $ignoreGroups = [],
        array $context = []
    ): array;

    /**
     * Maps items lazily one by one, keys of the source collection are yielded as is.
     *
     * @template T of object
     * @param iterable<mixed, object|null> $collection
     * @param class-string<T> $target
     * @param string[] $allowGroups
     * @param string[] $ignoreGroups
     * @param array<string, mixed> $context
     * @return Generator<mixed, T|null>
     * @throws MappingException
     */
    public function mapIterable(
        iterable $collection,
        string $target,
        array $allowGroups = [],
        array $ignoreGroups = [],
        array $context = []
    ): Generator;
}
