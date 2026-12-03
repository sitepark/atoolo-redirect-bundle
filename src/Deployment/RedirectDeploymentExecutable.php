<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Deployment;

use Atoolo\Deployment\Service\ContextAwareDeploymentExecutable;
use Atoolo\Redirect\Cache\RedirectCacheBuilder;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Builds the caches at the deployment (`deployment:deploy`, `feds:warm-up`),
 * before the new version is switched on. The resource roots come from the
 * context key `resource_root` (a path or a list); without it, the roots of the
 * registry and the one of the application are built.
 *
 * Requires atoolo/deployment-bundle with ContextAwareDeploymentExecutable.
 */
class RedirectDeploymentExecutable implements ContextAwareDeploymentExecutable
{
    public const CONTEXT_ROOT = 'resource_root';

    public function __construct(
        private readonly RedirectCacheBuilder $builder,
        #[Autowire(param: 'atoolo_resource.resource_root')]
        private readonly string $currentRoot = '',
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {}

    public function execute(): void
    {
        $this->executeWithContext([]);
    }

    public function executeWithContext(array $context): void
    {
        $explicit = $context[self::CONTEXT_ROOT] ?? [];
        $explicit = array_values(array_filter(
            is_array($explicit) ? $explicit : [$explicit],
            static fn($root) => is_string($root) && $root !== '',
        ));

        $failed = 0;
        foreach ($this->builder->roots($explicit, $this->currentRoot) as $root) {
            try {
                $this->builder->buildRoot($root);
            } catch (\Throwable $t) {
                $failed++;
                $this->logger->error(
                    'redirect cache of {root} cannot be built: {message}',
                    ['root' => $root, 'message' => $t->getMessage(), 'exception' => $t],
                );
            }
        }
        if ($failed > 0) {
            throw new \RuntimeException("redirect cache failed for $failed resource roots");
        }
    }
}
