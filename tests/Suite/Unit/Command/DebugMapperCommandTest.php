<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\Unit\Command;

use Danilovl\ObjectDtoMapper\Command\DebugMapperCommand;
use Danilovl\ObjectDtoMapper\Condition\NotNull;
use Danilovl\ObjectDtoMapper\Service\ObjectToDtoMapper;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemDto;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Conversion\AddressInterface;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Debug\{
    DebugDto,
    EmptyConstructorDto
};
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Shape\Options;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class DebugMapperCommandTest extends TestCase
{
    private CommandTester $tester;

    protected function setUp(): void
    {
        $this->tester = new CommandTester(new DebugMapperCommand(new ObjectToDtoMapper));
    }

    public function testName(): void
    {
        $command = new DebugMapperCommand(new ObjectToDtoMapper);

        $this->assertSame('debug:object-dto-mapper', $command->getName());
    }

    public function testShowsClassAndHeader(): void
    {
        $this->assertSame(Command::SUCCESS, $this->tester->execute(['class' => DebugDto::class]));

        $display = $this->tester->getDisplay();
        $this->assertStringContainsString(DebugDto::class, $display);
        $this->assertSame(['Parameter', 'Type', 'Source', 'Target', 'Groups', 'If', 'Transform', 'Default'], $this->cells('Parameter'));
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('provideRowsCases')]
    public function testRows(string $parameter, array $expected): void
    {
        $this->tester->execute(['class' => DebugDto::class]);

        $this->assertSame($expected, $this->cells($parameter));
    }

    public function testConstructorWithoutParameters(): void
    {
        $this->assertSame(Command::SUCCESS, $this->tester->execute(['class' => EmptyConstructorDto::class]));
        $this->assertStringContainsString('The constructor has no parameters', $this->tester->getDisplay());
    }

    #[DataProvider('provideInvalidClassCases')]
    public function testInvalidClass(string $class, string $message): void
    {
        $this->assertSame(Command::FAILURE, $this->tester->execute(['class' => $class]));

        $display = preg_replace('/\s+/', ' ', $this->tester->getDisplay());
        $this->assertIsString($display);
        $this->assertStringContainsString($message, $display);
    }

    public static function provideRowsCases(): Generator
    {
        yield 'source path' => ['$city', ['$city', '?string', 'profile.city', '-', '-', '-', '-', '-']];
        yield 'groups' => ['$name', ['$name', 'string', 'name', '-', 'public, admin', '-', '-', '-']];
        yield 'map target' => ['$items', ['$items', 'array', 'items', ItemDto::class, '-', '-', '-', '-']];
        yield 'inferred target' => ['$inferred', ['$inferred', 'array', 'inferred', ItemDto::class . ' (PHPDoc)', '-', '-', '-', '-']];
        yield 'ignored' => ['$password', ['$password', '?string', 'password', '-', '#[Ignore]', '-', '-', 'NULL']];
        yield 'if false' => ['$age', ['$age', '?int', 'age', '-', '-', 'false', '-', 'NULL']];
        yield 'callables' => ['$nickname', ['$nickname', 'string', 'nickname', '-', '-', NotNull::class, 'trim', "'light'"]];
        yield 'services' => ['$email', ['$email', '?string', 'email', '-', '-', 'service: app.guard', 'service: app.transform', 'NULL']];
        yield 'object default' => ['$options', ['$options', Options::class, 'options', '-', '-', '-', '-', 'new ' . Options::class]];
        yield 'empty array default' => ['$tags', ['$tags', 'array', 'tags', '-', '-', '-', '-', '[]']];
        yield 'variadic' => ['...$rest', ['...$rest', 'string', 'rest', '-', '-', '-', '-', '-']];
    }

    public static function provideInvalidClassCases(): Generator
    {
        yield 'missing class' => ['App\Missing\Dto', 'Target class must exist: App\Missing\Dto'];
        yield 'interface' => [AddressInterface::class, 'must be a concrete instantiable class'];
    }

    /**
     * @return list<string>
     */
    private function cells(string $parameter): array
    {
        foreach (explode(PHP_EOL, $this->tester->getDisplay()) as $line) {
            // the SymfonyStyle table separates columns by at least two spaces
            $cells = preg_split('/\s{2,}/', mb_trim($line));
            if (is_array($cells) && $cells[0] === $parameter) {
                return $cells;
            }
        }

        $message = sprintf('Row for "%s" not found in output:%s%s', $parameter, PHP_EOL, $this->tester->getDisplay());
        $this->fail($message);
    }
}
