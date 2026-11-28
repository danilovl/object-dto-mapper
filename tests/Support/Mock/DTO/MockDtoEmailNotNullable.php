<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\DTO;

final class MockDtoEmailNotNullable
{
    public function __construct(
        public string $name,
        public int $age,
        public string $email
    ) {}
}
