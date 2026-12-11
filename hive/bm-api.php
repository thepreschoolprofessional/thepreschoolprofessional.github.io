<?php
/* ============================================================
THE HIVE - BM (Bear Message): private messages for staff, directors and Mrs. Bear (built 12/4/26 for Mrs. Bear).
Works like My Child for parents: a staff member opens the BM card and types their OWN 4-digit Bear Line staff PIN.
- The PIN is checked by that school's Bear Line (same login the time clock uses). Name comes from Bear Line, never typed. PINs are never stored.
- After the PIN, the page gets a signed pass for 8 hours (no PIN sent again).
- Staff can message anyone at THEIR OWN school plus Mrs. Bear. Mrs. Bear (Owner Portal, owner PIN) sees both schools.
- Each person sees only messages they sent or received. History is kept (last 3000 per school).
- "My to-dos": missing/expiring file items, training hours and time-off from the Hive staff file (labels and dates only).
- A new BM to Mrs. Bear adds one Owner alert (Portal Alerts). A new BM to the Sanford director adds one Sanford alert.
  Nothing is ever sent to Slack or email. Nothing goes to the DeLand 2 director seat (Mrs. Bear is acting director).
Storage: OUTSIDE public_html in hive-vault/<school>/bm/ (msgs.json, team.json). Never GitHub, never Airtable.
Actions: unlock {pin, bpin, school?} | owner_unlock {pin} | inbox {pin, t} | send {pin, t, to, text, re?} | read {pin, t, with}
============================================================ */
$__t = '';
foreach ([dirname(__DIR__, 2).'/hive-token.php', dirname(__DIR__).'/hive-token.php', __DIR__.'/hive-token.php'] as $__f){
  if (file_exists($__f)){ include $__f; if (defined('HIVE_TOKEN') && HIVE_TOKEN !== 'PASTE_YOUR_AIRTABLE_TOKEN_HERE'){ $__t = HIVE_TOKEN; break; } }
}
define('AT_TOKEN', $__t);
define('BASE_ID', 'app2HNkUSJqx9IkYZ');
define('PIN_CACHE', sys_get_temp_dir().'/hive_bm_pins_cache.json');
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
function fail($m, $c = 400){ http_response_code($c); echo json_encode(['error'=>$m]); exit; }
function jread($f, $def){ return is_file($f) ? (json_decode(file_get_contents($f), true) ?: $def) : $def; }
function jwrite($f, $v){ return file_put_contents($f, json_encode($v, JSON_UNESCAPED_UNICODE), LOCK_EX); }
function at($method, $path, $query = null, $body = null){
  $url = 'https://api.airtable.com/v0/'.BASE_ID.'/'.$path.($query ? '?'.http_build_query($query) : '');
  $o = ['http'=>['method'=>$method, 'header'=>"Authorization: Bearer ".AT_TOKEN."\r\nContent-Type: application/json\r\n", 'ignore_errors'=>true, 'timeout'=>20]];
  if ($body !== null) $o['http']['content'] = json_encode($body);
  return json_decode(@file_get_contents($url, false, stream_context_create($o)) ?: '', true);
}
function hive_pins(){
  if (file_exists(PIN_CACHE) && time() - filemtime(PIN_CACHE) < 300){ $c = json_decode(file_get_contents(PIN_CACHE), true); if (is_array($c) && $c) return $c; }
  $d = at('GET', rawurlencode('Portal Access'), ['pageSize'=>100]); $pins = [];
  foreach (($d['records'] ?? []) as $r){ $role = strtolower(trim($r['fields']['Role'] ?? '')); $p = strtoupper(trim($r['fields']['PIN'] ?? '')); if ($role && $p) $pins[$p] = $role; }
  if ($pins) @file_put_contents(PIN_CACHE, json_encode($pins));
  return $pins;
}
function slug($s){ return preg_replace('/[^a-z0-9]+/', '-', strtolower($s)); }
function bm_dir($school){
  foreach ([dirname(__DIR__, 2).'/hive-vault', dirname(__DIR__).'/hive-vault'] as $c){
    if (!is_dir($c)) @mkdir($c, 0750, true);
    if (is_dir($c) && is_writable($c)){ $d = $c.'/'.slug($school).'/bm'; if (!is_dir($d)) @mkdir($d, 0750, true); if (is_dir($d) && is_writable($d)) return $d; }
  }
  fail('The server could not open the message vault. Tell Mrs. Bear.', 500);
}
/* Signed pass (HMAC with the server-only Airtable token as the key) */
function b64u($s){ return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function mk_pass($d){ $p = b64u(json_encode($d)); return $p.'.'.b64u(hash_hmac('sha256', $p, 'bm|'.AT_TOKEN, true)); }
function rd_pass($t){
  $a = explode('.', (string)$t); if (count($a) !== 2) return null;
  if (!hash_equals(b64u(hash_hmac('sha256', $a[0], 'bm|'.AT_TOKEN, true)), $a[1])) return null;
  $d = json_decode(base64_decode(strtr($a[0], '-_', '+/')), true);
  if (!is_array($d) || ($d['exp'] ?? 0) < time()) return null; return $d;
}
function first_id($name){ $w = preg_split('/\s+/', trim(preg_replace('/^(ms|mrs|mr|miss)\.?\s+/i', '', (string)$name))); return strtolower(preg_replace('/[^a-z]/i', '', $w[0] ?? '')); }
function key_of($school, $id){ return $school === '*' ? 'owner' : slug($school).':'.$id; }
function now_ms(){ return (int)round(microtime(true) * 1000); }
function alert_once($school, $text){
  $q = at('GET', 'tblwz1GxdimyzOz2Q', ['filterByFormula'=>"AND({Status}='Open',{Source}='BM',{School}='".$school."',{Alert}='".str_replace("'", "", $text)."')", 'maxRecords'=>1]);
  if (!empty($q['records'])) return;
  $d = new DateTime('now', new DateTimeZone('America/New_York'));
  at('POST', 'tblwz1GxdimyzOz2Q', null, ['fields'=>['Alert'=>$text, 'School'=>$school, 'Status'=>'Open', 'Source'=>'BM', 'Link'=>($school === 'Owner' ? 'https://thepreschoolprofessional.net/hive/bm.html?as=owner' : 'https://thepreschoolprofessional.net/hive/bm.html'), 'Created'=>$d->format('Y-m-d')]]);
}

if (AT_TOKEN === '') fail('Not connected yet.', 503);
$in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) fail('Bad request');
$hp = strtoupper(trim((string)($in['pin'] ?? ''))); $pins = hive_pins();
if ($hp === '' || !isset($pins[$hp])){ usleep(400000); fail('Your portal sign-in has expired. Go back to the portal and open BM again.', 401); }
$role = $pins[$hp];
if (!preg_match('/^(teacher|director|owner)/', $role)) fail('BM is for staff, directors and Mrs. Bear.', 403);
$LOCK = ['director-sanford'=>'Sanford', 'director-deland'=>'DeLand 2', 'teacher-sanford'=>'Sanford', 'teacher-deland'=>'DeLand 2'];
$BL = ['Sanford'=>'https://bearphonicsacademy.com/elc-94f077be04/bearline-api.php', 'DeLand 2'=>'https://bearphonicsacademy.com/elc-1ce53ee46c/bearline-api.php'];
$SCHOOLS = ['Sanford', 'DeLand 2'];
$action = (string)($in['action'] ?? '');

/* ---------- Unlock with the staff member's own Bear Line PIN ---------- */
if ($action === 'unlock'){
  $school = $LOCK[$role] ?? (string)($in['school'] ?? '');
  if (!isset($BL[$school])) fail('Pick your school first.');
  $bpin = preg_replace('/\D/', '', (string)($in['bpin'] ?? ''));
  if (strlen($bpin) !== 4){ usleep(500000); fail('Type your 4-digit Bear Line staff PIN.', 401); }
  $ip = preg_replace('/[^0-9a-f:.]/i', '_', $_SERVER['REMOTE_ADDR'] ?? 'x'); $rf = sys_get_temp_dir().'/bm_rate_'.md5($ip).'.json';
  $cut = time() - 600; $rl = array_values(array_filter((array)jread($rf, []), function($t) use ($cut){ return $t > $cut; }));
  if (count($rl) >= 8) fail('Too many tries. Wait ten minutes, then try again.', 429);
  $ctx = stream_context_create(['http'=>['method'=>'POST', 'header'=>"Content-Type: application/json\r\n", 'content'=>json_encode(['action'=>'login', 'pin'=>$bpin]), 'ignore_errors'=>true, 'timeout'=>15]]);
  $raw = @file_get_contents($BL[$school], false, $ctx);
  if ($raw === false) fail('Bear Line is not answering right now. Try again in a minute.', 502);
  $lr = json_decode($raw, true);
  $ok = is_array($lr) && !empty($lr['ok']) && in_array($lr['role'] ?? '', ['staff', 'clock'], true) && trim((string)($lr['name'] ?? '')) !== '';
  if (!$ok){
    if (is_array($lr) && ($lr['error'] ?? '') === 'slow_down') fail('Too many tries. Wait ten minutes, then try again.', 429);
    $rl[] = time(); jwrite($rf, $rl); usleep(800000); fail("That PIN isn't right for $school. Use your own Bear Line staff PIN (the one you clock in with).", 401);
  }
  $name = trim((string)$lr['name']); $id = first_id($name);
  if ($id === '' || $id === 'director') fail('This PIN is not set up for BM. Use your own staff PIN.', 403);
  $staffRole = (string)($lr['staffRole'] ?? (($lr['role'] ?? '') === 'clock' ? 'Staff' : ''));
  if ($staffRole === 'Owner') fail('Mrs. Bear: open BM from the Owner Portal.', 403);
  $isDir = ($staffRole === 'Director');
  /* Keep this school's team list fresh for the "send to" drop-down (names only) */
  $team = [];
  foreach ((array)($lr['team'] ?? []) as $m){ $mid = preg_replace('/[^a-z]/', '', strtolower((string)($m['id'] ?? ''))); $mn = trim(preg_replace('/^(ms|mrs|mr|miss)\.?\s+/i', '', (string)($m['name'] ?? '')));
    if ($mid === '' || $mid === 'director' || $mn === '') continue; $team[$mid] = ['id'=>$mid, 'name'=>$mn, 'dir'=>!empty($m['director'])]; }
  if ($team) jwrite(bm_dir($school).'/team.json', ['at'=>gmdate('c'), 'team'=>array_values($team)]);
  $pass = mk_pass(['s'=>$school, 'id'=>$id, 'n'=>preg_replace('/^(ms|mrs|mr|miss)\.?\s+/i', '', $name), 'd'=>$isDir ? 1 : 0, 'exp'=>time() + 8 * 3600]);
  echo json_encode(['ok'=>true, 't'=>$pass, 'name'=>preg_replace('/^(ms|mrs|mr|miss)\.?\s+/i', '', $name), 'school'=>$school, 'director'=>$isDir]); exit;
}
/* ---------- Mrs. Bear (Owner Portal PIN) ---------- */
if ($action === 'owner_unlock'){
  if ($role !== 'owner') fail('Owner only.', 403);
  echo json_encode(['ok'=>true, 't'=>mk_pass(['s'=>'*', 'id'=>'owner', 'n'=>'Mrs. Bear', 'd'=>1, 'exp'=>time() + 8 * 3600]), 'name'=>'Mrs. Bear', 'school'=>'Both schools', 'owner'=>true]); exit;
}

/* ---------- Everything else needs the signed pass ---------- */
$me = rd_pass($in['t'] ?? '');
if (!$me) fail('locked', 401);
if ($me['s'] === '*' && $role !== 'owner') fail('locked', 401);
if ($me['s'] !== '*' && isset($LOCK[$role]) && $LOCK[$role] !== $me['s']) fail('locked', 401);
$myKey = key_of($me['s'], $me['id']);
$mySchools = $me['s'] === '*' ? $SCHOOLS : [$me['s']];

function people_for($me, $SCHOOLS){
  $o = [];
  if ($me['s'] !== '*') $o[] = ['k'=>'owner', 'name'=>'Mrs. Bear (Owner)', 'school'=>'Both'];
  foreach (($me['s'] === '*' ? $SCHOOLS : [$me['s']]) as $sc){
    $t = jread(bm_dir($sc).'/team.json', ['team'=>[]]);
    foreach ($t['team'] as $m){ $k = key_of($sc, $m['id']); if ($k === key_of($me['s'], $me['id'])) continue;
      $o[] = ['k'=>$k, 'name'=>$m['name'].(!empty($m['dir']) ? ' (Director)' : ''), 'school'=>$sc]; }
  }
  return $o;
}
function load_msgs($sc){ return jread(bm_dir($sc).'/msgs.json', []); }

if ($action === 'inbox'){
  $mine = [];
  foreach ($mySchools as $sc){ foreach (load_msgs($sc) as $m){ if (($m['f'] ?? '') === $myKey || ($m['to'] ?? '') === $myKey){ $m['sc'] = $sc; $mine[] = $m; } } }
  usort($mine, function($a, $b){ return $a['ms'] <=> $b['ms']; });
  $out = ['ok'=>true, 'me'=>['k'=>$myKey, 'name'=>$me['n'], 'school'=>$me['s'] === '*' ? 'Both schools' : $me['s']], 'people'=>people_for($me, $SCHOOLS), 'msgs'=>array_slice($mine, -800)];
  /* My to-dos from the Hive staff file (staff and directors only; cached 10 minutes) */
  if ($me['s'] !== '*'){
    $cf = bm_dir($me['s']).'/todo-cache.json'; $all = null;
    if (is_file($cf) && time() - filemtime($cf) < 600) $all = jread($cf, null);
    if (!is_array($all)){
      foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d0){ if (file_exists($d0.'/elc-sync-code.php')) include_once $d0.'/elc-sync-code.php'; }
      if (defined('ELC_SYNC_CODE')){
        $ctx = stream_context_create(['http'=>['method'=>'POST', 'header'=>"Content-Type: application/json\r\n", 'content'=>json_encode(['action'=>'bl_staff_items', 'code'=>ELC_SYNC_CODE, 'school'=>$me['s']]), 'ignore_errors'=>true, 'timeout'=>25]]);
        $j = json_decode(@file_get_contents('https://thepreschoolprofessional.net/hive/files-api.php', false, $ctx) ?: '', true);
        if (is_array($j) && !empty($j['ok'])){ $all = $j['staff'] ?? []; jwrite($cf, $all); }
      }
    }
    $out['todo'] = is_array($all) ? ($all[$me['id']] ?? null) : null;
  }
  echo json_encode($out); exit;
}

if ($action === 'send'){
  $to = (string)($in['to'] ?? '');
  $text = trim(mb_substr(str_replace("\r", '', (string)($in['text'] ?? '')), 0, 2000));
  if ($text === '') fail('Type a message first.');
  $ppl = people_for($me, $SCHOOLS); $hit = null; foreach ($ppl as $p){ if ($p['k'] === $to){ $hit = $p; break; } }
  if (!$hit) fail('Pick who the message is for.');
  /* Which school file holds it: the staff side of the conversation */
  $sc = $me['s'] !== '*' ? $me['s'] : $hit['school'];
  if (!in_array($sc, $SCHOOLS, true)) fail('Pick who the message is for.');
  $f = bm_dir($sc).'/msgs.json'; $fh = fopen($f.'.lock', 'c'); flock($fh, LOCK_EX);
  $all = jread($f, []); $day = date('Y-m-d'); $cnt = 0;
  foreach ($all as $m){ if (($m['f'] ?? '') === $myKey && date('Y-m-d', (int)($m['ms'] / 1000)) === $day) $cnt++; }
  if ($cnt >= 60){ flock($fh, LOCK_UN); fail('That is a lot of messages today. Please try again tomorrow.', 429); }
  $msg = ['id'=>bin2hex(random_bytes(6)), 'ms'=>now_ms(), 'f'=>$myKey, 'fn'=>$me['n'], 'to'=>$to, 'tn'=>preg_replace('/ \((Director|Owner)\)$/', '', $hit['name']), 'text'=>$text, 'read'=>false];
  $re = preg_replace('/[^a-f0-9]/', '', (string)($in['re'] ?? '')); if ($re !== '') $msg['re'] = $re;
  $all[] = $msg; if (count($all) > 3000) $all = array_slice($all, -3000);
  jwrite($f, $all); flock($fh, LOCK_UN); fclose($fh);
  /* Portal alert so it gets seen (never Slack/email). Never to the DeLand 2 director seat. */
  try { require_once __DIR__.'/alerts.inc.php'; if ($to === 'owner') hive_alert($sc, 'bear-message', 'From '.$me['n'], 'owner'); elseif (strpos($hit['name'], '(Director)') !== false) hive_alert($hit['school'], 'bear-message', 'From '.$me['n'], $hit['school'] === 'Sanford' ? 'director' : 'owner'); } catch (Throwable $e) {}
  if ($to === 'owner') alert_once('Owner', 'New BM from '.$me['n'].' ('.$me['s'].')');
  elseif (strpos($hit['name'], '(Director)') !== false && $hit['school'] === 'Sanford') alert_once('Sanford', 'New BM for you from '.$me['n']);
  echo json_encode(['ok'=>true, 'msg'=>$msg]); exit;
}

if ($action === 'read'){
  $with = (string)($in['with'] ?? ''); $n = 0;
  foreach ($mySchools as $sc){
    $f = bm_dir($sc).'/msgs.json'; if (!is_file($f)) continue; $fh = fopen($f.'.lock', 'c'); flock($fh, LOCK_EX); $all = jread($f, []); $ch = false;
    foreach ($all as &$m){ if (($m['to'] ?? '') === $myKey && ($m['f'] ?? '') === $with && empty($m['read'])){ $m['read'] = true; $ch = true; $n++; } } unset($m);
    if ($ch) jwrite($f, $all); flock($fh, LOCK_UN); fclose($fh);
  }
  echo json_encode(['ok'=>true, 'marked'=>$n]); exit;
}
fail('Unknown action');
