<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Debug;

use Danilovl\ObjectDtoMapper\Attribute\Map;
use Danilovl\ObjectDtoMapper\Condition\NotNull;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemDto;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Shape\Options;
use Symfony\Component\Serializer\Attribute\{
    Groups,
    Ignore
};

final class DebugDto
{
    /**
     * @var list<string>
     */
    public array $rest;

    /**
     * @param array<ItemDto> $items
     * @param list<ItemDto> $inferred
     * @param array<string> $tags
     */
    public function __construct(
        #[Map(source: 'profile.city')]
        public ?string $city,
        #[Groups(['public', 'admin'])]
        public string $name,
        #[Map(target: ItemDto::class)]
        public array $items,
        public array $inferred,
        #[Ignore]
        public ?string $password = null,
        #[Map(if: false)]
        public ?int $age = null,
        #[Map(if: new NotNull, transform: 'trim')]
        public string $nickname = 'light',
        #[Map(ifContainer: 'app.guard', transformContainer: 'app.transform')]
        public ?string $email = null,
        public Options $options = new Options,
        public array $tags = [],
        string ...$rest
    ) {
        $this->rest = array_values($rest);
    }
}
