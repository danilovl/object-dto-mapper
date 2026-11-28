<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Context;

use Danilovl\ObjectDtoMapper\Attribute\Map;

final class RecordedParentDto
{
    /**
     * @param list<RecordedItemDto> $items
     */
    public function __construct(
        #[Map(transform: [ContextHandlers::class, 'record'])]
        public string $title,
        public RecordedItemDto $child,
        public array $items
    ) {}
}
