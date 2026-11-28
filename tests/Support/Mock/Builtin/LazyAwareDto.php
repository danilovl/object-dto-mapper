<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Builtin;

use Danilovl\ObjectDtoMapper\Attribute\Map;
use Danilovl\ObjectDtoMapper\Condition\IsInitialized;

final class LazyAwareDto
{
    /**
     * @param list<ProfileDto> $tags
     */
    public function __construct(
        public string $name,
        #[Map(if: new IsInitialized)]
        public ?ProfileDto $profile = null,
        #[Map(if: new IsInitialized)]
        public array $tags = []
    ) {}
}
