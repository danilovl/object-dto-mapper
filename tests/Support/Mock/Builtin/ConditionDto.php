<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Builtin;

use Danilovl\ObjectDtoMapper\Attribute\Map;
use Danilovl\ObjectDtoMapper\Condition\{
    NotEmpty,
    NotNull
};

final class ConditionDto
{
    public function __construct(
        #[Map(if: new NotEmpty)]
        public mixed $nickname = 'anonymous',
        #[Map(if: new NotNull)]
        public string $status = 'unknown'
    ) {}
}
