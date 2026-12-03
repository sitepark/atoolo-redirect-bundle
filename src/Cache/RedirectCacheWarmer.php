<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Cache;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;

/**
 * Builds the caches on `cache:clear` and `cache:warmup` for the registered
 * roots and the one of the application. An error is logged only: a failing
 * redirect cache must not stop the warm-up.
 */
class RedirectCacheWarmer implements CacheWarmerInterface
{
    public function __construct(
        private readonly RedirectCacheBuilder $builder,
        #[Autowire(param: 'atoolo_resource.resource_root')]
        private readonly string $currentRoot = '',
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {}

    public function isOptional(): bool
    {
        return true;
    }

    public function warmUp(string $cacheDir, ?string $buildDir = null): array
    {
        foreach ($this->builder->roots([], $this->currentRoot) as $root) {
            try {
                $this->builder->buildRoot($root);
            } catch (\Throwable $t) {
                $this->logger->error(
                    'redirect cache of {root} cannot be built: {message}',
                    ['root' => $root, 'message' => $t->getMessage(), 'exception' => $t],
                );
            }
        }
        return [];
    }
}
