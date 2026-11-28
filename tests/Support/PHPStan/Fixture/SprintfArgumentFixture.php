<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Fixture;

use RuntimeException;

final class SprintfArgumentFixture
{
    public function run(string $name): void
    {
        $message = sprintf('User "%s"', $name);
        $this->log($message);
        $this->log(sprintf('User "%s"', $name)); // error
        $this->log(mb_strtoupper($name));

        throw new RuntimeException(sprintf('User "%s"', $name)); // error
    }

    private function log(string $message): void {}
}
