<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Ignore;

use Symfony\Component\Serializer\Attribute\Ignore;

final class IgnoreRequiredDto
{
    public function __construct(
        #[Ignore]
        public string $name
    ) {}
}
