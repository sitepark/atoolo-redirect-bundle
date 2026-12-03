<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Compiler;

use Atoolo\Redirect\Rule\RedirectRule;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Routing\Matcher\Dumper\CompiledUrlMatcherDumper;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/**
 * Compiles rules into the PHP code of a Symfony CompiledUrlMatcher. Exact
 * paths become a hash lookup, so the matching time does not depend on the
 * number of rules. The first of two rules with the same source wins.
 */
class RuleCompiler
{
    public const REST = 'rest';

    public function __construct(
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {}

    /**
     * @param iterable<RedirectRule> $rules
     */
    public function compile(iterable $rules): string
    {
        $routes = new RouteCollection();
        $paths = [];
        $index = 0;
        foreach ($rules as $rule) {
            $prefix = $rule->type === RedirectRule::TYPE_PREFIX;
            $base = $rule->source;
            $below = $base . '/{' . self::REST . '}';
            if (isset($paths[$base]) || ($prefix && isset($paths[$below]))) {
                $this->logger->warning(
                    'duplicate redirect source {source}, the first rule wins',
                    ['source' => $base, 'group' => $rule->group],
                );
                continue;
            }
            $defaults = [
                '_target' => $rule->target,
                '_status' => $rule->status,
                '_group' => $rule->group,
            ];
            $paths[$base] = true;
            $routes->add(
                'r' . $index++,
                new Route($base, $defaults + [self::REST => ''], [], $this->options($base)),
            );
            if ($prefix) {
                $paths[$below] = true;
                $routes->add(
                    'r' . $index++,
                    new Route($below, $defaults, [self::REST => '.*'], $this->options($base)),
                );
            }
        }
        return (new CompiledUrlMatcherDumper($routes))->dump();
    }

    /**
     * @return array<string, bool>
     */
    private function options(string $path): array
    {
        return preg_match('/[^\x00-\x7F]/', $path) === 1 ? ['utf8' => true] : [];
    }
}
