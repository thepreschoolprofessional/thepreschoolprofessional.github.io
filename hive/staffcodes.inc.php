<?php
/* THE HIVE — Staff Sign-In Codes (12/10/26, Mrs. Bear, both schools). Included by files-api.php for actions stc_*.
   Directors (and the owner) only.
   - stc_list: every staff member's 4-digit Bear Line clock-in code for THEIR school (never Owner codes, never parent PINs),
     matched to the Airtable Staff Roster so the role (Teacher, Support, Director, Sub) shows.
   - stc_add:  add a SUB or a NEW STAFF member. Puts them on the Airtable Staff Roster (or turns a former staff member back on),
     then gives them a Bear Line clock-in code. A wanted code (for example their old ProCare clock code) is kept when it is free,
     otherwise Bear Line makes a new one. Codes are given IN PERSON, never emailed.
   Bear Line side: bearline-family.php actions hive_staff_codes + hive_add_staff_pin (both school folders). */
if (!$isDir) fail('Only a director can see or add staff sign-in codes.', 403);

function stc_bl($school, $payload){
  foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d0){ if (file_exists($d0.'/elc-sync-code.php')) include_once $d0.'/elc-sync-code.php'; }
  if (!defined('ELC_SYNC_CODE')) return ['ok'=>false, 'error'=>'not_connected'];
  $u = ($school === 'Sanford') ? 'https://bearphonicsacademy.com/elc-94f077be04/bearline-family.php' : (($school === 'DeLand 2') ? 'https://bearphonicsacademy.com/elc-1ce53ee46c/bearline-family.php' : '');
  if ($u === '') return ['ok'=>false, 'error'=>'bad_school'];
  $payload['code'] = ELC_SYNC_CODE;
  $ctx = stream_context_create(['http'=>['method'=>'POST', 'header'=>"Content-Type: application/json\r\n", 'content'=>json_encode($payload), 'timeout'=>15, 'ignore_errors'=>true]]);
  $j = json_decode((string)@file_get_contents($u, false, $ctx), true); return is_array($j) ? $j : ['ok'=>false, 'error'=>'unreachable'];
}
function stc_first($n){ return strtolower(preg_replace('/[^a-z]/i', '', explode(' ', trim(preg_replace('/\([^)]*\)/', ' ', (string)$n)))[0] ?? '')); }
function stc_clean_name($n){ return trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z .\'-]/', '', (string)$n))); }

if ($action === 'stc_list'){
  $bj = stc_bl($school, ['action'=>'hive_staff_codes']);
  if (empty($bj['ok'])){
    if (($bj['error'] ?? '') === 'bad_action') fail('Staff codes are still being set up on '.$school.'\'s Bear Line. Use the Family and Staff PINs card (Staff tab) for now.', 503);
    fail('Could not reach '.$school.'\'s Bear Line right now. Please try again.', 502);
  }
  $ros = roster($school, 'staff') ?: [];
  $byFirst = []; foreach ($ros as $p){ if (($p['id'] ?? '') === 'recTESTSTAFF00001') continue; $byFirst[stc_first($p['name'])][] = $p; }
  $rows = []; $seen = [];
  foreach (($bj['staff'] ?? []) as $s){
    $k = stc_first($s['name'] ?? ''); $m = $byFirst[$k] ?? [];
    $full = count($m) === 1 ? $m[0]['name'] : ''; $rl = (string)($s['role'] ?? '');
    if (count($m) === 1){ $seen[$m[0]['id']] = 1; if ($rl !== 'Director' && $m[0]['sub'] !== '') $rl = $m[0]['sub']; }
    if ($rl === 'Staff') $rl = 'Teacher';
    $rows[] = ['name'=>(string)($s['name'] ?? ''), 'full'=>$full, 'role'=>$rl, 'pin'=>(string)($s['pin'] ?? '')];
  }
  usort($rows, function($a, $b){ return strcasecmp($a['full'] ?: $a['name'], $b['full'] ?: $b['name']); });
  $blFirst = []; foreach ($rows as $r) $blFirst[stc_first($r['name'])] = 1;
  $noCode = []; foreach ($ros as $p){ if (($p['id'] ?? '') === 'recTESTSTAFF00001' || isset($blFirst[stc_first($p['name'])])) continue; $noCode[] = ['name'=>$p['name'], 'role'=>$p['sub']]; }
  echo json_encode(['school'=>$school, 'staff'=>$rows, 'noCode'=>$noCode]); exit;
}

if ($action === 'stc_add'){
  $kind = (($input['kind'] ?? '') === 'sub') ? 'sub' : 'staff';
  $role = $kind === 'sub' ? 'Sub' : (string)($input['role'] ?? 'Teacher'); if (!in_array($role, ['Teacher', 'Support', 'Director', 'Sub'], true)) fail('Pick a role.');
  $name = stc_clean_name(($input['first'] ?? '').' '.($input['last'] ?? ''));
  if (strlen($name) < 3 || strpos($name, ' ') === false) fail('Type their first and last name.');
  $short = stc_clean_name($input['short'] ?? ''); if ($short === '') $short = explode(' ', $name)[0];
  $want = preg_replace('/\D/', '', (string)($input['want'] ?? '')); if ($want !== '' && strlen($want) !== 4) fail('A clock-in code is exactly 4 numbers. Leave it empty to make a new one.');
  $hrs = (float)($input['hours'] ?? 0); if ($hrs < 0 || $hrs > 80) $hrs = 0;

  /* 1) Airtable Staff Roster: already there, a former staff member coming back, or brand new. */
  $at = ''; $recId = '';
  foreach (roster($school, 'staff') ?: [] as $p){ if (strcasecmp($p['name'], $name) === 0){ $at = 'already'; $recId = $p['id']; break; } }
  if ($at === ''){
    foreach (roster($school, 'staff', true) ?: [] as $p){ if (strcasecmp(preg_replace('/\s*\([^)]*\)/', '', $p['name']), $name) === 0){ $recId = $p['id']; break; } }
    if ($recId !== ''){
      $f = ['Active'=>true, 'Role'=>$role]; if ($hrs > 0) $f['Weekly Scheduled Hours'] = $hrs;
      $res = at_request('PATCH', ['Staff Roster', $recId], null, ['fields'=>$f, 'typecast'=>true]);
      if (!isset($res['id'])) fail('Could not turn them back on: '.($res['error']['message'] ?? 'the roster did not accept it').'.', 502);
      $at = 'reactivated';
    } else {
      $f = ['Name'=>$name, 'School'=>$school, 'Role'=>$role, 'Active'=>true]; if ($hrs > 0) $f['Weekly Scheduled Hours'] = $hrs;
      $res = at_request('POST', ['Staff Roster'], null, ['fields'=>$f, 'typecast'=>true]);
      if (!isset($res['id'])) fail('Could not add them: '.($res['error']['message'] ?? 'the roster did not accept it').'.', 502);
      $recId = $res['id']; $at = 'added';
    }
    roster_cache_clear($school);
  }

  /* 2) Bear Line clock-in code. */
  $bj = stc_bl($school, ['action'=>'hive_add_staff_pin', 'name'=>$short, 'role'=>($role === 'Director' ? 'Director' : ($role === 'Sub' ? 'Sub' : 'Staff')), 'pin'=>$want]);
  if (($bj['error'] ?? '') === 'bad_action'){ // older Bear Line file: plain add (new random code, role Staff/Director)
    $bj = bl_post($school, ['action'=>'hive_add_staff', 'name'=>$short, 'role'=>($role === 'Director' ? 'Director' : 'Staff')]); $bj['kept'] = false;
  }
  if (empty($bj['ok'])){
    $msg = ($bj['error'] ?? '') === 'name_taken' ? ($bj['message'] ?? 'Someone with that first name already has a code. Type a different short name.') : 'Bear Line did not answer, so no code was made yet. Tap Add again in a minute.';
    echo json_encode(['ok'=>false, 'airtable'=>$at, 'error'=>$msg]); exit;
  }
  $lf = school_dir($school); if ($lf){ $lg = jread($lf.'/staff-codes-log.json', []); $lg[] = ['at'=>gmdate('c'), 'by'=>$isOwner ? 'owner' : 'director', 'name'=>$name, 'blName'=>$bj['name'] ?? $short, 'role'=>$role, 'airtable'=>$at, 'kept'=>!empty($bj['kept'])]; jwrite($lf.'/staff-codes-log.json', array_slice($lg, -300)); }
  echo json_encode(['ok'=>true, 'name'=>$name, 'blName'=>$bj['name'] ?? $short, 'pin'=>$bj['pin'] ?? '', 'role'=>$role, 'kept'=>!empty($bj['kept']), 'wantedTaken'=>($want !== '' && empty($bj['kept'])), 'airtable'=>$at]); exit;
}
fail('Unknown request.');
