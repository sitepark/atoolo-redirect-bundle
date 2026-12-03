<?php

declare(strict_types=1);

namespace Atoolo\Redirect\Rule;

use InvalidArgumentException;

/**
 * One entry of the redirect rule file `configs/redirect-rules.php`.
 *
 * `exact` matches one path. `prefix` matches the path itself and everything
 * below it; a `{rest}` in the target is replaced by the remaining path.
 * A rule without status (`alias`) is an internal forward to the target, any
 * other status is the HTTP status of an external redirect.
 */
final class RedirectRule
{
    public const TYPE_EXACT = 'exact';
    public const TYPE_PREFIX = 'prefix';
    public const STATUS_ALIAS = 'alias';

    /** @var list<int> */
    public const REDIRECT_STATUS = [301, 302, 307, 308];

    /** The source, lower case, with a leading and without a trailing slash. */
    public readonly string $source;

    /** The HTTP status, null for an alias. */
    public readonly ?int $status;

    /**
     * @throws InvalidArgumentException
     */
    public function __construct(
        string $source,
        public readonly string $type,
        public readonly string $target,
        int|string $status,
        public readonly string $group = '',
    ) {
        if (!in_array($type, [self::TYPE_EXACT, self::TYPE_PREFIX], true)) {
            throw new InvalidArgumentException("unknown type '$type'");
        }
        $normalized = self::normalizePath($source);
        if ($normalized === '/' && $type === self::TYPE_PREFIX) {
            throw new InvalidArgumentException('a prefix rule needs a path');
        }
        if ($target === '') {
            throw new InvalidArgumentException('the target is empty');
        }
        if ($status === self::STATUS_ALIAS) {
            $this->status = null;
        } elseif (in_array((int) $status, self::REDIRECT_STATUS, true)) {
            $this->status = (int) $status;
        } else {
            throw new InvalidArgumentException("unknown status '$status'");
        }
        $this->source = $normalized;
    }

    public function isAlias(): bool
    {
        return $this->status === null;
    }

    /**
     * Lower case, leading slash, no trailing slash (except for the root).
     */
    public static function normalizePath(string $path): string
    {
        $path = mb_strtolower(trim($path));
        $path = '/' . trim($path, '/');
        return $path;
    }
}
