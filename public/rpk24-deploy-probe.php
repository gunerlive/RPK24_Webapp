<?php
declare(strict_types=1);
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
$commit = '__COMMIT_SHA__';
?>
<!DOCTYPE html>
<html lang="th"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>RPK24 Staging</title>
<style>body{font:16px system-ui,sans-serif;background:#eef2f7;color:#172033;display:grid;place-items:center;min-height:95vh;margin:0}main{background:white;padding:2rem;border-radius:1rem;max-width:36rem;margin:1rem;box-shadow:0 12px 40px #17203315}small{color:#176644}code{overflow-wrap:anywhere}</style>
<main><small>STAGING ONLY</small><h1>RPK24 Webapp</h1><p>เว็บไซต์ทดสอบการติดตั้งผ่าน GitHub Actions และ FTPS</p><p>RPK24_WEBAPP_STAGING_PROBE</p><p>Commit: <code><?= htmlspecialchars($commit, ENT_QUOTES, 'UTF-8') ?></code></p><p>PHP runtime: <?= htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8') ?></p></main></html>
