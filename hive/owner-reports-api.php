<?php
/* THE HIVE — Owner Reports API, built 11/13/26. OWNER PIN ONLY.
Private home for the owner-only PDFs (Daily Operations Reports, Owner Weekly Operations Report,
Monthly Staff Reports, Friday director sheets copy). Directors and staff can never reach these:
files live OUTSIDE public_html (hive-owner-reports), and every action checks the owner PIN live
against Airtable Portal Access (role "owner"). Nothing here touches Airtable data or the vault. */
$__t = 'PASTE_YOUR_AIRTABLE_TOKEN_HERE';
foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $__d){
  if ($__t === 'PASTE_YOUR_AIRTABLE_TOKEN_HERE' && file_exists($__d.'/hive-token.php')){ include $__d.'/hive-token.php'; if (defined('HIVE_TOKEN')) $__t = HIVE_TOKEN; }
}
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
function fail($m, $c = 400){ http_response_code($c); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['error'=>$m]); exit; }
function ok($v){ header('Content-Type: application/json; charset=utf-8'); echo json_encode($v); exit; }
if ($__t === 'PASTE_YOUR_AIRTABLE_TOKEN_HERE') fail('The Airtable token has not been added yet.', 503);

$KINDS = ['payroll'=>'ADP Payroll (chart and signed time sheets, every pay period)', 'daily'=>'Daily Operations Reports', 'weekly'=>'Owner Weekly Operations Reports', 'friday'=>'Friday Director Meeting Sheets', 'monthly'=>'Monthly Staff Reports', 'agenda-sanford'=>'Staff Meeting Agendas - Sanford (staff can see)', 'agenda-deland'=>'Staff Meeting Agendas - DeLand 2 (staff can see)', 'dirmeet-sanford'=>'Director Meeting Reports - Sanford (only the Sanford director can see)', 'dirmeet-deland'=>'Director Meeting Reports - DeLand 2 (only the DeLand 2 director can see)', 'other'=>'Other Owner Files'];

/* Input: JSON body (list / get / delete) or multipart form (upload). */
$in = $_POST ?: (json_decode(file_get_contents('php://input'), true) ?: []);
$pin = strtoupper(trim($in['pin'] ?? ''));
$action = $in['action'] ?? 'list';

function is_owner($pin, $tok){
  if (!$pin) return false;
  $o = ['http'=>['method'=>'GET','header'=>"Authorization: Bearer $tok\r\n",'ignore_errors'=>true,'timeout'=>20]];
  $res = json_decode(@file_get_contents('https://api.airtable.com/v0/app2HNkUSJqx9IkYZ/'.rawurlencode('Portal Access').'?maxRecords=20', false, stream_context_create($o)), true);
  foreach (($res['records'] ?? []) as $r){
    if (strtolower(trim($r['fields']['Role'] ?? '')) === 'owner' && strtoupper(trim($r['fields']['PIN'] ?? '')) === $pin) return true;
  }
  return false;
}
if (!is_owner($pin, $__t)){ usleep(400000); fail('That is not the owner PIN.', 401); }

function root(){
  foreach ([dirname(__DIR__, 2).'/hive-owner-reports', dirname(__DIR__).'/hive-owner-reports'] as $c){
    if (!is_dir($c)) @mkdir($c, 0750, true);
    if (is_dir($c) && is_writable($c)) return $c;
  }
  return null;
}
function clean_name($n){ $n = preg_replace('/[^A-Za-z0-9 ._()&,\'-]/', '', $n); $n = trim(preg_replace('/\.{2,}/', '.', $n)); return substr($n, 0, 140); }
/* 12/8/26 ADP Payroll card, live: both schools' staff hours straight from the Bear Line time clocks
   (the same clock the director Payroll card reads), for the last pay period and the one in progress.
   Pay periods are 2 weeks starting the Monday of an even ISO week. Hours only, owner PIN only. */
if ($action === 'pay_live'){
  date_default_timezone_set('America/New_York');
  foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d0){ if (file_exists($d0.'/elc-sync-code.php')) include_once $d0.'/elc-sync-code.php'; }
  if (!defined('ELC_SYNC_CODE')) fail('Bear Line is not connected from here yet.', 503);
  $mon = strtotime('monday this week', strtotime(date('Y-m-d').' 12:00'));
  if (((int)date('W', $mon)) % 2 === 1) $mon = strtotime('-7 days', $mon);   // start of the current pay period
  $cur = [date('Y-m-d', $mon), date('Y-m-d', strtotime('+7 days', $mon))];
  $prev = [date('Y-m-d', strtotime('-14 days', $mon)), date('Y-m-d', strtotime('-7 days', $mon))];
  $weeks = array_merge($prev, $cur);
  $hm = function($s){ return preg_match('/^(\d{1,2}):(\d{2})/', (string)$s, $m) ? ((int)$m[1] * 60 + (int)$m[2]) : null; };
  $first = function($s){ $s = strtolower(preg_replace('/\([^)]*\)/', '', (string)$s)); $s = preg_replace('/\b(ms|mrs|mr|miss|dr)\b\.?/', ' ', $s); return preg_match("/[a-z']+/", $s, $m) ? str_replace("'", '', $m[0]) : ''; };
  /* 12/8/26 Mrs. Bear: not paid through ADP (Lori = tutor paid by contract through another agency; "Director" = test login). Same list as timesheet-api.php. */
  $NOT_PAYROLL = ['DeLand 2' => ['lori', 'director'], 'Sanford' => ['director']];
  $BLS = ['Sanford' => 'https://bearphonicsacademy.com/elc-94f077be04/bearline-api.php', 'DeLand 2' => 'https://bearphonicsacademy.com/elc-1ce53ee46c/bearline-api.php'];
  $today = date('Y-m-d'); $out = [];
  foreach ($BLS as $school => $url){
    $ctx = stream_context_create(['http'=>['method'=>'POST', 'header'=>"Content-Type: application/json\r\n", 'content'=>json_encode(['action'=>'hive_pay_weeks', 'code'=>ELC_SYNC_CODE, 'weeks'=>$weeks]), 'timeout'=>25, 'ignore_errors'=>true]]);
    $j = json_decode((string)@file_get_contents($url, false, $ctx), true);
    if (!is_array($j) || empty($j['ok'])){ $out[$school] = ['error'=>'Could not reach this school\'s Bear Line right now.']; continue; }
    $names = []; foreach ((array)($j['staff'] ?? []) as $x){ if (is_array($x) && ($x[0] ?? '') !== '') $names[] = (string)$x[0]; }
    $staff = [];
    foreach ($weeks as $w){
      $W = (array)($j['weeks'][$w] ?? []); $days = (array)($W['days'] ?? []); $log = (array)($W['log'] ?? []); $ts = (array)($W['ts'] ?? []);
      foreach (array_unique(array_merge(array_keys($log), array_keys($ts))) as $sid){
        $tot = 0; $probs = 0; $any = false; $snap = [];
        foreach ($days as $k){
          $d = $log[$sid][$k] ?? null; $m = [];
          foreach ((array)($d['punches'] ?? []) as $p){ $m[$p['type'] ?? ''] = $p['at'] ?? ''; }
          $in = $m['in'] ?? ''; $lo = $m['lunchOut'] ?? ''; $li = $m['lunchIn'] ?? ''; $ot = $m['out'] ?? '';
          $offT = (string)($d['off']['type'] ?? ''); $oh = ($offT !== '' && $offT !== 'Day off' && (float)($d['off']['hrs'] ?? 0) > 0) ? (float)$d['off']['hrs'] : 0;
          $snap[] = implode('~', [$k, $in, $lo, $li, $ot, $offT, (string)(0 + $oh)]);
          if ($in !== '' && $ot !== '' && $hm($in) !== null && $hm($ot) !== null){ $t = $hm($ot) - $hm($in); if ($lo !== '' && $li !== '' && $hm($lo) !== null && $hm($li) !== null) $t -= ($hm($li) - $hm($lo)); $tot += max(0, $t) / 60; }
          $tot += max(0, $oh);
          if (count((array)($d['punches'] ?? [])) || $offT !== '') $any = true;
          if (count((array)($d['punches'] ?? [])) && ($in === '' || ($ot === '' && $k < $today) || ($lo !== '' && $li === ''))) $probs++;
        }
        $r = $ts[$sid] ?? null; if (!$any && !$r) continue;
        if (in_array(strtolower(trim((string)$sid)), $NOT_PAYROLL[$school] ?? [], true)) continue;
        if (!isset($staff[$sid])){ $nm = ''; foreach ($names as $n){ if ($first($n) === $first($sid)){ $nm = $n; break; } } if ($nm === '') $nm = ($r['name'] ?? '') ?: ucfirst($sid); $staff[$sid] = ['name'=>$nm, 'w'=>[]]; }
        $staff[$sid]['w'][$w] = ['h'=>round($tot, 2), 'probs'=>$probs, 'signed'=>$r ? ((($r['fp'] ?? '') === implode('^', $snap)) ? (!empty($r['waived']) ? 'waived' : 'signed') : 'changed') : '', 'dir'=>!empty($W['signoff'])];
      }
    }
    uasort($staff, function($a, $b){ return strcmp($a['name'], $b['name']); });
    $out[$school] = ['staff'=>array_values($staff), 'signoff'=>array_map(function($w) use ($j){ return !empty($j['weeks'][$w]['signoff']); }, array_combine($weeks, $weeks))];
  }
  ok(['today'=>$today, 'prev'=>$prev, 'cur'=>$cur, 'schools'=>$out]);
}
$R = root(); if (!$R) fail('Storage is not available on the server.', 500);
$kind = $in['kind'] ?? 'other'; if (!isset($KINDS[$kind])) $kind = 'other';

if ($action === 'list'){
  $out = [];
  foreach ($KINDS as $k => $label){
    $d = $R.'/'.$k; $files = [];
    foreach ((is_dir($d) ? (glob($d.'/*') ?: []) : []) as $f){ if (is_file($f)) $files[] = ['name'=>basename($f), 'size'=>filesize($f), 'at'=>date('c', filemtime($f))]; }
    usort($files, function($a, $b){ return strcmp($b['at'], $a['at']) ?: strcmp($b['name'], $a['name']); });
    $out[] = ['kind'=>$k, 'label'=>$label, 'files'=>$files];
  }
  ok(['kinds'=>$out]);
}

if ($action === 'upload'){
  if (empty($_FILES['files'])) fail('No file was attached.');
  $d = $R.'/'.$kind; if (!is_dir($d)) @mkdir($d, 0750, true);
  $F = $_FILES['files']; $names = (array)$F['name']; $tmp = (array)$F['tmp_name']; $err = (array)$F['error']; $saved = [];
  foreach ($names as $i => $nm){
    if (($err[$i] ?? 1) !== UPLOAD_ERR_OK) fail('Upload failed for '.$nm.' (error '.($err[$i] ?? '?').').');
    $n = clean_name($nm); $ext = strtolower(pathinfo($n, PATHINFO_EXTENSION));
    if (!in_array($ext, ['pdf','docx','xlsx','png','jpg'], true)) fail('Only PDF, Word, Excel or image files.');
    $dest = $d.'/'.$n;
    if (is_file($dest)){ $b = pathinfo($n, PATHINFO_FILENAME); $dest = $d.'/'.$b.' (v'.date('mdHi').').'.$ext; }
    if (!move_uploaded_file($tmp[$i], $dest)) fail('Could not save '.$nm.'.', 500);
    $saved[] = basename($dest);
  }
  ok(['saved'=>$saved, 'kind'=>$kind]);
}

$name = clean_name($in['name'] ?? ''); $f = $R.'/'.$kind.'/'.$name;
if (!$name || !is_file($f)) fail('File not found.', 404);

if ($action === 'get'){
  $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
  $mime = ['pdf'=>'application/pdf','docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document','xlsx'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','png'=>'image/png','jpg'=>'image/jpeg'][$ext] ?? 'application/octet-stream';
  header('Content-Type: '.$mime); header('Content-Length: '.filesize($f)); readfile($f); exit;
}
if ($action === 'delete'){ @unlink($f); ok(['deleted'=>$name]); }
fail('Unknown action.');
