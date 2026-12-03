<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Test\Console;

use Atoolo\Redirect\Cache\RedirectCacheBuilder;
use Atoolo\Redirect\Console\BuildCacheCommand;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

#[CoversClass(BuildCacheCommand::class)]
class BuildCacheCommandTest extends TestCase
{
    public function testBuildsGivenRoots(): void
    {
        $builder = $this->createMock(RedirectCacheBuilder::class);
        $builder->expects($this->once())->method('roots')
            ->with(['/a'], '/cur')->willReturn(['/a']);
        $builder->expects($this->once())->method('buildRoot')->with('/a')->willReturn(2);

        $tester = new CommandTester(new BuildCacheCommand($builder, '/cur'));
        $status = $tester->execute(['--root' => ['/a']]);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertStringContainsString('/a: 2 caches built', $tester->getDisplay());
    }

    public function testFailure(): void
    {
        $builder = $this->createStub(RedirectCacheBuilder::class);
        $builder->method('roots')->willReturn(['/a', '/b']);
        $builder->method('buildRoot')->willThrowException(new \RuntimeException('boom'));

        $tester = new CommandTester(new BuildCacheCommand($builder));
        $status = $tester->execute([]);

        $this->assertSame(Command::FAILURE, $status);
        $this->assertStringContainsString('boom', $tester->getDisplay());
    }
}
