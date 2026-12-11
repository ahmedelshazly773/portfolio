<?php
// Shared helpers for the portfolio reviews API. Data lives outside the web root.
const RV_DIR = '/var/lib/portfolio-reviews';

function rv_json(array $d, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($d, JSON_UNESCAPED_UNICODE);
    exit;
}
function rv_load(string $n): array {
    $f = RV_DIR . "/$n.json";
    if (!is_file($f)) return [];
    $j = json_decode((string) file_get_contents($f), true);
    return is_array($j) ? $j : [];
}
function rv_save(string $n, array $d): void {
    $f = RV_DIR . "/$n.json";
    $t = $f . '.tmp';
    if (file_put_contents($t, json_encode(array_values($d), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) === false) {
        rv_json(['ok' => false, 'error' => 'storage'], 500);
    }
    rename($t, $f);
}
function rv_with_lock(callable $fn) {
    $l = @fopen(RV_DIR . '/.lock', 'c');
    if (!$l || !flock($l, LOCK_EX)) rv_json(['ok' => false, 'error' => 'storage'], 503);
    try { return $fn(); } finally { flock($l, LOCK_UN); fclose($l); }
}
function rv_salt(): string {
    $f = RV_DIR . '/.salt';
    if (!is_file($f)) { file_put_contents($f, bin2hex(random_bytes(32))); @chmod($f, 0600); }
    return trim((string) file_get_contents($f));
}
function rv_clean($s, int $max, bool $multiline = false): string {
    $s = is_string($s) ? $s : '';
    if (!mb_check_encoding($s, 'UTF-8')) return '';
    $s = str_replace(["\r\n", "\r"], "\n", $s);
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
    if (!$multiline) $s = str_replace("\n", ' ', $s);
    $s = preg_replace('/[ \t]+/u', ' ', $s) ?? '';
    $s = preg_replace('/\n{3,}/u', "\n\n", $s) ?? '';
    return mb_substr(trim($s), 0, $max);
}
function rv_public(array $r): array {
    return ['name' => $r['name'] ?? '', 'title' => $r['title'] ?? '', 'org' => $r['org'] ?? '',
            'stars' => (int) ($r['stars'] ?? 0), 'comment' => $r['comment'] ?? '', 'date' => date('Y-m', (int) ($r['ts'] ?? 0))];
}
