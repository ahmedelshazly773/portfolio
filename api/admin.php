<?php
// Moderation page. Access is restricted by nginx basic auth (see setup/reviews.conf).
require __DIR__ . '/_lib.php';

$user = $_SERVER['REMOTE_USER'] ?? '';
if ($user === '') { http_response_code(403); exit('Forbidden'); }
$token = hash_hmac('sha256', 'admin|' . date('Y-m-d') . '|' . $user, rv_salt());
$msg = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!hash_equals($token, (string) ($_POST['t'] ?? ''))) { http_response_code(400); exit('Bad token'); }
    $id = preg_replace('/[^a-f0-9]/', '', (string) ($_POST['id'] ?? ''));
    $act = (string) ($_POST['act'] ?? '');
    rv_with_lock(function () use ($id, $act, &$msg) {
        $p = rv_load('pending'); $a = rv_load('approved');
        $take = function (array &$list) use ($id) {
            foreach ($list as $i => $r) if (($r['id'] ?? '') === $id) { unset($list[$i]); return $r; }
            return null;
        };
        if ($act === 'approve' && ($r = $take($p))) { unset($r['ip']); $a[] = $r; $msg = 'تم اعتماد التقييم ونشره.'; }
        elseif ($act === 'reject' && $take($p)) { $msg = 'تم حذف التقييم المعلّق.'; }
        elseif ($act === 'unpublish' && ($r = $take($a))) { $msg = 'تم حذف التقييم المنشور.'; }
        else { $msg = 'لم يُعثر على التقييم.'; return; }
        rv_save('pending', $p); rv_save('approved', $a);
    });
}
$p = rv_load('pending'); $a = rv_load('approved');
$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'");
$card = function (array $r, array $btns) use ($h, $token) {
    $o = '<article><header><b>' . $h($r['name'] ?? '') . '</b> <span>' . $h($r['title'] ?? '') . (($r['org'] ?? '') !== '' ? ' · ' . $h($r['org']) : '') . '</span>'
       . '<em>' . str_repeat('★', (int) ($r['stars'] ?? 0)) . str_repeat('☆', 5 - (int) ($r['stars'] ?? 0)) . ' · ' . $h(date('Y-m-d H:i', (int) ($r['ts'] ?? 0))) . '</em></header>'
       . '<p>' . nl2br($h($r['comment'] ?? '')) . '</p><footer>';
    foreach ($btns as [$act, $label, $cls]) {
        $o .= '<form method="post"><input type="hidden" name="t" value="' . $h($token) . '"><input type="hidden" name="id" value="' . $h($r['id'] ?? '') . '">'
            . '<input type="hidden" name="act" value="' . $h($act) . '"><button class="' . $h($cls) . '">' . $h($label) . '</button></form>';
    }
    return $o . '</footer></article>';
};
?><!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>اعتماد التقييمات</title>
<style>body{font-family:system-ui,"Segoe UI",Tahoma,sans-serif;background:#F4F7F9;color:#1B2333;margin:0;padding:24px;line-height:1.8}main{max-width:760px;margin:auto}h1{font-size:22px}h2{font-size:17px;margin-top:32px;border-right:5px solid #2A9DB0;padding-right:10px}article{background:#fff;border:1px solid #D5DEE5;border-radius:6px;padding:14px 16px;margin:12px 0}header span{color:#5B6675;font-size:14px}header em{display:block;font-style:normal;color:#1B7F90;font-size:14px}p{margin:8px 0;white-space:normal;overflow-wrap:anywhere}footer{display:flex;gap:8px;flex-wrap:wrap}button{font:inherit;font-weight:700;padding:8px 18px;border-radius:6px;border:1px solid #1B2333;background:#1B2333;color:#fff;cursor:pointer;min-height:44px}button.g{background:#fff;color:#1B2333}.msg{background:#E3F4F7;border:1px solid #2A9DB0;padding:10px 14px;border-radius:6px}.e{color:#5B6675}</style></head><body><main>
<h1>اعتماد تقييمات البورتفوليو</h1>
<?php if ($msg !== '') echo '<p class="msg" role="status">' . $h($msg) . '</p>'; ?>
<h2>بانتظار الاعتماد (<?= count($p) ?>)</h2>
<?php if (!$p) echo '<p class="e">لا توجد تقييمات جديدة.</p>'; foreach (array_reverse($p) as $r) echo $card($r, [['approve', 'اعتماد ونشر', ''], ['reject', 'حذف', 'g']]); ?>
<h2>المنشورة (<?= count($a) ?>)</h2>
<?php if (!$a) echo '<p class="e">لا توجد تقييمات منشورة.</p>'; foreach (array_reverse($a) as $r) echo $card($r, [['unpublish', 'حذف من الموقع', 'g']]); ?>
</main></body></html>
