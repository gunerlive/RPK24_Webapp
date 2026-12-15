<?php
declare(strict_types=1);
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; img-src 'self' data:; base-uri 'none'; frame-ancestors 'none'; form-action 'none'");
header('Referrer-Policy: no-referrer');
$meta = json_decode((string) @file_get_contents(__DIR__ . '/release.json'), true);
$release = is_array($meta) ? ($meta['sha'] ?? '') : '';
if (!is_string($release) || !preg_match('/\A[a-f0-9]{40}\z/', $release)) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Release metadata unavailable.';
    exit;
}
if (isset($_GET['health']) && $_GET['health'] === '1') {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['status' => 'ok', 'sha' => $release, 'app' => 'Auto_Web']);
    exit;
}
header('Content-Type: text/html; charset=UTF-8');
function esc(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$asset = '/Auto_Web/releases/' . $release . '/assets/';
$repo = 'https://github.com/gunerlive/RPK24_Webapp';
?>
<!doctype html>
<html lang="th">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Auto_Web | AI Development Studio</title>
<link rel="stylesheet" href="<?= esc($asset) ?>app.css">
<script defer src="<?= esc($asset) ?>app.js"></script></head>
<body>
<header class="nav"><a class="brand" href="/Auto_Web/"><span class="logo">AW</span><span>Auto_Web<small>RPK24 Development Studio</small></span></a><span class="pill"><i></i> STAGING</span></header>
<main>
<section class="hero"><p class="eyebrow">AI-ASSISTED DEVELOPMENT · GITHUB CI/CD</p><h1>พื้นที่พัฒนาเว็บไซต์<br><span>ด้วย AI และ GitHub</span></h1><p class="lead">พัฒนาโค้ด ตรวจสอบ และเผยแพร่เวอร์ชันใหม่สู่ Hosting ผ่านช่องทาง FTPS ที่เข้ารหัส โดยแยกจากเว็บไซต์เดิม</p><div class="buttons"><a class="primary" href="<?= esc($repo) ?>/tree/main/Auto_Web">เปิด Source Code <b>↗</b></a><a class="secondary" href="<?= esc($repo) ?>/actions/workflows/auto-web.yml">GitHub Actions ↗</a></div></section>
<section class="metrics" aria-label="ข้อมูลเวอร์ชัน">
<article><p class="label">CURRENT RELEASE</p><h2><?= esc(substr($release,0,12)) ?></h2><p>Commit ของโค้ดที่หน้านี้กำลังแสดง</p><a href="<?= esc($repo) ?>/commit/<?= esc($release) ?>">ดู Commit ↗</a></article>
<article><p class="label">APP HEALTH</p><h2 id="health-status">กำลังตรวจสอบ</h2><p id="health-detail" role="status">ตรวจสอบหน้าเว็บผ่าน HTTPS</p><button id="health-button" type="button">ตรวจสอบอีกครั้ง</button></article>
<article><p class="label">DEPLOY TARGET</p><h2>/Auto_Web/</h2><p>พื้นที่เว็บไซต์ทดสอบที่แยกจากเว็บไซต์หลัก</p><span class="tag">FTPS · RELEASES</span></article>
</section>
<section class="section"><div class="heading"><p class="eyebrow">DEVELOPMENT PIPELINE</p><h2>จากคำสั่งสู่เว็บไซต์</h2><p>Workflow สำหรับพัฒนา ทดสอบ และส่งมอบโค้ด</p></div>
<div class="steps">
<article><span>01</span><h3>AI Development</h3><p>แจ้งความต้องการกับ ChatGPT เพื่อพัฒนาไฟล์ในโฟลเดอร์ Auto_Web</p></article>
<article><span>02</span><h3>Validate</h3><p>ตรวจ PHP syntax, Python tests, manifest และความพร้อมของโครงการ</p></article>
<article><span>03</span><h3>Release</h3><p>ส่งไฟล์ไปยังโฟลเดอร์เวอร์ชันใหม่และตรวจสอบความถูกต้องก่อนเปิดใช้งาน</p></article>
<article><span>04</span><h3>Activate / Rollback</h3><p>สลับเวอร์ชันหลังตรวจ HTTPS และย้อนกลับ release เดิมผ่าน GitHub Actions</p></article></div></section>
<section class="section workspace"><div><p class="eyebrow">WORKSPACE</p><h2>จัดการโครงการจาก GitHub</h2><p>หน้าเว็บนี้แสดงเวอร์ชันและสถานะการตอบสนองเท่านั้น การเขียนโค้ดและ Deploy ต้องผ่านบัญชี GitHub ที่ได้รับอนุญาต ไม่รับรหัสผ่านหรือ API Key ผ่านเว็บไซต์</p></div><div class="links"><a href="<?= esc($repo) ?>/blob/main/Auto_Web/README.md">คู่มือเริ่มต้นและ Rollback <span>↗</span></a><a href="<?= esc($repo) ?>/actions/workflows/auto-web.yml">ตรวจสอบ Workflow และ Logs <span>↗</span></a><a href="<?= esc($repo) ?>/commits/main/Auto_Web/">ประวัติการพัฒนา <span>↗</span></a></div></section>
</main>
<footer><span>Auto_Web · RPK24 AI Development</span><span>Release <?= esc(substr($release,0,12)) ?> · Staging</span></footer>
</body></html>
