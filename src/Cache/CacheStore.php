<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Cache;

use RuntimeException;

/**
 * Stores the compiled matcher of a channel (or of a microsite of it) below
 * `<cacheDir>/<anchor>/[<micrositePath>/]`.
 *
 * Each version is a file of its own and a pointer file names the current one.
 * A version never changes, so a PHP opcache can keep it, while the CLI worker
 * that writes and the FPM process that reads do not share their opcache. The
 * pointer is written atomically.
 */
class CacheStore
{
    public const POINTER = 'current';

    private const VERSION = '/^matcher\.[0-9a-f]{12}\.php$/';

    public function __construct(
        private readonly string $cacheDir,
    ) {}

    public function directory(string $anchor, ?string $micrositePath = null): string
    {
        $dir = rtrim($this->cacheDir, '/') . '/' . self::segment($anchor);
        if ($micrositePath !== null && trim($micrositePath, '/') !== '') {
            $dir .= '/' . self::segment($micrositePath);
        }
        return $dir;
    }

    /**
     * Writes the compiled code as a new version and makes it the current one.
     *
     * @return string the file name of the version
     */
    public function write(string $dir, string $code): string
    {
        if (!is_dir($dir) && !mkdir($dir, 0o775, true) && !is_dir($dir)) {
            throw new RuntimeException("cannot create $dir");
        }
        $version = 'matcher.' . substr(sha1($code), 0, 12) . '.php';
        if (!is_file($dir . '/' . $version)) {
            $this->atomicWrite($dir . '/' . $version, $code);
        }
        if ($this->currentVersion($dir) !== $version) {
            $this->atomicWrite($dir . '/' . self::POINTER, $version);
        }
        return $version;
    }

    /**
     * @return string|null the file name of the current version
     */
    public function currentVersion(string $dir): ?string
    {
        $pointer = $dir . '/' . self::POINTER;
        $version = is_file($pointer) ? @file_get_contents($pointer) : false;
        if ($version === false || preg_match(self::VERSION, $version) !== 1) {
            return null;
        }
        return $version;
    }

    /**
     * @return array<mixed>|null the compiled routes, null without cache
     */
    public function load(string $dir): ?array
    {
        $version = $this->currentVersion($dir);
        if ($version === null || !is_file($dir . '/' . $version)) {
            return null;
        }
        $routes = include $dir . '/' . $version;
        return is_array($routes) ? $routes : null;
    }

    /**
     * Removes versions that are not the current one and older than the grace
     * period, so that a reader that has just read the old pointer still finds
     * its file.
     *
     * @return int the number of removed files
     */
    public function cleanup(string $dir, int $graceSeconds): int
    {
        $current = $this->currentVersion($dir);
        $removed = 0;
        foreach (glob($dir . '/matcher.*') ?: [] as $file) {
            if (basename($file) === $current) {
                continue;
            }
            $mtime = @filemtime($file);
            if ($mtime !== false && $mtime > time() - $graceSeconds) {
                continue;
            }
            if (@unlink($file)) {
                $removed++;
            }
        }
        return $removed;
    }

    private function atomicWrite(string $file, string $content): void
    {
        $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (file_put_contents($tmp, $content) === false || !rename($tmp, $file)) {
            @unlink($tmp);
            throw new RuntimeException("cannot write $file");
        }
    }

    private static function segment(string $path): string
    {
        $parts = array_filter(
            explode('/', $path),
            static fn(string $p) => $p !== '' && $p !== '.' && $p !== '..',
        );
        return implode('/', $parts);
    }
}
