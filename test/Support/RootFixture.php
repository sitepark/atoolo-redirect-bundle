<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Test\Support;

/**
 * A temporary resource root with context.php and the rule files of the main
 * site (`configs/redirects`) and of microsites (`configs/<path>/redirects`).
 */
final class RootFixture
{
    public readonly string $base;
    public readonly string $root;
    public readonly string $cacheDir;

    public function __construct(string $anchor = 'www')
    {
        $this->base = sys_get_temp_dir() . '/redirect-fixture-' . bin2hex(random_bytes(4));
        $this->root = $this->base . '/root-' . $anchor;
        $this->cacheDir = $this->base . '/cache';
        mkdir($this->root . '/configs/redirects', 0o775, true);
        file_put_contents($this->root . '/context.php', '<?php return ' . var_export([
            'server' => ['host' => 'example.com'],
            'tenant' => ['id' => '1', 'name' => 't', 'anchor' => 't', 'attributes' => []],
            'publisher' => [
                'id' => 1,
                'name' => $anchor,
                'anchor' => $anchor,
                'serverName' => 'example.com',
                'preview' => false,
            ],
        ], true) . ';');
    }

    /**
     * @param list<array<string, string|int>> $rules
     */
    public function rules(string $name, array $rules, string $micrositePath = ''): void
    {
        $dir = trim($micrositePath, '/');
        $file = $this->root . '/configs/' . ($dir === '' ? '' : $dir . '/') . 'redirects/' . $name;
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0o775, true);
        }
        file_put_contents($file, '<?php return ' . var_export($rules, true) . ';');
    }

    /**
     * @return array<string, string|int>
     */
    public static function rule(string $source, string $target): array
    {
        return ['source' => $source, 'type' => 'exact', 'target' => $target, 'status' => 301];
    }

    public function remove(): void
    {
        exec('rm -rf ' . escapeshellarg($this->base));
    }
}
