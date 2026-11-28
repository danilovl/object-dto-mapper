<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Command;

use Danilovl\ObjectDtoMapper\Exception\MappingException;
use Danilovl\ObjectDtoMapper\Metadata\ParameterMetadata;
use Danilovl\ObjectDtoMapper\Service\ObjectToDtoMapper;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{
    InputArgument,
    InputInterface
};
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: self::NAME, description: 'Shows how the mapper builds a DTO: source paths, types, targets, groups and handlers')]
final class DebugMapperCommand extends Command
{
    public const string NAME = 'debug:object-dto-mapper';

    private const string NONE = '-';

    public function __construct(private readonly ObjectToDtoMapper $mapper)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('class', InputArgument::REQUIRED, 'Fully qualified DTO class name');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        /** @var string $class */
        $class = $input->getArgument('class');

        try {
            /** @var class-string $class */
            $metadata = $this->mapper->getMetadata($class);
        } catch (MappingException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        $io->title($metadata->class);

        if (count($metadata->parameters) === 0) {
            $io->note('The constructor has no parameters, nothing is read from the source');

            return Command::SUCCESS;
        }

        $rows = array_map($this->describeParameter(...), $metadata->parameters);
        $io->table(['Parameter', 'Type', 'Source', 'Target', 'Groups', 'If', 'Transform', 'Default'], $rows);

        return Command::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function describeParameter(ParameterMetadata $parameter): array
    {
        return [
            ($parameter->isVariadic ? '...' : '') . '$' . $parameter->name,
            $parameter->type === null ? 'mixed' : (string) $parameter->type,
            (string) $parameter->sourcePath,
            $this->describeTarget($parameter),
            $this->describeGroups($parameter),
            $this->describeIf($parameter),
            $this->describeTransform($parameter),
            $parameter->hasDefault ? $this->describeValue($parameter->getDefaultValue()) : self::NONE
        ];
    }

    private function describeTarget(ParameterMetadata $parameter): string
    {
        return match (true) {
            $parameter->mapTarget !== null => $parameter->mapTarget,
            $parameter->inferredItemTarget !== null => $parameter->inferredItemTarget . ' (PHPDoc)',
            default => self::NONE
        };
    }

    private function describeGroups(ParameterMetadata $parameter): string
    {
        if ($parameter->ignored) {
            return '#[Ignore]';
        }

        return count($parameter->groups) > 0 ? implode(', ', $parameter->groups) : self::NONE;
    }

    private function describeIf(ParameterMetadata $parameter): string
    {
        return match (true) {
            $parameter->ifConstant !== null => $parameter->ifConstant ? 'true' : 'false',
            $parameter->ifCallable !== null => $parameter->ifCallable->describe(),
            $parameter->ifContainer !== null => 'service: ' . $parameter->ifContainer,
            default => self::NONE
        };
    }

    private function describeTransform(ParameterMetadata $parameter): string
    {
        return match (true) {
            $parameter->transformCallable !== null => $parameter->transformCallable->describe(),
            $parameter->transformContainer !== null => 'service: ' . $parameter->transformContainer,
            default => self::NONE
        };
    }

    private function describeValue(mixed $value): string
    {
        return match (true) {
            is_object($value) => 'new ' . $value::class,
            is_array($value) => count($value) === 0 ? '[]' : 'array(' . count($value) . ')',
            default => var_export($value, true)
        };
    }
}
