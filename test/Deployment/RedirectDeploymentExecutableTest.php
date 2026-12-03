<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Test\Deployment;

use Atoolo\Redirect\Cache\RedirectCacheBuilder;
use Atoolo\Redirect\Deployment\RedirectDeploymentExecutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

#[CoversClass(RedirectDeploymentExecutable::class)]
class RedirectDeploymentExecutableTest extends TestCase
{
    public function testRootsFromContext(): void
    {
        $builder = $this->createMock(RedirectCacheBuilder::class);
        $builder->expects($this->once())->method('roots')
            ->with(['/a', '/b'], '/cur')
            ->willReturn(['/a', '/b']);
        $builder->expects($this->exactly(2))->method('buildRoot');

        (new RedirectDeploymentExecutable($builder, '/cur'))
            ->executeWithContext(['resource_root' => ['/a', '', '/b']]);
    }

    public function testSingleRootFromContext(): void
    {
        $builder = $this->createMock(RedirectCacheBuilder::class);
        $builder->expects($this->once())->method('roots')
            ->with(['/a'], '')
            ->willReturn(['/a']);

        (new RedirectDeploymentExecutable($builder))
            ->executeWithContext(['resource_root' => '/a']);
    }

    public function testExecuteWithoutContextUsesKnownRoots(): void
    {
        $builder = $this->createMock(RedirectCacheBuilder::class);
        $builder->expects($this->once())->method('roots')
            ->with([], '/cur')
            ->willReturn(['/cur']);
        $builder->expects($this->once())->method('buildRoot')->with('/cur');

        (new RedirectDeploymentExecutable($builder, '/cur'))->execute();
    }

    public function testFailureIsLoggedAndReported(): void
    {
        $builder = $this->createStub(RedirectCacheBuilder::class);
        $builder->method('roots')->willReturn(['/a', '/b']);
        $builder->method('buildRoot')->willThrowException(new \RuntimeException('x'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->exactly(2))->method('error');

        $this->expectException(\RuntimeException::class);
        (new RedirectDeploymentExecutable($builder, '', $logger))->execute();
    }
}
