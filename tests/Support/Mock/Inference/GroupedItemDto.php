<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

use Symfony\Component\Serializer\Attribute\Groups;

final class GroupedItemDto
{
    public function __construct(
        #[Groups(['public'])]
        public string $title,
        #[Groups(['admin'])]
        public ?string $secret = null
    ) {}
}
