<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Test\Event;

use Atoolo\Redirect\Cache\RedirectCacheBuilder;
use Atoolo\Redirect\Event\BuildCacheOnWorkerStart;
use Atoolo\Resource\ResourceChannel;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Event\WorkerStartedEvent;

#[CoversClass(BuildCacheOnWorkerStart::class)]
class BuildCacheOnWorkerStartTest extends TestCase
{
    public function testSubscribesToWorkerStarted(): void
    {
        $this->assertArrayHasKey(
            WorkerStartedEvent::class,
            BuildCacheOnWorkerStart::getSubscribedEvents(),
        );
    }

    public function testBuilds(): void
    {
        $channel = ResourceChannel::create([]);
        $builder = $this->createMock(RedirectCacheBuilder::class);
        $builder->expects($this->once())->method('buildChannel')->with($channel);

        (new BuildCacheOnWorkerStart($builder, $channel))->onWorkerStarted();
    }

    public function testErrorIsLoggedNotThrown(): void
    {
        $builder = $this->createStub(RedirectCacheBuilder::class);
        $builder->method('buildChannel')->willThrowException(new \RuntimeException('x'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        (new BuildCacheOnWorkerStart($builder, ResourceChannel::create([]), $logger))
            ->onWorkerStarted();
    }
}
