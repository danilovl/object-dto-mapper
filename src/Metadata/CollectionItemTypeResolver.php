<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Metadata;

use PHPStan\PhpDocParser\Parser\PhpDocParser;
use ReflectionParameter;
use ReflectionProperty;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\Type\{
    CollectionType,
    EnumType,
    ObjectType
};
use Symfony\Component\TypeInfo\TypeResolver\{
    TypeResolver,
    TypeResolverInterface
};
use Throwable;

/**
 * Reads the item class of a collection parameter from PHPDoc: list<ItemDto>, ItemDto[], array<string, ItemDto>, iterable<ItemDto>.
 */
final class CollectionItemTypeResolver
{
    private readonly TypeResolverInterface $typeResolver;

    public function __construct(?TypeResolverInterface $typeResolver = null)
    {
        $this->typeResolver = $typeResolver ?? TypeResolver::create();
    }

    public static function isSupported(): bool
    {
        return class_exists(TypeResolver::class) && class_exists(PhpDocParser::class);
    }

    /**
     * @return class-string|null
     */
    public function resolve(ReflectionParameter $parameter, ?ReflectionProperty $property): ?string
    {
        $subjects = $property === null ? [$parameter] : [$parameter, $property];

        foreach ($subjects as $subject) {
            try {
                $type = $this->typeResolver->resolve($subject);
            } catch (Throwable) {
                continue;
            }

            $class = $this->findItemClass($type);
            if ($class !== null) {
                return $class;
            }
        }

        return null;
    }

    /**
     * @param Type<mixed> $type
     * @return class-string|null
     */
    private function findItemClass(Type $type): ?string
    {
        $classes = [];

        $members = $type->traverse(traverseWrapped: false);
        foreach ($members as $member) {
            if (!$member instanceof CollectionType) {
                continue;
            }

            $valueTypes = $member->getCollectionValueType()->traverse(traverseWrapped: false);
            foreach ($valueTypes as $valueType) {
                if ($valueType instanceof ObjectType && !$valueType instanceof EnumType) {
                    $className = $valueType->getClassName();
                    $classes[$className] = true;
                }
            }
        }

        // a union of several item classes is ambiguous, Map(target) must decide
        if (count($classes) !== 1) {
            return null;
        }

        /** @var class-string $class */
        $class = array_key_first($classes);

        return $class;
    }
}
