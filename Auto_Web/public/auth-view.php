<?php
declare(strict_types=1);
if(!defined('AW_ENTRY')){http_response_code(404);exit;}
function aw_pin_widget(string $name,string $label,bool $expanded=true): string {
    ob_start(); ?>
<div class="pin-widget" data-pin-widget>
<label id="label-<?=esc($name)?>"><?=esc($label)?></label>
<input type="hidden" name="<?=esc($name)?>" data-pin-value value="">
<button class="pin-display" type="button" data-pin-display aria-labelledby="label-<?=esc($name)?>" aria-expanded="<?=$expanded?'true':'false'?>"><span data-pin-dots aria-hidden="true">○ ○ ○ ○ ○ ○</span><span class="sr-only" data-pin-count>0 / 6</span><?=aw_icon('lock')?></button>
<div class="pin-controls" data-pin-controls <?=$expanded?'':'hidden'?>>
<div class="pin-pad" aria-label="แป้นตัวเลข"><?php foreach(['1','2','3','4','5','6','7','8','9','clear','0','delete'] as $d): ?><button type="button" class="pin-key" data-digit="<?=esc($d)?>" aria-label="<?=esc($d==='clear'?'ล้าง PIN':($d==='delete'?'ลบตัวเลข':$d))?>"><?=esc($d==='clear'?'C':($d==='delete'?'⌫':$d))?></button><?php endforeach; ?></div>
<button type="button" class="btn small pin-reveal" data-pin-reveal aria-pressed="false"><?=aw_icon('eye')?> <span>แสดง PIN</span></button>
</div>
<p class="pin-error" data-pin-error role="alert" hidden>กรอก PIN ให้ครบ 6 หลัก</p></div>
<?php return (string)ob_get_clean();
}
function aw_login_page(string $asset,string $version,string $message='',int $status=200): void {
http_response_code($status);header('Content-Type: text/html; charset=UTF-8');
?>
<!doctype html><html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Auto_Web | Secure access</title><?=aw_brand_head($asset)?><link rel="stylesheet" href="<?=esc($asset)?>app.css"><link rel="stylesheet" href="<?=esc($asset)?>liquid.css"><link rel="stylesheet" href="<?=esc($asset)?>mobile.css"><script defer src="<?=esc($asset)?>auth.js"></script></head><body class="auth-body"><main class="auth-main"><div class="auth-brand"><span class="logo brand-logo"><img src="<?=esc($asset)?>brand.svg" alt="" width="44" height="44"></span><div>Auto_Web<small>LIQUID DEVELOPER STUDIO</small></div></div><section class="auth-card"><span class="auth-lock"><?=aw_icon('lock')?></span><p class="eyebrow">SECURE WORKSPACE</p><h1>เข้าสู่ระบบ</h1><p class="muted">ยืนยัน PIN ผู้ดูแล 6 หลัก</p><?php if($message!==''): ?><p class="auth-error" role="alert"><?=esc($message)?></p><?php endif; ?><form id="pin-login" method="post" action="/Auto_Web/" autocomplete="off"><input type="hidden" name="action" value="login"><input type="hidden" name="csrf" value="<?=esc($_SESSION['csrf'])?>"><?=aw_pin_widget('pin','รหัส PIN')?><button type="submit" class="btn primary login-submit"><?=aw_icon('lock')?> เข้าสู่ระบบ</button></form><noscript><p class="auth-error">กรุณาเปิด JavaScript เพื่อใช้แป้น PIN</p></noscript><p class="auth-footnote"><?=aw_icon('shield')?> ผิด 5 ครั้ง ล็อก 15 นาที</p></section><small>Auto_Web V<?=esc($version)?> · Encrypted JSON</small></main></body></html>
<?php exit;
}
function aw_access(string $dir,array $config,string $asset,string $version): void {
    $method=$_SERVER['REQUEST_METHOD']??'GET';
    if(isset($_GET['api'])){if($_GET['api']!=='workspace')aw_response(404,['error'=>'Unknown API']);aw_api($dir,$config);}
    if($method==='POST'){
        if(!aw_csrf($_POST['csrf']??null)){http_response_code(403);exit('Invalid request. Reload Auto_Web.');}
        $action=$_POST['action']??'';
        if($action==='login'&&!aw_authenticated()){
            $pin=is_string($_POST['pin']??null)?$_POST['pin']:'';
            $r=aw_attempt($dir,$pin);
            if($r['ok']){aw_signin($r['epoch']);aw_redirect();}
            aw_login_page($asset,$version,$r['locked']?'ล็อกชั่วคราว กรุณาลองหลัง 15 นาที':'PIN ไม่ถูกต้อง',$r['locked']?429:401);
        }
        if(!aw_authenticated())aw_login_page($asset,$version,'กรุณาเข้าสู่ระบบใหม่',401);
        if($action==='logout'){$_SESSION=[];setcookie(session_name(),'',time()-3600,AW_ROOT,'',true,true);session_destroy();aw_redirect();}
        if($action==='change_pin'){
            $old=is_string($_POST['old_pin']??null)?$_POST['old_pin']:'';
            $new=is_string($_POST['new_pin']??null)?$_POST['new_pin']:'';
            $confirm=is_string($_POST['confirm_pin']??null)?$_POST['confirm_pin']:'';
            if(!aw_strong_pin($new)||!hash_equals($new,$confirm)){$_SESSION['flash']='PIN ใหม่ต้องมี 6 หลัก ไม่เดาง่าย และกรอกตรงกัน';aw_redirect('#security');}
            $r=aw_attempt($dir,$old,$new);
            if(!$r['ok']){$_SESSION['flash']=$r['locked']?'ล็อกชั่วคราว 15 นาที':'PIN เดิมไม่ถูกต้อง';aw_redirect('#security');}
            aw_signin($r['epoch']);$_SESSION['flash']='เปลี่ยน PIN สำเร็จ';aw_redirect('#security');
        }
        http_response_code(400);exit('Unknown action');
    }
    if($method!=='GET'&&$method!=='HEAD'){http_response_code(405);exit;}
    if(!aw_authenticated())aw_login_page($asset,$version);
}
