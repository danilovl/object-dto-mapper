<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Security;

final class UntypedValueDto
{
    /**
     * @param mixed $value
     */
    public function __construct(public $value) {}
}
