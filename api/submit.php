<?php
require __DIR__ . '/_lib.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') rv_json(['ok' => false, 'error' => 'method'], 405);
$o = $_SERVER['HTTP_ORIGIN'] ?? '';
$dev = PHP_SAPI === 'cli-server'; // local testing only
if ($o !== '' && !$dev && !preg_match('#^https://(www\.)?aelshazly\.com$#', $o)) rv_json(['ok' => false, 'error' => 'origin'], 403);

$raw = (string) file_get_contents('php://input', false, null, 0, 8192);
$in = json_decode($raw, true);
if (!is_array($in)) rv_json(['ok' => false, 'error' => 'bad'], 400);
if (!empty($in['website'])) rv_json(['ok' => true]); // honeypot: pretend success, store nothing

$name = rv_clean($in['name'] ?? '', 60);
$title = rv_clean($in['title'] ?? '', 80);
$org = rv_clean($in['org'] ?? '', 80);
$comment = rv_clean($in['comment'] ?? '', 600, true);
$stars = is_numeric($in['stars'] ?? null) ? (int) $in['stars'] : 0;

$err = [];
if (mb_strlen($name) < 2) $err[] = 'name';
if (mb_strlen($title) < 2) $err[] = 'title';
if ($stars < 1 || $stars > 5) $err[] = 'stars';
if (mb_strlen($comment) < 10) $err[] = 'comment';
if ($err) rv_json(['ok' => false, 'error' => 'fields', 'fields' => $err], 422);
if (preg_match('#https?://|www\.|<[a-z/!]#i', "$name $title $org $comment")) rv_json(['ok' => false, 'error' => 'links'], 422);

$ip = hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? '', rv_salt());
rv_with_lock(function () use ($name, $title, $org, $comment, $stars, $ip) {
    $p = rv_load('pending');
    if (count($p) >= 200) rv_json(['ok' => false, 'error' => 'limit'], 429);
    $since = time() - 86400; $n = 0;
    foreach ($p as $r) if (($r['ip'] ?? '') === $ip && ($r['ts'] ?? 0) > $since) $n++;
    if ($n >= 3) rv_json(['ok' => false, 'error' => 'limit'], 429);
    $p[] = ['id' => bin2hex(random_bytes(8)), 'ts' => time(), 'name' => $name, 'title' => $title, 'org' => $org,
            'stars' => $stars, 'comment' => $comment, 'ip' => $ip];
    rv_save('pending', $p);
});
rv_json(['ok' => true]);
