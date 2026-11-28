<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Metadata;

use Danilovl\ObjectDtoMapper\Service\ResolvedCallable;
use ReflectionParameter;
use ReflectionType;
use Symfony\Component\PropertyAccess\PropertyPathInterface;

final readonly class ParameterMetadata
{
    /**
     * @param class-string|null $mapTarget
     * @param class-string|null $inferredItemTarget Collection item class read from PHPDoc when Map(target) is not set
     * @param list<string> $builtinTypes Builtin types accepted by the parameter ("mixed" when untyped)
     * @param list<class-string> $classTypes Class/interface/enum types accepted by the parameter
     * @param string[] $groups
     */
    public function __construct(
        public string $name,
        public ReflectionParameter $reflection,
        public ?ReflectionType $type,
        public array $builtinTypes,
        public array $classTypes,
        public bool $allowsNull,
        public bool $hasDefault,
        public bool $isVariadic,
        public PropertyPathInterface $sourcePath,
        public ?string $mapTarget,
        public ?string $inferredItemTarget,
        public ?bool $ifConstant,
        public ?ResolvedCallable $ifCallable,
        public ?string $ifContainer,
        public ?ResolvedCallable $transformCallable,
        public ?string $transformContainer,
        public array $groups,
        public bool $ignored = false
    ) {}

    public function acceptsBuiltin(string $type): bool
    {
        return in_array($type, $this->builtinTypes, true);
    }

    public function isLoose(): bool
    {
        return $this->acceptsBuiltin('mixed');
    }

    /**
     * Read lazily: "new" initializers must create a fresh object for every DTO.
     */
    public function getDefaultValue(): mixed
    {
        return $this->reflection->getDefaultValue();
    }
}
