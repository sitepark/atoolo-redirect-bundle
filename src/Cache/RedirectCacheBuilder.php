<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Cache;

use Atoolo\Redirect\Compiler\RuleCompiler;
use Atoolo\Redirect\Rule\RuleLoader;
use Atoolo\Resource\Factory\SiteKitResourceChannelFactory;
use Atoolo\Resource\ResourceChannel;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Compiles the rule files of a channel into the cache (see CacheStore): those
 * of the main site in `<configDir>/redirects/*.php` and those of a microsite
 * in `<configDir><micrositePath>/redirects/*.php`, the place the CMS
 * publishes them to.
 */
class RedirectCacheBuilder
{
    public const REDIRECTS = '/redirects';

    /**
     * The directory of the rule files of the main site (null) or of a
     * microsite.
     */
    public static function sourceDir(string $configDir, ?string $micrositePath = null): string
    {
        $micrositePath = trim($micrositePath ?? '', '/');
        return $micrositePath === ''
            ? $configDir . self::REDIRECTS
            : $configDir . '/' . $micrositePath . self::REDIRECTS;
    }

    public function __construct(
        private readonly RuleLoader $ruleLoader,
        private readonly RuleCompiler $ruleCompiler,
        private readonly CacheStore $cacheStore,
        private readonly RootRegistry $rootRegistry,
        #[Autowire(param: 'atoolo_redirect.keep_versions_seconds')]
        private readonly int $keepVersionsSeconds = 3600,
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {}

    /**
     * Builds the caches of the channel of a resource root.
     *
     * @return int the number of built caches (main site and microsites)
     */
    public function buildRoot(string $root): int
    {
        return $this->buildChannel(
            (new SiteKitResourceChannelFactory($root))->create(),
        );
    }

    /**
     * @return int the number of built caches (main site and microsites)
     */
    public function buildChannel(ResourceChannel $channel): int
    {
        $this->rootRegistry->register($channel->anchor, $channel->baseDir);

        $built = 0;
        foreach ($this->micrositePaths($channel->anchor, $channel->configDir) as $micrositePath) {
            $dir = self::sourceDir($channel->configDir, $micrositePath);
            $cacheDir = $this->cacheStore->directory($channel->anchor, $micrositePath);

            $hasCache = $this->cacheStore->currentVersion($cacheDir) !== null;
            $rules = $this->ruleLoader->loadDirectory($dir);
            if ($rules === [] && !$hasCache) {
                continue;
            }
            $this->cacheStore->write($cacheDir, $this->ruleCompiler->compile($rules));
            $this->cacheStore->cleanup($cacheDir, $this->keepVersionsSeconds);
            $built++;
            $this->logger->info(
                'redirect cache built for {anchor} {microsite}: {count} rules',
                [
                    'anchor' => $channel->anchor,
                    'microsite' => $micrositePath ?? '',
                    'count' => count($rules),
                ],
            );
        }
        return $built;
    }

    /**
     * The roots to build: the explicitly given ones, else the registered ones
     * plus the optional current one.
     *
     * @param list<string> $explicit
     * @return list<string>
     */
    public function roots(array $explicit = [], ?string $current = null): array
    {
        if ($explicit !== []) {
            return array_values(array_unique($explicit));
        }
        $roots = array_values($this->rootRegistry->all());
        if ($current !== null && $current !== '') {
            $roots[] = $current;
        }
        return array_values(array_unique($roots));
    }

    /**
     * The main site (null) and every microsite that has rule files or an
     * existing cache, so that removed rules are removed from the cache too.
     *
     * @return list<string|null>
     */
    private function micrositePaths(string $anchor, string $configDir): array
    {
        $paths = [];
        $suffix = self::REDIRECTS;
        foreach ($this->findDirectories($configDir, 'php') as $relative) {
            if (str_ends_with('/' . $relative, $suffix)) {
                $paths[substr($relative, 0, -strlen($suffix))] = true;
            }
        }
        $cacheRoot = $this->cacheStore->directory($anchor);
        foreach ($this->findDirectories($cacheRoot, CacheStore::POINTER) as $relative) {
            $paths[$relative] = true;
        }
        unset($paths['']);

        $result = [null];
        foreach (array_keys($paths) as $path) {
            $result[] = '/' . $path;
        }
        return $result;
    }

    /**
     * The sub directories (relative, without slash at both ends) below a
     * directory that contain a file of a name or extension.
     *
     * @return list<string>
     */
    private function findDirectories(string $root, string $nameOrExtension): array
    {
        if (!is_dir($root)) {
            return [];
        }
        $found = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
        );
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile()) {
                continue;
            }
            if ($file->getFilename() !== $nameOrExtension
                && $file->getExtension() !== $nameOrExtension) {
                continue;
            }
            $dir = dirname($file->getPathname());
            $found[substr($dir, strlen($root) + 1)] = true;
        }
        return array_map('strval', array_keys($found));
    }
}
