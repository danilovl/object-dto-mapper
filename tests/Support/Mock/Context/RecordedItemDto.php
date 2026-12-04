<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Context;

use Danilovl\ObjectDtoMapper\Attribute\Map;

final class RecordedItemDto
{
    public function __construct(
        #[Map(transform: [ContextHandlers::class, 'record'])]
        public string $title
    ) {}
}
