<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Builtin;

/**
 * Mimics Doctrine\Persistence\Proxy without requiring doctrine/persistence.
 */
final class FakeDoctrineProxy extends ProfileEntity
{
    public function __construct(string $city, private readonly bool $initialized)
    {
        parent::__construct($city);
    }

    public function __isInitialized(): bool
    {
        return $this->initialized;
    }
}
