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
require __DIR__ . '/version-history.php';
$legacy = aw_legacy_versions();
$releases = [];
foreach (glob(dirname(__DIR__) . '/*', GLOB_ONLYDIR) ?: [] as $folder) {
    $sha = basename($folder);
    if (!preg_match('/\A[a-f0-9]{40}\z/', $sha) || is_link($folder) || !is_file($folder.'/index.php') || !is_file($folder.'/manifest.json')) continue;
    $data = json_decode((string) @file_get_contents($folder.'/release.json'), true);
    if (!is_array($data) || ($data['sha'] ?? '') !== $sha) continue;
    $info = aw_version_info($data, $legacy[$sha] ?? []);
    $releases[] = ['sha'=>$sha,'time'=>(int) @filemtime($folder.'/manifest.json'),'info'=>$info];
}
usort($releases, static function($a,$b) use ($active) { return ($b['sha'] === $active ? 1 : 0) <=> ($a['sha'] === $active ? 1 : 0) ?: $b['time'] <=> $a['time']; });
$releases = array_slice($releases,0,100);
$eventRows = aw_activation_events(dirname(__DIR__, 2), $legacy);
$versionMap = [];
foreach ($releases as $item) $versionMap[$item['sha']] = $item['info']['version'];
foreach ($legacy as $sha => $info) if (!isset($versionMap[$sha])) $versionMap[$sha] = $info['version'];
$activeVersion = $versionMap[$active] ?? 'ไม่ระบุ';
$currentInfo = aw_version_info($meta, $legacy[$release] ?? []);
$navItems = [
    'overview'=>['ภาพรวม','Overview','grid'],
    'projects'=>['โครงการเว็บไซต์','Projects','folder'],
    'tasks'=>['รายการงาน / AI','Tasks & AI','checklist'],
    'activity'=>['GitHub Actions','CI / CD','workflow'],
    'releases'=>['เวอร์ชัน / Rollback','Releases','layers'],
    'backup'=>['สำรองข้อมูล','Workspace backup','database']
];
function aw_icon(string $name): string {
    $paths = [
        'grid'=>'<rect x="3" y="3" width="7" height="7" rx="1.3"/><rect x="14" y="3" width="7" height="7" rx="1.3"/><rect x="3" y="14" width="7" height="7" rx="1.3"/><rect x="14" y="14" width="7" height="7" rx="1.3"/>',
        'folder'=>'<path d="M3 7V5a2 2 0 0 1 2-2h4l3 3h7a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/><path d="m10 11-3 3 3 3m4-6 3 3-3 3"/>',
        'checklist'=>'<rect x="4" y="3" width="16" height="18" rx="2"/><path d="m7 9 1 1 2-2m3 1h4m-10 6 1 1 2-2m3 1h4"/>',
        'workflow'=>'<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><path d="M6.5 10v7.5H14M10 6.5h7.5V14"/>',
        'layers'=>'<path d="m12 3 10 5-10 5L2 8Zm-10 9 10 5 10-5M2 16l10 5 10-5"/>',
        'database'=>'<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v7c0 4 16 4 16 0V5M4 12v7c0 4 16 4 16 0v-7"/>',
        'code'=>'<path d="m8 6-6 6 6 6m8-12 6 6-6 6m-3-14-2 16"/>',
        'activity'=>'<path d="M2 12h4l3-8 5 16 3-8h5"/>',
        'plus'=>'<path d="M12 5v14M5 12h14"/>',
        'arrow'=>'<path d="M5 12h14m-6-6 6 6-6 6"/>',
        'external'=>'<path d="M14 3h7v7m0-7-9 9m6 1v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
        'menu'=>'<path d="M3 6h18M3 12h18M3 18h18"/>',
        'sun'=>'<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l2 2m10 10 2 2M19 5l-2 2M7 17l-2 2"/>',
        'moon'=>'<path d="M20.5 15A9 9 0 0 1 9 3.5 9 9 0 1 0 20.5 15Z"/>',
        'shield'=>'<path d="m12 2 8 3v7c0 5-8 10-8 10S4 17 4 12V5Z"/><path d="m8 12 3 3 5-6"/>',
        'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'list'=>'<path d="M9 5h12M9 12h12M9 19h12M3 5h1M3 12h1M3 19h1"/>',
    ];
    return '<svg class="ui-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name]??$paths['grid']).'</svg>';
}
?>
<!doctype html>
<html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Auto_Web | Project Studio</title>
<link rel="stylesheet" href="<?=esc($asset)?>app.css"><script defer src="<?=esc($asset)?>core.js"></script><script defer src="<?=esc($asset)?>app.js"></script><script defer src="<?=esc($asset)?>history.js"></script><script defer src="<?=esc($asset)?>ui.js"></script></head>
<body>
<a class="skip" href="#main">ข้ามไปยังเนื้อหา</a>
<div class="shell">
<aside class="sidebar" id="sidebar">
<div class="brand-row"><a class="brand" href="/Auto_Web/"><span class="logo"><?=aw_icon('code')?></span><span>Auto<span class="brand-accent">_</span>Web<small>DEVELOPER CONSOLE</small></span></a><button class="icon-button mobile-menu" id="mobile-menu" type="button" aria-expanded="false" aria-controls="main-nav" aria-label="เปิดเมนู"><?=aw_icon('menu')?></button></div>
<div class="workspace-label"><span class="workspace-avatar">R</span><div><strong>RPK24 Workspace</strong><small>Personal workspace</small></div><span class="environment-dot" title="Staging"></span></div>
<p class="nav-label">WORKSPACE</p>
<nav id="main-nav" aria-label="เมนูหลัก"><?php foreach ($navItems as $id=>$nav): ?><a href="#<?=esc($id)?>" class="nav-link" data-route="<?=esc($id)?>"><?=aw_icon($nav[2])?><span><?=esc($nav[0])?></span><?php if($id==='projects'): ?><span class="nav-count" id="nav-project-count">—</span><?php endif; ?></a><?php endforeach; ?></nav>
<div class="side-bottom"><div class="environment-card"><span class="environment-title"><?=aw_icon('shield')?> STAGING ENVIRONMENT</span><strong>gpt.kruguner.com</strong><p>FTPS · GitHub Actions<br>แยกจากเว็บไซต์จริง</p></div><a class="side-link" href="<?=esc($repo)?>/blob/main/Auto_Web/README.md" target="_blank" rel="noopener noreferrer">คู่มือการใช้งาน <?=aw_icon('external')?></a><small>Auto_Web V<?=esc($currentInfo['version'])?></small></div>
</aside>
<main id="main">
<header class="topbar"><div class="breadcrumb"><span>Workspace</span><span class="crumb-divider">/</span><strong id="route-title">ภาพรวม</strong></div><div class="topbar-actions"><span class="environment-pill"><i></i> Staging</span><button class="icon-button theme-button" id="theme-toggle" type="button" aria-label="เปลี่ยนธีม" title="เปลี่ยนธีม"><span class="theme-sun"><?=aw_icon('sun')?></span><span class="theme-moon"><?=aw_icon('moon')?></span></button><a class="btn github-btn" href="<?=esc($repo)?>/actions/workflows/auto-web.yml" target="_blank" rel="noopener noreferrer"><?=aw_icon('workflow')?> <span>GitHub Actions</span></a><button class="btn primary" id="add-project" type="button"><?=aw_icon('plus')?> <span>สร้างโครงการ</span></button></div></header>
<div class="page-intro"><div><p class="eyebrow" id="route-kicker">DEVELOPER WORKSPACE / OVERVIEW</p><h1 id="page-title">Developer workspace<span class="dot">.</span></h1><p id="page-description" class="muted">พื้นที่จัดการโครงการ พัฒนาเว็บไซต์ และติดตามการส่งมอบโค้ด</p></div><a class="version-chip" href="#releases"><?=aw_icon('layers')?> <span>V<?=esc($currentInfo['version'])?></span><span class="mono"><?=esc(substr($release,0,7))?></span></a></div>
<div id="notice" class="notice" role="status" aria-live="polite" hidden></div><noscript><p class="notice">เปิด JavaScript เพื่อจัดการโครงการในเบราว์เซอร์</p></noscript>
<section id="overview" class="section route-panel" aria-labelledby="overview-title">
<div class="hero-panel"><div class="hero-copy"><div class="hero-kicker"><span class="environment-dot"></span> AI-ASSISTED DEVELOPMENT</div><h2 id="overview-title">Build better.<br><span>Ship with confidence.</span></h2><p>จัดการโครงการและติดตามการพัฒนาด้วย AI เชื่อมต่อ GitHub และเผยแพร่เวอร์ชันใหม่ผ่าน FTPS อย่างเป็นระบบ</p><div class="actions"><a class="btn primary" href="#projects">จัดการโครงการ <?=aw_icon('arrow')?></a><a class="btn hero-secondary" href="#releases">ดูเวอร์ชันและประวัติ</a></div></div>
<div class="hero-terminal" aria-label="ข้อมูลสภาพแวดล้อมและเวอร์ชัน"><div class="terminal-top"><span class="terminal-dots"><i></i><i></i><i></i></span><span>release / staging</span><span><?=aw_icon('code')?></span></div><div class="terminal-content"><p><span class="terminal-comment"># active release on hosting</span></p><p><span class="terminal-prompt">$</span> Auto_Web <strong><?=esc($activeVersion)?></strong></p><p><span class="terminal-prompt">›</span> commit <span><?=esc(preg_match('/\A[a-f0-9]{40}\z/',$active)?substr($active,0,12):'—')?></span></p><p><span class="terminal-prompt">›</span> target <span>/Auto_Web/</span></p><p><span class="terminal-prompt">›</span> transport <span>FTPS</span></p><div class="terminal-line"></div><p class="terminal-comment">GitHub Actions · versioned releases</p></div></div></div>
<div class="section-head overview-heading"><div><p class="eyebrow">WORKSPACE METRICS</p><h2>ภาพรวมการพัฒนา</h2></div><a class="text-link" href="#projects">โครงการทั้งหมด <?=aw_icon('arrow')?></a></div>
<div class="metrics">
<article><div class="metric-head"><span>โครงการทั้งหมด</span><span class="metric-icon"><?=aw_icon('folder')?></span></div><strong id="total">—</strong><small>รายการใน Workspace</small></article>
<article><div class="metric-head"><span>กำลังพัฒนา / ทดสอบ</span><span class="metric-icon blue"><?=aw_icon('workflow')?></span></div><strong id="ongoing">—</strong><small>โครงการที่กำลังดำเนินการ</small></article>
<article><div class="metric-head"><span>ความคืบหน้างาน</span><span class="metric-icon violet"><?=aw_icon('checklist')?></span></div><strong id="progress">—</strong><progress id="overview-meter" max="100" value="0" aria-label="ความคืบหน้างานทั้งหมด"></progress><small id="progress-detail">งานที่เสร็จแล้ว</small></article>
<article><div class="metric-head"><span>Auto_Web Health</span><span class="metric-icon green"><?=aw_icon('activity')?></span></div><strong id="health-status">Checking</strong><small id="health-detail">ตรวจสอบ HTTPS</small><button class="link-button" id="health-button" type="button">↻ ตรวจสอบใหม่</button></article>
</div>
<div class="overview-grid"><article class="panel overview-panel"><div class="section-head"><div><p class="eyebrow">PROJECT PORTFOLIO</p><h2>สถานะโครงการ</h2></div><?=aw_icon('grid')?></div><div id="portfolio-bars" class="portfolio-bars"></div><p class="muted small">สรุปจากโครงการที่บันทึกในเบราว์เซอร์นี้</p></article>
<article class="panel overview-panel"><div class="section-head"><div><p class="eyebrow">DEPLOYMENT ACTIVITY</p><h2>กิจกรรมล่าสุด</h2></div><?=aw_icon('clock')?></div><div class="recent-events"><?php foreach(array_slice($eventRows,0,3) as $event): ?><div class="recent-row"><span class="event-icon"><?=aw_icon($event['mode']==='rollback'?'layers':'workflow')?></span><div><strong><?=$event['mode']==='rollback'?'Rollback':'Deploy'?> · <?=esc($versionMap[$event['target']]??substr($event['target'],0,8))?></strong><small><?=esc(aw_display_time($event['time']))?> · <?=$event['outcome']==='activated'?'Activated':'Already active'?></small></div><a class="icon-button" href="<?=esc($repo)?>/actions/runs/<?=esc($event['run_id'])?>" target="_blank" rel="noopener noreferrer" aria-label="เปิด Logs"><?=aw_icon('external')?></a></div><?php endforeach; ?><?php if(!$eventRows): ?><p class="muted">ยังไม่มีเหตุการณ์ที่ยืนยันได้</p><?php endif; ?></div><a href="#releases" class="text-link">ดูประวัติทั้งหมด <?=aw_icon('arrow')?></a></article></div>
<div class="section-head overview-heading"><div><p class="eyebrow">QUICK ACTIONS</p><h2>เครื่องมือสำหรับนักพัฒนา</h2></div></div><div class="quick-grid">
<a class="quick-card" href="#tasks"><span class="metric-icon violet"><?=aw_icon('code')?></span><strong>AI Workspace</strong><span>จัดการงานและสร้าง Prompt</span><?=aw_icon('arrow')?></a>
<a class="quick-card" href="#activity"><span class="metric-icon blue"><?=aw_icon('workflow')?></span><strong>CI / CD</strong><span>ตรวจสอบ Workflow และ Logs</span><?=aw_icon('arrow')?></a>
<a class="quick-card" href="#releases"><span class="metric-icon green"><?=aw_icon('layers')?></span><strong>Version Center</strong><span>Changelog และ Rollback</span><?=aw_icon('arrow')?></a>
<a class="quick-card" href="#backup"><span class="metric-icon"><?=aw_icon('database')?></span><strong>Backup</strong><span>สำรอง Workspace เป็น JSON</span><?=aw_icon('arrow')?></a>
</div></section>
<section id="projects" class="section panel route-panel">
<div class="section-head"><div><p class="eyebrow">02 / PROJECTS</p><h2>โครงการเว็บไซต์</h2><p class="muted small">จัดการ Repository, สถานะ และความคืบหน้าของแต่ละโครงการ</p></div><div class="filters"><label><span class="sr-only">ค้นหา</span><input id="search" type="search" placeholder="ค้นหาชื่อ / Repository"></label><label><span class="sr-only">สถานะ</span><select id="filter"><option value="all">ทุกสถานะ</option><option value="planned">วางแผน</option><option value="developing">กำลังพัฒนา</option><option value="testing">ทดสอบ</option><option value="live">ใช้งานแล้ว</option><option value="paused">พักโครงการ</option></select></label></div></div>
<div class="list-toolbar"><p id="project-count" class="muted small" role="status">โครงการ</p><div class="view-switch" role="group" aria-label="รูปแบบรายการ"><button type="button" id="view-grid" aria-pressed="true" class="icon-button" title="มุมมองการ์ด" aria-label="มุมมองการ์ด"><?=aw_icon('grid')?></button><button type="button" id="view-list" aria-pressed="false" class="icon-button" title="มุมมองรายการ" aria-label="มุมมองรายการ"><?=aw_icon('list')?></button></div></div>
<div id="project-list" class="project-grid"></div>
</section>
<section id="tasks" class="section panel route-panel">
<div class="section-head"><div><p class="eyebrow">03 / TASKS & AI</p><h2 id="task-title">รายการงานของโครงการ</h2><p id="task-subtitle" class="muted small">เลือกโครงการเพื่อจัดการงาน</p></div><label><span class="sr-only">เลือกโครงการ</span><select id="task-project"></select></label></div>
<div class="split"><div><div class="progress-track" role="progressbar" id="task-progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="ความคืบหน้า"><progress id="task-meter" max="100" value="0"></progress></div><p id="task-count" class="muted small"></p><form id="task-form" class="inline-form"><label class="grow"><span class="sr-only">งานใหม่</span><input id="task-input" placeholder="เพิ่มงานที่ต้องพัฒนา..." maxlength="240" required></label><button class="btn primary">+ เพิ่มงาน</button></form><div id="task-list"></div></div>
<div class="ai-box"><p class="eyebrow">AI WORKSPACE</p><h3>สร้างคำสั่งสำหรับ ChatGPT</h3><label for="ai-request">รายละเอียดงานที่ต้องการให้ AI ทำ</label><textarea id="ai-request" rows="4" maxlength="1500" placeholder="เช่น ปรับหน้าจอมือถือและเพิ่มการค้นหา"></textarea><button class="btn" id="generate" type="button">สร้างคำสั่งจากโครงการ</button><label for="ai-output">Prompt ที่พร้อมนำไปใช้</label><textarea id="ai-output" rows="7" readonly></textarea><div class="actions"><button class="btn primary" id="copy-prompt" type="button">คัดลอกคำสั่ง</button><a class="btn" href="https://chatgpt.com/" target="_blank" rel="noopener noreferrer">เปิด ChatGPT ↗</a></div><p class="muted small">ไม่ส่งคำสั่งอัตโนมัติ ไม่ใส่ API Key และไม่เรียกใช้ AI จาก Hosting</p></div></div></section>
<section id="activity" class="section panel route-panel">
<div class="section-head"><div><p class="eyebrow">04 / GITHUB ACTIVITY</p><h2>สถานะ Workflow</h2><p class="muted small">อ่านจาก GitHub Public API เมื่อกดดึงข้อมูล ไม่ใช้ Token</p></div><button type="button" class="btn primary" id="refresh-runs">↻ ดึงสถานะ</button></div>
<div class="activity-selection"><span class="metric-icon blue"><?=aw_icon('workflow')?></span><div><small class="muted">SELECTED REPOSITORY</small><strong id="activity-repo">—</strong></div><label><span class="sr-only">เลือกโครงการ GitHub</span><select id="activity-project"></select></label></div><p id="runs-info" class="muted">เลือกโครงการแล้วกดดึงสถานะเพื่อดู Workflow ล่าสุด</p><div id="runs-list"></div></section>
<section id="releases" class="section panel route-panel">
<div class="section-head"><div><p class="eyebrow">05 / VERSION CONTROL</p><h2>จัดการเวอร์ชันและประวัติการอัปเดต</h2><p class="muted small">หมายเลขเวอร์ชันมาจาก Release metadata ส่วนสถานะ Active อ่านจาก current.txt บน Hosting</p></div><a class="btn" href="<?=esc($repo)?>/actions/workflows/auto-web.yml" target="_blank" rel="noopener noreferrer">Deploy / Rollback ↗</a></div>
<div class="version-metrics"><article><span class="muted small">ACTIVE VERSION</span><strong><?=esc($activeVersion)?></strong><small class="mono muted"><?=esc(preg_match('/\A[a-f0-9]{40}\z/',$active)?substr($active,0,12):'ยังไม่มี')?></small></article><article><span class="muted small">STORED RELEASES</span><strong><?=count($releases)?></strong><small class="muted">พบ metadata (สูงสุด 100)</small></article><article><span class="muted small">HISTORY EVENTS</span><strong><?=count($eventRows)?></strong><small class="muted">เหตุการณ์ที่แสดงล่าสุด (สูงสุด 200)</small></article></div>
<div class="version-tools"><label>ค้นหาเวอร์ชัน / SHA<input id="version-search" type="search" placeholder="2.1.0 หรือ Commit SHA"></label><label>สถานะ<select id="version-filter"><option value="all">ทุกเวอร์ชัน</option><option value="active">Active</option><option value="stored">Stored</option></select></label></div>
<p id="version-count" class="muted small" role="status"><?=count($releases)?> เวอร์ชัน</p>
<div class="version-list" id="version-list">
<?php foreach ($releases as $item): $info=$item['info']; $isActive=$item['sha']===$active; ?>
<article class="version-card" data-version="<?=esc($info['version'].' '.$item['sha'].' '.$info['title'])?>" data-status="<?=$isActive?'active':'stored'?>">
<div class="section-head"><div><div class="actions"><h3>V<?=esc($info['version'])?> · <?=esc($info['title'])?></h3><span class="badge <?=$isActive?'live':''?>"><?=$isActive?'Active':'Stored'?></span></div><p class="mono muted small"><?=esc($item['sha'])?></p><p class="muted small">ไฟล์ manifest: <?=esc(gmdate('Y-m-d H:i',$item['time']))?> UTC · วันที่ใน Changelog: <?=esc($info['date'])?></p></div><div class="actions"><a class="btn small" href="<?=esc($repo)?>/commit/<?=esc($item['sha'])?>" target="_blank" rel="noopener noreferrer">Commit ↗</a><button type="button" class="btn small copy-sha" data-sha="<?=esc($item['sha'])?>">คัดลอก SHA</button><?php if (!$isActive && preg_match('/\A[a-f0-9]{40}\z/',$active)): ?><a class="btn small" href="<?=esc($repo)?>/compare/<?=esc($item['sha'])?>...<?=esc($active)?>" target="_blank" rel="noopener noreferrer">เปรียบเทียบกับ Active ↗</a><button type="button" class="btn small rollback-prepare" data-sha="<?=esc($item['sha'])?>" data-version-label="<?=esc($info['version'])?>">เตรียม Rollback</button><?php endif; ?></div></div>
<details><summary>รายละเอียดการเปลี่ยนแปลง (<?=count($info['changes'])?> รายการ)</summary><?php if (!$info['changes']): ?><p class="muted small">ไม่มี Changelog ที่บันทึกใน Release นี้</p><?php endif; ?><div class="change-list"><?php foreach ($info['changes'] as $change): ?><div><span class="change-type"><?=esc(aw_change_label($change['type']))?></span><span><?=esc($change['text'])?></span></div><?php endforeach; ?></div></details>
</article><?php endforeach; ?>
<?php if (!$releases): ?><p class="muted">ยังไม่มี metadata ของ release</p><?php endif; ?>
</div>
<p id="version-empty" class="muted empty" hidden>ไม่พบเวอร์ชันตามเงื่อนไข</p>
<div class="rollback-box" id="rollback-box" hidden><h3>เตรียม Rollback</h3><p id="rollback-text" class="muted"></p><label>SHA ของเวอร์ชันเป้าหมาย<input id="rollback-sha" readonly></label><div class="actions"><button type="button" class="btn primary" id="rollback-copy">คัดลอก SHA</button><a class="btn" href="<?=esc($repo)?>/actions/workflows/auto-web.yml" target="_blank" rel="noopener noreferrer">เปิด Workflow ↗</a><button class="btn" type="button" id="rollback-close">ปิด</button></div><p class="muted small">Run workflow → main → rollback → วาง SHA ใน rollback_sha แล้วตรวจสอบก่อนกด Run workflow. ไม่ย้อนฐานข้อมูลหรือรายการงานในเบราว์เซอร์</p></div>
<div class="history-head"><p class="eyebrow">ACTIVATION TIMELINE</p><h3>ประวัติการเปิดใช้งานและ Rollback</h3><p class="muted small">แสดงเฉพาะเหตุการณ์ที่ยืนยันได้จากบันทึกบน Hosting หรือ Logs เก่าที่ตรวจสอบแล้ว ไม่รวมทุก CI run หรือความพยายามที่ล้มเหลว</p></div>
<div class="version-tools"><label>ประเภทเหตุการณ์<select id="history-filter"><option value="all">ทั้งหมด</option><option value="deploy">Deploy</option><option value="rollback">Rollback</option></select></label><label>ค้นหา SHA / Run<input id="history-search" type="search" placeholder="ค้นหาประวัติ"></label></div>
<div id="history-list" class="timeline"><?php foreach ($eventRows as $event): $targetLabel=$versionMap[$event['target']]??substr($event['target'],0,12); $previousLabel=$event['previous']?($versionMap[$event['previous']]??substr($event['previous'],0,12)):'—'; ?>
<article class="timeline-row" data-mode="<?=esc($event['mode'])?>" data-search="<?=esc($event['target'].' '.$targetLabel.' '.($event['previous']??'').' '.$previousLabel.' '.$event['run_id'])?>">
<div class="timeline-dot"></div><div class="timeline-content"><div class="actions"><strong><?=$event['mode']==='rollback'?'Rollback':'Deploy'?> · <?=esc($targetLabel)?></strong><span class="badge <?=$event['outcome']==='activated'?'live':''?>"><?=$event['outcome']==='activated'?'Activated':'Already active'?></span></div><p class="muted small"><?=esc(aw_display_time($event['time']))?> (ไทย) · <?=esc($event['source'])?><?php if ($event['run_attempt']): ?> · Attempt <?=esc($event['run_attempt'])?><?php endif; ?></p><p class="small">ก่อนหน้า: <?=esc($previousLabel)?> → <?=esc($targetLabel)?></p><p class="mono muted small"><?=esc(substr($event['target'],0,12))?></p></div><div class="actions"><a class="btn small" href="<?=esc($repo)?>/actions/runs/<?=esc($event['run_id'])?>" target="_blank" rel="noopener noreferrer">Logs ↗</a><a class="btn small" href="<?=esc($repo)?>/commit/<?=esc($event['target'])?>" target="_blank" rel="noopener noreferrer">Commit ↗</a></div></article>
<?php endforeach; ?><?php if (!$eventRows): ?><p class="muted">ยังไม่มีเหตุการณ์ที่ยืนยันได้</p><?php endif; ?></div><p id="history-empty" class="muted empty" hidden>ไม่พบประวัติตามเงื่อนไข</p>
<p class="muted small">เหตุการณ์ใหม่บันทึกหลัง Health Check สำเร็จ หากบันทึกประวัติไม่สำเร็จ ให้ดู Workflow Logs และตรวจ Active SHA ประวัติบนหน้าเว็บไซต์ไม่ใช่ audit log ที่ป้องกันผู้ดูแล Hosting แก้ไขได้</p></section>
<section id="backup" class="section panel route-panel"><div class="section-head"><div><p class="eyebrow">06 / LOCAL BACKUP</p><h2>สำรองข้อมูล Workspace</h2><p class="muted">ส่งออกโครงการและงานเป็น JSON เพื่อย้ายเครื่องหรือนำกลับมาใช้ใหม่ ข้อมูลไม่ถูกส่งไป Hosting</p></div><div class="actions"><button class="btn" id="export" type="button">ส่งออก JSON</button><button class="btn" id="import" type="button">นำเข้า JSON</button><input id="import-file" type="file" accept="application/json,.json" hidden></div></div><p class="muted small">ข้อมูลเก็บใน localStorage ของเบราว์เซอร์นี้ อาจหายเมื่อล้างข้อมูลเว็บไซต์ ไม่ใช่บัญชีผู้ใช้หรือฐานข้อมูลร่วม โปรดอย่าใส่รหัสผ่านหรือข้อมูลส่วนบุคคลในรายการงาน</p></section>
<footer><span>Auto_Web V<?=esc($currentInfo['version'])?> <span class="footer-sep">·</span> AI Development Studio</span><span>Staging only <span class="footer-sep">·</span> <a href="<?=esc($repo)?>/tree/main/Auto_Web">Source Code ↗</a></span></footer>
</main></div>
<dialog id="project-dialog"><form id="project-form"><div class="section-head"><h2 id="dialog-title">สร้างโครงการ</h2><button class="btn" id="close-dialog" type="button" aria-label="ปิด">×</button></div><input id="project-id" type="hidden"><label>ชื่อโครงการ<input id="project-name" maxlength="100" required placeholder="เช่น ระบบเช็คชื่อนักเรียน"></label><label>GitHub Repository (owner/name)<input id="project-repo" maxlength="150" placeholder="gunerlive/example"></label><label>URL เว็บไซต์ทดสอบ (HTTPS)<input id="project-url" type="url" maxlength="300" placeholder="https://example.com/"></label><label>สถานะ<select id="project-status"><option value="planned">วางแผน</option><option value="developing">กำลังพัฒนา</option><option value="testing">ทดสอบ</option><option value="live">ใช้งานแล้ว</option><option value="paused">พักโครงการ</option></select></label><label>รายละเอียด<textarea id="project-description" maxlength="500" rows="3"></textarea></label><p class="muted small">ไม่ต้องใส่ข้อมูลลับหรือ credentials</p><div class="actions"><button class="btn primary" type="submit">บันทึกโครงการ</button><button class="btn" id="cancel-dialog" type="button">ยกเลิก</button></div></form></dialog>
</body></html>
