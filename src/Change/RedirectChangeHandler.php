<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Change;

use Atoolo\Redirect\Cache\RedirectCacheBuilder;
use Atoolo\Resource\Change\ResourceChange;
use Atoolo\Resource\Change\ResourceChangeHandler;
use Atoolo\Resource\Change\ResourceChanges;
use Atoolo\Resource\ResourceChannel;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Rebuilds the cache when the CMS reports a changed redirect file.
 *
 * The CMS reports a file of a configuration with the publication type
 * `CONFIG` and a path below the configuration directory, e.g.
 * `/redirects/stadt.php`. A change without publication type counts if its
 * path names the configuration directory, e.g. `/configs/redirects/stadt.php`.
 */
class RedirectChangeHandler implements ResourceChangeHandler
{
    private const CONFIG_DIR = '/configs';

    public function __construct(
        private readonly RedirectCacheBuilder $builder,
        #[Autowire(service: 'atoolo_resource.resource_channel')]
        private readonly ResourceChannel $resourceChannel,
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {}

    public function handle(ResourceChanges $changes): void
    {
        $paths = $this->changedPaths($changes);
        if ($paths === []) {
            return;
        }
        $count = $this->builder->buildChannel($this->resourceChannel);
        $this->logger->info('redirect files changed, {count} caches built', [
            'count' => $count,
            'paths' => $paths,
        ]);
    }

    /**
     * @return list<string>
     */
    private function changedPaths(ResourceChanges $changes): array
    {
        $paths = [];
        foreach ($changes->changed as $change) {
            $path = match ($change->publicationType) {
                ResourceChange::PUBLICATION_TYPE_CONFIG => $change->path,
                null => str_starts_with($change->path, self::CONFIG_DIR . '/')
                    ? substr($change->path, strlen(self::CONFIG_DIR))
                    : null,
                default => null,
            };
            if ($path !== null && self::isRuleFile($path)) {
                $paths[] = $path;
            }
        }
        return $paths;
    }

    /**
     * Whether a path below the config directory is a rule file of the main
     * site (`/redirects/a.php`) or of a microsite
     * (`/<micrositePath>/redirects/a.php`).
     */
    private static function isRuleFile(string $path): bool
    {
        return '/' . basename(dirname($path)) === RedirectCacheBuilder::REDIRECTS
            && str_ends_with($path, '.php');
    }
}
