<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Conversion\Status;

final class EnumDocDto
{
    /**
     * @param list<Status> $value
     */
    public function __construct(public array $value) {}
}
