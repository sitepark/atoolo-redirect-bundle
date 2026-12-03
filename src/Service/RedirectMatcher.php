<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Service;

use Atoolo\Redirect\Cache\CacheStore;
use Atoolo\Redirect\Cache\RedirectCacheBuilder;
use Atoolo\Redirect\Compiler\RuleCompiler;
use Atoolo\Resource\ResourceChannel;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Matcher\CompiledUrlMatcher;
use Symfony\Component\Routing\RequestContext;

/**
 * Resolves a request path against the compiled redirect rules of the
 * channel. The cache is only read here, never built (see CacheStore).
 */
class RedirectMatcher
{
    public const MICROSITE_PATH = 'ATOOLO_MICROSITE_PATH';

    /** @var array<string, CompiledUrlMatcher|false> */
    private array $matchers = [];

    public function __construct(
        private readonly ResourceChannel $resourceChannel,
        private readonly CacheStore $cacheStore,
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {}

    public function matchRequest(Request $request): ?RedirectMatch
    {
        $micrositePath = $request->server->getString(self::MICROSITE_PATH);
        return $this->match(
            $request->getPathInfo(),
            $request->getQueryString() ?? '',
            $micrositePath === '' ? null : $micrositePath,
        );
    }

    /**
     * @param string $path the path of the request
     * @param string $query the query string of the request, appended to the
     *     target of a redirect
     */
    public function match(
        string $path,
        string $query = '',
        ?string $micrositePath = null,
    ): ?RedirectMatch {
        $matcher = $this->matcher($micrositePath);
        if ($matcher === null) {
            return null;
        }

        $path = mb_strtolower(rawurldecode($path));
        $path = '/' . trim($path, '/');
        try {
            $result = $matcher->match($path);
        } catch (ResourceNotFoundException) {
            return null;
        }

        $target = $this->resolveTarget(
            (string) $result['_target'],
            (string) ($result[RuleCompiler::REST] ?? ''),
        );
        $status = $result['_status'] === null ? null : (int) $result['_status'];
        if ($status !== null && $query !== '') {
            $target .= (str_contains($target, '?') ? '&' : '?') . $query;
        }
        return new RedirectMatch($target, $status, (string) $result['_group']);
    }

    private function resolveTarget(string $target, string $rest): string
    {
        if (!str_contains($target, '{' . RuleCompiler::REST . '}')) {
            return $target;
        }
        if ($rest === '') {
            $target = str_replace('/{' . RuleCompiler::REST . '}', '', $target);
        }
        $target = str_replace('{' . RuleCompiler::REST . '}', $rest, $target);
        return $target === '' ? '/' : $target;
    }

    private function matcher(?string $micrositePath): ?CompiledUrlMatcher
    {
        $key = $micrositePath ?? '';
        if (!isset($this->matchers[$key])) {
            $this->matchers[$key] = $this->createMatcher($micrositePath) ?? false;
        }
        return $this->matchers[$key] ?: null;
    }

    private function createMatcher(?string $micrositePath): ?CompiledUrlMatcher
    {
        $dir = $this->cacheStore->directory(
            $this->resourceChannel->anchor,
            $micrositePath,
        );
        $routes = $this->cacheStore->load($dir);
        if ($routes !== null) {
            return new CompiledUrlMatcher($routes, new RequestContext());
        }
        if ($this->hasSource($micrositePath)) {
            $this->logger->error(
                'redirect rules exist but no compiled cache in {dir}; '
                . 'run redirect:cache:build',
                ['dir' => $dir],
            );
        }
        return null;
    }

    /**
     * Whether there are rule files for which the cache should exist. Without
     * any, the bundle stays silent.
     */
    private function hasSource(?string $micrositePath): bool
    {
        $dir = RedirectCacheBuilder::sourceDir(
            $this->resourceChannel->configDir,
            $micrositePath,
        );
        return !empty(glob($dir . "/*.php"));
    }
}
