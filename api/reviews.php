<?php
require __DIR__ . '/_lib.php';

$a = rv_load('approved');
usort($a, fn($x, $y) => ($y['ts'] ?? 0) <=> ($x['ts'] ?? 0));
$pub = array_map('rv_public', $a);
$n = count($pub);
$avg = $n ? round(array_sum(array_column($pub, 'stars')) / $n, 1) : 0;
rv_json(['ok' => true, 'count' => $n, 'avg' => $avg, 'reviews' => $pub]);
