<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

final class MissingClassDocDto
{
    /**
     * @param list<MissingItemDto> $value
     */
    public function __construct(public array $value) {}
}
