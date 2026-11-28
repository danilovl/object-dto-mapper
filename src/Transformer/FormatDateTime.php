<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Transformer;

use Danilovl\ObjectDtoMapper\Exception\MappingTransformException;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Exception;
use InvalidArgumentException;

final readonly class FormatDateTime
{
    private ?DateTimeZone $timezone;

    public function __construct(
        public string $format = DateTimeInterface::ATOM,
        ?string $timezone = null
    ) {
        if (mb_trim($format) === '') {
            throw new MappingTransformException('FormatDateTime format must be a non-empty string');
        }

        try {
            $this->timezone = $timezone === null ? null : new DateTimeZone($timezone);
        } catch (Exception $exception) {
            $message = sprintf('FormatDateTime timezone "%s" is invalid', $timezone);

            throw new MappingTransformException($message, 0, $exception);
        }
    }

    public function __invoke(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (!$value instanceof DateTimeInterface) {
            // not a MappingException: the mapper wraps it with the property name and path
            $message = sprintf('FormatDateTime expects DateTimeInterface or null, %s given', get_debug_type($value));

            throw new InvalidArgumentException($message);
        }

        if ($this->timezone !== null) {
            $value = DateTimeImmutable::createFromInterface($value)->setTimezone($this->timezone);
        }

        return $value->format($this->format);
    }
}
