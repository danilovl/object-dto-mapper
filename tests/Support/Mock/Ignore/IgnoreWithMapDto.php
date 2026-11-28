<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Ignore;

use Danilovl\ObjectDtoMapper\Attribute\Map;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\MapIf\FailingHandler;
use Symfony\Component\Serializer\Attribute\{
    Groups,
    Ignore
};

final class IgnoreWithMapDto
{
    public function __construct(
        #[Groups(['public'])]
        public string $name,
        #[Ignore]
        #[Groups(['public'])]
        #[Map(source: 'age', if: FailingHandler::class, transform: FailingHandler::class)]
        public ?int $years = null
    ) {}
}
