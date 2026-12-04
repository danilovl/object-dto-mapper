<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Security;

use Danilovl\ObjectDtoMapper\Attribute\Map;
use stdClass;

final class TransformedObjectDto
{
    public function __construct(
        #[Map(transform: [self::class, 'wrap'])]
        public object $value
    ) {}

    public static function wrap(): stdClass
    {
        $result = new stdClass;
        $result->wrapped = true;

        return $result;
    }
}
