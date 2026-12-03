<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Test\Cache;

use Atoolo\Redirect\Cache\RootRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RootRegistry::class)]
class RootRegistryTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/redirect-registry-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir));
    }

    public function testEmpty(): void
    {
        $this->assertSame([], (new RootRegistry($this->dir))->all());
    }

    public function testRegister(): void
    {
        $registry = new RootRegistry($this->dir);
        $registry->register('www', '/a');
        $registry->register('preview', '/b');
        $registry->register('www', '/a');

        $this->assertSame(['preview' => '/b', 'www' => '/a'], $registry->all());
    }

    public function testRegisterReplacesRoot(): void
    {
        $registry = new RootRegistry($this->dir);
        $registry->register('www', '/a');
        $registry->register('www', '/c');

        $this->assertSame(['www' => '/c'], $registry->all());
    }

    public function testBrokenFile(): void
    {
        mkdir($this->dir);
        file_put_contents($this->dir . '/roots.json', 'nonsense');
        $this->assertSame([], (new RootRegistry($this->dir))->all());
    }
}
