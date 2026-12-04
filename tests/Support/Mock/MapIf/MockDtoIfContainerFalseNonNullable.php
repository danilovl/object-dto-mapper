<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\MapIf;

use Danilovl\ObjectDtoMapper\Attribute\Map;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Service\EmailNotEmptyMapIfService;

final class MockDtoIfContainerFalseNonNullable
{
    public function __construct(
        #[Map(ifContainer: EmailNotEmptyMapIfService::class)]
        public string $email
    ) {}
}
