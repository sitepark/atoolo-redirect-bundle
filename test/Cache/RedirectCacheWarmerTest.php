<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Test\Cache;

use Atoolo\Redirect\Cache\RedirectCacheBuilder;
use Atoolo\Redirect\Cache\RedirectCacheWarmer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

#[CoversClass(RedirectCacheWarmer::class)]
class RedirectCacheWarmerTest extends TestCase
{
    public function testIsOptional(): void
    {
        $warmer = new RedirectCacheWarmer($this->createStub(RedirectCacheBuilder::class));
        $this->assertTrue($warmer->isOptional());
    }

    public function testWarmUpBuildsAllRoots(): void
    {
        $builder = $this->createMock(RedirectCacheBuilder::class);
        $builder->method('roots')->with([], '/cur')->willReturn(['/a', '/cur']);
        $builder->expects($this->exactly(2))->method('buildRoot');

        $this->assertSame([], (new RedirectCacheWarmer($builder, '/cur'))->warmUp('/tmp'));
    }

    public function testFailureIsOnlyLogged(): void
    {
        $builder = $this->createStub(RedirectCacheBuilder::class);
        $builder->method('roots')->willReturn(['/a']);
        $builder->method('buildRoot')->willThrowException(new \RuntimeException('x'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        (new RedirectCacheWarmer($builder, '', $logger))->warmUp('/tmp');
    }
}
