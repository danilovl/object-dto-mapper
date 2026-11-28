<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Context;

use Danilovl\ObjectDtoMapper\Attribute\Map;

final class ContainerContextDto
{
    public function __construct(
        #[Map(transformContainer: LocaleTransformService::class)]
        public string $name,
        #[Map(ifContainer: AdminOnlyIfService::class)]
        public ?string $email = null
    ) {}
}
