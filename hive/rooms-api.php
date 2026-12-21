<?php
/* ============================================================
THE HIVE — Rooms API (Room Sign-In board), built 11/2/26.
Separate from api.php on purpose: nothing here can affect the live portal pages.
Same Airtable token (kept OUTSIDE public_html) + same Portal Access PINs.
Roles: teacher (PIN, picks school in the UI) · director-sanford · director-deland.
Directors ONLY can: add a child, withdraw a child, edit the roster, write Management initials.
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
define('PIN_TABLE', 'Portal Access');
define('PIN_CACHE', sys_get_temp_dir() . '/hive_pins_cache.json');
define('PIN_CACHE_TTL', 300);

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

$SCHOOLS = ['DeLand 2', 'Sanford'];
$ROLE_SCHOOL = ['director-sanford' => 'Sanford', 'director-deland' => 'DeLand 2', 'teacher-sanford' => 'Sanford', 'teacher-deland' => 'DeLand 2'];
$STAFF_ROLES = ['teacher', 'teacher-sanford', 'teacher-deland', 'director-sanford', 'director-deland'];
$READ   = ['Rooms', 'Room Children', 'Room Attendance', 'Room Day'];
$CREATE_STAFF = ['Room Attendance', 'Room Day'];
$CREATE_DIR   = ['Room Children'];
$UPDATE = [
 'Room Attendance' => ['Current Room','Arrival','Departure','Arrival By','Departure By','B','L','P','WC','IR','AR','School Out','School In','Director Flag','Director Answer','Lunch Note'],
 'Room Day'        => ['Staff','Transitions','Counts','Mgmt','Notes'],
 'Room Children'   => ['Child','Room','DOB','Status','Withdrawn Date','Withdrawn From Room','Withdraw Reason','ProCare Removed','KidKare Action','KidKare Intake']
];
$DIRECTOR_ONLY_UPDATE = ['Room Children'];          // whole table
$DIRECTOR_ONLY_FIELDS = ['Room Day' => ['Mgmt']];  // single fields

function today_et(){ $d = new DateTime('now', new DateTimeZone('America/New_York')); return $d->format('Y-m-d'); }
function day_lock_msg(){ return 'Teachers can only change TODAY. To change an earlier day, tell your director. The director enters their PIN, or fixes it.'; }
function fail($msg, $code = 400){ http_response_code($code); echo json_encode(['error'=>$msg]); exit; }

function at_request($method, $path, $query = null, $body = null){
$url = 'https://api.airtable.com/v0/' . BASE_ID . '/' . rawurlencode($path[0]) . (isset($path[1]) ? '/'.$path[1] : '');
if ($query) $url .= '?' . http_build_query($query);
$opts = ['http' => [
'method' => $method,
'header' => "Authorization: Bearer " . AIRTABLE_TOKEN . "\r\nContent-Type: application/json\r\n",
'ignore_errors' => true, 'timeout' => 20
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

if (AIRTABLE_TOKEN === 'PASTE_YOUR_AIRTABLE_TOKEN_HERE') fail('The Airtable token has not been added yet.', 503);

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) fail('Bad request');

$pin = strtoupper(trim($input['pin'] ?? ''));
$passIn = (string)($input['pass'] ?? '');
if ($pin === '' && $passIn !== ''){
/* Classroom pack (11/18/26): a 20-minute location pass from room-api.php (phone proved it is AT this school) works as a teacher login for that school only. */
$sch0 = (string)($input['school'] ?? ''); $sk0 = ($sch0 === 'DeLand 2') ? 'deland' : (($sch0 === 'Sanford') ? 'sanford' : '');
$px = explode('.', $passIn);
$pok = $sk0 !== '' && count($px) === 2 && ctype_digit($px[0]) && (int)$px[0] > time() && hash_equals(hash_hmac('sha256', $sk0.'|'.$px[0], hash('sha256', 'roomloc|'.$__t)), $px[1]);
if (!$pok) fail('need_location', 403);
$role = 'teacher-'.$sk0;
} else {
$pins = get_pins();
if (!$pin || !isset($pins[$pin])) fail('That PIN isn\'t right. Double-check with Mrs. Bear — PINs change every couple of months.', 401);
$role = $pins[$pin];
}
if (!in_array($role, $STAFF_ROLES)) fail('This PIN does not open the Rooms board.', 403);
$isDirector = strpos($role, 'director') === 0;
$action = $input['action'] ?? '';
$table  = $input['table'] ?? '';

// effective school: directors are locked to theirs; teachers pick (validated)
$school = $ROLE_SCHOOL[$role] ?? null;
if (!$school){
$s = $input['school'] ?? '';
if (in_array($s, $SCHOOLS)) $school = $s;
}

if ($action === 'inc_pass'){ /* 12/11/26: lets this board open the official Accident/Incident form (pack-api.php inc_kids + inc_add only) for 20 minutes */
$sk1 = ($school === 'DeLand 2') ? 'deland' : (($school === 'Sanford') ? 'sanford' : ''); if ($sk1 === '') fail('Pick your school first.');
$e1 = time() + 1200; echo json_encode(['ok'=>true, 's'=>$sk1, 'ipass'=>$e1.'.'.hash_hmac('sha256', $sk1.'|'.$e1, hash('sha256', 'incpass|'.$__t))]); exit;
}
if ($action === 'whoami'){
echo json_encode(['role' => $isDirector ? 'director' : 'teacher', 'school' => $ROLE_SCHOOL[$role] ?? null]); exit;
}

if (!$school) fail('Pick a school first.');

if ($action === 'list'){
if (!in_array($table, $READ)) fail('Not allowed', 403);
$formulas = ["{School}='" . $school . "'"];
if (!empty($input['date'])){
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $input['date'])) fail('Bad date');
$formulas[] = "IS_SAME({Date},'" . $input['date'] . "','day')";
}
if (!$isDirector && $table === 'Room Children') $formulas[] = "{Status}='Active'";
$q = ['maxRecords' => 500, 'filterByFormula' => count($formulas) > 1 ? 'AND(' . implode(',', $formulas) . ')' : $formulas[0]];
$out = at_request('GET', [$table], $q);
$pages = 0;
while (isset($out['offset']) && $pages < 3){
$q['offset'] = $out['offset'];
$more = at_request('GET', [$table], $q);
$out['records'] = array_merge($out['records'] ?? [], $more['records'] ?? []);
if (isset($more['offset'])) $out['offset'] = $more['offset']; else unset($out['offset']);
$pages++;
}
echo json_encode($out); exit;
}

/* 12/21/26 (Mrs. Bear, Reports tab): attendance for a date range, directors only. Attendance summary, sign-in/out times, Excel export. Up to 62 days. */
if ($action === 'range'){
if (!$isDirector) fail('Only a director can see these reports.', 403);
$f0 = (string)($input['from'] ?? ''); $t0 = (string)($input['to'] ?? '');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f0) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $t0) || $f0 > $t0) fail('Pick a start and end date.');
if ((strtotime($t0) - strtotime($f0)) / 86400 > 62) fail('Pick 62 days or less.');
$q = ['pageSize' => 100, 'filterByFormula' => "AND({School}='" . $school . "',NOT(IS_BEFORE({Date},'" . $f0 . "')),NOT(IS_AFTER({Date},'" . $t0 . "')))"];
$recs = []; $pages = 0;
do { $out = at_request('GET', ['Room Attendance'], $q); if (isset($out['error'])) fail('Could not read attendance right now.', 502);
  foreach (($out['records'] ?? []) as $r){ $f1 = $r['fields'] ?? []; $o1 = []; foreach (['Child', 'Date', 'Current Room', 'Arrival', 'Departure', 'Arrival By', 'Departure By', 'School Out', 'School In', 'B', 'L', 'P'] as $k1){ if (isset($f1[$k1])) $o1[$k1] = $f1[$k1]; } $recs[] = $o1; }
  if (isset($out['offset'])) $q['offset'] = $out['offset']; $pages++;
} while (isset($out['offset']) && $pages < 60);
echo json_encode(['ok' => true, 'rows' => $recs, 'more' => isset($out['offset'])]); exit;
}

if ($action === 'trips'){
// Transportation Trips for one day (read-only, any signed-in role): used to catch up school-age School Out / School In
if (empty($input['date']) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $input['date'])) fail('Bad date');
$f = "AND(IS_SAME({Date},'" . $input['date'] . "','day'),OR({School}='" . $school . "',{School}='Both'))";
$q = ['maxRecords' => 50, 'filterByFormula' => $f, 'returnFieldsByFieldId' => 'true'];
$out = at_request('GET', ['tblNCgyJtAaVsiVbh'], $q);
$trips = [];
foreach (($out['records'] ?? []) as $r){
$x = $r['fields'] ?? [];
$trips[] = ['ampm' => $x['fldgee92mjCoSq6TY'] ?? '', 'dest' => $x['fldxgN0jzaDgWJlx5'] ?? '', 'depart' => $x['fldPPEIC9yIQZeCYH'] ?? '', 'arrive' => $x['fldEhsl2efqacjk6n'] ?? '', 'status' => $x['fldSBgVZSA640zw81'] ?? '', 'kids' => $x['fldXr94O8Ryvreve7'] ?? ($x['fldFuffxxsjfatrNw'] ?? '')];
}
echo json_encode(['trips' => $trips]); exit;
}

/* 12/11/26 Mrs. Bear (both schools): the board shows every child's allergies next to their name, and each child's medicine for the day
   (when it is due and when it was given). Allergies = Airtable Child Allergies (Approved + Pending). Medicine = the same Medication Orders /
   Medication Doses the Classroom Pack and Director Pack use (pack-api.php). Any signed-in staff can read; nothing private beyond what the room already sees. */
if ($action === 'health'){
require_once __DIR__ . '/med-supply.inc.php';
$d = (!empty($input['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$input['date'])) ? (string)$input['date'] : today_et();
$sv = function($v){ return is_array($v) ? (string)($v['name'] ?? '') : (string)$v; };
$al = at_request('GET', ['Child Allergies'], ['maxRecords' => 400, 'filterByFormula' => "AND({School}='" . $school . "',OR({Status}='Approved',{Status}='Pending'))"]);
$A = [];
foreach (($al['records'] ?? []) as $r){ $f = $r['fields'] ?? []; if (empty($f['Child']) || empty($f['Allergy'])) continue; $A[] = ['child' => trim($f['Child']), 'allergy' => (string)$f['Allergy'], 'plan' => (string)($f['Reaction / Plan'] ?? ''), 'status' => $sv($f['Status'] ?? '')]; }
$mo = at_request('GET', ['Medication Orders'], ['maxRecords' => 300, 'filterByFormula' => "AND({School}='" . $school . "',{Status}='Active')"]);
$M = [];
foreach (($mo['records'] ?? []) as $r){ $f = $r['fields'] ?? []; $s = (string)($f['Start Date'] ?? ''); $e = (string)($f['End Date'] ?? '');
if (($s !== '' && $s > $d) || ($e !== '' && $e < $d)) continue;
$M[] = ['id' => $r['id'], 'oid' => (string)($f['Order ID'] ?? ''), 'child' => trim((string)($f['Child'] ?? '')), 'room' => (string)($f['Room'] ?? ''), 'med' => (string)($f['Medication'] ?? ''), 'dose' => (string)($f['Dose'] ?? ''), 'how' => (string)($f['How Given'] ?? ''), 'times' => (string)($f['Times'] ?? ''), 'reason' => (string)($f['Reason'] ?? ''), 'notes' => (string)($f['Notes'] ?? ''), 'end' => $e, 'supply' => med_supply($f, $school)]; }
$md = at_request('GET', ['Medication Doses'], ['maxRecords' => 300, 'filterByFormula' => "AND({School}='" . $school . "',IS_SAME({Date},'" . $d . "','day'))"]);
$G = [];
foreach (($md['records'] ?? []) as $r){ $f = $r['fields'] ?? []; $G[] = ['oid' => (string)($f['Order'] ?? ''), 'child' => trim((string)($f['Child'] ?? '')), 'med' => (string)($f['Medication'] ?? ''), 'dose' => (string)($f['Dose Given'] ?? ''), 'time' => (string)($f['Time'] ?? ''), 'by' => (string)($f['Given By'] ?? ''), 'status' => $sv($f['Status'] ?? '')]; }
echo json_encode(['ok' => true, 'date' => $d, 'allergies' => $A, 'meds' => $M, 'doses' => $G]); exit;
}
if ($action === 'med_give'){
/* Give a dose from the Rooms board: same record the Classroom Pack writes. Today only, staff signs with a finger; the parent signs at the Bear Line at sign-out. */
$id = (string)($input['id'] ?? ''); if (!preg_match('/^rec[A-Za-z0-9]{14}$/', $id)) fail('Bad request');
$cl = function($s, $n){ return mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string)$s))), 0, $n); };
$who = $cl($input['name'] ?? '', 60); $tm = $cl($input['time'] ?? '', 20); $dose = $cl($input['dose'] ?? '', 80); $note = $cl($input['note'] ?? '', 160); $sig = (string)($input['sig'] ?? '');
if ($who === '' || $tm === '' || $dose === '') fail('Type your name, the time and the dose given.');
if (strpos($sig, 'data:image/png;base64,') !== 0 || strlen($sig) < 600 || strlen($sig) > 60000) fail('Please sign in the box.');
$r = at_request('GET', ['Medication Orders', $id]); $f = $r['fields'] ?? [];
$st = is_array($f['Status'] ?? null) ? ($f['Status']['name'] ?? '') : ($f['Status'] ?? '');
$rs = is_array($f['School'] ?? null) ? ($f['School']['name'] ?? '') : ($f['School'] ?? '');
if ($rs !== $school || $st !== 'Active') fail('That medicine is not active. Ask your director.');
$t = today_et();
/* 12/11/26: a director can log a dose for an earlier day (back-fill from the board's date picker) */
$dIn = (string)($input['date'] ?? '');
if ($dIn !== '' && $dIn !== $t){ if (!$isDirector) fail(day_lock_msg(), 403); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dIn) || $dIn > $t) fail('Bad date'); $t = $dIn; }
if (!empty($f['Start Date']) && $f['Start Date'] > $t) fail('This medicine had not started on that day.');
if (!empty($f['End Date']) && $f['End Date'] < $t) fail('This medicine order has ended.');
$sk = ($school === 'Sanford') ? 'S' : 'D';
$res = at_request('POST', ['Medication Doses'], null, ['records' => [['fields' => ['Dose ID' => $sk . '-DOSE-' . date('ymdHis') . rand(10, 99), 'School' => $school, 'Order' => $f['Order ID'] ?? '', 'Child' => $f['Child'] ?? '', 'Room' => $f['Room'] ?? '', 'Medication' => $f['Medication'] ?? '', 'Dose Given' => $dose, 'Date' => $t, 'Time' => $tm, 'Given By' => $who, 'Staff Signature' => $sig, 'Note' => $note, 'Status' => 'Needs Parent']]], 'typecast' => true]);
if (empty($res['records'][0]['id'])) fail('Did not save. Try again.', 502);
require_once __DIR__ . '/med-supply.inc.php';
echo json_encode(['ok' => true, 'supply' => med_supply($f, $school)]); exit;
}

if ($action === 'listFlags'){
if (!$isDirector) fail('Only a director can see these.', 403);
$q = ['maxRecords' => 200, 'filterByFormula' => "AND({School}='" . $school . "',{Director Flag}!='',{Director Answer}='')"];
$out = at_request('GET', ['Room Attendance'], $q);
echo json_encode($out); exit;
}

if ($action === 'create' || $action === 'createMany'){
$allowed = in_array($table, $CREATE_STAFF) || ($isDirector && in_array($table, $CREATE_DIR));
if (!$allowed) fail($isDirector ? 'Not allowed' : 'Only a director can do that.', 403);
$list = $action === 'create' ? [($input['fields'] ?? [])] : ($input['records'] ?? []);
if (!$list || count($list) > 10) fail('1 to 10 records at a time');
$recs = [];
foreach ($list as $f){
if (!is_array($f) || !$f) fail('No fields');
if (!$isDirector && in_array($table, ['Room Attendance','Room Day']) && isset($f['Date']) && substr((string)$f['Date'], 0, 10) !== today_et()) fail(day_lock_msg(), 403);
$f['School'] = $school;
$recs[] = ['fields' => $f];
}
$out = at_request('POST', [$table], null, ['records' => $recs, 'typecast' => true]);
echo json_encode($out); exit;
}

if ($action === 'update'){
if (!isset($UPDATE[$table])) fail('Not allowed', 403);
if (in_array($table, $DIRECTOR_ONLY_UPDATE) && !$isDirector) fail('Only a director can do that — enter the director PIN.', 403);
$allowed = $UPDATE[$table];
if (!$isDirector && isset($DIRECTOR_ONLY_FIELDS[$table])) $allowed = array_diff($allowed, $DIRECTOR_ONLY_FIELDS[$table]);
$fields = array_intersect_key($input['fields'] ?? [], array_flip($allowed));
$recId = $input['recordId'] ?? '';
if (!$fields || !preg_match('/^rec[A-Za-z0-9]{14}$/', $recId)) fail('Bad update');
$chk = at_request('GET', [$table, $recId]);
$recSchool = $chk['fields']['School']['name'] ?? $chk['fields']['School'] ?? '';
if ($recSchool !== $school) fail('Not your school\'s record', 403);
if (!$isDirector && in_array($table, ['Room Attendance','Room Day']) && substr((string)($chk['fields']['Date'] ?? ''), 0, 10) !== today_et()) fail(day_lock_msg(), 403);
$out = at_request('PATCH', [$table, $recId], null, ['fields' => $fields, 'typecast' => true]);
echo json_encode($out); exit;
}

if ($action === 'updateMany'){
if (!isset($UPDATE[$table])) fail('Not allowed', 403);
if (in_array($table, $DIRECTOR_ONLY_UPDATE) && !$isDirector) fail('Only a director can do that — enter the director PIN.', 403);
$allowed = $UPDATE[$table];
if (!$isDirector && isset($DIRECTOR_ONLY_FIELDS[$table])) $allowed = array_diff($allowed, $DIRECTOR_ONLY_FIELDS[$table]);
$list = $input['records'] ?? [];
if (!$list || count($list) > 10) fail('1 to 10 records at a time');
$ids = []; $recs = [];
foreach ($list as $r){
$id = $r['id'] ?? '';
$f = array_intersect_key($r['fields'] ?? [], array_flip($allowed));
if (!$f || !preg_match('/^rec[A-Za-z0-9]{14}$/', $id)) fail('Bad update');
$ids[] = $id; $recs[] = ['id' => $id, 'fields' => $f];
}
$or = 'OR(' . implode(',', array_map(function($i){ return "RECORD_ID()='" . $i . "'"; }, $ids)) . ')';
$chk = at_request('GET', [$table], ['maxRecords' => 10, 'filterByFormula' => "AND({School}='" . $school . "'," . $or . ")", 'fields' => ['School', 'Date']]);
if (count($chk['records'] ?? []) !== count(array_unique($ids))) fail('Not your school\'s record', 403);
if (!$isDirector && in_array($table, ['Room Attendance','Room Day'])){ foreach ($chk['records'] as $cr){ if (substr((string)($cr['fields']['Date'] ?? ''), 0, 10) !== today_et()) fail(day_lock_msg(), 403); } }
$out = at_request('PATCH', [$table], null, ['records' => $recs, 'typecast' => true]);
echo json_encode($out); exit;
}

fail('Unknown action');
