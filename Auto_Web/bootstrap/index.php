<?php
declare(strict_types=1);
// RPK24_AUTO_WEB_BOOTSTRAP_V1 - stable entrypoint, no credentials.
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
$pointer = __DIR__ . '/current.txt';
$sha = is_readable($pointer) ? trim((string) file_get_contents($pointer)) : '';
if (!preg_match('/\A[a-f0-9]{40}\z/', $sha) || !is_file(__DIR__ . '/releases/' . $sha . '/index.php')) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Auto_Web: no active release. Use GitHub Actions.';
    exit;
}
require __DIR__ . '/releases/' . $sha . '/index.php';
