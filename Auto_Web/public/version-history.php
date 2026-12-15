<?php
declare(strict_types=1);
// Included by the release dashboard only; do not serve as a separate endpoint.
if (!isset($release) || !is_string($release)) { http_response_code(404); exit; }

function aw_legacy_versions(): array {
    return [
        '4e43a4dced9e7f3ead9d6629dc0469a673cc2b76' => [
            'version'=>'1.0.0','title'=>'AI Development Studio','date'=>'2026-12-15',
            'changes'=>[['type'=>'added','text'=>'สร้าง Auto_Web พร้อม release-based deployment, health check และ Rollback']],
            'event'=>['schema'=>1,'mode'=>'deploy','outcome'=>'activated','previous'=>null,'target'=>'4e43a4dced9e7f3ead9d6629dc0469a673cc2b76','time'=>'2026-12-15T07:16:23Z','run_id'=>'49486258576','run_attempt'=>'','source'=>'GitHub Logs (ย้อนหลัง)']
        ],
        '313f7f2aa6dbca3a1f1a25a3008cae9bc372e1c6' => [
            'version'=>'2.0.0','title'=>'Project Management Dashboard','date'=>'2026-12-15',
            'changes'=>[['type'=>'added','text'=>'เพิ่ม Dashboard โครงการและรายการงาน'],['type'=>'added','text'=>'เพิ่ม AI Workspace, GitHub Activity และ JSON Backup'],['type'=>'improved','text'=>'ปรับ UI Responsive พร้อมแสดง Release metadata']],
            'event'=>['schema'=>1,'mode'=>'deploy','outcome'=>'activated','previous'=>'4e43a4dced9e7f3ead9d6629dc0469a673cc2b76','target'=>'313f7f2aa6dbca3a1f1a25a3008cae9bc372e1c6','time'=>'2026-12-15T07:23:34Z','run_id'=>'49487292712','run_attempt'=>'','source'=>'GitHub Logs (ย้อนหลัง)']
        ]
    ];
}

function aw_change_label(string $type): string {
    return ['added'=>'เพิ่มใหม่','fixed'=>'แก้ไข','improved'=>'ปรับปรุง','security'=>'ความปลอดภัย','preserved'=>'รักษาข้อมูลเดิม','changed'=>'เปลี่ยนแปลง'][$type] ?? 'อัปเดต';
}

function aw_version_info(array $data, array $legacy): array {
    if (!isset($data['version']) || !is_string($data['version']) || !preg_match('/\A[0-9]+\.[0-9]+\.[0-9]+\z/',$data['version'])) $data=$legacy;
    $info=['version'=>'ไม่ระบุ','title'=>'Release','date'=>'ไม่ระบุ','changes'=>[]];
    foreach (['version','title','date'] as $key) if (isset($data[$key]) && is_string($data[$key]) && strlen($data[$key])<=512) $info[$key]=$data[$key];
    if (isset($data['changes']) && is_array($data['changes'])) foreach (array_slice($data['changes'],0,30) as $item) {
        if (is_array($item) && isset($item['type'],$item['text']) && is_string($item['type']) && is_string($item['text']) && strlen($item['text'])<=2200) $info['changes'][]=['type'=>$item['type'],'text'=>$item['text']];
    }
    return $info;
}

function aw_valid_event($data): bool {
    if (!is_array($data) || ($data['schema']??null)!==1 || !in_array($data['mode']??null,['deploy','rollback'],true) || !in_array($data['outcome']??null,['activated','already_active'],true)) return false;
    if (!isset($data['target'],$data['time'],$data['run_id'],$data['run_attempt']) || !array_key_exists('previous',$data)) return false;
    if (!is_string($data['target']) || !preg_match('/\A[a-f0-9]{40}\z/',$data['target'])) return false;
    if ($data['previous']!==null && (!is_string($data['previous']) || !preg_match('/\A[a-f0-9]{40}\z/',$data['previous']))) return false;
    if (!is_string($data['time']) || !preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z\z/',$data['time']) || strtotime($data['time'])===false) return false;
    return is_string($data['run_id']) && preg_match('/\A[0-9]{1,20}\z/',$data['run_id']) && is_string($data['run_attempt']) && preg_match('/\A[0-9]{0,8}\z/',$data['run_attempt']);
}

function aw_activation_events(string $root,array $legacy): array {
    $rows=[];
    foreach ($legacy as $item) if (aw_valid_event($item['event']??null)) $rows[]=$item['event'];
    $files=glob($root.'/history/*.json')?:[];
    rsort($files,SORT_STRING);
    foreach (array_slice($files,0,200) as $path) {
        if (is_link($path) || !is_file($path) || filesize($path)>8192 || !preg_match('/\A[0-9]{8}T[0-9]{6}-[0-9]+-[0-9]+-[a-f0-9]{32}\.json\z/',basename($path))) continue;
        $data=json_decode((string)@file_get_contents($path),true);
        if (!aw_valid_event($data)) continue;
        $data['source']='Hosting · Verified';
        $rows[]=$data;
    }
    usort($rows,static function($a,$b){return strcmp($b['time'],$a['time']);});
    return array_slice($rows,0,200);
}

function aw_display_time(string $time): string {
    try {return (new DateTimeImmutable($time))->setTimezone(new DateTimeZone('Asia/Bangkok'))->format('d/m/Y H:i:s');}
    catch (Exception $e) {return $time;}
}
