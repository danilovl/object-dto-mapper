<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Builtin;

use DateTimeInterface;

final class UserEntity
{
    /**
     * @param iterable<object> $tags
     */
    public function __construct(
        public string $name = 'John',
        public ?ProfileEntity $profile = null,
        public iterable $tags = [],
        public mixed $nickname = null,
        public ?string $status = null,
        public ?DateTimeInterface $createdAt = null
    ) {}
}
