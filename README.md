# Atoolo redirect bundle

Symfony bundle that resolves redirects, aliases and short URLs of a channel.
The rules are compiled into a Symfony `CompiledUrlMatcher`, so matching takes
a few microseconds whether there are 1,000 or 50,000 rules (see
`bin/benchmark.php`).

## Rule files

The CMS publishes rule files (publication type `CONFIG`) to
`<RESOURCE_ROOT>/configs/redirects/*.php`. Rules of a microsite live in
`configs/redirects/<micrositePath>/*.php`. Each file returns a list:

```php
<?php
return [
    ['source' => '/kurz', 'type' => 'exact', 'target' => '/seite/a.html', 'status' => 'alias', 'group' => 'campaign'],
    ['source' => '/alt', 'type' => 'prefix', 'target' => '/neu/{rest}', 'status' => 301],
];
```

| key      | meaning                                                                     |
|----------|-----------------------------------------------------------------------------|
| `source` | path of the request; compared case-insensitively, a trailing slash is ignored |
| `type`   | `exact`, or `prefix` (the path itself and everything below it)              |
| `target` | target path or URL; `{rest}` is replaced by the remaining path of a prefix  |
| `status` | `alias` (internal forward) or the redirect status 301, 302, 307, 308        |
| `group`  | optional, free text for the caller                                          |

The query string of the request is appended to the target of a redirect. The
first of two rules with the same source wins; the duplicate is logged.
Invalid entries are logged and skipped. The bundle does not check time
limits: the file only contains the currently valid rules.

## Cache

The compiled matcher is never built during a request. It is stored below
`var/redirects/<anchor>/[<micrositePath>/]` (parameter
`atoolo_redirect.cache_dir`) as an immutable version file plus a pointer file
`current`. Without a cache the matcher returns no result; it logs an error only
if rule files exist.

## Usage

```php
$match = $redirectMatcher->matchRequest($request); // ?RedirectMatch
// $match->target, $match->status (null = alias), $match->isAlias(), $match->group
```

The microsite is taken from the server variable `ATOOLO_MICROSITE_PATH`.
