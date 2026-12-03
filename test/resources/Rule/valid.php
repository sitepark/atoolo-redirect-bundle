<?php

return [
    ['source' => '/Kurz', 'type' => 'exact', 'target' => '/seite/a.html', 'status' => 'alias', 'group' => 'g1'],
    ['source' => '/alt/', 'type' => 'prefix', 'target' => '/neu/{rest}', 'status' => 301],
    ['source' => '/kaputt', 'type' => 'unknown', 'target' => '/x', 'status' => 301],
    'not an array',
];
