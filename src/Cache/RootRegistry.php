<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Cache;

use RuntimeException;

/**
 * Remembers the resource roots (RESOURCE_ROOT) of the channels this
 * application has seen, by their anchor. A deployment or `cache:clear` has no
 * channel of its own, and the registry tells which caches are to be built.
 */
class RootRegistry
{
    private const FILE = 'roots.json';

    public function __construct(
        private readonly string $cacheDir,
    ) {}

    public function register(string $anchor, string $root): void
    {
        $dir = rtrim($this->cacheDir, '/');
        if (!is_dir($dir) && !mkdir($dir, 0o775, true) && !is_dir($dir)) {
            throw new RuntimeException("cannot create $dir");
        }
        $lock = fopen($dir . '/' . self::FILE . '.lock', 'c');
        if ($lock === false || !flock($lock, LOCK_EX)) {
            throw new RuntimeException('cannot lock the root registry');
        }
        try {
            $roots = $this->all();
            if (($roots[$anchor] ?? null) === $root) {
                return;
            }
            $roots[$anchor] = $root;
            ksort($roots);
            $file = $dir . '/' . self::FILE;
            $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
            if (file_put_contents($tmp, json_encode($roots, JSON_THROW_ON_ERROR)) === false
                || !rename($tmp, $file)) {
                @unlink($tmp);
                throw new RuntimeException("cannot write $file");
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * @return array<string, string> the roots by anchor
     */
    public function all(): array
    {
        $file = rtrim($this->cacheDir, '/') . '/' . self::FILE;
        $json = is_file($file) ? @file_get_contents($file) : false;
        $data = $json === false ? null : json_decode($json, true);
        if (!is_array($data)) {
            return [];
        }
        return array_filter(
            $data,
            static fn($root, $anchor) => is_string($root) && is_string($anchor),
            ARRAY_FILTER_USE_BOTH,
        );
    }
}
