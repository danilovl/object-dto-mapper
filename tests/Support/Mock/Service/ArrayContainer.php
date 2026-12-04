<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Service;

use Psr\Container\ContainerInterface;
use RuntimeException;

final class ArrayContainer implements ContainerInterface
{
    /**
     * @var array<string, int>
     */
    public array $getCalls = [];

    /**
     * @param array<string, object> $services
     * @param string[] $brokenServices ids that exist but throw on get()
     */
    public function __construct(private readonly array $services = [], private readonly array $brokenServices = []) {}

    public function get(string $id): object
    {
        $this->getCalls[$id] = ($this->getCalls[$id] ?? 0) + 1;

        if (in_array($id, $this->brokenServices, true)) {
            $message = 'Service is broken: ' . $id;

            throw new RuntimeException($message);
        }

        if (!array_key_exists($id, $this->services)) {
            $message = 'Service not found: ' . $id;

            throw new ServiceNotFoundException($message);
        }

        return $this->services[$id];
    }

    public function has(string $id): bool
    {
        return array_key_exists($id, $this->services) || in_array($id, $this->brokenServices, true);
    }
}
