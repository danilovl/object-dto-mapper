<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Fixture;

final class CallChainArgumentFixture
{
    public CallChainArgumentFixture $builder;

    public string $property = '';

    public function run(): void
    {
        $this->take($this->value());
        $this->take($this->builder->value());
        $this->take($this->builder()->property);
        $this->take($this->builder()->value()); // error
        $this->take(new self()->value()); // error
        $this->take(self::create()->value()); // error
    }

    public static function create(): self
    {
        return new self;
    }

    public function builder(): self
    {
        return $this;
    }

    public function value(): string
    {
        return '';
    }

    private function take(mixed $value): void {}
}
