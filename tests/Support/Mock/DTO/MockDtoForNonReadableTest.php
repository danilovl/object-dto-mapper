<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\DTO;

readonly class MockDtoForNonReadableTest
{
    public function __construct(
        public string $name,
        public int $age,
        public ?string $email = null
    ) {}
}
