<?php

declare(strict_types=1);

// Usage: php bin/benchmark.php [count ...]   (default: 1000 10000)

use Atoolo\Redirect\Compiler\RuleCompiler;
use Atoolo\Redirect\Rule\RedirectRule;
use Symfony\Component\Routing\Matcher\CompiledUrlMatcher;
use Symfony\Component\Routing\RequestContext;

require __DIR__ . '/../vendor/autoload.php';

$counts = array_map('intval', array_slice($argv, 1)) ?: [1000, 10000];
foreach ($counts as $count) {
    $rules = [];
    for ($i = 0; $i < $count; $i++) {
        $rules[] = $i % 10 === 0
            ? new RedirectRule("/alt$i", 'prefix', "/neu$i/{rest}", 301)
            : new RedirectRule("/kurz$i", 'exact', "/seite/$i.html", 'alias');
    }

    $start = hrtime(true);
    $code = (new RuleCompiler())->compile($rules);
    $compile = (hrtime(true) - $start) / 1e6;

    $file = tempnam(sys_get_temp_dir(), 'bench');
    file_put_contents($file, $code);
    $matcher = new CompiledUrlMatcher(include $file, new RequestContext());

    $paths = ['/kurz' . ($count - 1), '/alt0/a/b', '/nothing/here'];
    $n = 20000;
    $start = hrtime(true);
    for ($i = 0; $i < $n; $i++) {
        foreach ($paths as $path) {
            try {
                $matcher->match($path);
            } catch (\Symfony\Component\Routing\Exception\ResourceNotFoundException) {
            }
        }
    }
    $perMatch = (hrtime(true) - $start) / 1e3 / ($n * count($paths));

    printf(
        "%6d rules: compile %7.1f ms, file %5.2f MB, match %.2f us\n",
        $count,
        $compile,
        filesize($file) / 1048576,
        $perMatch,
    );
    unlink($file);
}
