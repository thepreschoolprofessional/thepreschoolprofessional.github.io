<?php
/* ============================================================
THE HIVE — Automations / CRM contact cards (built 12/3/26 for Mrs. Bear).
Separate from api.php on purpose: nothing here can affect the rest of the portal.
Same Airtable token (kept OUTSIDE public_html) + same Portal Access PINs.
- director-sanford / director-deland PIN: only that school's contacts.
- owner PIN: both schools.
Table: Portal Contacts (CRM)  tblD6aFe4cz7GaP2e
Children are stored as first name + last initial only. No banking/payment details.
============================================================ */
$__t = 'PASTE_YOUR_AIRTABLE_TOKEN_HERE';
if ($__t === 'PASTE_YOUR_AIRTABLE_TOKEN_HERE'){
$__candidates = [dirname(__DIR__, 2).'/hive-token.php', dirname(__DIR__).'/hive-token.php', __DIR__.'/hive-token.php'];
foreach ($__candidates as $__f){
if (file_exists($__f)){ include $__f; if (defined('HIVE_TOKEN') && HIVE_TOKEN !== 'PASTE_YOUR_AIRTABLE_TOKEN_HERE'){ $__t = HIVE_TOKEN; break; } }
}
}
define('AIRTABLE_TOKEN', $__t);
define('BASE_ID', 'app2HNkUSJqx9IkYZ');
define('CRM_TABLE', 'tblD6aFe4cz7GaP2e');
define('PIN_TABLE', 'Portal Access');
define('PIN_CACHE', sys_get_temp_dir() . '/hive_pins_cache.json');
define('PIN_CACHE_TTL', 300);

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

$ROLE_SCHOOL = ['director-sanford' => 'Sanford', 'director-deland' => 'DeLand 2'];
$SCHOOLS = ['Sanford', 'DeLand 2'];
$FIELDS = ['Name','School','Kind','Filed Under','Email','Second Email','Phone','Best Way','Business','Children','Pays With','ELC Certificate',
 'Start Date','Tour Date','Heard From','Status','Role','Classroom','Trainings','Reached Via','Where Met','About','To Do','Follow Up',
 'Assigned To','Remind','Done','Notes','Timeline','Created By'];
$BOOLS = ['ELC Certificate','Remind','Done'];

function fail($msg, $code = 400){ http_response_code($code); echo json_encode(['error'=>$msg]); exit; }

function at_request($method, $path, $query = null, $body = null){
$url = 'https://api.airtable.com/v0/' . BASE_ID . '/' . rawurlencode($path[0]) . (isset($path[1]) ? '/'.$path[1] : '');
if ($query) $url .= '?' . http_build_query($query);
$opts = ['http' => [
'method' => $method,
'header' => "Authorization: Bearer " . AIRTABLE_TOKEN . "\r\nContent-Type: application/json\r\n",
'ignore_errors' => true, 'timeout' => 25
]];
if ($body !== null) $opts['http']['content'] = json_encode($body);
$res = file_get_contents($url, false, stream_context_create($opts));
return json_decode($res, true);
}

function get_pins(){
if (file_exists(PIN_CACHE) && time() - filemtime(PIN_CACHE) < PIN_CACHE_TTL){
return json_decode(file_get_contents(PIN_CACHE), true);
}
$res = at_request('GET', [PIN_TABLE], ['maxRecords' => 10]);
$pins = [];
foreach (($res['records'] ?? []) as $r){
$role = strtolower(trim($r['fields']['Role'] ?? ''));
$pin = strtoupper(trim($r['fields']['PIN'] ?? ''));
if ($role && $pin) $pins[$pin] = $role;
}
if ($pins) file_put_contents(PIN_CACHE, json_encode($pins));
return $pins;
}

function now_et(){ $d = new DateTime('now', new DateTimeZone('America/New_York')); return $d->format('Y-m-d H:i'); }
function q($s){ return str_replace(["\\","'"], ["\\\\","\\'"], $s); }

/* Children: keep first name + last initial only (standing rule). One child per line: Name | age | program */
function clean_children($txt){
$out = [];
foreach (preg_split('/\r?\n/', (string)$txt) as $line){
$line = trim($line); if ($line === '') continue;
$parts = array_map('trim', explode('|', $line));
$w = preg_split('/\s+/', $parts[0]);
if (count($w) > 1){ $last = end($w); $parts[0] = $w[0] . ' ' . mb_strtoupper(mb_substr(rtrim($last, '.'), 0, 1)) . '.'; }
$out[] = implode(' | ', $parts);
}
return implode("\n", $out);
}

if (AIRTABLE_TOKEN === 'PASTE_YOUR_AIRTABLE_TOKEN_HERE') fail('The Airtable token has not been added yet.', 503);
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) fail('Bad request');
$pin = strtoupper(trim($input['pin'] ?? ''));
$pins = get_pins();
if (!$pin || !isset($pins[$pin])) { usleep(400000); fail('Please sign in through the Director Portal again.', 401); }
$role = $pins[$pin];
if ($role === 'owner') $allowed = $SCHOOLS;
elseif (isset($ROLE_SCHOOL[$role])) $allowed = [$ROLE_SCHOOL[$role]];
else fail('Contact History is for directors and the owner only.', 403);

$action = $input['action'] ?? '';

if ($action === 'whoami'){ echo json_encode(['role' => ($role === 'owner' ? 'owner' : 'director'), 'schools' => $allowed]); exit; }

/* School filter: the asked-for school if allowed, else every allowed school */
$want = $input['school'] ?? '';
$schools = in_array($want, $allowed, true) ? [$want] : $allowed;
$sf = count($schools) === 1 ? "{School}='" . q($schools[0]) . "'" : "OR(" . implode(',', array_map(function($s){ return "{School}='" . q($s) . "'"; }, $schools)) . ")";

if ($action === 'list'){
$recs = []; $offset = null; $n = 0;
do {
$qq = ['filterByFormula' => $sf, 'pageSize' => 100];
if ($offset) $qq['offset'] = $offset;
$res = at_request('GET', [CRM_TABLE], $qq);
if (isset($res['error'])) fail('Could not load contacts.', 502);
foreach (($res['records'] ?? []) as $r) $recs[] = ['id' => $r['id'], 'fields' => $r['fields']];
$offset = $res['offset'] ?? null; $n++;
} while ($offset && $n < 20);
echo json_encode(['records' => $recs]); exit;
}

if ($action === 'find'){
$em = strtolower(trim($input['email'] ?? ''));
if (!$em || strlen($em) > 200) { echo json_encode(['records' => []]); exit; }
$f = "AND($sf, OR(LOWER({Email})='" . q($em) . "', LOWER({Second Email})='" . q($em) . "'))";
$res = at_request('GET', [CRM_TABLE], ['filterByFormula' => $f, 'maxRecords' => 5]);
$out = [];
foreach (($res['records'] ?? []) as $r) $out[] = ['id' => $r['id'], 'fields' => $r['fields']];
echo json_encode(['records' => $out]); exit;
}

function own_record($id, $allowed){
if (!preg_match('/^rec[A-Za-z0-9]{14}$/', $id)) fail('Bad record');
$r = at_request('GET', [CRM_TABLE, $id]);
if (!isset($r['fields'])) fail('Contact not found', 404);
if (!in_array($r['fields']['School'] ?? '', $allowed, true)) fail('That contact belongs to the other school.', 403);
return $r;
}

if ($action === 'save'){
$in = $input['fields'] ?? [];
if (!is_array($in)) fail('Bad request');
$f = [];
foreach ($FIELDS as $k){ if (array_key_exists($k, $in)){
$v = $in[$k];
if (in_array($k, $BOOLS, true)) $f[$k] = (bool)$v;
else $f[$k] = mb_substr(trim((string)$v), 0, $k === 'Timeline' || $k === 'Notes' || $k === 'About' ? 20000 : 2000);
} }
if (isset($f['Children'])) $f['Children'] = clean_children($f['Children']);
$id = $input['id'] ?? '';
if ($id){
$old = own_record($id, $allowed);
if (isset($f['School']) && !in_array($f['School'], $allowed, true)) unset($f['School']);
} else {
$sc = $f['School'] ?? ($schools[0] ?? '');
if (count($allowed) === 1) $sc = $allowed[0];
if (!in_array($sc, $allowed, true)) fail('Pick Sanford or DeLand 2 first.');
$f['School'] = $sc;
$f['Created At'] = now_et();
if (empty($f['Name'])) $f['Name'] = $f['Email'] ?? 'New contact';
}
$f['Updated At'] = now_et();
$res = $id ? at_request('PATCH', [CRM_TABLE, $id], null, ['fields' => $f]) : at_request('POST', [CRM_TABLE], null, ['fields' => $f]);
if (!isset($res['id'])) fail('Did not save. ' . ($res['error']['message'] ?? ''), 502);
echo json_encode(['id' => $res['id'], 'fields' => $res['fields']]); exit;
}

/* Add one line to a contact's timeline (an email sent, a call, a follow-up done) */
if ($action === 'log'){
$old = own_record($input['id'] ?? '', $allowed);
$line = now_et() . ' | ' . mb_substr(trim((string)($input['what'] ?? '')), 0, 300) . ' | ' . mb_substr(trim((string)($input['who'] ?? '')), 0, 60);
$tl = trim(($old['fields']['Timeline'] ?? '') . "\n" . $line);
$res = at_request('PATCH', [CRM_TABLE, $old['id']], null, ['fields' => ['Timeline' => $tl, 'Updated At' => now_et()]]);
if (!isset($res['id'])) fail('Did not save.', 502);
echo json_encode(['id' => $res['id'], 'fields' => $res['fields']]); exit;
}

fail('Unknown action');
