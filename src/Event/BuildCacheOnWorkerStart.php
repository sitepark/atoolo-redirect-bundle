<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Event;

use Atoolo\Redirect\Cache\RedirectCacheBuilder;
use Atoolo\Resource\ResourceChannel;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Messenger\Event\WorkerStartedEvent;

/**
 * Builds the cache of the channel when a worker starts, which is also the
 * case after a deployment (see StopWorkerOnRedeployListener of the deployment
 * bundle), and registers the resource root.
 */
class BuildCacheOnWorkerStart implements EventSubscriberInterface
{
    public function __construct(
        private readonly RedirectCacheBuilder $builder,
        #[Autowire(service: 'atoolo_resource.resource_channel')]
        private readonly ResourceChannel $resourceChannel,
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [WorkerStartedEvent::class => 'onWorkerStarted'];
    }

    public function onWorkerStarted(): void
    {
        try {
            $this->builder->buildChannel($this->resourceChannel);
        } catch (\Throwable $t) {
            $this->logger->error(
                'redirect cache cannot be built on worker start: {message}',
                ['message' => $t->getMessage(), 'exception' => $t],
            );
        }
    }
}
