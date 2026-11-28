<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Context;

use Danilovl\ObjectDtoMapper\Service\MappingContext;

final class ContextHandlers
{
    /**
     * @var list<array{path: string, depth: int, context: array<string, mixed>}>
     */
    public static array $calls = [];

    public static function translate(string $value, object $source, string $target, MappingContext $context): string
    {
        /** @var string $locale */
        $locale = $context->get('locale', 'en');

        return $locale . ':' . $value;
    }

    public static function record(mixed $value, object $source, string $target, MappingContext $context): mixed
    {
        self::$calls[] = [
            'path' => $context->getPath(),
            'depth' => $context->getDepth(),
            'context' => $context->context
        ];

        return $value;
    }
}
