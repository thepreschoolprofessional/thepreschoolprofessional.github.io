<?php
/* ============================================================
THE HIVE - Transportation Log saved staff signatures (built 12/2/26 for Mrs. Bear).
Works like the parent sign-in on the Bear Line: a staff member types their OWN 4-digit Bear Line staff PIN on the
Transportation tab, and the log fills in their name and offers "Use my saved signature".
- The PIN is checked by asking that school's Bear Line (the same login the tablet uses). Their name comes from Bear Line, never typed.
- The first time, they draw their signature once; it is saved for next time. They can always draw a new one, which replaces the saved one.
- Saved signatures live OUTSIDE public_html in hive-vault/<school>/transport-sigs/<key>.json (key = school + Bear Line name, so a new PIN still finds it).
  Never in GitHub, never in Airtable. PINs are never stored.
- Only reachable from inside the Teacher / Director / Owner portal (a valid Hive portal PIN is required, and it locks the school).
Actions: sig_get {school, bpin} -> {name, sig|null}   sig_save {school, bpin, sig} -> {ok}
============================================================ */
$__t = '';
foreach ([dirname(__DIR__, 2).'/hive-token.php', dirname(__DIR__).'/hive-token.php', __DIR__.'/hive-token.php'] as $__f){
  if (file_exists($__f)){ include $__f; if (defined('HIVE_TOKEN') && HIVE_TOKEN !== 'PASTE_YOUR_AIRTABLE_TOKEN_HERE'){ $__t = HIVE_TOKEN; break; } }
}
define('AT_TOKEN', $__t);
define('BASE_ID', 'app2HNkUSJqx9IkYZ');
define('PIN_CACHE', sys_get_temp_dir().'/hive_tsig_pins_cache.json');
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
function fail($m, $c = 400){ http_response_code($c); echo json_encode(['error'=>$m]); exit; }
function jread($f, $def){ return is_file($f) ? (json_decode(file_get_contents($f), true) ?: $def) : $def; }
function jwrite($f, $v){ return file_put_contents($f, json_encode($v), LOCK_EX); }
function png_ok($s){ return is_string($s) && preg_match('#^data:image/png;base64,[A-Za-z0-9+/=]+$#', $s) && strlen($s) < 200000; }

if (AT_TOKEN === '') fail('Not connected yet.', 503);
$in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) fail('Bad request');

/* ---------- 1. Must be inside a portal (Hive teacher / director / owner PIN) ---------- */
function hive_pins(){
  if (file_exists(PIN_CACHE) && time() - filemtime(PIN_CACHE) < 300){ $c = json_decode(file_get_contents(PIN_CACHE), true); if (is_array($c) && $c) return $c; }
  $o = ['http'=>['method'=>'GET', 'header'=>"Authorization: Bearer ".AT_TOKEN."\r\n", 'ignore_errors'=>true, 'timeout'=>20]];
  $d = json_decode(@file_get_contents('https://api.airtable.com/v0/'.BASE_ID.'/'.rawurlencode('Portal Access').'?pageSize=100', false, stream_context_create($o)) ?: '', true);
  $pins = [];
  foreach (($d['records'] ?? []) as $r){ $role = strtolower(trim($r['fields']['Role'] ?? '')); $p = strtoupper(trim($r['fields']['PIN'] ?? '')); if ($role && $p) $pins[$p] = $role; }
  if ($pins) @file_put_contents(PIN_CACHE, json_encode($pins));
  return $pins;
}
$hp = strtoupper(trim((string)($in['pin'] ?? ''))); $pins = hive_pins();
if ($hp === '' || !isset($pins[$hp])){ usleep(400000); fail('Your portal sign-in has expired. Refresh the page.', 401); }
$role = $pins[$hp];
if (!preg_match('/^(teacher|director|owner)/', $role)) fail('Not available here.', 403);
$LOCK = ['director-sanford'=>'Sanford', 'director-deland'=>'DeLand 2', 'teacher-sanford'=>'Sanford', 'teacher-deland'=>'DeLand 2'];
$BL = ['Sanford'=>'https://bearphonicsacademy.com/elc-94f077be04/bearline-api.php', 'DeLand 2'=>'https://bearphonicsacademy.com/elc-1ce53ee46c/bearline-api.php'];
$school = $LOCK[$role] ?? (string)($in['school'] ?? '');
if (!isset($BL[$school])) fail('Pick your school first.');

/* ---------- 2. Check the staff member's own Bear Line PIN (rate limited per device) ---------- */
$bpin = preg_replace('/\D/', '', (string)($in['bpin'] ?? ''));
if (strlen($bpin) !== 4){ usleep(500000); fail('Type your 4-digit Bear Line staff PIN.', 401); }
$ip = preg_replace('/[^0-9a-f:.]/i', '_', $_SERVER['REMOTE_ADDR'] ?? 'x'); $rf = sys_get_temp_dir().'/tsig_rate_'.md5($ip).'.json';
$cut = time() - 600; $rl = array_values(array_filter((array)jread($rf, []), function($t) use ($cut){ return $t > $cut; }));
if (count($rl) >= 10) fail('Too many tries. Wait ten minutes, then try again.', 429);
$ctx = stream_context_create(['http'=>['method'=>'POST', 'header'=>"Content-Type: application/json\r\n", 'content'=>json_encode(['action'=>'login', 'pin'=>$bpin]), 'ignore_errors'=>true, 'timeout'=>15]]);
$raw = @file_get_contents($BL[$school], false, $ctx);
if ($raw === false) fail('bearline_down', 502);
$lr = json_decode($raw, true);
$ok = is_array($lr) && !empty($lr['ok']) && in_array($lr['role'] ?? '', ['staff', 'clock'], true) && trim((string)($lr['name'] ?? '')) !== '';
if (!$ok){
  if (is_array($lr) && ($lr['error'] ?? '') === 'slow_down') fail('Too many tries. Wait ten minutes, then try again.', 429);
  $rl[] = time(); jwrite($rf, $rl); usleep(800000); fail("That PIN isn't right for $school. Use your own Bear Line staff PIN (the one you clock in with).", 401);
}
$name = trim((string)$lr['name']);
if (strtolower($name) === 'director') fail('This PIN is not set up for signing. Use your own staff PIN.', 403);

/* ---------- 3. Saved signature (vault, outside public_html) ---------- */
function sig_dir($school){
  foreach ([dirname(__DIR__, 2).'/hive-vault', dirname(__DIR__).'/hive-vault'] as $c){
    if (!is_dir($c)) @mkdir($c, 0750, true);
    if (is_dir($c) && is_writable($c)){ $d = $c.'/'.preg_replace('/[^a-z0-9]+/', '-', strtolower($school)).'/transport-sigs'; if (!is_dir($d)) @mkdir($d, 0750, true); if (is_dir($d) && is_writable($d)) return $d; }
  }
  fail('The server could not open the signature vault. Tell Mrs. Bear.', 500);
}
$file = sig_dir($school).'/'.hash('sha256', $school.'|'.strtolower(preg_replace('/\s+/', ' ', $name))).'.json';
$action = (string)($in['action'] ?? '');

if ($action === 'sig_get'){
  $s = jread($file, []);
  echo json_encode(['ok'=>true, 'name'=>$name, 'school'=>$school, 'sig'=>png_ok($s['sig'] ?? '') ? $s['sig'] : null, 'savedAt'=>$s['savedAt'] ?? null]); exit;
}
if ($action === 'sig_save'){
  $sig = (string)($in['sig'] ?? '');
  if (!png_ok($sig)) fail('Please draw your signature in the box.');
  jwrite($file, ['name'=>$name, 'school'=>$school, 'sig'=>$sig, 'savedAt'=>gmdate('c')]);
  echo json_encode(['ok'=>true, 'name'=>$name]); exit;
}
fail('Unknown action');
