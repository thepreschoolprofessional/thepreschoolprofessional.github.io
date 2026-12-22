<?php
/* THE HIVE: lobby TV page (lobby.html), 12/22/26, Mrs. Bear, both schools.
   POST {action:login, pin}   director PIN (either school) or Mrs. Bear's -> signed cookie, so a TV tablet stays signed in 90 days.
   GET  ?me                   is this device signed in?   POST {action:logout}
   GET  ?f=name               one file from tv/ (videos, pictures, now.json). Signed-in devices only; tv/ itself is closed by tv/.htaccess.
   GET  ?birthdays=deland|sanford   this month's birthday FIRST NAMES for the daily screen (lobby-daily.html). Signed-in devices only.
   POST {action:request,...}  a request for the nightly check, saved in Airtable "Lobby TV Requests". A director can ask for their
                              own school or for both schools. */
header('Content-Type: application/json; charset=utf-8'); header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
date_default_timezone_set('America/New_York');
const LR_BASE = 'https://api.airtable.com/v0/app2HNkUSJqx9IkYZ/';
function fail($m, $c = 400){ http_response_code($c); echo json_encode(['error'=>$m]); exit; }
require __DIR__.'/staff-pin.inc.php';
if (sp_token() === '') fail('Not connected yet.', 503);

const LR_DAYS = 90;
function lr_sign($role, $exp){ return hash_hmac('sha256', $role.'|'.$exp, hash('sha256', 'lobby-page|'.sp_token())); }
function lr_role(){
  $c = $_COOKIE['lobbytv'] ?? '';
  if (!is_string($c) || !preg_match('/^(owner|director-deland|director-sanford)\.(\d{10})\.([a-f0-9]{64})$/', $c, $m)) return '';
  return (int)$m[2] > time() && hash_equals(lr_sign($m[1], $m[2]), $m[3]) ? $m[1] : '';
}
function lr_cookie($v, $exp){
  setcookie('lobbytv', $v, ['expires'=>$exp, 'path'=>rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/hive/x'), '/').'/', 'httponly'=>true, 'samesite'=>'Lax',
    'secure'=>!empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https']);
}
/* Sends a file and answers "part of the file" asks, which video players need. */
function lr_file($path, $type){
  $size = filesize($path); $a = 0; $b = $size - 1;
  header('Content-Type: '.$type); header('Cache-Control: private, '.($type === 'application/json' ? 'no-store' : 'max-age=604800')); header('Accept-Ranges: bytes');
  if (preg_match('/^bytes=(\d*)-(\d*)$/', $_SERVER['HTTP_RANGE'] ?? '', $m) && $m[1].$m[2] !== ''){
    if ($m[1] === '') $a = max(0, $size - (int)$m[2]); else { $a = (int)$m[1]; if ($m[2] !== '') $b = min($b, (int)$m[2]); }
    if ($a > $b){ http_response_code(416); header('Content-Range: bytes */'.$size); exit; }
    http_response_code(206); header("Content-Range: bytes $a-$b/$size");
  }
  header('Content-Length: '.($b - $a + 1)); while (ob_get_level()) ob_end_clean(); @set_time_limit(0);
  $h = fopen($path, 'rb'); fseek($h, $a); $left = $b - $a + 1;
  while ($left > 0 && !feof($h) && !connection_aborted()){ $d = fread($h, min(262144, $left)); if ($d === false || $d === '') break; echo $d; flush(); $left -= strlen($d); }
  exit;
}

function lr_at($method, $path, $body = null){
  $h = 'Authorization: Bearer '.sp_token()."\r\nContent-Type: application/json\r\n";
  $o = ['method'=>$method, 'header'=>$h, 'ignore_errors'=>true, 'timeout'=>20]; if ($body !== null) $o['content'] = json_encode($body);
  $j = json_decode((string)@file_get_contents(LR_BASE.$path, false, stream_context_create(['http'=>$o])), true);
  return is_array($j) ? $j : [];
}
/* This month's birthdays: enrolled children (Room Children) and staff, first names only, in date order. Kept for an hour. */
function lr_birthdays($school){
  $cf = sys_get_temp_dir().'/hive_lobbybd_'.md5($school.sp_token()).'.json'; $c = is_file($cf) ? json_decode((string)file_get_contents($cf), true) : null; $mk = date('Y-m');
  $had = is_array($c) && ($c['m'] ?? '') === $mk; if ($had && $c['t'] > time() - 3600) return $c['n'];
  $b = []; $off = '';
  for ($i = 0; $i < 8; $i++){
    $j = lr_at('GET', 'tblpEsTQ8EKbe63FA?pageSize=100'.($off !== '' ? '&offset='.rawurlencode($off) : '')); if (!isset($j['records'])) return $had ? $c['n'] : [];
    foreach ($j['records'] as $r){ $f = $r['fields'] ?? [];
      if (($f['School'] ?? '') !== $school || !in_array(strtolower((string)($f['Status'] ?? '')), ['', 'active', 'enrolled'], true)) continue;
      if (!preg_match('/^\d{4}-(\d{2})-(\d{2})/', (string)($f['DOB'] ?? ''), $m) || $m[1] !== date('m')) continue;
      $nm = trim((string)($f['Child'] ?? '')); if ($nm !== '') $b[mb_strtolower($nm)] = [(int)$m[2], preg_split('/\s+/', $nm)[0]];   // same child in two rooms counts once
    }
    $off = (string)($j['offset'] ?? ''); if ($off === '') break;
  }
  foreach ([dirname(__DIR__, 2), dirname(__DIR__)] as $d){ $p = $d.'/hive-vault/'.($school === 'Sanford' ? 'sanford' : 'deland-2').'/staff-birthdays.json'; if (!is_file($p)) continue;
    foreach ((array)json_decode((string)file_get_contents($p), true) as $s){ $nm = is_array($s) ? trim((string)($s['name'] ?? '')) : '';
      if ($nm !== '' && preg_match('/^(\d{2})-(\d{2})$/', (string)($s['md'] ?? ''), $m) && $m[1] === date('m')) $b['staff '.$nm] = [(int)$m[2], $nm]; }
    break; }
  usort($b, function($x, $y){ return $x[0] - $y[0]; }); $n = array_column($b, 1);
  @file_put_contents($cf, json_encode(['m'=>$mk, 't'=>time(), 'n'=>$n]), LOCK_EX); return $n;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'){
  if (isset($_GET['me'])){ echo json_encode(['role'=>lr_role()]); exit; }
  if (lr_role() === '') fail('Sign in with the director PIN.', 401);
  if (isset($_GET['birthdays'])){
    $s = $_GET['birthdays']; if (!in_array($s, ['deland', 'sanford'], true)) fail('Pick a school.');
    if (lr_role() !== 'owner' && lr_role() !== 'director-'.$s) fail('That is the other school.', 403);
    echo json_encode(['names'=>lr_birthdays($s === 'sanford' ? 'Sanford' : 'DeLand 2')]); exit;
  }
  $f = $_GET['f'] ?? ''; $types = ['mp4'=>'video/mp4', 'jpg'=>'image/jpeg', 'json'=>'application/json'];
  if (!is_string($f) || !preg_match('/^[a-z0-9-]+\.(mp4|jpg|json)$/', $f, $m) || !is_file(__DIR__.'/tv/'.$f)) fail('Not found', 404);
  lr_file(__DIR__.'/tv/'.$f, $types[$m[1]]);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fail('Bad request', 405);
$in = json_decode((string)file_get_contents('php://input', false, null, 0, 20000), true); if (!is_array($in)) fail('Bad request');
$act = $in['action'] ?? '';
if ($act === 'logout'){ lr_cookie('', 1); echo json_encode(['ok'=>true]); exit; }

function lr_text($v, $n){ return is_string($v) ? mb_substr(trim((string)preg_replace('/[^\P{C}\n]/u', '', $v)), 0, $n) : ''; }
function lr_date($v){ if (!is_string($v) || $v === '') return ''; if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) fail('Check the dates.'); return $v; }

if ($act === 'login'){   // 8 wrong tries per 15 minutes
  $lk = sys_get_temp_dir().'/lobbypin_'.md5($_SERVER['REMOTE_ADDR'] ?? 'x');
  $n = (is_file($lk) && filemtime($lk) > time() - 900) ? (int)file_get_contents($lk) : 0;
  if ($n >= 8) fail('Too many tries. Wait 15 minutes.', 429);
  $pin = strtoupper(lr_text($in['pin'] ?? '', 40)); if ($pin === '') fail('Type the director PIN.', 401);
  $j = lr_at('GET', 'Portal%20Access?pageSize=100'); if (!isset($j['records'])) fail('Can\'t check the PIN right now. Try again.', 503);
  $role = '';
  foreach ($j['records'] as $r){
    $p = strtoupper(trim((string)($r['fields']['PIN'] ?? ''))); $x = strtolower(trim((string)($r['fields']['Role'] ?? '')));
    if ($p !== '' && in_array($x, ['owner', 'director-deland', 'director-sanford'], true) && hash_equals($p, $pin)) $role = $x;
  }
  if ($role === '' && preg_match('/^\d{4}$/', $pin) && sp_owner_pin($pin)) $role = 'owner';
  if ($role === ''){ @file_put_contents($lk, (string)($n + 1), LOCK_EX); fail('That is not a director PIN.', 403); }
  @unlink($lk); $brief = !empty($in['brief']);   // opened inside the Bear Line app: gone when the browser closes, 12 hours at most
  $e = time() + ($brief ? 43200 : LR_DAYS * 86400);
  if (!$brief || lr_role() !== $role) lr_cookie($role.'.'.$e.'.'.lr_sign($role, (string)$e), $brief ? 0 : $e);
  echo json_encode(['ok'=>true, 'role'=>$role]); exit;
}
if ($act !== 'request') fail('Bad request');
$role = lr_role(); if ($role === '') fail('Please sign in again.', 401);

$what = lr_text($in['what'] ?? '', 600); $who = str_replace("\n", ' ', lr_text($in['who'] ?? '', 60));
$school = $in['school'] ?? ''; $kind = $in['kind'] ?? '';
if (($role === 'director-sanford' && $school === 'DeLand') || ($role === 'director-deland' && $school === 'Sanford')) fail('Pick your own school, or Both schools.', 403);
if ($what === '') fail('Type what it should say.'); if ($who === '') fail('Type your name.');
if (!in_array($school, ['DeLand', 'Sanford', 'Both schools'], true)) fail('Pick a school.');
if (!in_array($kind, ['Announcement', 'Idea for a new video', 'Fix or take something off'], true)) fail('Pick what kind it is.');
$from = lr_date($in['from'] ?? ''); $until = lr_date($in['until'] ?? '');
if ($from !== '' && $until !== '' && $until < $from) fail('The last day is before the first day.');

$f = ['fld6iN3r4y9AZHhVb'=>$what, 'fldoYcNqIJ4ZHWAzQ'=>$school, 'fld9yK4zOxZl11Ee5'=>$kind, 'fldXoxO625UtyAiRX'=>$who];
if ($from !== '') $f['fldUT2UHh9qdMYjuQ'] = $from; if ($until !== '') $f['fld4xfaOFidQpkL5E'] = $until;
$j = lr_at('POST', 'tblzrP7zZreptI3ZG', ['fields'=>$f]);
if (empty($j['id'])) fail('It did not save. Please try again.', 502);
echo json_encode(['ok'=>true]);
