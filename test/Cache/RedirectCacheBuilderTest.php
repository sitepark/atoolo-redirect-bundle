<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Test\Cache;

use Atoolo\Redirect\Cache\CacheStore;
use Atoolo\Redirect\Cache\RedirectCacheBuilder;
use Atoolo\Redirect\Cache\RootRegistry;
use Atoolo\Redirect\Compiler\RuleCompiler;
use Atoolo\Redirect\Rule\RuleLoader;
use Atoolo\Redirect\Service\RedirectMatcher;
use Atoolo\Redirect\Test\Support\RootFixture;
use Atoolo\Resource\ResourceChannel;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RedirectCacheBuilder::class)]
#[CoversClass(CacheStore::class)]
class RedirectCacheBuilderTest extends TestCase
{
    private RootFixture $fixture;
    private CacheStore $store;
    private RootRegistry $registry;
    private RedirectCacheBuilder $builder;

    protected function setUp(): void
    {
        $this->fixture = new RootFixture();
        $this->store = new CacheStore($this->fixture->cacheDir);
        $this->registry = new RootRegistry($this->fixture->cacheDir);
        $this->builder = new RedirectCacheBuilder(
            new RuleLoader(),
            new RuleCompiler(),
            $this->store,
            $this->registry,
            0,
        );
    }

    protected function tearDown(): void
    {
        $this->fixture->remove();
    }

    private function matcher(): RedirectMatcher
    {
        return new RedirectMatcher(
            ResourceChannel::create([
                'anchor' => 'www',
                'configDir' => $this->fixture->root . '/configs',
            ]),
            $this->store,
        );
    }

    public function testBuildRoot(): void
    {
        $this->fixture->rules('a.php', [RootFixture::rule('/a', '/b')]);

        $this->assertSame(1, $this->builder->buildRoot($this->fixture->root));

        $this->assertSame('/b', $this->matcher()->match('/a')?->target);
        $this->assertSame(['www' => $this->fixture->root], $this->registry->all());
    }

    public function testBuildMicrosite(): void
    {
        $this->fixture->rules('a.php', [RootFixture::rule('/a', '/main')]);
        $this->fixture->rules('b.php', [RootFixture::rule('/a', '/micro')], '/microsite/x');

        $this->assertSame(2, $this->builder->buildRoot($this->fixture->root));

        $this->assertSame('/main', $this->matcher()->match('/a')?->target);
        $this->assertSame(
            '/micro',
            $this->matcher()->match('/a', '', '/microsite/x')?->target,
        );
    }

    public function testFilesBelowTheRedirectsDirectoryAreIgnored(): void
    {
        $this->fixture->rules('ms/x/b.php', [RootFixture::rule('/a', '/micro')]);
        mkdir($this->fixture->root . '/configs/genai', 0o775, true);
        touch($this->fixture->root . '/configs/genai/x.php');

        $this->assertSame(0, $this->builder->buildRoot($this->fixture->root));
    }

    public function testSourceDir(): void
    {
        $this->assertSame('/c/redirects', RedirectCacheBuilder::sourceDir('/c'));
        $this->assertSame('/c/redirects', RedirectCacheBuilder::sourceDir('/c', '/'));
        $this->assertSame(
            '/c/microsite/x/redirects',
            RedirectCacheBuilder::sourceDir('/c', '/microsite/x/'),
        );
    }

    public function testNothingToBuildWritesNothing(): void
    {
        $this->assertSame(0, $this->builder->buildRoot($this->fixture->root));
        $this->assertNull($this->store->currentVersion($this->store->directory('www')));
    }

    public function testRemovedRulesEmptyTheCache(): void
    {
        $this->fixture->rules('a.php', [RootFixture::rule('/a', '/b')]);
        $this->fixture->rules('b.php', [RootFixture::rule('/a', '/c')], '/ms');
        $this->builder->buildRoot($this->fixture->root);

        unlink($this->fixture->root . '/configs/redirects/a.php');
        unlink($this->fixture->root . '/configs/ms/redirects/b.php');
        $this->assertSame(2, $this->builder->buildRoot($this->fixture->root));

        $this->assertNull($this->matcher()->match('/a'));
        $this->assertNull($this->matcher()->match('/a', '', '/ms'));
    }

    public function testOldVersionsAreRemovedAfterGrace(): void
    {
        $this->fixture->rules('a.php', [RootFixture::rule('/a', '/b')]);
        $this->builder->buildRoot($this->fixture->root);
        $this->fixture->rules('a.php', [RootFixture::rule('/a', '/c')]);
        $this->builder->buildRoot($this->fixture->root);

        $files = glob($this->store->directory('www') . '/matcher.*.php');
        $this->assertCount(1, $files);
    }

    public function testVersionsAreKeptWithinGrace(): void
    {
        $builder = new RedirectCacheBuilder(
            new RuleLoader(),
            new RuleCompiler(),
            $this->store,
            $this->registry,
            3600,
        );
        $this->fixture->rules('a.php', [RootFixture::rule('/a', '/b')]);
        $builder->buildRoot($this->fixture->root);
        $this->fixture->rules('a.php', [RootFixture::rule('/a', '/c')]);
        $builder->buildRoot($this->fixture->root);

        $files = glob($this->store->directory('www') . '/matcher.*.php');
        $this->assertCount(2, $files);
    }

    public function testRoots(): void
    {
        $this->registry->register('www', '/a');
        $this->assertSame(['/x'], $this->builder->roots(['/x', '/x'], '/cur'));
        $this->assertSame(['/a', '/cur'], $this->builder->roots([], '/cur'));
        $this->assertSame(['/a'], $this->builder->roots([], ''));
        $this->assertSame(['/a'], $this->builder->roots([], '/a'));
    }
}
