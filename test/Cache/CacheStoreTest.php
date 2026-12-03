<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Test\Cache;

use Atoolo\Redirect\Cache\CacheStore;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CacheStore::class)]
class CacheStoreTest extends TestCase
{
    private string $dir;
    private CacheStore $store;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/redirect-cache-' . bin2hex(random_bytes(4));
        $this->store = new CacheStore($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*/*') ?: [] as $f) {
            unlink($f);
        }
        foreach (glob($this->dir . '/*') ?: [] as $d) {
            @rmdir($d);
        }
        @rmdir($this->dir);
    }

    public function testDirectoryIgnoresDotSegments(): void
    {
        $this->assertSame($this->dir . '/a', $this->store->directory('a'));
        $this->assertSame(
            $this->dir . '/a/x/y',
            $this->store->directory('a', '/x/../y/'),
        );
        $this->assertSame($this->dir . '/a', $this->store->directory('a', '/'));
    }

    public function testWriteAndLoad(): void
    {
        $dir = $this->store->directory('a');
        $version = $this->store->write($dir, '<?php return [1];');

        $this->assertSame($version, $this->store->currentVersion($dir));
        $this->assertSame([1], $this->store->load($dir));
    }

    public function testNewVersionKeepsOldFile(): void
    {
        $dir = $this->store->directory('a');
        $first = $this->store->write($dir, '<?php return [1];');
        $second = $this->store->write($dir, '<?php return [2];');

        $this->assertNotSame($first, $second);
        $this->assertSame([2], $this->store->load($dir));
        $this->assertFileExists($dir . '/' . $first);
    }

    public function testSameCodeIsNotWrittenTwice(): void
    {
        $dir = $this->store->directory('a');
        $this->assertSame(
            $this->store->write($dir, '<?php return [1];'),
            $this->store->write($dir, '<?php return [1];'),
        );
    }

    public function testNoCache(): void
    {
        $this->assertNull($this->store->load($this->store->directory('none')));
    }

    public function testInvalidPointer(): void
    {
        $dir = $this->store->directory('a');
        mkdir($dir, 0o775, true);
        file_put_contents($dir . '/current', '../../etc/passwd');
        $this->assertNull($this->store->load($dir));
    }

    public function testMissingVersionFile(): void
    {
        $dir = $this->store->directory('a');
        mkdir($dir, 0o775, true);
        file_put_contents($dir . '/current', 'matcher.0123456789ab.php');
        $this->assertNull($this->store->load($dir));
    }
}
