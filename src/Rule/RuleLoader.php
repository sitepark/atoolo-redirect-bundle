<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Rule;

use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Loads the redirect files `<dir>/*.php` (without sub directories). Each file
 * returns a list of arrays with the keys `source`, `type`, `target`,
 * `status` and optionally `group`. Invalid files and entries are logged and
 * skipped.
 */
class RuleLoader
{
    public function __construct(
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {}

    /**
     * @return list<RedirectRule>
     */
    public function loadDirectory(string $dir): array
    {
        $files = glob(rtrim($dir, '/') . '/*.php');
        if ($files === false) {
            return [];
        }
        sort($files);
        $rules = [];
        foreach ($files as $file) {
            array_push($rules, ...$this->loadFile($file));
        }
        return $rules;
    }

    /**
     * @return list<RedirectRule>
     */
    public function loadFile(string $file): array
    {
        if (!is_file($file)) {
            $this->logger->error('redirect file {file} does not exist', ['file' => $file]);
            return [];
        }
        try {
            $entries = (static fn(string $f): mixed => include $f)($file);
        } catch (\Throwable $t) {
            $this->logger->error(
                'redirect file {file} cannot be loaded: {message}',
                ['file' => $file, 'message' => $t->getMessage()],
            );
            return [];
        }
        if (!is_array($entries)) {
            $this->logger->error(
                'redirect file {file} does not return a list',
                ['file' => $file],
            );
            return [];
        }

        $rules = [];
        foreach ($entries as $index => $entry) {
            try {
                $rules[] = $this->createRule($entry);
            } catch (InvalidArgumentException $e) {
                $this->logger->warning(
                    'invalid redirect rule #{index} in {file}: {message}',
                    ['index' => $index, 'file' => $file, 'message' => $e->getMessage()],
                );
            }
        }
        return $rules;
    }

    private function createRule(mixed $entry): RedirectRule
    {
        if (!is_array($entry)) {
            throw new InvalidArgumentException('the entry is not an array');
        }
        foreach (['source', 'type', 'target', 'status'] as $key) {
            if (!isset($entry[$key]) || !(is_string($entry[$key]) || is_int($entry[$key]))) {
                throw new InvalidArgumentException("'$key' is missing");
            }
        }
        $group = $entry['group'] ?? '';
        return new RedirectRule(
            (string) $entry['source'],
            (string) $entry['type'],
            (string) $entry['target'],
            $entry['status'],
            is_string($group) ? $group : '',
        );
    }
}
