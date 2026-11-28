<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

final class ScalarDocDto
{
    /**
     * @param list<string> $value
     */
    public function __construct(public array $value) {}
}
