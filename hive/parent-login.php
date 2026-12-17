<?php
/* THE HIVE — Parent Portal sign-in with each parent's OWN 4-digit Bear Line family PIN (12/7/26, Mrs. Bear, both schools).
   It is the same PIN the parent types on the Bear Line sign-in tablet at the front door. The PIN is checked server-to-server
   with that school's Bear Line (bearline-family.php fam_pin, the same check My Child uses) and is never stored.
   There is NO shared Parent Portal PIN any more: the "parent-sanford" / "parent-deland" Portal Access rows hold a random
   key that changes every day (sp_parent_key) and is only handed out after a good Bear Line PIN.
   This only opens the Parent Portal. My Child still asks for the PIN again and stays behind its own gate (reenroll.inc.php mc_login).
   POST {school, pin}  -> {ok, key, role:'parent', school, who, pass}   (pass = signed parent pass, 30 days, for "keep me signed in")
   POST {school, pass} -> same answer from a saved parent pass (no PIN typed). */
header('Content-Type: application/json; charset=utf-8'); header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
function fail($m, $c = 400){ http_response_code($c); echo json_encode(['error'=>$m]); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fail('Bad request', 405);
require __DIR__.'/staff-pin.inc.php';
if (sp_token() === '') fail('The portal is not connected yet. Please call the front office.', 503);
$in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) fail('Bad request');
$school = (string)($in['school'] ?? '');
if (!in_array($school, ['Sanford', 'DeLand 2'], true)) fail('Pick your school first.');

/* Parent passes use their own secret, so a parent pass can never open the Teacher Portal (and a staff pass never opens this). */
function pp_secret(){ return hash('sha256', 'parent-pin-pass|'.sp_token()); }
function pp_pass_make($school, $who, $secs){ $p = rtrim(strtr(base64_encode(json_encode(['s'=>$school, 'w'=>$who, 'e'=>time() + $secs])), '+/', '-_'), '='); return $p.'.'.hash_hmac('sha256', $p, pp_secret()); }
function pp_pass_read($t, $school){
  if (!is_string($t) || strpos($t, '.') === false || strlen($t) > 600) return null;
  list($p, $h) = explode('.', $t, 2); if (!hash_equals(hash_hmac('sha256', $p, pp_secret()), $h)) return null;
  $d = json_decode((string)base64_decode(strtr($p, '-_', '+/')), true);
  if (!is_array($d) || (int)($d['e'] ?? 0) < time() || ($d['s'] ?? '') !== $school) return null;
  return $d;
}
/* 15 wrong PINs per 10 minutes per address (a little more room than staff: many families share the school wifi). */
function pp_rate_file(){ return sys_get_temp_dir().'/hive_parentpin_rate_'.md5($_SERVER['REMOTE_ADDR'] ?? '').'.json'; }
function pp_rate_list(){ $a = json_decode((string)@file_get_contents(pp_rate_file()), true); $cut = time() - 600; return array_values(array_filter(is_array($a) ? $a : [], function($t) use ($cut){ return $t > $cut; })); }

if (!empty($in['pass'])){
  $d = pp_pass_read((string)$in['pass'], $school);
  if (!$d) fail('Please type your 4-digit PIN again.', 401);
  $who = (string)($d['w'] ?? '');
} else {
  if (count(pp_rate_list()) >= 15) fail('Too many wrong tries. Please wait 10 minutes, or ask the front office for your PIN.', 429);
  $pin = preg_replace('/\D/', '', (string)($in['pin'] ?? ''));
  if (strlen($pin) !== 4) fail('Type the 4-digit PIN you use on the sign-in tablet at school.');
  foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d0){ if (file_exists($d0.'/elc-sync-code.php')) include_once $d0.'/elc-sync-code.php'; }
  if (!defined('ELC_SYNC_CODE')) fail('The portal is not connected yet. Please call the front office.', 503);
  $u = ($school === 'Sanford') ? 'https://bearphonicsacademy.com/elc-94f077be04/bearline-family.php' : 'https://bearphonicsacademy.com/elc-1ce53ee46c/bearline-family.php';
  $ctx = stream_context_create(['http'=>['method'=>'POST', 'header'=>"Content-Type: application/json\r\n", 'content'=>json_encode(['action'=>'fam_pin', 'pin'=>$pin, 'code'=>ELC_SYNC_CODE]), 'timeout'=>15, 'ignore_errors'=>true]]);
  $j = json_decode((string)@file_get_contents($u, false, $ctx), true);
  $bad = 'That PIN did not match. Use the same 4-digit PIN you type on the sign-in tablet at '.$school.'.';
  /* 12/15/26 Mrs. Bear: staff on $SP_PARENT_ONLY (Miss Lori) open the Parent Portal with their own clock-in PIN. No other staff PIN does. */
  if (is_array($j) && ($j['error'] ?? '') === 'wrong_pin'){
    $sj = sp_bearline_pin($school, $pin);
    if (!empty($sj['ok']) && sp_parent_only($school, (string)($sj['name'] ?? ''))) $j = ['ok'=>true, 'kids'=>['staff'], 'who'=>trim((string)$sj['name'])];
  }
  if (!is_array($j) || empty($j['ok'])){
    if (is_array($j) && ($j['error'] ?? '') === 'wrong_pin'){ $a = pp_rate_list(); $a[] = time(); @file_put_contents(pp_rate_file(), json_encode($a)); usleep(400000); fail($bad, 401); }
    fail('The sign-in system did not answer. Please try again in a minute.', 502);
  }
  if (empty($j['kids'])) fail('No children are on that PIN yet. Please ask the front office.', 401);
  $who = trim((string)($j['who'] ?? ''));
}
$key = sp_parent_key($school);
if ($key === '') fail('The Parent Portal sign-in is not set up for this school yet. Please call the front office.', 503);
echo json_encode(['ok'=>true, 'key'=>$key, 'role'=>'parent', 'school'=>$school, 'who'=>$who, 'pass'=>pp_pass_make($school, $who, 30 * 86400)]);
