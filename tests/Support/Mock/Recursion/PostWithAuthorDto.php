<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Recursion;

final class PostWithAuthorDto
{
    public function __construct(
        public string $title,
        public AuthorWithPostsDto $author
    ) {}
}
