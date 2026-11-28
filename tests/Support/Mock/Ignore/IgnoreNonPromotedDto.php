<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Ignore;

use Symfony\Component\Serializer\Attribute\Ignore;

final class IgnoreNonPromotedDto
{
    #[Ignore]
    public ?string $email;

    public function __construct(public string $name, ?string $email = 'hidden')
    {
        $this->email = $email;
    }
}
