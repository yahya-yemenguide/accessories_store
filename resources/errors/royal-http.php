<?php
// Standalone PHP theme. Loaded only by the Laravel exception responder.
if (!isset($code) || !in_array($code, [403, 404, 500], true)) {
    return;
}
[$icon, $heading, $description] = match ($code) {
    403 => ['shield-lock', 'لا تملك صلاحية الوصول', 'هذه الصفحة غير متاحة لحسابك. يمكنك العودة إلى الرئيسية.'],
    404 => ['search', 'الصفحة غير موجودة', 'ربما تغير رابط الصفحة أو لم تعد متاحة.'],
    500 => ['exclamation-circle', 'حدث خطأ غير متوقع', 'تعذر إكمال العملية حاليًا. يرجى المحاولة مرة أخرى لاحقًا.'],
};
$identity = \App\Services\Shared\System\StoreIdentity::current();
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light dark"><meta name="robots" content="noindex"><title><?= $escape($code) ?> | <?= $escape($identity['name']) ?></title>
<link rel="stylesheet" href="<?= $escape(asset('assets/fonts/fonts.css')) ?>"><link rel="stylesheet" href="<?= $escape(asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;min-height:100dvh;display:grid;place-items:center;padding:20px;background:radial-gradient(ellipse at top,#fffaf0,#e7d2ac);color:#55331f;font-family:Tajawal,Arial,sans-serif}.er{width:min(100%,520px);padding:35px 24px;text-align:center;background:linear-gradient(145deg,#fffdf6,#f6e7cb);border:1px solid #c99c56;border-radius:24px;box-shadow:0 15px 45px #79502730,inset 0 0 0 5px #e7ca9640}.er img{width:72px;height:72px;object-fit:contain}.er-icon{width:76px;height:76px;margin:12px auto;display:grid;place-items:center;background:radial-gradient(circle at 30% 20%,#b84d65,#781c35 60%,#481020);border:3px solid #e8c384;border-radius:50%;color:#ffe5a8;font-size:32px;box-shadow:0 4px 0 #a16b2c}.er-code{font-size:clamp(54px,13vw,84px);font-weight:900;color:#9b682e;line-height:1.1;margin:8px}.er h1{font-size:23px;margin:12px 0}.er p{line-height:1.8;font-size:15px}.er a{display:inline-flex;align-items:center;justify-content:center;gap:8px;text-decoration:none;background:linear-gradient(145deg,#ffe9ad,#c78f43);color:#4b2a17;border:1px solid #b58340;border-radius:12px;padding:12px 22px;font-weight:bold;margin-top:12px;min-height:44px}.er a:focus-visible{outline:3px solid #9f263f;outline-offset:4px}.er-rule{color:#c49755;letter-spacing:4px}.er h1,.er p{overflow-wrap:anywhere}@media(prefers-color-scheme:dark){body{background:#211611;color:#fbe4b5}.er{background:linear-gradient(145deg,#402c21,#2e201a);border-color:#9b7544}.er-code{color:#edc17b}}@media(max-width:400px){.er{padding:24px 16px}}
</style></head><body><main class="er" data-dk-royal-error="direct-v1"><img src="<?= $escape($identity['mark']) ?>" alt="<?= $escape($identity['name']) ?>"><div class="er-icon"><i class="bi bi-<?= $escape($icon) ?>" aria-hidden="true"></i></div><div class="er-code"><?= $escape($code) ?></div><div class="er-rule" aria-hidden="true">✧ ── ✦ ── ✧</div><h1><?= $escape($heading) ?></h1><p><?= $escape($description) ?></p><a href="<?= $escape(url('/')) ?>">العودة إلى الرئيسية <i class="bi bi-arrow-left" aria-hidden="true"></i></a></main></body></html>
