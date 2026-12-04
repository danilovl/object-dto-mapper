<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Metadata;

use Danilovl\ObjectDtoMapper\Attribute\Map;
use Danilovl\ObjectDtoMapper\Exception\{
    NoSuchClassException,
    RuntimeException
};
use Danilovl\ObjectDtoMapper\Service\CallableResolver;
use ReflectionClass;
use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;
use Symfony\Component\PropertyAccess\Exception\InvalidPropertyPathException;
use Symfony\Component\PropertyAccess\PropertyPath;
use Symfony\Component\Serializer\Attribute\{
    Groups,
    Ignore
};

final class MetadataFactory
{
    /**
     * @var array<class-string, ClassMetadata<object>>
     */
    private array $cache = [];

    /**
     * @var array<string, bool>
     */
    private array $mappableClassCache = [];

    public function __construct(
        private readonly CallableResolver $callableResolver,
        private readonly ?CollectionItemTypeResolver $collectionItemTypeResolver = null
    ) {}

    public function isMappableClass(string $class): bool
    {
        if (isset($this->mappableClassCache[$class])) {
            return $this->mappableClassCache[$class];
        }

        $mappable = false;

        if (class_exists($class)) {
            $reflection = new ReflectionClass($class);
            $mappable = !$reflection->isInternal()
                && !$reflection->isEnum()
                && $reflection->isInstantiable()
                && $reflection->getConstructor() !== null;
        }

        return $this->mappableClassCache[$class] = $mappable;
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return ClassMetadata<T>
     */
    public function getMetadata(string $class): ClassMetadata
    {
        if (isset($this->cache[$class])) {
            /** @var ClassMetadata<T> */
            return $this->cache[$class];
        }

        if (!class_exists($class) && !interface_exists($class)) {
            $message = sprintf('Target class must exist: %s', $class);

            throw new NoSuchClassException($message);
        }

        $reflection = new ReflectionClass($class);

        if ($reflection->isInterface() || $reflection->isAbstract() || $reflection->isEnum()) {
            $message = sprintf('Target class must be a concrete instantiable class, "%s" is an interface, abstract class or enum', $class);

            throw new RuntimeException($message);
        }

        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            $message = sprintf('Target class must have a constructor: %s', $class);

            throw new RuntimeException($message);
        }

        if (!$constructor->isPublic()) {
            $message = sprintf('Target class constructor must be public: %s', $class);

            throw new RuntimeException($message);
        }

        $parameters = [];
        foreach ($constructor->getParameters() as $parameter) {
            $parameters[] = $this->createParameterMetadata($parameter, $class);
        }

        /** @var ClassMetadata<T> $metadata */
        $metadata = new ClassMetadata($reflection->getName(), $reflection, $parameters);

        return $this->cache[$class] = $metadata;
    }

    private function createParameterMetadata(ReflectionParameter $parameter, string $class): ParameterMetadata
    {
        $name = $parameter->getName();
        $property = $this->findProperty($parameter);
        $map = $this->readMapAttribute($parameter, $property);

        $sourcePath = $map?->source !== null && $map->source !== '' ? $map->source : $name;

        try {
            $propertyPath = new PropertyPath($sourcePath);
        } catch (InvalidPropertyPathException $exception) {
            $message = sprintf('Map(source) "%s" of property "%s" in "%s" is not a valid property path: %s', $sourcePath, $name, $class, $exception->getMessage());

            throw new RuntimeException($message, 0, $exception);
        }

        $mapTarget = $map?->target;
        if ($mapTarget !== null && !class_exists($mapTarget)) {
            $message = sprintf('Target class must exist: %s', $mapTarget);

            throw new NoSuchClassException($message);
        }

        $ifConstant = null;
        $ifCallable = null;

        if (is_bool($map?->if)) {
            $ifConstant = $map->if;
        } elseif ($map?->if !== null) {
            $ifCallable = $this->callableResolver->resolve($map->if, CallableResolver::TYPE_IF, $name);
        }

        $transformCallable = null;

        if ($map?->transform !== null) {
            $transformCallable = $this->callableResolver->resolve($map->transform, CallableResolver::TYPE_TRANSFORM, $name);
        }

        $type = $parameter->getType();
        $types = $this->splitTypes($type, $parameter);
        $acceptsCollection = in_array('array', $types->builtinTypes, true) || in_array('iterable', $types->builtinTypes, true);

        $inferredItemTarget = null;

        if ($mapTarget === null && $acceptsCollection) {
            $inferredItemTarget = $this->inferItemTarget($parameter, $property);
        }

        return new ParameterMetadata(
            name: $name,
            reflection: $parameter,
            type: $type,
            builtinTypes: $types->builtinTypes,
            classTypes: $types->classTypes,
            allowsNull: $type === null || $type->allowsNull(),
            hasDefault: $parameter->isDefaultValueAvailable(),
            isVariadic: $parameter->isVariadic(),
            sourcePath: $propertyPath,
            mapTarget: $mapTarget,
            inferredItemTarget: $inferredItemTarget,
            ifConstant: $ifConstant,
            ifCallable: $ifCallable,
            ifContainer: $map?->ifContainer,
            transformCallable: $transformCallable,
            transformContainer: $map?->transformContainer,
            groups: $this->readGroups($property),
            ignored: $this->isIgnored($property)
        );
    }

    /**
     * @return class-string|null
     */
    private function inferItemTarget(ReflectionParameter $parameter, ?ReflectionProperty $property): ?string
    {
        $class = $this->collectionItemTypeResolver?->resolve($parameter, $property);
        if ($class === null) {
            return null;
        }

        $isMappable = $this->isMappableClass($class);

        return $isMappable ? $class : null;
    }

    private function isIgnored(?ReflectionProperty $property): bool
    {
        return $property !== null && class_exists(Ignore::class) && count($property->getAttributes(Ignore::class)) > 0;
    }

    private function findProperty(ReflectionParameter $parameter): ?ReflectionProperty
    {
        $declaringClass = $parameter->getDeclaringClass();
        $name = $parameter->getName();

        $hasProperty = $declaringClass?->hasProperty($name) ?? false;
        if ($declaringClass === null || !$hasProperty) {
            return null;
        }

        return $declaringClass->getProperty($name);
    }

    private function readMapAttribute(ReflectionParameter $parameter, ?ReflectionProperty $property): ?Map
    {
        $attributes = $parameter->isPromoted() ? [] : $parameter->getAttributes(Map::class);
        if (count($attributes) === 0 && $property !== null) {
            $attributes = $property->getAttributes(Map::class);
        }

        return count($attributes) > 0 ? $attributes[0]->newInstance() : null;
    }

    /**
     * @return string[]
     */
    private function readGroups(?ReflectionProperty $property): array
    {
        if ($property === null || !class_exists(Groups::class)) {
            return [];
        }

        $groups = [];
        $attributes = $property->getAttributes(Groups::class);
        foreach ($attributes as $attribute) {
            $groups = array_merge($groups, $attribute->newInstance()->groups);
        }

        $uniqueGroups = array_unique($groups);

        return array_values($uniqueGroups);
    }

    private function splitTypes(?ReflectionType $type, ReflectionParameter $parameter): ParameterTypes
    {
        if ($type === null) {
            return new ParameterTypes(['mixed'], []);
        }

        $topLevel = match (true) {
            $type instanceof ReflectionUnionType, $type instanceof ReflectionIntersectionType => $type->getTypes(),
            default => [$type]
        };

        $members = [];
        foreach ($topLevel as $member) {
            if ($member instanceof ReflectionIntersectionType) {
                array_push($members, ...$member->getTypes());
            } else {
                $members[] = $member;
            }
        }

        $builtinTypes = [];
        $classTypes = [];

        foreach ($members as $member) {
            if (!$member instanceof ReflectionNamedType) {
                continue;
            }

            $name = $member->getName();

            if ($member->isBuiltin()) {
                $builtinTypes[] = $name;

                continue;
            }

            if ($name === 'self' || $name === 'static') {
                $name = $parameter->getDeclaringClass()?->getName() ?? $name;
            } elseif ($name === 'parent') {
                $name = $parameter->getDeclaringClass()?->getParentClass() ?: null;
                $name = $name?->getName() ?? 'parent';
            }

            /** @var class-string $name */
            $classTypes[] = $name;
        }

        return new ParameterTypes($builtinTypes, $classTypes);
    }
}
