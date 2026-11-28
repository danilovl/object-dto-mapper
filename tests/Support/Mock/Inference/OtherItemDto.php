<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

final class OtherItemDto
{
    public function __construct(public string $title = 'other') {}
}
