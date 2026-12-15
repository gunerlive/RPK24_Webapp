<?php
declare(strict_types=1);
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; connect-src 'self' https://api.github.com; img-src 'self' data:; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'none'");
header('Referrer-Policy: no-referrer');
$meta = json_decode((string) @file_get_contents(__DIR__ . '/release.json'), true);
$release = is_array($meta) ? ($meta['sha'] ?? '') : '';
if (!is_string($release) || !preg_match('/\A[a-f0-9]{40}\z/', $release)) {
    http_response_code(503); header('Content-Type: text/plain; charset=UTF-8'); echo 'Release metadata unavailable.'; exit;
}
if (isset($_GET['health']) && $_GET['health'] === '1') {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['status'=>'ok','sha'=>$release,'app'=>'Auto_Web']); exit;
}
header('Content-Type: text/html; charset=UTF-8');
function esc(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$asset = '/Auto_Web/releases/' . $release . '/assets/';
$repo = 'https://github.com/gunerlive/RPK24_Webapp';
$active = trim((string) @file_get_contents(dirname(__DIR__, 2) . '/current.txt'));
$releases = [];
foreach (glob(dirname(__DIR__) . '/*', GLOB_ONLYDIR) ?: [] as $folder) {
    $sha = basename($folder);
    if (!preg_match('/\A[a-f0-9]{40}\z/', $sha) || is_link($folder) || !is_file($folder.'/index.php') || !is_file($folder.'/manifest.json')) continue;
    $data = json_decode((string) @file_get_contents($folder.'/release.json'), true);
    if (!is_array($data) || ($data['sha'] ?? '') !== $sha) continue;
    $releases[] = ['sha'=>$sha,'time'=>(int) @filemtime($folder.'/manifest.json')];
}
usort($releases, static function($a,$b) use ($active) { return ($b['sha'] === $active ? 1 : 0) <=> ($a['sha'] === $active ? 1 : 0) ?: $b['time'] <=> $a['time']; });
$releases = array_slice($releases,0,100);
?>
<!doctype html>
<html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Auto_Web | Project Studio</title>
<link rel="stylesheet" href="<?=esc($asset)?>app.css"><script defer src="<?=esc($asset)?>core.js"></script><script defer src="<?=esc($asset)?>app.js"></script></head>
<body>
<a class="skip" href="#main">ข้ามไปยังเนื้อหา</a>
<div class="shell">
<aside class="sidebar">
<a class="brand" href="/Auto_Web/"><span class="logo">AW</span><span>Auto_Web<small>DEVELOPMENT STUDIO</small></span></a>
<p class="nav-label">WORKSPACE</p>
<nav aria-label="เมนูหลัก"><a href="#overview" class="nav-link">01 <span>ภาพรวม</span></a><a href="#projects" class="nav-link">02 <span>โครงการเว็บไซต์</span></a><a href="#tasks" class="nav-link">03 <span>รายการงาน / AI</span></a><a href="#activity" class="nav-link">04 <span>GitHub Actions</span></a><a href="#releases" class="nav-link">05 <span>เวอร์ชัน / Rollback</span></a><a href="#backup" class="nav-link">06 <span>สำรองรายการโครงการ</span></a></nav>
<div class="side-bottom"><span class="badge">● STAGING</span><p>พื้นที่ส่วนตัวในเบราว์เซอร์<br>ไม่เก็บ Secrets หรือข้อมูลนักเรียน</p><a href="<?=esc($repo)?>/blob/main/Auto_Web/README.md">คู่มือการใช้งาน ↗</a></div>
</aside>
<main id="main">
<header class="top"><div><p class="eyebrow">RPK24 / PROJECT MANAGEMENT</p><h1>Developer workspace<span class="dot">.</span></h1><p class="muted">จัดการโครงการเว็บไซต์และติดตามการพัฒนาด้วย AI + GitHub</p></div><div class="top-actions"><a class="btn" href="<?=esc($repo)?>/actions/workflows/auto-web.yml" target="_blank" rel="noopener noreferrer">GitHub Actions ↗</a><button class="btn primary" id="add-project" type="button">+ สร้างโครงการ</button></div></header>
<div id="notice" class="notice" role="status" aria-live="polite" hidden></div><noscript><p class="notice">เปิด JavaScript เพื่อจัดการโครงการในเบราว์เซอร์</p></noscript>
<section id="overview" class="section">
<div class="section-head"><div><p class="eyebrow">01 / OVERVIEW</p><h2>ภาพรวมการพัฒนา</h2></div><span class="muted small">Release <?=esc(substr($release,0,12))?></span></div>
<div class="metrics"><article><p>โครงการทั้งหมด</p><strong id="total">—</strong><small>รายการใน Workspace</small></article><article><p>กำลังพัฒนา / ทดสอบ</p><strong id="ongoing">—</strong><small>โครงการที่กำลังดำเนินการ</small></article><article><p>ความคืบหน้างาน</p><strong id="progress">—</strong><small id="progress-detail">งานที่เสร็จแล้ว</small></article><article><p>Auto_Web Health</p><strong id="health-status">Checking</strong><small id="health-detail">ตรวจสอบ HTTPS</small><button class="link-button" id="health-button" type="button">ตรวจสอบใหม่</button></article></div></section>
<section id="projects" class="section panel">
<div class="section-head"><div><p class="eyebrow">02 / PROJECTS</p><h2>โครงการเว็บไซต์</h2><p class="muted small">รายการเริ่มต้นจาก Repo ที่มีอยู่ สามารถเพิ่มโครงการอื่นได้</p></div><div class="filters"><label><span class="sr-only">ค้นหา</span><input id="search" type="search" placeholder="ค้นหาชื่อ / Repository"></label><label><span class="sr-only">สถานะ</span><select id="filter"><option value="all">ทุกสถานะ</option><option value="planned">วางแผน</option><option value="developing">กำลังพัฒนา</option><option value="testing">ทดสอบ</option><option value="live">ใช้งานแล้ว</option><option value="paused">พักโครงการ</option></select></label></div></div>
<div id="project-list" class="project-grid"></div>
</section>
<section id="tasks" class="section panel">
<div class="section-head"><div><p class="eyebrow">03 / TASKS & AI</p><h2 id="task-title">รายการงานของโครงการ</h2><p id="task-subtitle" class="muted small">เลือกโครงการเพื่อจัดการงาน</p></div><label><span class="sr-only">เลือกโครงการ</span><select id="task-project"></select></label></div>
<div class="split"><div><div class="progress-track" role="progressbar" id="task-progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="ความคืบหน้า"><progress id="task-meter" max="100" value="0"></progress></div><p id="task-count" class="muted small"></p><form id="task-form" class="inline-form"><label class="grow"><span class="sr-only">งานใหม่</span><input id="task-input" placeholder="เพิ่มงานที่ต้องพัฒนา..." maxlength="240" required></label><button class="btn primary">+ เพิ่มงาน</button></form><div id="task-list"></div></div>
<div class="ai-box"><p class="eyebrow">AI WORKSPACE</p><h3>สร้างคำสั่งสำหรับ ChatGPT</h3><label for="ai-request">รายละเอียดงานที่ต้องการให้ AI ทำ</label><textarea id="ai-request" rows="4" maxlength="1500" placeholder="เช่น ปรับหน้าจอมือถือและเพิ่มการค้นหา"></textarea><button class="btn" id="generate" type="button">สร้างคำสั่งจากโครงการ</button><label for="ai-output">Prompt ที่พร้อมนำไปใช้</label><textarea id="ai-output" rows="7" readonly></textarea><div class="actions"><button class="btn primary" id="copy-prompt" type="button">คัดลอกคำสั่ง</button><a class="btn" href="https://chatgpt.com/" target="_blank" rel="noopener noreferrer">เปิด ChatGPT ↗</a></div><p class="muted small">ไม่ส่งคำสั่งอัตโนมัติ ไม่ใส่ API Key และไม่เรียกใช้ AI จาก Hosting</p></div></div></section>
<section id="activity" class="section panel">
<div class="section-head"><div><p class="eyebrow">04 / GITHUB ACTIVITY</p><h2>สถานะ Workflow</h2><p class="muted small">อ่านจาก GitHub Public API เมื่อกดดึงข้อมูล ไม่ใช้ Token</p></div><button type="button" class="btn primary" id="refresh-runs">↻ ดึงสถานะ</button></div>
<p id="runs-info" class="muted">เลือกโครงการแล้วกดดึงสถานะเพื่อดู Workflow ล่าสุด</p><div id="runs-list"></div></section>
<section id="releases" class="section panel">
<div class="section-head"><div><p class="eyebrow">05 / RELEASES</p><h2>เวอร์ชัน Auto_Web บน Hosting</h2><p class="muted small">รายการจาก metadata บนเซิร์ฟเวอร์ ไม่ใช่ประวัติการ Activate ทั้งหมด</p></div><a class="btn" href="<?=esc($repo)?>/actions/workflows/auto-web.yml" target="_blank" rel="noopener noreferrer">เปิด Workflow ↗</a></div>
<div class="release-list"><?php foreach ($releases as $item): ?><div class="release-row"><div><strong class="mono"><?=esc(substr($item['sha'],0,12))?></strong> <span class="badge <?=$item['sha']===$active?'live':''?>"><?=$item['sha']===$active?'Active':'Stored'?></span><small class="muted"><?=esc(gmdate('Y-m-d H:i', $item['time']))?> UTC</small></div><div class="actions"><a class="btn small" href="<?=esc($repo)?>/commit/<?=esc($item['sha'])?>" target="_blank" rel="noopener noreferrer">Commit ↗</a><button class="btn small copy-sha" type="button" data-sha="<?=esc($item['sha'])?>">คัดลอก SHA</button></div></div><?php endforeach; ?><?php if (!$releases): ?><p class="muted">ยังไม่มี metadata ของ release</p><?php endif; ?></div>
<p class="muted small">Rollback: เปิด GitHub Actions → Run workflow → main → rollback → วาง SHA เต็มของเวอร์ชันที่ต้องการ ระบบจะตรวจสอบความถูกต้องก่อนสลับเวอร์ชัน</p></section>
<section id="backup" class="section panel"><div class="section-head"><div><p class="eyebrow">06 / LOCAL BACKUP</p><h2>สำรองข้อมูล Workspace</h2><p class="muted">ส่งออกโครงการและงานเป็น JSON เพื่อย้ายเครื่องหรือนำกลับมาใช้ใหม่ ข้อมูลไม่ถูกส่งไป Hosting</p></div><div class="actions"><button class="btn" id="export" type="button">ส่งออก JSON</button><button class="btn" id="import" type="button">นำเข้า JSON</button><input id="import-file" type="file" accept="application/json,.json" hidden></div></div><p class="muted small">ข้อมูลเก็บใน localStorage ของเบราว์เซอร์นี้ อาจหายเมื่อล้างข้อมูลเว็บไซต์ ไม่ใช่บัญชีผู้ใช้หรือฐานข้อมูลร่วม โปรดอย่าใส่รหัสผ่านหรือข้อมูลส่วนบุคคลในรายการงาน</p></section>
<footer>Auto_Web V2.0 · Staging only · <a href="<?=esc($repo)?>/tree/main/Auto_Web">Source Code ↗</a></footer>
</main></div>
<dialog id="project-dialog"><form id="project-form"><div class="section-head"><h2 id="dialog-title">สร้างโครงการ</h2><button class="btn" id="close-dialog" type="button" aria-label="ปิด">×</button></div><input id="project-id" type="hidden"><label>ชื่อโครงการ<input id="project-name" maxlength="100" required placeholder="เช่น ระบบเช็คชื่อนักเรียน"></label><label>GitHub Repository (owner/name)<input id="project-repo" maxlength="150" placeholder="gunerlive/example"></label><label>URL เว็บไซต์ทดสอบ (HTTPS)<input id="project-url" type="url" maxlength="300" placeholder="https://example.com/"></label><label>สถานะ<select id="project-status"><option value="planned">วางแผน</option><option value="developing">กำลังพัฒนา</option><option value="testing">ทดสอบ</option><option value="live">ใช้งานแล้ว</option><option value="paused">พักโครงการ</option></select></label><label>รายละเอียด<textarea id="project-description" maxlength="500" rows="3"></textarea></label><p class="muted small">ไม่ต้องใส่ข้อมูลลับหรือ credentials</p><div class="actions"><button class="btn primary" type="submit">บันทึกโครงการ</button><button class="btn" id="cancel-dialog" type="button">ยกเลิก</button></div></form></dialog>
</body></html>
