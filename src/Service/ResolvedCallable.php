<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Service;

use Closure;
use ReflectionFunction;

final readonly class ResolvedCallable
{
    private const int MAX_ARITY = 4;

    private int $arity;

    public function __construct(public Closure $closure)
    {
        $reflection = new ReflectionFunction($closure);

        $this->arity = match (true) {
            // extra args would become optional parameters of built-ins, e.g. trim() characters
            $reflection->isInternal() => 1,
            $reflection->isVariadic() => self::MAX_ARITY,
            default => min(self::MAX_ARITY, $reflection->getNumberOfParameters())
        };
    }

    public function __invoke(mixed $value, object $source, string $target, MappingContext $context): mixed
    {
        $args = array_slice([$value, $source, $target, $context], 0, $this->arity);

        return ($this->closure)(...$args);
    }

    public function describe(): string
    {
        $reflection = new ReflectionFunction($this->closure);
        $name = $reflection->getName();

        if (str_contains($name, '{closure')) {
            return 'Closure';
        }

        $object = $reflection->getClosureThis();
        if ($object !== null && $name === '__invoke') {
            return $object::class;
        }

        $scope = $reflection->getClosureScopeClass();

        return $scope === null ? $name : $scope->getName() . '::' . $name;
    }
}
