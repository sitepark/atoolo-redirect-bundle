<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Service;

/**
 * The target of a matched rule.
 */
final class RedirectMatch
{
    public function __construct(
        public readonly string $target,
        public readonly ?int $status,
        public readonly string $group = '',
    ) {}

    /** An alias is an internal forward, anything else an HTTP redirect. */
    public function isAlias(): bool
    {
        return $this->status === null;
    }
}
