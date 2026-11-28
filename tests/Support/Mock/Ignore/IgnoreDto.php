<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Ignore;

use Symfony\Component\Serializer\Attribute\Ignore;

final class IgnoreDto
{
    public function __construct(
        public string $name,
        #[Ignore]
        public ?string $email = null,
        #[Ignore]
        public int $age = 99
    ) {}
}
