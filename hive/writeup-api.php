<?php
/* ============================================================
THE HIVE - Employee Written Notices API, built 11/30/26.
Owner PIN: write a notice, see every notice for both schools, mark "declined to sign".
Director PIN: sees and signs ONLY notices written about the director of their own school. Teachers and parents get nothing.
Notices live OUTSIDE public_html in hive-vault/<school>/writeups/<id>.json. When the employee signs, the signed PDF is filed
in that person's own Staff File (people/staff/<Airtable record id>/, document key "warn"). Never in GitHub.
Separate from files-api.php on purpose: nothing here can affect the other portals.
============================================================ */
$__t = 'PASTE_YOUR_AIRTABLE_TOKEN_HERE';
foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $__d){
  if ($__t === 'PASTE_YOUR_AIRTABLE_TOKEN_HERE' && file_exists($__d.'/hive-token.php')){ include $__d.'/hive-token.php'; if (defined('HIVE_TOKEN') && HIVE_TOKEN !== 'PASTE_YOUR_AIRTABLE_TOKEN_HERE') $__t = HIVE_TOKEN; }
}
define('AIRTABLE_TOKEN', $__t);
define('BASE_ID', 'app2HNkUSJqx9IkYZ');
define('PIN_CACHE', sys_get_temp_dir() . '/hive_pins_cache.json');
define('PIN_CACHE_TTL', 300);
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
function fail($m, $c = 400){ http_response_code($c); echo json_encode(['error'=>$m]); exit; }
function at_get($table, $q){
  $url = 'https://api.airtable.com/v0/' . BASE_ID . '/' . rawurlencode($table) . '?' . http_build_query($q);
  $o = ['http'=>['method'=>'GET', 'header'=>"Authorization: Bearer " . AIRTABLE_TOKEN . "\r\n", 'ignore_errors'=>true, 'timeout'=>20]];
  return json_decode(@file_get_contents($url, false, stream_context_create($o)), true);
}
function get_pins(){
  if (file_exists(PIN_CACHE) && time() - filemtime(PIN_CACHE) < PIN_CACHE_TTL){ $c = json_decode(file_get_contents(PIN_CACHE), true); if (is_array($c)) return $c; }
  $res = at_get('Portal Access', ['maxRecords'=>20]); $pins = [];
  foreach (($res['records'] ?? []) as $r){
    $role = strtolower(trim($r['fields']['Role'] ?? '')); $pin = strtoupper(trim($r['fields']['PIN'] ?? ''));
    if ($role && $pin) $pins[$pin] = $role;
  }
  if ($pins) file_put_contents(PIN_CACHE, json_encode($pins));
  return $pins;
}
function vault_root(){
  foreach ([dirname(__DIR__, 2).'/hive-vault', dirname(__DIR__).'/hive-vault'] as $c){ if (!is_dir($c)) @mkdir($c, 0750, true); if (is_dir($c) && is_writable($c)) return $c; }
  return null;
}
function school_dir($school){ $r = vault_root(); if (!$r) return null; $d = $r.'/'.preg_replace('/[^a-z0-9]+/', '-', strtolower($school)); if (!is_dir($d)) @mkdir($d, 0750, true); return (is_dir($d) && is_writable($d)) ? $d : null; }
function jread($f, $def){ return is_file($f) ? (json_decode(file_get_contents($f), true) ?: $def) : $def; }
function jwrite($f, $v){ return file_put_contents($f, json_encode($v), LOCK_EX); }
function txt($v, $n){ return mb_substr(trim(strip_tags((string)$v)), 0, $n); }
function png_ok($s){ return is_string($s) && preg_match('#^data:image/png;base64,[A-Za-z0-9+/=]+$#', $s) && strlen($s) < 400000; }
function wdir($school){ $b = school_dir($school); if (!$b) fail('The server could not open the vault. Tell Mrs. Bear.', 500); $d = $b.'/writeups'; if (!is_dir($d)) @mkdir($d, 0750, true); return $d; }
function wlist($school){
  $d = wdir($school); $out = [];
  foreach (glob($d.'/*.json') ?: [] as $f){ $w = json_decode(file_get_contents($f), true); if (is_array($w) && !empty($w['id'])) $out[] = $w; }
  usort($out, function($a, $b){ return strcmp($b['createdAt'] ?? '', $a['createdAt'] ?? ''); });
  return $out;
}
function wload($school, $id){
  if (!preg_match('/^[0-9]{14}-[a-f0-9]{6}$/', $id)) fail('Bad notice.');
  $f = wdir($school).'/'.$id.'.json'; $w = jread($f, null); if (!$w) fail('That notice was not found.', 404);
  return [$f, $w];
}
function summary($w){ return ['id'=>$w['id'], 'school'=>$w['school'], 'employee'=>$w['employee'], 'position'=>$w['position'] ?? '', 'type'=>$w['type'], 'incidentDate'=>$w['incidentDate'], 'status'=>$w['status'], 'createdAt'=>$w['createdAt'], 'signedAt'=>$w['signedAt'] ?? '', 'filed'=>!empty($w['filedTo'])]; }

function wu_do_sign($school, $f, $w, $input){
    if ($w['status'] !== 'pending') fail('This notice was already signed or closed.');
    $nm = txt($input['name'] ?? '', 80); if ($nm === '') fail('Type your name.');
    if (empty($input['read'])) fail('Please tick that you read this notice.');
    if (!png_ok($input['sig'] ?? '')) fail('Please sign on the screen first.');
    $pdf = base64_decode((string)($input['pdf'] ?? ''), true);
    if ($pdf === false || substr($pdf, 0, 4) !== '%PDF' || strlen($pdf) > 4 * 1024 * 1024) fail('The signed copy could not be made. Try again.');
    $w['status'] = 'signed'; $w['empName'] = $nm; $w['empComment'] = txt($input['comment'] ?? '', 2000); $w['empSig'] = $input['sig']; $w['signedAt'] = gmdate('c');
    $filed = null;
    if (!empty($w['staffId']) && preg_match('/^rec[A-Za-z0-9]{10,20}$/', $w['staffId'])){
      $d = school_dir($school).'/people/staff/'.$w['staffId']; if (!is_dir($d)) @mkdir($d, 0750, true);
      if (is_dir($d)){
        $mf = $d.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]); if (!isset($meta['files']) || !is_array($meta['files'])) $meta['files'] = [];
        $fname = date('Ymd-His').'_warn_p1_Written-Notice-'.$w['incidentDate'].'.pdf';
        if (file_put_contents($d.'/'.$fname, $pdf) !== false){ $meta['files'][] = ['doc'=>'warn', 'name'=>$fname, 'at'=>gmdate('c'), 'size'=>strlen($pdf)]; jwrite($mf, $meta); $filed = $w['employee']; }
      }
    }
    $w['filedTo'] = $filed;
    @file_put_contents(wdir($school).'/'.$w['id'].'.pdf', $pdf);
    if (!jwrite($f, $w)) fail('Could not save.', 500);
    require_once __DIR__.'/alerts.inc.php'; hive_alert($school, 'notice-signed', $nm, 'owner');
  echo json_encode(['ok'=>true, 'filedTo'=>$filed]); exit;
}

if (AIRTABLE_TOKEN === 'PASTE_YOUR_AIRTABLE_TOKEN_HERE') fail('The Airtable token has not been added yet.', 503);
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) fail('Bad request');
/* ---------- Staff (teachers, and directors too) sign in with their OWN Bear Line staff PIN ----------
The PIN is checked by asking that school's Bear Line (the same login the tablet uses). They see and sign only notices whose employee name matches
the person Bear Line says they are. Nothing else here is reachable without the owner or director Hive PIN. */
$BL = ['Sanford'=>'https://bearphonicsacademy.com/elc-94f077be04/bearline-api.php', 'DeLand 2'=>'https://bearphonicsacademy.com/elc-1ce53ee46c/bearline-api.php'];
function name_tokens($n){ $n = strtolower(preg_replace('/[^a-z ]+/i', ' ', (string)$n)); $o = []; foreach (preg_split('/\s+/', trim($n)) as $t){ if ($t === '' || in_array($t, ['ms', 'mrs', 'miss', 'mr', 'teacher', 'director'], true)) continue; $o[] = $t; } return $o; }
function same_person($a, $b){ $x = name_tokens($a); $y = name_tokens($b); if (!$x || !$y) return false; if ($x[0] === $y[0]) return true; foreach ($x as $t){ if (strlen($t) > 2 && in_array($t, $y, true)) return true; } return false; }
if (in_array($input['action'] ?? '', ['tw_list', 'tw_sign'], true)){
  $tsch = txt($input['school'] ?? '', 20); if (!isset($BL[$tsch])) fail('Pick your school.');
  $bpin = preg_replace('/\D/', '', (string)($input['bpin'] ?? '')); if (strlen($bpin) !== 4){ usleep(600000); fail('Type your 4-digit Bear Line PIN.', 401); }
  $ip = preg_replace('/[^0-9a-f:.]/i', '_', $_SERVER['REMOTE_ADDR'] ?? 'x'); $rf = sys_get_temp_dir().'/wu_rate_'.md5($ip).'.json'; $rl = jread($rf, []);
  $cut = time() - 600; $rl = array_values(array_filter((array)$rl, function($t) use ($cut){ return $t > $cut; }));
  if (count($rl) >= 12) fail('Too many tries. Wait ten minutes, then try again.', 429);
  $ctx = stream_context_create(['http'=>['method'=>'POST', 'header'=>"Content-Type: application/json\r\n", 'content'=>json_encode(['action'=>'login', 'pin'=>$bpin]), 'ignore_errors'=>true, 'timeout'=>15]]);
  $raw = @file_get_contents($BL[$tsch], false, $ctx); if ($raw === false) fail('Could not reach Bear Line right now. Try again in a minute.', 502);
  $lr = json_decode($raw, true);
  if (!is_array($lr) || empty($lr['ok']) || ($lr['role'] ?? '') !== 'staff' || trim((string)($lr['name'] ?? '')) === ''){ $rl[] = time(); jwrite($rf, $rl); usleep(800000); fail("That PIN isn't right for $tsch. Use your own Bear Line staff PIN.", 401); }
  $myname = trim((string)$lr['name']);
  $mine = []; foreach (wlist($tsch) as $w){ if (($w['status'] ?? '') === 'pending' && same_person($w['employee'], $myname)) $mine[] = $w; }
  if ($input['action'] === 'tw_list'){ foreach ($mine as &$m){ unset($m['accessCode']); } unset($m); echo json_encode(['name'=>$myname, 'notices'=>$mine]); exit; }
  $wid = (string)($input['id'] ?? ''); $hit = null; foreach ($mine as $m){ if ($m['id'] === $wid) $hit = $m; }
  if (!$hit) fail('That notice is not yours, or it was already signed.', 403);
  if (!same_person((string)($input['name'] ?? ''), $myname) && !same_person((string)($input['name'] ?? ''), $hit['employee'])) fail('Type your own full name.');
  wu_do_sign($tsch, wdir($tsch).'/'.$hit['id'].'.json', $hit, $input);
}

$pin = strtoupper(trim($input['pin'] ?? ''));
$pins = get_pins();
if (!$pin || !isset($pins[$pin])){ usleep(400000); fail("That PIN isn't right.", 401); }
$role = $pins[$pin];
$DIR = ['director-sanford'=>'Sanford', 'director-deland'=>'DeLand 2'];
$isOwner = ($role === 'owner'); $isDir = isset($DIR[$role]);
if (!$isOwner && !$isDir) fail('Written notices are only available to the owner and directors.', 403);
$action = $input['action'] ?? '';
if ($action === 'whoami'){ echo json_encode(['role'=>$isOwner ? 'owner' : 'director', 'school'=>$isDir ? $DIR[$role] : '']); exit; }

/* ---------- Director: only notices about the director of their own school ---------- */
if ($isDir){
  $school = $DIR[$role];
  $mine = function($w){ return !empty($w['employeeIsDirector']); };
  if ($action === 'wu_count'){ $n = 0; foreach (wlist($school) as $w){ if ($mine($w) && $w['status'] === 'pending') $n++; } echo json_encode(['count'=>$n]); exit; }
  if ($action === 'wu_list'){ $o = []; foreach (wlist($school) as $w){ if ($mine($w)) $o[] = summary($w); } echo json_encode(['notices'=>$o]); exit; }
  if ($action === 'wu_get'){ [$f, $w] = wload($school, (string)($input['id'] ?? '')); if (!$mine($w)) fail('That notice is not yours.', 403); unset($w['accessCode']); echo json_encode(['notice'=>$w]); exit; }
  if ($action === 'wu_sign'){
    [$f, $w] = wload($school, (string)($input['id'] ?? '')); if (!$mine($w)) fail('That notice is not yours.', 403);
    wu_do_sign($school, $f, $w, $input);
  }
  fail('Unknown action');
}

/* ---------- Owner ---------- */
$sch = txt($input['school'] ?? '', 20);
$okSchool = in_array($sch, ['Sanford', 'DeLand 2'], true);
if ($action === 'wu_staff'){
  if (!$okSchool) fail('Pick a school.');
  $res = at_get('Staff Roster', ['filterByFormula'=>"{School}='".str_replace("'", '', $sch)."'", 'pageSize'=>100]); $o = [];
  foreach (($res['records'] ?? []) as $r){ $f = $r['fields']; $n = trim($f['Name'] ?? ''); if ($n !== '') $o[] = ['id'=>$r['id'], 'name'=>$n, 'role'=>(string)($f['Role'] ?? ''), 'active'=>!empty($f['Active'])]; }
  usort($o, function($a, $b){ if ($a['active'] !== $b['active']) return $a['active'] ? -1 : 1; return strcasecmp($a['name'], $b['name']); });
  echo json_encode(['staff'=>$o]); exit;
}
if ($action === 'wu_addstaff'){
  if (!$okSchool) fail('Pick a school.');
  $nm = txt($input['name'] ?? '', 80); if ($nm === '') fail('Type the name.');
  $rl = txt($input['role'] ?? 'Teacher', 20); if (!in_array($rl, ['Teacher', 'Support', 'Director'], true)) $rl = 'Teacher';
  $url = 'https://api.airtable.com/v0/' . BASE_ID . '/' . rawurlencode('Staff Roster');
  $o = ['http'=>['method'=>'POST', 'header'=>"Authorization: Bearer " . AIRTABLE_TOKEN . "\r\nContent-Type: application/json\r\n", 'content'=>json_encode(['fields'=>['Name'=>$nm, 'School'=>$sch, 'Role'=>$rl, 'Active'=>true]]), 'ignore_errors'=>true, 'timeout'=>20]];
  $r = json_decode(@file_get_contents($url, false, stream_context_create($o)), true);
  if (empty($r['id'])) fail('Could not add them to the staff roster.', 502);
  echo json_encode(['ok'=>true, 'staff'=>['id'=>$r['id'], 'name'=>$nm, 'role'=>$rl, 'active'=>true]]); exit;
}
if ($action === 'wu_drafts'){
  $o = [];
  foreach (['Sanford', 'DeLand 2'] as $s){ $f = school_dir($s).'/writeup-drafts.json'; $L = jread($f, []); if (!is_array($L)) continue; foreach ($L as $d){ if (is_array($d) && !empty($d['label']) && !empty($d['sections'])){ $d['school'] = $s; $o[] = $d; } } }
  echo json_encode(['drafts'=>$o]); exit;
}
if ($action === 'wu_list'){
  $o = []; foreach (['Sanford', 'DeLand 2'] as $s){ foreach (wlist($s) as $w) $o[] = summary($w); }
  usort($o, function($a, $b){ return strcmp($b['createdAt'], $a['createdAt']); });
  echo json_encode(['notices'=>$o]); exit;
}
if ($action === 'wu_get'){ if (!$okSchool) fail('Pick a school.'); [$f, $w] = wload($sch, (string)($input['id'] ?? '')); echo json_encode(['notice'=>$w]); exit; }
if ($action === 'wu_create'){
  if (!$okSchool) fail('Pick a school.');
  $n = $input['notice'] ?? null; if (!is_array($n)) fail('Bad notice.');
  $emp = txt($n['employee'] ?? '', 80); if ($emp === '') fail('Pick the employee.');
  if (!png_ok($n['ownerSig'] ?? '')) fail('Please sign on the screen first.');
  $id = date('YmdHis').'-'.substr(bin2hex(random_bytes(3)), 0, 6);
  $secs = []; foreach (array_slice((array)($n['sections'] ?? []), 0, 12) as $s){ if (!is_array($s)) continue; $h = txt($s['h'] ?? '', 80); $t = mb_substr(trim(strip_tags((string)($s['t'] ?? ''))), 0, 6000); if ($h !== '' && $t !== '') $secs[] = ['h'=>$h, 't'=>$t]; }
  if (!$secs) fail('The notice is empty.');
  $w = ['id'=>$id, 'school'=>$sch, 'staffId'=>txt($n['staffId'] ?? '', 40), 'employee'=>$emp, 'position'=>txt($n['position'] ?? '', 60),
        'employeeIsDirector'=>!empty($n['employeeIsDirector']), 'type'=>txt($n['type'] ?? 'Written warning', 60), 'incidentDate'=>preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($n['incidentDate'] ?? '')) ? $n['incidentDate'] : date('Y-m-d'),
        'sections'=>$secs, 'ownerName'=>txt($n['ownerName'] ?? 'Mrs. Bear', 60), 'ownerSig'=>$n['ownerSig'], 'createdAt'=>gmdate('c'), 'status'=>'pending'];
  if (!jwrite(wdir($sch).'/'.$id.'.json', $w)) fail('Could not save.', 500);
  echo json_encode(['ok'=>true, 'id'=>$id]); exit;
}
if ($action === 'wu_refuse'){
  if (!$okSchool) fail('Pick a school.');
  [$f, $w] = wload($sch, (string)($input['id'] ?? '')); if ($w['status'] !== 'pending') fail('Already closed.');
  $w['status'] = 'refused'; $w['refusedNote'] = txt($input['note'] ?? '', 1000); $w['signedAt'] = gmdate('c');
  jwrite($f, $w); echo json_encode(['ok'=>true]); exit;
}
if ($action === 'wu_withdraw'){
  if (!$okSchool) fail('Pick a school.');
  [$f, $w] = wload($sch, (string)($input['id'] ?? '')); if ($w['status'] !== 'pending') fail('Only a notice that has not been signed can be withdrawn.');
  $w['status'] = 'withdrawn'; jwrite($f, $w); echo json_encode(['ok'=>true]); exit;
}
fail('Unknown action');
