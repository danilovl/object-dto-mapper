<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Metadata;

use ArrayIterator;
use Countable;
use Danilovl\ObjectDtoMapper\Attribute\Map;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemDto;
use Symfony\Component\Serializer\Attribute\Groups;
use Traversable;

final class TypesDto extends BaseTypesDto
{
    /**
     * @var list<int>
     */
    public array $numbers;

    /**
     * @param mixed $untyped
     */
    public function __construct(
        public $untyped,
        public ?string $nullable,
        public int|string|null $union,
        public self|ItemDto $selfOrItem,
        public ?parent $parentType,
        public Countable&Traversable $intersection,
        public (Countable&Traversable)|ArrayIterator|null $dnf,
        #[Groups(['public', 'admin', 'public'])]
        #[Map(source: 'profile.city')]
        public string $grouped = 'default',
        int ...$numbers
    ) {
        $this->numbers = array_values($numbers);
    }
}
