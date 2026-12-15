<?php
declare(strict_types=1);
if (!defined('AW_ENTRY')) {http_response_code(404); exit;}
const AW_PIN_ROUNDS=600000;
const AW_MAX_BODY=8388608;
const AW_AAD='Auto_Web:workspace:v1';
const AW_ROOT='/Auto_Web/';
umask(0077);

function aw_json_encode($value): string {
    $raw=json_encode($value, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    return $raw;
}
function aw_private_dir(): string {
    $domain=realpath(dirname(__DIR__,4));
    $doc=realpath((string)($_SERVER['DOCUMENT_ROOT']??''));
    $expected=realpath(dirname(__DIR__,3));
    $p=dirname(__DIR__,4).'/autoweb_private';
    $real=realpath($p);
    if (!$domain || !$doc || !$expected || $doc!==$expected || !$real || is_link($p) ||
        $real!==$domain.'/autoweb_private' || $real===$doc || strpos($real,$doc.'/')===0 ||
        !is_dir($real) || !is_writable($real) || (fileperms($real)&0077)!==0) {
        throw new RuntimeException('Private storage is not available.');
    }
    return $real;
}
function aw_read(string $dir,string $file,int $limit): string {
    $p=$dir.'/'.$file;
    if (is_link($p)||!is_file($p)||!is_readable($p)||(fileperms($p)&0077)!==0||filesize($p)>$limit) throw new RuntimeException('Private file unavailable.');
    $raw=file_get_contents($p);
    if ($raw===false || strlen($raw)>$limit) throw new RuntimeException('Private read failed.');
    return $raw;
}
function aw_atomic(string $dir,string $file,string $raw): void {
    $p=$dir.'/'.$file;
    if (is_link($p)) throw new RuntimeException('Unsafe private file.');
    $tmp=$dir.'/.aw-'.bin2hex(random_bytes(16)).'.tmp';
    $fp=fopen($tmp,'xb');
    if (!$fp) throw new RuntimeException('Private write failed.');
    try {
        if (!chmod($tmp,0600)) throw new RuntimeException('Private permissions failed.');
        $offset=0;
        while ($offset<strlen($raw)) {
            $n=fwrite($fp,substr($raw,$offset));
            if ($n===false||$n===0) throw new RuntimeException('Private write failed.');
            $offset+=$n;
        }
        if (!fflush($fp)) throw new RuntimeException('Private flush failed.');
        if (function_exists('fsync') && !fsync($fp)) throw new RuntimeException('Private sync failed.');
        fclose($fp); $fp=null;
        if (!rename($tmp,$p)) throw new RuntimeException('Private rename failed.');
    } finally {
        if (is_resource($fp)) fclose($fp);
        if (is_file($tmp)) @unlink($tmp);
    }
}
function aw_locked(string $dir,string $name,callable $fn) {
    $path=$dir.'/'.$name;
    if (is_link($path)) throw new RuntimeException('Unsafe private lock.');
    $fp=fopen($path,'c+b');
    if (!$fp) throw new RuntimeException('Private lock unavailable.');
    try {
        if (!chmod($path,0600)||!flock($fp,LOCK_EX)) throw new RuntimeException('Private lock failed.');
        return $fn();
    } finally {flock($fp,LOCK_UN); fclose($fp);}
}
function aw_config(string $dir): array {
    $c=json_decode(aw_read($dir,'config.json',8192),true,16,JSON_THROW_ON_ERROR);
    if (!is_array($c)||($c['owner']??null)!=='RPK24_AUTO_WEB_PRIVATE_V1'||($c['schema']??null)!==1||($c['rounds']??null)!==AW_PIN_ROUNDS) throw new RuntimeException('Invalid private configuration.');
    foreach (['salt'=>32,'pepper'=>64,'pin_hash'=>64,'data_key'=>64,'epoch'=>32] as $k=>$len) {
        if (!isset($c[$k])||!is_string($c[$k])||!preg_match('/\A[a-f0-9]{'.$len.'}\z/',$c[$k])) throw new RuntimeException('Invalid private configuration.');
    }
    if (!function_exists('openssl_encrypt')||!function_exists('openssl_decrypt')||!in_array('aes-256-gcm',openssl_get_cipher_methods(),true)) throw new RuntimeException('Required cryptography unavailable.');
    return $c;
}
function aw_pin_hash(string $pin,array $c): string {
    return hash_pbkdf2('sha256',$pin.$c['pepper'],hex2bin($c['salt']),AW_PIN_ROUNDS,64,false);
}
function aw_valid_pin($pin): bool {return is_string($pin)&&preg_match('/\A[0-9]{6}\z/',$pin)===1;}
function aw_strong_pin($pin): bool {
    return aw_valid_pin($pin)&&!preg_match('/\A([0-9])\1{5}\z/',$pin)&&!in_array($pin,['123456','654321','012345','543210','123123','121212','112233','000123','111222','123321','987654','234567','345678','456789','567890','098765'],true);
}
function aw_attempt(string $dir,string $pin,?string $newPin=null): array {
    return aw_locked($dir,'auth.lock',function()use($dir,$pin,$newPin){
        $c=aw_config($dir);$now=time();$state=['attempts'=>0,'until'=>0,'window'=>$now];
        $p=$dir.'/attempts.json';
        if (file_exists($p)||is_link($p)) {
            $state=json_decode(aw_read($dir,'attempts.json',8192),true,16,JSON_THROW_ON_ERROR);
            if (!is_array($state)||!is_int($state['attempts']??null)||!is_int($state['until']??null)||!is_int($state['window']??null)) throw new RuntimeException('Invalid rate limit state.');
        }
        if ($state['until']>$now) return ['ok'=>false,'locked'=>true];
        if ($now-$state['window']>=900||$state['until']>0) $state=['attempts'=>0,'until'=>0,'window'=>$now];
        if (!aw_valid_pin($pin)||!hash_equals($c['pin_hash'],aw_pin_hash($pin,$c))) {
            $state['attempts']++;
            if ($state['attempts']>=5) $state['until']=$now+900;
            aw_atomic($dir,'attempts.json',aw_json_encode($state));
            return ['ok'=>false,'locked'=>$state['until']>$now];
        }
        aw_atomic($dir,'attempts.json',aw_json_encode(['attempts'=>0,'until'=>0,'window'=>$now]));
        if ($newPin!==null) {
            if (!aw_strong_pin($newPin)) return ['ok'=>false,'locked'=>false,'weak'=>true];
            $c['salt']=bin2hex(random_bytes(16));$c['epoch']=bin2hex(random_bytes(16));
            $c['pin_hash']=aw_pin_hash($newPin,$c);
            aw_atomic($dir,'config.json',aw_json_encode($c));
        }
        return ['ok'=>true,'epoch'=>$c['epoch']];
    });
}
function aw_list($v): bool {return is_array($v)&&($v===[]||array_keys($v)===range(0,count($v)-1));}
function aw_text($v,int $max,bool $required=false): string {
    if (!is_string($v)||strlen($v)>$max*4||preg_match('//u',$v)!==1) throw new InvalidArgumentException('Invalid text.');
    $v=trim($v);
    if ($required&&$v==='') throw new InvalidArgumentException('Required field.');
    return $v;
}
function aw_id($v): string {if (!is_string($v)||!preg_match('/\A[A-Za-z0-9_-]{1,80}\z/',$v)) throw new InvalidArgumentException('Invalid ID.'); return $v;}
function aw_normalize($value): array {
    if (!is_array($value)||($value['schema']??null)!==1||!aw_list($value['projects']??null)||count($value['projects'])>100) throw new InvalidArgumentException('Invalid workspace.');
    $projects=[];$ids=[];
    foreach($value['projects'] as $p) {
        if(!is_array($p)) throw new InvalidArgumentException('Invalid project.');
        $id=aw_id($p['id']??null);
        if(isset($ids[$id])) throw new InvalidArgumentException('Duplicate project.');
        $ids[$id]=true;
        $name=aw_text($p['name']??null,100,true);
        $repo=aw_text($p['repo']??null,150);
        if($repo!==''&&(!preg_match('/\A[A-Za-z0-9][A-Za-z0-9-]{0,38}\/[A-Za-z0-9_.-]{1,100}\z/',$repo)||preg_match('/\/\.{1,2}\z/',$repo))) throw new InvalidArgumentException('Invalid repository.');
        $url=aw_text($p['url']??null,300);
        if($url!=='') {
            $u=parse_url($url);
            if(!is_array($u)||($u['scheme']??'')!=='https'||empty($u['host'])||isset($u['user'])||isset($u['pass'])||isset($u['query'])||isset($u['fragment'])||preg_match('/[\x00-\x20\x7f\\\\]/',$url)) throw new InvalidArgumentException('Invalid website URL.');
        }
        $status=$p['status']??null;
        if(!in_array($status,['planned','developing','testing','live','paused'],true)||!aw_list($p['tasks']??null)||count($p['tasks'])>150) throw new InvalidArgumentException('Invalid status or tasks.');
        $tasks=[];$taskIds=[];
        foreach($p['tasks'] as $t) {
            if(!is_array($t)||!is_bool($t['done']??null)) throw new InvalidArgumentException('Invalid task.');
            $tid=aw_id($t['id']??null);
            if(isset($taskIds[$tid])) throw new InvalidArgumentException('Duplicate task.');
            $taskIds[$tid]=true;
            $tasks[]=['id'=>$tid,'text'=>aw_text($t['text']??null,240,true),'done'=>$t['done']];
        }
        $projects[]=['id'=>$id,'name'=>$name,'repo'=>$repo,'url'=>$url,'status'=>$status,'description'=>aw_text($p['description']??null,500),'tasks'=>$tasks];
    }
    return ['schema'=>1,'projects'=>$projects];
}
function aw_encrypt(array $state,array $c): string {
    $raw=aw_json_encode($state);
    if(strlen($raw)>AW_MAX_BODY) throw new InvalidArgumentException('Workspace too large.');
    $nonce=random_bytes(12);$tag='';
    $cipher=openssl_encrypt($raw,'aes-256-gcm',hex2bin($c['data_key']),OPENSSL_RAW_DATA,$nonce,$tag,AW_AAD,16);
    if($cipher===false||strlen($tag)!==16) throw new RuntimeException('Encryption failed.');
    return aw_json_encode(['schema'=>1,'cipher'=>'AES-256-GCM','nonce'=>base64_encode($nonce),'tag'=>base64_encode($tag),'payload'=>base64_encode($cipher)]);
}
function aw_decrypt(string $raw,array $c): array {
    $v=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
    if(!is_array($v)||($v['schema']??null)!==1||($v['cipher']??null)!=='AES-256-GCM') throw new RuntimeException('Invalid encrypted workspace.');
    $parts=[];
    foreach(['nonce','tag','payload'] as $k) {
        if(!isset($v[$k])||!is_string($v[$k])||($parts[$k]=base64_decode($v[$k],true))===false) throw new RuntimeException('Invalid encrypted workspace.');
    }
    if(strlen($parts['nonce'])!==12||strlen($parts['tag'])!==16) throw new RuntimeException('Invalid encrypted workspace.');
    $plain=openssl_decrypt($parts['payload'],'aes-256-gcm',hex2bin($c['data_key']),OPENSSL_RAW_DATA,$parts['nonce'],$parts['tag'],AW_AAD);
    if($plain===false||strlen($plain)>AW_MAX_BODY) throw new RuntimeException('Workspace integrity check failed.');
    $state=json_decode($plain,true,32,JSON_THROW_ON_ERROR);
    if(!is_array($state)||!is_int($state['revision']??null)||$state['revision']<1) throw new RuntimeException('Invalid workspace revision.');
    return ['revision'=>$state['revision'],'workspace'=>aw_normalize($state['workspace']??null)];
}
function aw_initial_workspace(): array {
    return ['schema'=>1,'projects'=>[
        ['id'=>'auto-web','name'=>'Auto_Web','repo'=>'gunerlive/RPK24_Webapp','url'=>'https://gpt.kruguner.com/Auto_Web/','status'=>'testing','description'=>'เว็บไซต์ทดสอบ AI-assisted development และ release-based deployment','tasks'=>[]],
        ['id'=>'project-rpk24','name'=>'ProjectRPK24','repo'=>'gunerlive/ProjectRPK24','url'=>'','status'=>'planned','description'=>'โครงการแอปพลิเคชัน RPK24','tasks'=>[]]
    ]];
}
function aw_metrics(array $workspace): array {
    $total=count($workspace['projects']);$ongoing=0;$tasks=0;$done=0;
    foreach($workspace['projects'] as $p){
        if(in_array($p['status'],['developing','testing'],true))$ongoing++;
        foreach($p['tasks'] as $t){$tasks++;if($t['done'])$done++;}
    }
    return ['total'=>$total,'ongoing'=>$ongoing,'tasks'=>$tasks,'done'=>$done,'percent'=>$tasks?(int)round($done/$tasks*100):0];
}
function aw_workspace(string $dir,array $c): array {
    $p=$dir.'/workspace.json';
    if(!file_exists($p)&&!is_link($p)) return ['revision'=>0,'workspace'=>aw_initial_workspace()];
    return aw_decrypt(aw_read($dir,'workspace.json',AW_MAX_BODY*2),$c);
}
function aw_save_workspace(string $dir,array $c,array $value,int $revision): ?array {
    return aw_locked($dir,'workspace.lock',function()use($dir,$c,$value,$revision){
        $current=aw_workspace($dir,$c);
        if($current['revision']!==$revision) return null;
        $next=['revision'=>$revision+1,'workspace'=>aw_normalize($value)];
        $encrypted=aw_encrypt($next,$c);
        if($revision>0) aw_atomic($dir,'workspace.previous.json',aw_read($dir,'workspace.json',AW_MAX_BODY*2));
        aw_atomic($dir,'workspace.json',$encrypted);
        return $next;
    });
}
function aw_https(): bool {
    return (!empty($_SERVER['HTTPS'])&&strtolower((string)$_SERVER['HTTPS'])!=='off')||(string)($_SERVER['SERVER_PORT']??'')==='443'||
        (PHP_SAPI==='cli-server'&&getenv('AUTO_WEB_TEST_MODE')==='1'&&($_SERVER['REMOTE_ADDR']??'')==='127.0.0.1');
}
function aw_session(string $dir,array $c): void {
    $sessions=$dir.'/sessions';
    if(!is_dir($sessions)&&!@mkdir($sessions,0700)&&!is_dir($sessions)) throw new RuntimeException('Session storage unavailable.');
    if(is_link($sessions)||(fileperms($sessions)&0077)!==0||!is_writable($sessions)) throw new RuntimeException('Session storage unavailable.');
    ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');ini_set('session.use_trans_sid','0');
    ini_set('session.gc_maxlifetime','28800');ini_set('session.save_handler','files');
    session_save_path($sessions);session_name('AWADMIN');
    session_set_cookie_params(['lifetime'=>0,'path'=>AW_ROOT,'secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
    if(!session_start()) throw new RuntimeException('Session unavailable.');
    $now=time();
    if(isset($_SESSION['epoch'])&&(!hash_equals($c['epoch'],(string)$_SESSION['epoch'])||$now-(int)($_SESSION['seen']??0)>1800||$now-(int)($_SESSION['started']??0)>28800)) {
        $_SESSION=[];session_regenerate_id(true);
    }
    if(!isset($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32));
    if(isset($_SESSION['epoch'])) $_SESSION['seen']=$now;
}
function aw_authenticated(): bool {return isset($_SESSION['epoch']);}
function aw_csrf($token): bool {return is_string($token)&&isset($_SESSION['csrf'])&&hash_equals($_SESSION['csrf'],$token);}
function aw_signin(string $epoch): void {if(!session_regenerate_id(true)) throw new RuntimeException('Session renewal failed.');$_SESSION=['epoch'=>$epoch,'started'=>time(),'seen'=>time(),'csrf'=>bin2hex(random_bytes(32))];}
function aw_response(int $status,array $data): void {
    http_response_code($status);header('Content-Type: application/json; charset=UTF-8');echo aw_json_encode($data);exit;
}
function aw_redirect(string $hash=''): void {header('Location: '.AW_ROOT.$hash,true,303);exit;}
function aw_api(string $dir,array $c): void {
    if(!aw_authenticated()) aw_response(401,['error'=>'กรุณาเข้าสู่ระบบใหม่']);
    $method=$_SERVER['REQUEST_METHOD']??'GET';
    if($method==='GET') {
        session_write_close();
        aw_response(200,aw_locked($dir,'workspace.lock',function()use($dir,$c){return aw_workspace($dir,$c);}));
    }
    if($method!=='POST') aw_response(405,['error'=>'Method not allowed']);
    if(!aw_csrf($_SERVER['HTTP_X_AW_CSRF']??null)) aw_response(403,['error'=>'คำขอไม่ถูกต้อง กรุณาโหลดหน้าใหม่']);
    if(strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json') aw_response(415,['error'=>'JSON required']);
    if((int)($_SERVER['CONTENT_LENGTH']??0)>AW_MAX_BODY) aw_response(413,['error'=>'ข้อมูลเกิน 8 MB']);
    $raw=file_get_contents('php://input',false,null,0,AW_MAX_BODY+1);
    if($raw===false||strlen($raw)>AW_MAX_BODY) aw_response(413,['error'=>'ข้อมูลเกิน 8 MB']);
    try {
        $data=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
        if(!is_array($data)||!is_int($data['revision']??null)||$data['revision']<0||$data['revision']>=2147483647) throw new InvalidArgumentException('Invalid revision.');
        $value=aw_normalize($data['workspace']??null);
        session_write_close();
        $result=aw_save_workspace($dir,$c,$value,$data['revision']);
        if($result===null) aw_response(409,['error'=>'มีการแก้ไขจากอีกหน้าต่างหรืออุปกรณ์ กรุณาโหลดข้อมูลล่าสุดก่อนบันทึก']);
        aw_response(200,$result);
    } catch(InvalidArgumentException|JsonException $e) {aw_response(422,['error'=>'ข้อมูลโครงการไม่ถูกต้องหรือเกินขนาด']);}
}
