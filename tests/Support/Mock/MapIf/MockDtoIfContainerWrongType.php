<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\MapIf;

use Danilovl\ObjectDtoMapper\Attribute\Map;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Service\UppercaseMapTransformService;

final class MockDtoIfContainerWrongType
{
    public function __construct(
        #[Map(ifContainer: UppercaseMapTransformService::class)]
        public ?string $name = null
    ) {}
}
