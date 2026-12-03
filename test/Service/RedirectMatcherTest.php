<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Test\Service;

use Atoolo\Redirect\Cache\CacheStore;
use Atoolo\Redirect\Compiler\RuleCompiler;
use Atoolo\Redirect\Rule\RedirectRule;
use Atoolo\Redirect\Service\RedirectMatch;
use Atoolo\Redirect\Service\RedirectMatcher;
use Atoolo\Resource\ResourceChannel;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;

#[CoversClass(RedirectMatcher::class)]
#[CoversClass(RuleCompiler::class)]
#[CoversClass(RedirectMatch::class)]
class RedirectMatcherTest extends TestCase
{
    private string $dir;
    private CacheStore $store;
    private ResourceChannel $channel;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/redirect-matcher-' . bin2hex(random_bytes(4));
        $this->store = new CacheStore($this->dir . '/cache');
        $this->channel = ResourceChannel::create([
            'anchor' => 'www',
            'configDir' => $this->dir . '/configs',
        ]);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir));
    }

    /**
     * @param list<RedirectRule> $rules
     */
    private function matcher(
        array $rules,
        ?string $micrositePath = null,
        ?LoggerInterface $logger = null,
    ): RedirectMatcher {
        $code = (new RuleCompiler($logger ?? $this->createStub(LoggerInterface::class)))
            ->compile($rules);
        $this->store->write(
            $this->store->directory('www', $micrositePath),
            $code,
        );
        return new RedirectMatcher(
            $this->channel,
            $this->store,
            $logger ?? $this->createStub(LoggerInterface::class),
        );
    }

    /**
     * @return array<string, array{string, ?string, ?int}>
     */
    public static function pathProvider(): array
    {
        return [
            'exact' => ['/kurz', '/seite/a.html', null],
            'exact, trailing slash' => ['/kurz/', '/seite/a.html', null],
            'exact, upper case' => ['/KuRz', '/seite/a.html', null],
            'exact, encoded umlaut' => ['/k%C3%BCrz', '/seite/u.html', 302],
            'prefix' => ['/alt/a/b', '/neu/a/b', 301],
            'prefix itself' => ['/alt', '/neu', 301],
            'prefix itself, slash' => ['/alt/', '/neu', 301],
            'status 307' => ['/s307', '/t', 307],
            'status 308' => ['/s308', '/t', 308],
        ];
    }

    #[DataProvider('pathProvider')]
    public function testMatch(string $path, string $target, ?int $status): void
    {
        $matcher = $this->matcher([
            new RedirectRule('/kurz', 'exact', '/seite/a.html', 'alias', 'g'),
            new RedirectRule('/kürz', 'exact', '/seite/u.html', 302),
            new RedirectRule('/alt', 'prefix', '/neu/{rest}', 301),
            new RedirectRule('/s307', 'exact', '/t', 307),
            new RedirectRule('/s308', 'exact', '/t', 308),
        ]);

        $match = $matcher->match($path);

        $this->assertNotNull($match);
        $this->assertSame($target, $match->target);
        $this->assertSame($status, $match->status);
        $this->assertSame($status === null, $match->isAlias());
    }

    public function testGroup(): void
    {
        $matcher = $this->matcher([
            new RedirectRule('/kurz', 'exact', '/a', 'alias', 'grp'),
        ]);
        $this->assertSame('grp', $matcher->match('/kurz')?->group);
    }

    public function testNoMatch(): void
    {
        $matcher = $this->matcher([
            new RedirectRule('/kurz', 'exact', '/a', 'alias'),
            new RedirectRule('/alt', 'prefix', '/neu/{rest}', 301),
        ]);
        $this->assertNull($matcher->match('/kurzer'));
        $this->assertNull($matcher->match('/altbau'));
        $this->assertNull($matcher->match('/'));
    }

    public function testQueryIsPassedToRedirect(): void
    {
        $matcher = $this->matcher([
            new RedirectRule('/a', 'exact', '/b', 301),
            new RedirectRule('/c', 'exact', '/d?x=1', 301),
            new RedirectRule('/e', 'exact', '/f', 'alias'),
        ]);
        $this->assertSame('/b?q=1', $matcher->match('/a', 'q=1')?->target);
        $this->assertSame('/d?x=1&q=1', $matcher->match('/c', 'q=1')?->target);
        $this->assertSame('/f', $matcher->match('/e', 'q=1')?->target);
    }

    public function testPrefixWithoutPlaceholderKeepsTarget(): void
    {
        $matcher = $this->matcher([
            new RedirectRule('/alt', 'prefix', '/neu', 301),
        ]);
        $this->assertSame('/neu', $matcher->match('/alt/x/y')?->target);
    }

    public function testPrefixToRoot(): void
    {
        $matcher = $this->matcher([
            new RedirectRule('/alt', 'prefix', '/{rest}', 301),
        ]);
        $this->assertSame('/', $matcher->match('/alt')?->target);
        $this->assertSame('/x', $matcher->match('/alt/x')?->target);
    }

    public function testDuplicateFirstWins(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->exactly(2))->method('warning');
        $matcher = $this->matcher([
            new RedirectRule('/a', 'exact', '/first', 301),
            new RedirectRule('/a', 'exact', '/second', 301),
            new RedirectRule('/a', 'prefix', '/third/{rest}', 301),
        ], null, $logger);

        $this->assertSame('/first', $matcher->match('/a')?->target);
        $this->assertNull($matcher->match('/a/b'));
    }

    public function testMatchRequest(): void
    {
        $matcher = $this->matcher([new RedirectRule('/a', 'exact', '/b', 301)]);
        $request = Request::create('/a?x=1');

        $this->assertSame('/b?x=1', $matcher->matchRequest($request)?->target);
    }

    public function testMicrositeHasItsOwnRules(): void
    {
        $main = $this->matcher([new RedirectRule('/a', 'exact', '/main', 301)]);
        $this->matcher([new RedirectRule('/a', 'exact', '/micro', 301)], '/ms/x');

        $this->assertSame('/main', $main->match('/a')?->target);
        $this->assertSame('/micro', $main->match('/a', '', '/ms/x')?->target);

        $request = Request::create('/a', server: ['ATOOLO_MICROSITE_PATH' => '/ms/x']);
        $this->assertSame('/micro', $main->matchRequest($request)?->target);
    }

    public function testMissingCacheWithoutSourceIsSilent(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('error');
        $matcher = new RedirectMatcher($this->channel, $this->store, $logger);

        $this->assertNull($matcher->match('/a'));
    }

    public function testMissingCacheWithSourceLogsError(): void
    {
        mkdir($this->dir . '/configs/redirects', 0o775, true);
        touch($this->dir . '/configs/redirects/a.php');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');
        $matcher = new RedirectMatcher($this->channel, $this->store, $logger);

        $this->assertNull($matcher->match('/a'));
        $this->assertNull($matcher->match('/b'));
    }

    public function testMissingMicrositeCacheWithSourceLogsError(): void
    {
        mkdir($this->dir . '/configs/redirects/ms/x', 0o775, true);
        touch($this->dir . '/configs/redirects/ms/x/a.php');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');
        $matcher = new RedirectMatcher($this->channel, $this->store, $logger);

        $this->assertNull($matcher->match('/a', '', '/ms/x'));
    }
}
