<?php
/* THE HIVE — Staff sign their OWN Food Program Personnel Activity Report (PAR) on screen (12/10/26, Mrs. Bear, both schools).
   The director fills the PAR in the DCF Binder Month-End Packet (dcf.html, PAR tab, Airtable "Monthly Forms", Form=PAR).
   The staff member opens par-sign.html on a phone or tablet, picks the school, types the same 4-digit PIN they clock in
   with (checked against that school's Bear Line, never stored), sees only their own PAR(s), and signs. The signature goes
   into the PAR's sp.sigE with today's date in sp.sigdate. The director still signs the bottom (sp.sigD) in the DCF Binder.
   POST {action:'load', school, pin}                       -> {ok, name, pars:[{id, month, emp, title, days, sp(no images), signed}]}
   POST {action:'sign', school, pin, id, sig:dataURL}       -> {ok}
   A staff member can only see and sign PARs whose Employee name matches their own Bear Line name (first name match).
   12/10/26: instead of pin, a Bear Line pass {bl} works too (the staff member already typed their PIN on the Bear Line tablet;
   the 30-minute pass is checked by that school's Bear Line, same as the cleaning charts). {action:'pending', bl} -> {ok, n}
   lets the Bear Line staff screen show a "Sign my Food Program form" button only when something is waiting. */
$__o = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($__o === 'https://bearphonicsacademy.com' || $__o === 'https://www.bearphonicsacademy.com'){ header('Access-Control-Allow-Origin: '.$__o); header('Vary: Origin'); header('Access-Control-Allow-Methods: POST'); header('Access-Control-Allow-Headers: Content-Type'); }
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS'){ http_response_code(204); exit; }
header('Content-Type: application/json; charset=utf-8'); header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
function fail($m, $c = 400){ http_response_code($c); echo json_encode(['error'=>$m]); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fail('Bad request', 405);
require __DIR__.'/staff-pin.inc.php';
if (sp_token() === '') fail('The portal is not connected yet. Tell Mrs. Bear.', 503);
$in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) fail('Bad request');
$school = (string)($in['school'] ?? '');
if (!in_array($school, ['Sanford', 'DeLand 2'], true)) fail('Pick your school first.');
$act = (string)($in['action'] ?? '');

/* who is this? Either a Bear Line pass (bl) or the staff member's own 4-digit clock-in PIN. */
$blp = (string)($in['bl'] ?? '');
if ($blp !== ''){
  $pp = explode('.', $blp, 2); $pl = json_decode((string)base64_decode(strtr($pp[0] ?? '', '-_', '+/')), true);
  $ps = (is_array($pl) && in_array($pl['school'] ?? '', ['Sanford','DeLand 2'], true)) ? $pl['school'] : '';
  if ($ps === '' || $ps !== $school) fail('This link is not valid. Go back to the Bear Line and tap the button again.', 403);
  foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d0){ if (file_exists($d0.'/elc-sync-code.php')) include_once $d0.'/elc-sync-code.php'; }
  if (!defined('ELC_SYNC_CODE')) fail('Not connected yet.', 503);
  $blu = $school === 'Sanford' ? 'https://bearphonicsacademy.com/elc-94f077be04/bearline-api.php' : 'https://bearphonicsacademy.com/elc-1ce53ee46c/bearline-api.php';
  $ctx = stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/json\r\n",'content'=>json_encode(['action'=>'clean_verify','code'=>ELC_SYNC_CODE,'pass'=>$blp]),'timeout'=>20,'ignore_errors'=>true]]);
  $v = json_decode((string)@file_get_contents($blu, false, $ctx), true);
  if (!is_array($v) || empty($v['ok'])) fail('This link has timed out (they last 30 minutes). Go back to the Bear Line and tap the button again.', 403);
  $me = trim((string)($v['name'] ?? ''));
  if ($me === '') fail('This link is not valid.', 403);
} else {
  if (sp_rate_limited()) fail('Too many wrong tries. Please wait 10 minutes or ask your director.', 429);
  $pin = preg_replace('/\D/', '', (string)($in['pin'] ?? ''));
  if (strlen($pin) !== 4) fail('Type the 4-digit PIN you use to clock in and out.');
  $j = sp_bearline_pin($school, $pin);
  if (empty($j['ok'])){
    if (($j['error'] ?? '') === 'wrong_pin'){ sp_rate_hit(); usleep(400000); fail('That PIN did not match. Use the same 4-digit PIN you clock in with at '.$school.'.', 401); }
    fail('The Bear Line did not answer. Please try again in a minute.', 502);
  }
  $me = trim((string)($j['name'] ?? ''));
  if ($me === '') fail('That PIN did not match.', 401);
}
if (sp_blocked($school, $me)) fail('This PIN cannot sign forms. Please see Mrs. Bear.', 403);

function ps_first($n){ $n = sp_norm($n); $p = explode(' ', $n); return $p[0] ?? ''; }
function ps_mine($emp, $me){
  $a = sp_norm($emp); $b = sp_norm($me); if ($a === '' || $b === '') return false;
  if ($a === $b) return true;
  $fa = ps_first($emp); $fb = ps_first($me);
  if ($fa === '' || $fb === '') return false;
  if ($fa === $fb) return true;
  /* Bear Line nicknames like "Miss Demari" / "Ms Gul": compare the word after the title too */
  $tb = preg_replace('/^(miss|ms|mrs|mr|teacher) /', '', $b); $fb2 = explode(' ', $tb)[0] ?? '';
  if ($fb2 !== '' && ($fb2 === $fa || (strlen($fa) > 4 && levenshtein($fa, $fb2) <= 2))) return true;
  return strlen($fa) > 4 && levenshtein($fa, $fb) <= 2;
}

/* this person's PARs at this school from the last 3 months */
$tz = new DateTimeZone('America/New_York'); $now = new DateTime('now', $tz);
$months = []; for ($i = 0; $i < 3; $i++){ $d = (clone $now)->modify('first day of this month')->modify("-$i month"); $months[] = $d->format('Y-m'); }
$f = "AND({Form}='PAR',{School}='".str_replace("'", "\\'", $school)."',OR(".implode(',', array_map(function($m){ return "{Month}='$m'"; }, $months))."))";
$r = sp_at('GET', rawurlencode('Monthly Forms').'?pageSize=100&filterByFormula='.rawurlencode($f));
if (!isset($r['records'])) fail('Could not read the forms. Please try again.', 502);
$mine = [];
foreach ($r['records'] as $x){
  $emp = (string)($x['fields']['Employee'] ?? '');
  if (!ps_mine($emp, $me)) continue;
  $d = json_decode((string)($x['fields']['Data'] ?? '{}'), true); if (!is_array($d)) $d = [];
  if (empty($d['days'])) continue;
  $mine[$x['id']] = ['rec'=>$x, 'data'=>$d, 'emp'=>$emp, 'month'=>(string)($x['fields']['Month'] ?? '')];
}

if ($act === 'pending'){
  $n = 0; foreach ($mine as $m){ if (empty(($m['data']['sp'] ?? [])['sigE'])) $n++; }
  echo json_encode(['ok'=>true, 'n'=>$n]); exit;
}

if ($act === 'load'){
  $out = [];
  foreach ($mine as $id => $m){
    $sp = (array)($m['data']['sp'] ?? []); $signed = !empty($sp['sigE']);
    $clean = []; foreach ($sp as $k => $v){ if (is_string($v) && strpos($v, 'data:') === 0) continue; $clean[$k] = $v; }
    $out[] = ['id'=>$id, 'month'=>$m['month'], 'emp'=>$m['emp'], 'title'=>(string)($m['data']['title'] ?? ''), 'days'=>$m['data']['days'], 'sp'=>$clean, 'signed'=>$signed, 'sigE'=>$signed ? $sp['sigE'] : ''];
  }
  usort($out, function($a, $b){ return strcmp($b['month'], $a['month']); });
  echo json_encode(['ok'=>true, 'name'=>$me, 'pars'=>$out]); exit;
}

if ($act === 'sign'){
  $id = (string)($in['id'] ?? '');
  if (!isset($mine[$id])) fail('That form is not yours to sign.', 403);
  $sig = (string)($in['sig'] ?? '');
  if (!preg_match('#^data:image/png;base64,[A-Za-z0-9+/=]+$#', $sig) || strlen($sig) > 400000 || strlen($sig) < 800) fail('Please sign in the box first.');
  /* re-read the record right before writing so nothing the director typed is lost */
  $cur = sp_at('GET', rawurlencode('Monthly Forms').'/'.$id);
  $d = json_decode((string)($cur['fields']['Data'] ?? '{}'), true); if (!is_array($d)) fail('Could not read the form. Please try again.', 502);
  if (!isset($d['sp']) || !is_array($d['sp'])) $d['sp'] = [];
  $d['sp']['sigE'] = $sig;
  $d['sp']['sigdate'] = $now->format('m/d/Y');
  $d['sp']['sigEby'] = $me.' ('.($blp !== '' ? 'Bear Line tablet' : 'own Bear Line PIN').', '.$now->format('m/d/Y g:i A').')';
  $w = sp_at('PATCH', rawurlencode('Monthly Forms').'/'.$id, ['fields'=>['Data'=>json_encode($d), 'Updated By'=>$me.' (signed own PAR)', 'Updated At'=>gmdate('Y-m-d\TH:i:s\Z')]]);
  if (empty($w['id'])) fail('The signature did not save. Please try again.', 502);
  require_once __DIR__.'/alerts.inc.php'; hive_alert($school, 'par-signed', $me, 'director');
  echo json_encode(['ok'=>true, 'date'=>$d['sp']['sigdate']]); exit;
}
fail('Bad request');
