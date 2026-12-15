<?php
declare(strict_types=1);
if(!defined('AW_ENTRY')){http_response_code(404);exit;}
function aw_brand_head(string $asset): string {
    $image='https://gpt.kruguner.com'.$asset.'share-card.png';
    ob_start(); ?>
<link rel="icon" type="image/svg+xml" href="<?=esc($asset)?>brand.svg"><link rel="icon" type="image/png" sizes="32x32" href="<?=esc($asset)?>favicon.png"><link rel="apple-touch-icon" sizes="180x180" href="<?=esc($asset)?>apple-touch-icon.png">
<meta name="theme-color" content="#101d30"><link rel="canonical" href="https://gpt.kruguner.com/Auto_Web/">
<meta name="description" content="Auto_Web — Secure AI Developer Workspace · จัดการโครงการและเวอร์ชันเว็บไซต์">
<meta property="og:type" content="website"><meta property="og:site_name" content="Auto_Web"><meta property="og:title" content="Auto_Web | Secure Developer Studio"><meta property="og:description" content="AI Web Development · GitHub CI/CD · Encrypted JSON"><meta property="og:url" content="https://gpt.kruguner.com/Auto_Web/"><meta property="og:image" content="<?=esc($image)?>"><meta property="og:image:secure_url" content="<?=esc($image)?>"><meta property="og:image:type" content="image/png"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta property="og:image:alt" content="Auto_Web Secure Developer Studio">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="Auto_Web | Secure Developer Studio"><meta name="twitter:description" content="AI Web Development · GitHub CI/CD · Encrypted JSON"><meta name="twitter:image" content="<?=esc($image)?>">
<?php return (string)ob_get_clean();
}
