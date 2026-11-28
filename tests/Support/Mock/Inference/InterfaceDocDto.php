<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Conversion\AddressInterface;

final class InterfaceDocDto
{
    /**
     * @param list<AddressInterface> $value
     */
    public function __construct(public array $value) {}
}
