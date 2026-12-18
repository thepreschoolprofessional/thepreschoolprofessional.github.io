<?php
/* THE HIVE — Bear Line daily reminders clock (Mrs. Bear 12/11/26).
   Hostinger cron calls this every 5 minutes. It only sends a reminder inside its hour, once per school per day
   (see hive_alert_due in alerts.inc.php), so calling it more often, or from a browser, never sends extra alerts. */
require_once __DIR__.'/alerts.inc.php';
header('Content-Type: application/json'); header('Cache-Control: no-store');
/* 12/18/26 weekly bank autopay (Stripe): once an hour, 9 AM to 6 PM, ask each school's Bear Line to charge autopay families
   for its newest weekly bill. The Bear Line charges each family only once per billing week, so extra calls never double-charge. */
$ap = [];
$apStamp = sys_get_temp_dir().'/hive_autopay_'.date('YmdH').'.stamp';
if ((int)date('G') >= 9 && (int)date('G') < 18 && !file_exists($apStamp)){
  @touch($apStamp);
  foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d0){ if (file_exists($d0.'/elc-sync-code.php')) include_once $d0.'/elc-sync-code.php'; }
  if (defined('ELC_SYNC_CODE')) foreach (['Sanford'=>'elc-94f077be04', 'DeLand 2'=>'elc-1ce53ee46c'] as $sch => $dir){
    $ctx = stream_context_create(['http'=>['method'=>'POST', 'header'=>"Content-Type: application/json\r\n", 'content'=>json_encode(['code'=>ELC_SYNC_CODE, 'action'=>'autopay_run']), 'timeout'=>40, 'ignore_errors'=>true]]);
    $r = json_decode((string)@file_get_contents('https://bearphonicsacademy.com/'.$dir.'/bearline-stripe.php', false, $ctx), true);
    $ap[$sch] = is_array($r) ? ($r['charged'] ?? ($r['error'] ?? '')) : 'unreachable';
  }
}
echo json_encode(['ok'=>true, 'sent'=>hive_alert_due(), 'autopay'=>$ap]);
