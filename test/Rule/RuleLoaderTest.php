<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Test\Rule;

use Atoolo\Redirect\Rule\RuleLoader;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

#[CoversClass(RuleLoader::class)]
class RuleLoaderTest extends TestCase
{
    private const DIR = __DIR__ . '/../resources/Rule';

    public function testLoadFileSkipsInvalidEntries(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->exactly(2))->method('warning');

        $rules = (new RuleLoader($logger))->loadFile(self::DIR . '/valid.php');

        $this->assertCount(2, $rules);
        $this->assertSame('/kurz', $rules[0]->source);
        $this->assertSame('g1', $rules[0]->group);
        $this->assertSame(301, $rules[1]->status);
    }

    public function testLoadFileNotAList(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        $this->assertSame([], (new RuleLoader($logger))->loadFile(self::DIR . '/broken.php'));
    }

    public function testLoadMissingFile(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        $this->assertSame([], (new RuleLoader($logger))->loadFile(self::DIR . '/missing.php'));
    }

    public function testLoadDirectory(): void
    {
        $rules = (new RuleLoader())->loadDirectory(self::DIR);
        $this->assertCount(2, $rules);
    }

    public function testLoadMissingDirectory(): void
    {
        $this->assertSame([], (new RuleLoader())->loadDirectory(self::DIR . '/missing'));
    }
}
