<?php
/* ============================================================
THE HIVE — Monthly Staff Meeting: DCF training agenda + on-screen sign-in (12/12/26, Mrs. Bear, both schools).
DCF counts the staff meeting as 1 clock-hour of in-service training (Handbook 4.2.7) when there is an agenda with a
training topic and each person's printed name, signature and date. So:
 - The director (or owner) sets the meeting: date, time, who leads it, the report-review line and the DCF training topic.
 - Every staff member signs ON SCREEN (the director's tablet passed around, or their own phone) with the same 4-digit
   PIN they clock in with on the Bear Line (checked by that school's Bear Line, never stored).
 - "Finish and file" saves ONE signed PDF (agenda + every printed name, signature and date):
     1. in the DCF Vault: hive-vault/<school>/<YYYY-MM>/dcf/   (Reporting & Vault > Audit Vault; nothing there is ever
        erased, Remove only moves it to _removed, so it is kept for the 5-year audit period), and
     2. in EACH signer's own Staff File: hive-vault/<school>/people/staff/<Staff Roster record id>/, document "inserv"
        (In-service training record).
 - Meetings (and every signature) are kept in hive-vault/<school>/staff-meetings/<YYYY-MM-DD>.json. Never deleted.
Files live OUTSIDE public_html, never in GitHub.
DIRECTOR actions (portal PIN, director-<school> or owner + school): d_list, d_save, d_get, d_unsign, d_file, d_pdf
STAFF actions (school + own Bear Line PIN): s_open, s_sign, v_status, v_sign (virtual meeting)
DIRECTOR virtual-meeting actions: dv_list, dv_pdf
============================================================ */
$__t = 'PASTE_YOUR_AIRTABLE_TOKEN_HERE';
foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $__d){
  if ($__t === 'PASTE_YOUR_AIRTABLE_TOKEN_HERE' && file_exists($__d.'/hive-token.php')){ include $__d.'/hive-token.php'; if (defined('HIVE_TOKEN') && HIVE_TOKEN !== 'PASTE_YOUR_AIRTABLE_TOKEN_HERE') $__t = HIVE_TOKEN; }
}
define('AIRTABLE_TOKEN', $__t);
date_default_timezone_set('America/New_York');
header('Content-Type: application/json; charset=utf-8'); header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
function fail($m, $c = 400){ http_response_code($c); echo json_encode(['error'=>$m]); exit; }
function out($v){ echo json_encode($v); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fail('Bad request', 405);
if (AIRTABLE_TOKEN === 'PASTE_YOUR_AIRTABLE_TOKEN_HERE') fail('The portal is not connected yet. Tell Mrs. Bear.', 503);
require __DIR__.'/staff-pin.inc.php';
$in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) fail('Bad request');
$act = (string)($in['action'] ?? '');

function at_get($table, $q){
  $o = ['http'=>['method'=>'GET', 'header'=>"Authorization: Bearer ".AIRTABLE_TOKEN."\r\n", 'ignore_errors'=>true, 'timeout'=>20]];
  return json_decode((string)@file_get_contents('https://api.airtable.com/v0/app2HNkUSJqx9IkYZ/'.rawurlencode($table).'?'.http_build_query($q), false, stream_context_create($o)), true);
}
function vault_root(){ foreach ([dirname(__DIR__, 2).'/hive-vault', dirname(__DIR__).'/hive-vault'] as $c){ if (!is_dir($c)) @mkdir($c, 0750, true); if (is_dir($c) && is_writable($c)) return $c; } return null; }
function school_dir($school){ $r = vault_root(); if (!$r) fail('The server could not open the vault. Tell Mrs. Bear.', 500); $d = $r.'/'.preg_replace('/[^a-z0-9]+/', '-', strtolower($school)); if (!is_dir($d)) @mkdir($d, 0750, true); return $d; }
function mdir($school){ $d = school_dir($school).'/staff-meetings'; if (!is_dir($d)) @mkdir($d, 0750, true); return $d; }
function jread($f, $def){ return is_file($f) ? (json_decode(file_get_contents($f), true) ?: $def) : $def; }
function jwrite($f, $v){ return file_put_contents($f, json_encode($v), LOCK_EX); }
function txt($v, $n){ return mb_substr(trim(strip_tags((string)$v)), 0, $n); }
function okdate($d){ return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d); }
function oktime($t){ return is_string($t) && preg_match('/^\d{2}:\d{2}$/', $t); }
function png_ok($s){ return is_string($s) && preg_match('#^data:image/png;base64,[A-Za-z0-9+/=]+$#', $s) && strlen($s) < 300000; }
function mload($school, $date){ if (!okdate($date)) fail('Pick the meeting date.'); $f = mdir($school).'/'.$date.'.json'; return [$f, jread($f, null)]; }
function name_tokens($n){ $n = strtolower(preg_replace('/\([^)]*\)/', ' ', (string)$n)); $n = preg_replace('/[^a-z ]+/', ' ', $n); $o = []; foreach (preg_split('/\s+/', trim($n)) as $t){ if ($t === '' || in_array($t, ['ms', 'mrs', 'miss', 'mr', 'teacher', 'director'], true)) continue; $o[] = $t; } return $o; }
function same_person($a, $b){ $x = name_tokens($a); $y = name_tokens($b); if (!$x || !$y) return false; if ($x[0] === $y[0]) return true; foreach ($x as $t){ if (strlen($t) > 2 && in_array($t, $y, true)) return true; } return false; }
function pub($m){ if (!$m) return null; $s = []; foreach (($m['sigs'] ?? []) as $x){ $s[] = ['name'=>$x['name'], 'blName'=>$x['blName'] ?? '', 'date'=>$x['date'], 'at'=>$x['at'], 'sig'=>$x['sig']]; } $m['sigs'] = $s; return $m; }
function staff_roster($school){
  $o = []; $off = null; $g = 0;
  do { $q = ['filterByFormula'=>"AND({School}='".str_replace("'", '', $school)."',{Active})", 'pageSize'=>100]; if ($off) $q['offset'] = $off;
       $r = at_get('Staff Roster', $q); if (!is_array($r) || isset($r['error'])) return null;
       foreach (($r['records'] ?? []) as $x){ $n = trim((string)($x['fields']['Name'] ?? '')); if ($n !== '') $o[] = ['id'=>$x['id'], 'name'=>$n, 'role'=>(string)($x['fields']['Role'] ?? '')]; }
       $off = $r['offset'] ?? null; } while ($off && ++$g < 10);
  return $o;
}

/* ---------------- VIRTUAL STAFF MEETING (12/21/26, Mrs. Bear): staff watch the month's slides
   (staff-meeting-slides.html, one deck per month in smdeck/) and sign at the end with their own Bear Line PIN.
   Each completion is saved as that person's own one-page training record PDF:
     - DCF Vault: hive-vault/<school>/<YYYY-MM meeting month>/dcf/Virtual Staff Meeting <YYYY-MM> - <name>.pdf
     - their Staff File, document "inserv"
     - the list: hive-vault/<school>/staff-meetings/virtual-<YYYY-MM>.json (never deleted)
   The record shows when they started and finished and how many slides they viewed. ---------------- */
function deck_months($school){ $pre = ($school === 'DeLand 2') ? 'deland' : 'sanford'; $o = [];
  foreach (glob(__DIR__.'/smdeck/'.$pre.'-*.php') ?: [] as $f){ if (filesize($f) > 2000 && preg_match('/-(\d{4}-\d{2})\.php$/', $f, $mm)) $o[] = $mm[1]; } rsort($o); return $o; }
function vfile($school, $month){ return mdir($school).'/virtual-'.$month.'.json'; }
if ($act === 'v_status' || $act === 'v_sign'){
  $school = (string)($in['school'] ?? ''); if (!in_array($school, ['Sanford', 'DeLand 2'], true)) fail('Pick your school first.');
  $month = (string)($in['month'] ?? ''); if (!in_array($month, deck_months($school), true)) fail('That staff meeting was not found.');
  if ($month > date('Y-m')) fail('This staff meeting opens on '.date('F j', strtotime($month.'-01')).'.');
  if (sp_rate_limited()) fail('Too many wrong tries. Please wait 10 minutes or ask your director.', 429);
  $pin = preg_replace('/\D/', '', (string)($in['bpin'] ?? '')); if (strlen($pin) !== 4) fail('Type the 4-digit PIN you use to clock in and out.');
  $j = sp_bearline_pin($school, $pin);
  if (empty($j['ok'])){ if (($j['error'] ?? '') === 'wrong_pin'){ sp_rate_hit(); usleep(400000); fail('That PIN did not match. Use the same 4-digit PIN you clock in with at '.$school.'.', 401); } fail('The Bear Line did not answer. Please try again in a minute.', 502); }
  $me = trim((string)($j['name'] ?? '')); if ($me === '') fail('That PIN did not match.', 401);
  if (sp_blocked($school, $me)) fail('This PIN cannot sign. Please see Mrs. Bear.', 403);
  $vf = vfile($school, $month); $v = jread($vf, ['school'=>$school, 'month'=>$month, 'signers'=>[]]);
  $mine = null; foreach ($v['signers'] as $x){ if (same_person($x['blName'] ?? $x['name'], $me)) $mine = $x; }
  if ($act === 'v_status') out(['name'=>$me, 'signed'=>$mine ? $mine['date'] : '']);
  if ($mine) fail('You already signed this staff meeting on '.date('n/j/Y', strtotime($mine['date'])).'. Thank you!');
  $nm = txt($in['name'] ?? '', 80); if ($nm === '') fail('Print your name.');
  if (!same_person($nm, $me)) fail('Print your own name (the Bear Line knows this PIN as '.$me.').');
  if (!png_ok($in['sig'] ?? '')) fail('Please sign in the box first.');
  $total = (int)($in['total'] ?? 0); $seen = (int)($in['viewed'] ?? 0);
  if ($total < 1 || $seen < $total) fail('Please go through every slide before you sign.');
  $st = strtotime((string)($in['startedAt'] ?? '')); if (!$st || $st > time() + 60 || $st < time() - 40 * 86400) $st = time();
  $pdf = base64_decode((string)($in['pdf'] ?? ''), true);
  if ($pdf === false || substr($pdf, 0, 4) !== '%PDF' || strlen($pdf) > 4 * 1024 * 1024) fail('Your training record could not be made. Please try again.');
  $safe = trim(preg_replace('/[^A-Za-z0-9 \'-]/', '', $nm)) ?: 'Staff';
  /* 1. DCF Vault */
  $vd = school_dir($school).'/'.$month.'/dcf'; if (!is_dir($vd) && !@mkdir($vd, 0750, true)) fail('Could not open the DCF vault folder.', 500);
  $vn = 'Virtual Staff Meeting '.$month.' - '.substr($safe, 0, 60).'.pdf'; if (is_file($vd.'/'.$vn)) $vn = 'Virtual Staff Meeting '.$month.' - '.substr($safe, 0, 60).' (v'.date('mdHi').').pdf';
  if (file_put_contents($vd.'/'.$vn, $pdf) === false) fail('Could not save to the DCF vault. Please try again.', 500);
  $copy = mdir($school).'/virtual-'.$month.'-'.date('YmdHis').'-'.substr(md5($me), 0, 6).'.pdf'; @file_put_contents($copy, $pdf);
  /* 2. Their own Staff File (In-service training record) */
  $staffFile = ''; $ro = staff_roster($school);
  foreach (($ro ?: []) as $p){ if (same_person($p['name'], $me) || same_person($p['name'], $nm)){
    $d = school_dir($school).'/people/staff/'.$p['id']; if (!is_dir($d)) @mkdir($d, 0750, true);
    if (is_dir($d)){ $mf = $d.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]); if (!isset($meta['files']) || !is_array($meta['files'])) $meta['files'] = [];
      $fn = date('Ymd-His').'_inserv_p1_Virtual-Staff-Meeting-'.$month.'.pdf';
      if (file_put_contents($d.'/'.$fn, $pdf) !== false){ $meta['files'][] = ['doc'=>'inserv', 'name'=>$fn, 'at'=>gmdate('c'), 'size'=>strlen($pdf), 'note'=>'Virtual staff meeting '.$month.' (self-paced, '.max(1, round((time() - $st) / 60)).' min)']; jwrite($mf, $meta); $staffFile = $p['name']; } }
    break; } }
  $v['signers'][] = ['name'=>$nm, 'blName'=>$me, 'date'=>date('Y-m-d'), 'at'=>gmdate('c'), 'startedAt'=>gmdate('c', $st), 'mins'=>max(1, (int)round((time() - $st) / 60)), 'viewed'=>$seen, 'total'=>$total, 'sig'=>$in['sig'], 'vault'=>$month.'/dcf/'.$vn, 'pdf'=>basename($copy), 'staffFile'=>$staffFile];
  if (!jwrite($vf, $v)) fail('Could not save. Please try again.', 500);
  out(['ok'=>true, 'staffFile'=>$staffFile !== '', 'vault'=>true]);
}

/* ---------------- STAFF: sign with your own Bear Line clock-in PIN ---------------- */
if ($act === 's_open' || $act === 's_sign'){
  $school = (string)($in['school'] ?? ''); if (!in_array($school, ['Sanford', 'DeLand 2'], true)) fail('Pick your school first.');
  if (sp_rate_limited()) fail('Too many wrong tries. Please wait 10 minutes or ask your director.', 429);
  $pin = preg_replace('/\D/', '', (string)($in['bpin'] ?? '')); if (strlen($pin) !== 4) fail('Type the 4-digit PIN you use to clock in and out.');
  $j = sp_bearline_pin($school, $pin);
  if (empty($j['ok'])){ if (($j['error'] ?? '') === 'wrong_pin'){ sp_rate_hit(); usleep(400000); fail('That PIN did not match. Use the same 4-digit PIN you clock in with at '.$school.'.', 401); } fail('The Bear Line did not answer. Please try again in a minute.', 502); }
  $me = trim((string)($j['name'] ?? '')); if ($me === '') fail('That PIN did not match.', 401);
  if (sp_blocked($school, $me)) fail('This PIN cannot sign. Please see Mrs. Bear.', 403);
  /* the meeting to sign: today's, else the newest one from the last 7 days that is not filed yet */
  $today = date('Y-m-d'); $pick = null;
  foreach (glob(mdir($school).'/*.json') ?: [] as $f){ $d = basename($f, '.json'); if (!okdate($d) || $d > $today || $d < date('Y-m-d', strtotime('-7 days'))) continue; $m = jread($f, null); if (!$m) continue; if ($d === $today || (!$pick && empty($m['filed']))) $pick = $m; if ($d === $today) break; }
  if (isset($in['date']) && okdate($in['date'])){ list($ff, $mm) = mload($school, $in['date']); if ($mm && $in['date'] <= $today && $in['date'] >= date('Y-m-d', strtotime('-7 days'))) $pick = $mm; }
  if (!$pick) out(['name'=>$me, 'meeting'=>null]);
  $mine = null; foreach (($pick['sigs'] ?? []) as $x){ if (same_person($x['blName'] ?? $x['name'], $me)) $mine = $x; }
  if ($act === 's_open'){ $p = pub($pick); $p['sigs'] = array_map(function($x){ return ['name'=>$x['name']]; }, $p['sigs']); out(['name'=>$me, 'meeting'=>$p, 'signed'=>$mine ? $mine['date'] : '']); }
  if ($mine) fail('You already signed this meeting. Thank you!');
  $nm = txt($in['name'] ?? '', 80); if ($nm === '') fail('Print your name.');
  if (!same_person($nm, $me)) fail('Print your own name (the Bear Line knows this PIN as '.$me.').');
  if (!png_ok($in['sig'] ?? '')) fail('Please sign in the box first.');
  list($f, $m) = mload($school, $pick['date']);
  $m['sigs'][] = ['name'=>$nm, 'blName'=>$me, 'date'=>$today, 'at'=>gmdate('c'), 'sig'=>$in['sig']];
  if (!jwrite($f, $m)) fail('Could not save. Please try again.', 500);
  out(['ok'=>true, 'n'=>count($m['sigs'])]);
}

/* ---------------- DIRECTOR (own school) or OWNER ---------------- */
$pin = strtoupper(trim((string)($in['pin'] ?? '')));
if ($pin === ''){ usleep(300000); fail('Please open this from your Director Portal.', 401); }
$res = at_get('Portal Access', ['maxRecords'=>50]); $role = '';
foreach (($res['records'] ?? []) as $r){ if (strtoupper(trim($r['fields']['PIN'] ?? '')) === $pin){ $role = strtolower(trim($r['fields']['Role'] ?? '')); break; } }
$RS = ['director-sanford'=>'Sanford', 'director-deland'=>'DeLand 2'];
if ($role === 'owner'){ $school = (($in['school'] ?? '') === 'DeLand 2') ? 'DeLand 2' : 'Sanford'; }
elseif (isset($RS[$role])) $school = $RS[$role];
else { usleep(300000); fail('This page needs a director PIN. Staff: use the Staff sign-in box below.', 401); }

if ($act === 'd_list'){
  $ms = [];
  foreach (glob(mdir($school).'/*.json') ?: [] as $f){ $m = jread($f, null); if (!$m) continue; $ms[] = ['date'=>$m['date'], 'start'=>$m['start'], 'topic'=>$m['topic']['title'] ?? '', 'n'=>count($m['sigs'] ?? []), 'filed'=>$m['filed'] ?? null]; }
  usort($ms, function($a, $b){ return strcmp($b['date'], $a['date']); });
  $ro = staff_roster($school);
  out(['school'=>$school, 'meetings'=>array_slice($ms, 0, 40), 'staff'=>$ro ? array_map(function($p){ return $p['name']; }, $ro) : []]);
}
if ($act === 'd_get'){ list($f, $m) = mload($school, $in['date'] ?? ''); out(['school'=>$school, 'meeting'=>pub($m)]); }
if ($act === 'd_save'){
  $date = (string)($in['date'] ?? ''); list($f, $m) = mload($school, $date);
  $st = (string)($in['start'] ?? '17:30'); $en = (string)($in['end'] ?? '18:30'); if (!oktime($st) || !oktime($en)) fail('Set the start and end time.');
  $tp = is_array($in['topic'] ?? null) ? $in['topic'] : [];
  $pts = []; foreach ((array)($tp['points'] ?? []) as $p){ $p = txt($p, 300); if ($p !== '') $pts[] = $p; }
  $topic = ['id'=>txt($tp['id'] ?? '', 30), 'title'=>txt($tp['title'] ?? '', 120), 'cite'=>txt($tp['cite'] ?? '', 200), 'area'=>txt($tp['area'] ?? '', 200), 'points'=>array_slice($pts, 0, 6)];
  if ($topic['title'] === '') fail('Pick a training topic.');
  $m = array_merge($m ?: ['sigs'=>[], 'createdAt'=>gmdate('c')], ['school'=>$school, 'date'=>$date, 'start'=>$st, 'end'=>$en, 'ledBy'=>txt($in['ledBy'] ?? '', 80), 'review'=>txt($in['review'] ?? '', 400), 'topic'=>$topic, 'updatedAt'=>gmdate('c')]);
  if (!jwrite($f, $m)) fail('Could not save.', 500);
  out(['ok'=>true, 'meeting'=>pub($m)]);
}
if ($act === 'd_unsign'){   /* a wrong signature (for example someone signed twice by mistake) — only before it is filed */
  list($f, $m) = mload($school, $in['date'] ?? ''); if (!$m) fail('Meeting not found.', 404);
  if (!empty($m['filed'])) fail('This meeting was already filed. Signatures on a filed record are kept.');
  $i = (int)($in['i'] ?? -1); if (!isset($m['sigs'][$i])) fail('Not found.');
  $m['removedSigs'][] = $m['sigs'][$i] + ['removedAt'=>gmdate('c')]; array_splice($m['sigs'], $i, 1); jwrite($f, $m); out(['ok'=>true, 'meeting'=>pub($m)]);
}
if ($act === 'd_file'){
  list($f, $m) = mload($school, $in['date'] ?? ''); if (!$m) fail('Save the meeting first.', 404);
  if (empty($m['sigs'])) fail('No one has signed yet.');
  $pdf = base64_decode((string)($in['pdf'] ?? ''), true);
  if ($pdf === false || substr($pdf, 0, 4) !== '%PDF' || strlen($pdf) > 8 * 1024 * 1024) fail('The signed agenda could not be made. Try again.');
  $title = preg_replace('/[^A-Za-z0-9 ,&\'-]/', '', $m['topic']['title'] ?? 'Training');
  $base = 'Staff Meeting Training Record '.$m['date'].' - '.substr($title, 0, 60);
  /* 1. DCF Vault (Audit Vault > month > DCF). Kept: Remove in the vault only moves a file aside, never erases it. */
  $vd = school_dir($school).'/'.substr($m['date'], 0, 7).'/dcf'; if (!is_dir($vd) && !@mkdir($vd, 0750, true)) fail('Could not open the DCF vault folder.', 500);
  $vn = $base.'.pdf'; if (is_file($vd.'/'.$vn)) $vn = $base.' (v'.date('mdHi').').pdf';
  if (file_put_contents($vd.'/'.$vn, $pdf) === false) fail('Could not save to the DCF vault.', 500);
  @file_put_contents(mdir($school).'/'.$m['date'].'.pdf', $pdf);
  /* 2. A copy in each signer's own Staff File (In-service training record) */
  $ro = staff_roster($school); $already = (array)($m['filed']['staff'] ?? []); $filed = $already; $missing = [];
  foreach ($m['sigs'] as $s){
    $hit = null; foreach (($ro ?: []) as $p){ if (same_person($p['name'], $s['blName'] ?: $s['name']) || same_person($p['name'], $s['name'])){ $hit = $p; break; } }
    if (!$hit){ $missing[] = $s['name']; continue; }
    if (in_array($hit['name'], $already, true)) continue;   /* filed before (late signer re-file): don't add a second copy */
    $d = school_dir($school).'/people/staff/'.$hit['id']; if (!is_dir($d)) @mkdir($d, 0750, true); if (!is_dir($d)){ $missing[] = $s['name']; continue; }
    $mf = $d.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]); if (!isset($meta['files']) || !is_array($meta['files'])) $meta['files'] = [];
    $fn = date('Ymd-His').'_inserv_p1_Staff-Meeting-Training-'.$m['date'].'.pdf';
    if (file_put_contents($d.'/'.$fn, $pdf) !== false){ $meta['files'][] = ['doc'=>'inserv', 'name'=>$fn, 'at'=>gmdate('c'), 'size'=>strlen($pdf), 'note'=>'Staff meeting training '.$m['date'].': '.$title.' (1 clock-hour)']; jwrite($mf, $meta); $filed[] = $hit['name']; }
    else $missing[] = $s['name'];
  }
  $m['filed'] = ['at'=>gmdate('c'), 'vault'=>substr($m['date'], 0, 7).'/dcf/'.$vn, 'staff'=>$filed, 'notFound'=>$missing, 'n'=>count($m['sigs'])];
  jwrite($f, $m);
  out(['ok'=>true, 'filed'=>$m['filed']]);
}
if ($act === 'dv_list'){   /* who finished each month's virtual staff meeting */
  $ms = deck_months($school); $ro = staff_roster($school); $names = $ro ? array_map(function($p){ return $p['name']; }, $ro) : [];
  $o = [];
  foreach ($ms as $mo){ $v = jread(vfile($school, $mo), ['signers'=>[]]); $sg = [];
    foreach ($v['signers'] as $i => $x){ $sg[] = ['i'=>$i, 'name'=>$x['name'], 'date'=>$x['date'], 'mins'=>$x['mins'] ?? 0, 'viewed'=>$x['viewed'] ?? 0, 'total'=>$x['total'] ?? 0, 'staffFile'=>!empty($x['staffFile'])]; }
    $left = []; foreach ($names as $n){ $hit = false; foreach ($v['signers'] as $x){ if (same_person($n, $x['blName'] ?? $x['name'])){ $hit = true; break; } } if (!$hit) $left[] = $n; }
    $o[] = ['month'=>$mo, 'signers'=>$sg, 'notYet'=>$left]; }
  out(['school'=>$school, 'months'=>$o]);
}
if ($act === 'dv_pdf'){
  $mo = (string)($in['month'] ?? ''); if (!preg_match('/^\d{4}-\d{2}$/', $mo)) fail('Bad month');
  $v = jread(vfile($school, $mo), ['signers'=>[]]); $x = $v['signers'][(int)($in['i'] ?? -1)] ?? null; if (!$x) fail('Not found.', 404);
  $p = mdir($school).'/'.basename($x['pdf'] ?? ''); if (!is_file($p)) fail('Not found.', 404);
  out(['b64'=>base64_encode(file_get_contents($p))]);
}
if ($act === 'd_pdf'){
  if (!okdate($in['date'] ?? '')) fail('Bad date'); $p = mdir($school).'/'.$in['date'].'.pdf'; if (!is_file($p)) fail('Not filed yet.', 404);
  out(['b64'=>base64_encode(file_get_contents($p))]);
}
fail('Unknown action.');
