<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Attribute;

use Attribute;
use Closure;
use Danilovl\ObjectDtoMapper\Exception\{
    MappingIfException,
    MappingTransformException
};

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
readonly class Map
{
    /**
     * @param class-string|null $target
     */
    public function __construct(
        public ?string $target = null,
        public ?string $source = null,
        public mixed $if = null,
        public ?string $ifContainer = null,
        public mixed $transform = null,
        public ?string $transformContainer = null
    ) {
        if ($this->if !== null && $this->ifContainer !== null) {
            throw new MappingIfException('Map(if) configuration invalid: cannot set both if and ifContainer at the same time');
        }

        if ($this->transform !== null && $this->transformContainer !== null) {
            throw new MappingTransformException('Map(transform) configuration invalid: cannot set both transform and transformContainer at the same time');
        }

        if ($this->ifContainer !== null && mb_trim($this->ifContainer) === '') {
            throw new MappingIfException('Map(if) container definition must be a non-empty string');
        }

        if ($this->transformContainer !== null && mb_trim($this->transformContainer) === '') {
            throw new MappingTransformException('Map(transformContainer) container definition must be a non-empty string');
        }

        $isIfValid = $this->if === null || is_bool($this->if) || self::isCallableDefinition($this->if);
        if (!$isIfValid) {
            $message = sprintf('Map(if) definition must be bool, string, array, Closure or invokable object, %s given', get_debug_type($this->if));

            throw new MappingIfException($message);
        }

        $isTransformValid = $this->transform === null || self::isCallableDefinition($this->transform);
        if (!$isTransformValid) {
            $message = sprintf('Map(transform) definition must be string, array, Closure or invokable object, %s given', get_debug_type($this->transform));

            throw new MappingTransformException($message);
        }
    }

    private static function isCallableDefinition(mixed $definition): bool
    {
        return is_string($definition)
            || is_array($definition)
            || $definition instanceof Closure
            || (is_object($definition) && is_callable($definition));
    }
}
