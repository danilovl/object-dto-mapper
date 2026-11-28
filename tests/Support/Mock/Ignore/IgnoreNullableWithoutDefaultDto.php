<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Ignore;

use Symfony\Component\Serializer\Attribute\Ignore;

final class IgnoreNullableWithoutDefaultDto
{
    public function __construct(
        public string $name,
        #[Ignore]
        public ?string $email
    ) {}
}
