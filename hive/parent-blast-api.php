<?php
/* ============================================================
THE HIVE - "Send parents an email" BCC list (built 12/4/26 for Mrs. Bear).
Separate file on purpose: nothing here can affect the rest of the portal.
- director-sanford / director-deland PIN: that school's list only.  owner PIN: both schools.
- Table: Parent Email List (tblg6tvRycVBTKGYQ). Current = on the BCC.
- Parent emails are never shown on any parent page. Nothing is emailed from here:
  the page opens the school's office Gmail with every current parent already in BCC.
Actions: list {school} -> {emails:[{id,email,family}]}   add {school,email,family,who}   remove {id,who}
============================================================ */
$__t = '';
foreach ([dirname(__DIR__, 2).'/hive-token.php', dirname(__DIR__).'/hive-token.php', __DIR__.'/hive-token.php'] as $__f){
  if (file_exists($__f)){ include $__f; if (defined('HIVE_TOKEN') && HIVE_TOKEN !== 'PASTE_YOUR_AIRTABLE_TOKEN_HERE'){ $__t = HIVE_TOKEN; break; } }
}
define('AT_TOKEN', $__t);
define('BASE_ID', 'app2HNkUSJqx9IkYZ');
define('LIST_TABLE', 'tblg6tvRycVBTKGYQ');
define('PIN_CACHE', sys_get_temp_dir().'/hive_pblast_pins_cache.json');
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
function fail($m, $c = 400){ http_response_code($c); echo json_encode(['error'=>$m]); exit; }
function at($method, $path, $query = null, $body = null){
  $url = 'https://api.airtable.com/v0/'.BASE_ID.'/'.$path.($query ? '?'.http_build_query($query) : '');
  $o = ['http'=>['method'=>$method, 'header'=>"Authorization: Bearer ".AT_TOKEN."\r\nContent-Type: application/json\r\n", 'ignore_errors'=>true, 'timeout'=>25]];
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
function now_et(){ $d = new DateTime('now', new DateTimeZone('America/New_York')); return $d->format('Y-m-d g:i A'); }
function clean($s, $n){ return mb_substr(trim(strip_tags((string)$s)), 0, $n); }

if (AT_TOKEN === '') fail('Not connected yet.', 503);
$in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) fail('Bad request');
$pin = strtoupper(trim((string)($in['pin'] ?? ''))); $pins = hive_pins();
if ($pin === '' || !isset($pins[$pin])){ usleep(400000); fail('Please open this page from your Director Portal again.', 401); }
$role = $pins[$pin];
$MAP = ['director-sanford'=>['Sanford'], 'director-deland'=>['DeLand 2'], 'owner'=>['Sanford', 'DeLand 2']];
if (!isset($MAP[$role])) fail('This is for directors and the owner only.', 403);
$allowed = $MAP[$role];
$school = (string)($in['school'] ?? '');
if (!in_array($school, $allowed, true)) $school = $allowed[0];
$action = (string)($in['action'] ?? '');

if ($action === 'list'){
  $out = []; $off = null; $n = 0;
  do {
    $q = ['filterByFormula'=>"AND({School}='".$school."',{Current})", 'pageSize'=>100];
    if ($off) $q['offset'] = $off;
    $r = at('GET', LIST_TABLE, $q);
    if (!is_array($r) || isset($r['error'])) fail('Could not load the parent list.', 502);
    foreach (($r['records'] ?? []) as $x){ $e = strtolower(trim($x['fields']['Email'] ?? '')); if ($e !== '') $out[] = ['id'=>$x['id'], 'email'=>$e, 'family'=>(string)($x['fields']['Family'] ?? '')]; }
    $off = $r['offset'] ?? null; $n++;
  } while ($off && $n < 10);
  usort($out, function($a, $b){ return strcmp($a['email'], $b['email']); });
  echo json_encode(['school'=>$school, 'schools'=>$allowed, 'emails'=>$out]); exit;
}
if ($action === 'add'){
  $e = strtolower(clean($in['email'] ?? '', 120));
  if (!filter_var($e, FILTER_VALIDATE_EMAIL)) fail("That doesn't look like an email address.");
  $f = ['Email'=>$e, 'School'=>$school, 'Family'=>clean($in['family'] ?? '', 80), 'Current'=>true, 'Changed By'=>'Added by '.(clean($in['who'] ?? '', 40) ?: 'director'), 'Changed At'=>now_et()];
  $ex = at('GET', LIST_TABLE, ['filterByFormula'=>"AND({School}='".$school."',LOWER({Email})='".str_replace("'", "", $e)."')", 'maxRecords'=>1]);
  if (!empty($ex['records'][0]['id'])) $r = at('PATCH', LIST_TABLE.'/'.$ex['records'][0]['id'], null, ['fields'=>$f]);
  else $r = at('POST', LIST_TABLE, null, ['fields'=>$f]);
  if (empty($r['id'])) fail('Did not save. Try again.', 502);
  echo json_encode(['ok'=>true, 'id'=>$r['id']]); exit;
}
if ($action === 'remove'){
  $id = (string)($in['id'] ?? '');
  if (!preg_match('/^rec[A-Za-z0-9]{14}$/', $id)) fail('Bad row');
  $old = at('GET', LIST_TABLE.'/'.$id);
  if (!in_array($old['fields']['School'] ?? '', $allowed, true)) fail('That email belongs to the other school.', 403);
  $r = at('PATCH', LIST_TABLE.'/'.$id, null, ['fields'=>['Current'=>false, 'Changed By'=>'Taken off by '.(clean($in['who'] ?? '', 40) ?: 'director'), 'Changed At'=>now_et()]]);
  if (empty($r['id'])) fail('Did not save. Try again.', 502);
  echo json_encode(['ok'=>true]); exit;
}
fail('Unknown action');
