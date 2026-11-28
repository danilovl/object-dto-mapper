<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Context;

use Danilovl\ObjectDtoMapper\Attribute\Map;
use Danilovl\ObjectDtoMapper\Condition\ContextEquals;

final class TranslatedDto
{
    public function __construct(
        #[Map(transform: [ContextHandlers::class, 'translate'])]
        public string $name,
        #[Map(if: new ContextEquals('admin'))]
        public ?string $email = null,
        #[Map(source: 'age', if: new ContextEquals('version', 2))]
        public int $age = 0
    ) {}
}
