<?php
/* THE HIVE: lobby TV screen (12/22/26, Mrs. Bear, both schools). Used by tv.html (the TV) and tv-messages.html (directors).
   data   {school, key?}      public: the director messages showing today. Birthday FIRST NAMES for the month are added only when the TV
                              has a key, so children's names are never on an open web page.
   unlock {school, pin}       director PIN -> a key for that one TV and school, good for 400 days.
   list / save / remove       director PIN every time. Messages are kept in hive-vault/<school>/tv-messages.json. */
header('Content-Type: application/json; charset=utf-8'); header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
date_default_timezone_set('America/New_York');
function fail($m, $c = 400){ http_response_code($c); echo json_encode(['error'=>$m]); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fail('Bad request', 405);
require __DIR__.'/staff-pin.inc.php';
if (sp_token() === '') fail('Not connected yet.', 503);
$in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) fail('Bad request');
$school = (string)($in['school'] ?? ''); if (!in_array($school, ['Sanford', 'DeLand 2'], true)) fail('Pick a school.');
$act = (string)($in['action'] ?? '');

function tv_at($table){
  $out = []; $off = ''; $ctx = stream_context_create(['http'=>['header'=>'Authorization: Bearer '.sp_token()."\r\n", 'ignore_errors'=>true, 'timeout'=>20]]);
  for ($i = 0; $i < 8; $i++){
    $j = json_decode((string)@file_get_contents('https://api.airtable.com/v0/app2HNkUSJqx9IkYZ/'.rawurlencode($table).'?pageSize=100'.($off !== '' ? '&offset='.rawurlencode($off) : ''), false, $ctx), true);
    if (!is_array($j) || !isset($j['records'])) return null;
    foreach ($j['records'] as $r) $out[] = $r['fields'] ?? [];
    $off = (string)($j['offset'] ?? ''); if ($off === '') break;
  }
  return $out;
}
function tv_dir($school){
  foreach ([dirname(__DIR__, 2).'/hive-vault', dirname(__DIR__).'/hive-vault'] as $c){
    if (!is_dir($c)) @mkdir($c, 0750, true);
    if (is_dir($c) && is_writable($c)){ $d = $c.'/'.preg_replace('/[^a-z0-9]+/', '-', strtolower($school)); if (!is_dir($d)) @mkdir($d, 0750, true); return is_writable($d) ? $d : null; }
  }
  return null;
}
function tv_read($f){ $j = is_file($f) ? json_decode((string)file_get_contents($f), true) : []; return is_array($j) ? $j : []; }
function tv_sign($school, $exp){ return hash_hmac('sha256', $school.'|'.$exp, hash('sha256', 'lobby-tv|'.sp_token())); }
function tv_key_ok($school, $k){ return is_string($k) && preg_match('/^(\d{10})\.([a-f0-9]{64})$/', $k, $m) && (int)$m[1] > time() && hash_equals(tv_sign($school, $m[1]), $m[2]); }
/* Only this school's director (Portal Access) or Mrs. Bear. 8 wrong tries per 15 minutes. */
function tv_need_director($school, $pin){
  $lk = sys_get_temp_dir().'/tvpin_'.md5($_SERVER['REMOTE_ADDR'] ?? 'x'); $n = (is_file($lk) && filemtime($lk) > time() - 900) ? (int)file_get_contents($lk) : 0;
  if ($n >= 8) fail('Too many tries. Wait 15 minutes.', 429);
  $pin = strtoupper(trim((string)$pin)); if ($pin === '' || strlen($pin) > 40) fail('Type the director PIN.', 401);
  $rows = tv_at('Portal Access'); if ($rows === null) fail('Can\'t check the PIN right now. Try again.', 503);
  $roles = ['owner', $school === 'Sanford' ? 'director-sanford' : 'director-deland'];
  foreach ($rows as $f){ $p = strtoupper(trim((string)($f['PIN'] ?? ''))); if ($p !== '' && hash_equals($p, $pin) && in_array(strtolower(trim((string)($f['Role'] ?? ''))), $roles, true)){ @unlink($lk); return; } }
  if (preg_match('/^\d{4}$/', $pin) && sp_owner_pin($pin)){ @unlink($lk); return; }
  @file_put_contents($lk, (string)($n + 1)); fail('That is not the director PIN for this school.', 403);
}
function tv_birthdays($school, $dir){
  $cf = sys_get_temp_dir().'/hive_tvbd_'.md5($school.sp_token()).'.json'; $c = tv_read($cf); $mk = date('Y-m');
  if (($c['m'] ?? '') === $mk && ($c['t'] ?? 0) > time() - 3600) return $c['n'];
  $rows = tv_at('tblpEsTQ8EKbe63FA'); if ($rows === null) return ($c['m'] ?? '') === $mk ? $c['n'] : [];
  $b = [];
  foreach ($rows as $f){
    if (($f['School'] ?? '') !== $school) continue; $st = strtolower((string)($f['Status'] ?? '')); if ($st !== '' && $st !== 'active' && $st !== 'enrolled') continue;
    if (!preg_match('/^\d{4}-(\d{2})-(\d{2})/', (string)($f['DOB'] ?? ''), $m) || $m[1] !== date('m')) continue;
    $nm = trim((string)($f['Child'] ?? '')); if ($nm === '') continue;
    $b[mb_strtolower($nm)] = [(int)$m[2], preg_split('/\s+/', $nm)[0]];     // same child in two rooms counts once
  }
  $sb = $dir ? tv_read($dir.'/staff-birthdays.json') : [];
  foreach ($sb as $s){ if (preg_match('/^(\d{2})-(\d{2})$/', (string)($s['md'] ?? ''), $m) && $m[1] === date('m') && trim((string)($s['name'] ?? '')) !== '') $b['staff '.$s['name']] = [(int)$m[2], trim((string)$s['name'])]; }
  usort($b, function($x, $y){ return $x[0] - $y[0]; });
  $n = array_values(array_map(function($x){ return $x[1]; }, $b));
  @file_put_contents($cf, json_encode(['m'=>$mk, 't'=>time(), 'n'=>$n])); return $n;
}

$dir = tv_dir($school); $file = $dir ? $dir.'/tv-messages.json' : null;
if ($act === 'data'){
  $t = date('Y-m-d'); $out = [];
  foreach ($file ? tv_read($file) : [] as $m){ if ($m['from'] <= $t && $m['until'] >= $t) $out[] = ['title'=>$m['title'], 'body'=>$m['body'], 'big'=>!empty($m['big'])]; }
  echo json_encode(['messages'=>$out, 'birthdays'=>tv_key_ok($school, $in['key'] ?? '') ? tv_birthdays($school, $dir) : null]); exit;
}
tv_need_director($school, $in['pin'] ?? '');
if ($act === 'unlock'){ $e = (string)(time() + 400 * 86400); echo json_encode(['key'=>$e.'.'.tv_sign($school, $e)]); exit; }
if (!$file) fail('Could not open the storage. Try again.', 500);
if ($act === 'save' || $act === 'remove'){
  $lock = fopen($file.'.lock', 'c'); if (!$lock || !flock($lock, LOCK_EX)) fail('Could not save. Try again.', 500);
  $list = tv_read($file);
  if ($act === 'save'){
    $tx = function($v, $n){ return mb_substr(trim(preg_replace('/[^\P{C}\n]/u', '', (string)$v)), 0, $n); };
    $title = str_replace("\n", ' ', $tx($in['title'] ?? '', 50)); $body = $tx($in['body'] ?? '', 160);
    $from = (string)($in['from'] ?? ''); $until = (string)($in['until'] ?? '');
    if ($title === '') fail('Type a headline.');
    foreach ([$from, $until] as $d){ if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) fail('Pick both dates.'); }
    if ($until < $from) fail('The last day is before the first day.');
    $list = array_values(array_filter($list, function($m){ return $m['until'] >= date('Y-m-d', time() - 30 * 86400); }));
    if (count($list) >= 20) fail('There are already 20 messages. Take one down first.');
    $list[] = ['id'=>bin2hex(random_bytes(5)), 'title'=>$title, 'body'=>$body, 'big'=>!empty($in['big']), 'from'=>$from, 'until'=>$until];
  } else $list = array_values(array_filter($list, function($m) use ($in){ return $m['id'] !== (string)($in['id'] ?? ''); }));
  if (file_put_contents($file, json_encode($list), LOCK_EX) === false) fail('Could not save. Try again.', 500);
  flock($lock, LOCK_UN);
} elseif ($act !== 'list') fail('Bad request');
echo json_encode(['messages'=>tv_read($file)]);
