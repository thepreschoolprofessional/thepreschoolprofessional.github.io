<?php
/* ============================================================
THE HIVE — Bear Line alerts API (built 12/11/26).
Director PIN = that school's alerts. Owner PIN = both schools.
Actions: list (new alerts since a time, for the pop-ups), catalog, settings_get, settings_set (owner only), test.
The alerts themselves are written by alerts.inc.php (hive_alert) from the pages where things happen.
Phone pushes (Pushover) need hive-pushover.php OUTSIDE public_html, next to hive-token.php:
  <?php define('PUSHOVER_TOKEN','...'); define('PUSHOVER_OWNER','...'); define('PUSHOVER_DELAND',''); define('PUSHOVER_SANFORD','');
============================================================ */
require_once __DIR__.'/alerts.inc.php';
$__t = '';
foreach ([dirname(__DIR__, 2).'/hive-token.php', dirname(__DIR__).'/hive-token.php', __DIR__.'/hive-token.php'] as $__f){
  if (file_exists($__f)){ include_once $__f; if (defined('HIVE_TOKEN') && HIVE_TOKEN !== 'PASTE_YOUR_AIRTABLE_TOKEN_HERE'){ $__t = HIVE_TOKEN; break; } }
}
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
function fail($msg, $code = 400){ http_response_code($code); echo json_encode(['error'=>$msg]); exit; }
if ($__t === '') fail('Not connected yet.', 503);
define('PIN_CACHE', sys_get_temp_dir().'/hive_pins_cache.json');
function get_pins(){
  global $__t;
  if (file_exists(PIN_CACHE) && time() - filemtime(PIN_CACHE) < 300){ $c = json_decode((string)file_get_contents(PIN_CACHE), true); if (is_array($c) && $c) return $c; }
  $ctx = stream_context_create(['http'=>['method'=>'GET', 'header'=>"Authorization: Bearer ".$__t."\r\n", 'ignore_errors'=>true, 'timeout'=>20]]);
  $res = json_decode((string)@file_get_contents('https://api.airtable.com/v0/app2HNkUSJqx9IkYZ/'.rawurlencode('Portal Access').'?maxRecords=10', false, $ctx), true);
  $pins = [];
  foreach (($res['records'] ?? []) as $r){ $role = strtolower(trim($r['fields']['Role'] ?? '')); $pin = strtoupper(trim($r['fields']['PIN'] ?? '')); if ($role && $pin) $pins[$pin] = $role; }
  if ($pins) file_put_contents(PIN_CACHE, json_encode($pins));
  return $pins;
}
$in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) fail('Bad request');
$pin = strtoupper(trim((string)($in['pin'] ?? ''))); $pins = get_pins();
if ($pin === '' || !isset($pins[$pin])){ usleep(300000); fail('Please sign in again.', 401); }
$role = $pins[$pin];
$schools = $role === 'owner' ? ['DeLand 2', 'Sanford'] : ($role === 'director-deland' ? ['DeLand 2'] : ($role === 'director-sanford' ? ['Sanford'] : []));
if (!$schools) fail('Alerts are for directors and the owner.', 403);
$action = (string)($in['action'] ?? '');
$cat = hive_alert_catalog();

if ($action === 'list'){
  hive_alert_due(); /* daily 9:15 / 3:30 reminders also go out from any open portal */
  $since = (int)($in['since'] ?? 0); $now = time(); if ($since < $now - 86400) $since = $now - 86400;
  $d = hive_alert_dir(); $out = [];
  foreach ($schools as $s){
    $f = $d ? $d.'/'.hive_alert_slug($s).'.json' : ''; if (!$f || !is_file($f)) continue;
    $l = json_decode((string)file_get_contents($f), true); if (!is_array($l)) continue;
    foreach ($l as $x){ if ((int)($x['at'] ?? 0) <= $since) continue; $t = (string)($x['to'] ?? ''); if (($t === 'owner' && $role !== 'owner') || ($t === 'director' && $role === 'owner')) continue; $out[] = $x; }
  }
  usort($out, function($a, $b){ return (int)$a['at'] - (int)$b['at']; });
  echo json_encode(['ok'=>true, 'now'=>$now, 'role'=>$role === 'owner' ? 'owner' : 'director', 'schools'=>$schools, 'list'=>array_slice($out, -20)]); exit;
}
if ($action === 'catalog'){
  $o = []; foreach ($cat as $k => $c){ if ($k === 'test') continue; $o[] = ['key'=>$k, 'title'=>$c[0], 'says'=>$c[1], 'group'=>$c[2], 'opens'=>$c[3], 'important'=>$c[4]]; }
  echo json_encode(['ok'=>true, 'list'=>$o, 'settings'=>hive_alert_settings(), 'phones'=>(function(){ $p = hive_alert_phones(); return $p ? ['owner'=>$p['owner'] !== '', 'deland'=>$p['deland'] !== '', 'sanford'=>$p['sanford'] !== ''] : false; })()]); exit;
}
if ($action === 'settings_get'){ echo json_encode(['ok'=>true, 'settings'=>hive_alert_settings()]); exit; }
if ($action === 'settings_set'){
  if ($role !== 'owner') fail('Only the owner can change alert settings.', 403);
  $s = hive_alert_settings(); $n = $in['settings'] ?? [];
  foreach (['deland2', 'sanford'] as $sl){ if (isset($n['off'][$sl]) && is_array($n['off'][$sl])) $s['off'][$sl] = array_values(array_intersect(array_keys($cat), $n['off'][$sl])); }
  if (isset($n['quiet']) && is_array($n['quiet'])){
    $s['quiet']['on'] = !empty($n['quiet']['on']);
    foreach (['from', 'to'] as $k){ if (preg_match('/^\d{2}:\d{2}$/', (string)($n['quiet'][$k] ?? ''))) $s['quiet'][$k] = $n['quiet'][$k]; }
  }
  $d = hive_alert_dir(); if (!$d || file_put_contents($d.'/settings.json', json_encode($s), LOCK_EX) === false) fail('Could not save.', 500);
  echo json_encode(['ok'=>true, 'settings'=>$s]); exit;
}
if ($action === 'phones_set'){
  if ($role !== 'owner') fail('Only the owner can set up phone alerts.', 403);
  $k = function($v, $list){ $v = preg_replace('/\s+/', '', (string)$v); if ($v === '') return ''; foreach (explode(',', $v) as $x){ if (!preg_match('/^[A-Za-z0-9]{30}$/', $x)) fail('A Pushover key is 30 letters and numbers. Check: '.substr($x, 0, 6).'…'); } if (!$list && strpos($v, ',') !== false) fail('Only one app token.'); return $v; };
  $cur = hive_alert_phones() ?: ['token'=>'', 'owner'=>'', 'deland'=>'', 'sanford'=>''];
  $n = ['token'=>$k($in['token'] ?? $cur['token'], false)];
  foreach (['owner', 'deland', 'sanford'] as $w) $n[$w] = array_key_exists($w, $in) ? $k($in[$w], true) : $cur[$w];
  if ($n['token'] === '') fail('Add the app token.');
  $d = hive_alert_dir(); if (!$d || file_put_contents($d.'/phones.json', json_encode($n), LOCK_EX) === false) fail('Could not save.', 500);
  @chmod($d.'/phones.json', 0640);
  echo json_encode(['ok'=>true, 'phones'=>['owner'=>$n['owner'] !== '', 'deland'=>$n['deland'] !== '', 'sanford'=>$n['sanford'] !== '']]); exit;
}
if ($action === 'test'){
  $s = hive_alert_school($in['school'] ?? $schools[0]); if (!in_array($s, $schools, true)) fail('Not your school.', 403);
  $k = (string)($in['key'] ?? 'test'); if (!isset($cat[$k])) $k = 'test';
  $msg = trim(mb_substr(strip_tags((string)($in['detail'] ?? '')), 0, 120));
  $ok = $msg !== '' ? hive_alert($s, $k, $msg) : hive_alert($s, $k, ($k === 'test' ? '' : 'TEST · ').'Sent from '.($role === 'owner' ? 'the Owner Portal' : 'the Director Portal').'. If you hear this, alerts work.');
  echo json_encode(['ok'=>(bool)$ok]); exit;
}
fail('Unknown action');
