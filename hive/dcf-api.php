<?php
/* ============================================================
THE HIVE — DCF Binder API, built 11/2/26.
Separate from api.php and rooms-api.php on purpose: nothing here can affect the live portal pages.
Same Airtable token (kept OUTSIDE public_html) + same Portal Access PINs.
DIRECTOR PIN ONLY (director-sanford / director-deland). Each director is locked to their own school.
Read: Facility Submissions, Transportation Trips, Daily Meal Counts, Room Attendance, Room Day, Rooms, Room Children.
Write (directors only, any date): create / update Facility Submissions (the shared record the teacher portal,
Friday PDFs and weekly emails already use), plus Transportation Trips update.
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

$ROLE_SCHOOL = ['director-sanford' => 'Sanford', 'director-deland' => 'DeLand 2'];
$READ = ['Facility Submissions', 'Transportation Trips', 'Daily Meal Counts', 'Room Attendance', 'Room Day', 'Rooms', 'Room Children', 'Monthly Forms', 'Staff Roster', 'Visitor Log']; /* Visitor Log: Visitor's Registry page (visitor-log.html), 12/10/26 */
$CREATE = ['Facility Submissions', 'Monthly Forms', 'Room Attendance'];
$UPDATE = [
 'Facility Submissions' => ['Staff Name','Items','Overall Status','Details','Submitted At','Status'],
 'Monthly Forms' => ['Data','Updated By','Updated At','Employee'],
 'Room Attendance' => ['Arrival','Departure','Arrival By','Departure By','B','L','P'],
 'Transportation Trips' => ['Departure Location','Departure Time','Arrival Time','Riders In','Riders Out','Driver Name','Driver Date','Second Staff Name','Second Staff Date','Sweep Confirmed','Notes']
];
$CREATE_FIELDS = ['Entry','Month','Form','Employee','Data','Updated By','Updated At','Submission','Room / Classroom','Form Type','Staff Name','Date','Submitted At','Items','Overall Status','Details','Status','Key','Child','Home Room','Current Room','Arrival','Departure','Arrival By','Departure By','B','L','P'];
$DATE_FIELD = ['Visitor Log'=>'Date', 'Facility Submissions'=>'Date','Transportation Trips'=>'Date','Daily Meal Counts'=>'Date','Room Attendance'=>'Date','Room Day'=>'Date'];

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

function valid_date($d){ return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false; }

if (AIRTABLE_TOKEN === 'PASTE_YOUR_AIRTABLE_TOKEN_HERE') fail('The Airtable token has not been added yet.', 503);

/* Food program papers that list staff, children or purchases: kept behind the director PIN (server folder outside the website), not in the public files folder.
   On any call, a copy still in the public folder is moved into the private folder, then the public copy is deleted. */
$SECDOCS = ['sanford-monthly-entrances.pdf'=>'Sanford', 'deland2-monthly-entrances.pdf'=>'DeLand 2', 'deland2-personnel-activity-report.pdf'=>'DeLand 2',
 'receipt-2026-10-walmart-sep30-order.pdf'=>'DeLand 2', 'receipt-2026-10-walmart-sep21-itsdelish.pdf'=>'DeLand 2', 'receipt-2026-10-walmart-oct15-order.pdf'=>'DeLand 2', 'receipt-2026-10-walmart-oct30-order.pdf'=>'DeLand 2'];
function secdoc_path($school, $name){ $d = upload_dir($school); if (!$d) return ''; $l = $d.'/locked'; if (!is_dir($l)) @mkdir($l, 0750, true); return is_dir($l) ? $l.'/'.$name : ''; }
foreach ($SECDOCS as $n => $sch){
$pub = __DIR__.'/files/food-program/'.$n;
if (!is_file($pub)) continue;
$dst = secdoc_path($sch, $n);
if (!$dst) continue;
if (!is_file($dst) || filesize($dst) !== filesize($pub)) @copy($pub, $dst);
clearstatcache();
if (is_file($dst) && filesize($dst) === filesize($pub)) @unlink($pub);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) fail('Bad request');

$pin = strtoupper(trim($input['pin'] ?? ''));
$pins = get_pins();
if (!$pin || !isset($pins[$pin])) fail('That PIN isn\'t right. Double-check with Mrs. Bear — PINs change every couple of months.', 401);
$role = $pins[$pin];
if (!isset($ROLE_SCHOOL[$role])) fail('The DCF Binder is only available with a director PIN.', 403);
$school = $ROLE_SCHOOL[$role];
$action = $input['action'] ?? '';
$table  = $input['table'] ?? '';

if ($action === 'whoami'){ echo json_encode(['role' => 'director', 'school' => $school]); exit; }

if ($action === 'list'){
if (!in_array($table, $READ)) fail('Not allowed', 403);
$formulas = ["{School}='" . $school . "'"];
if (isset($DATE_FIELD[$table])){
$from = $input['from'] ?? ''; $to = $input['to'] ?? '';
if (!valid_date($from) || !valid_date($to)) fail('Bad date range');
$ftok = ['drl'=>'Drills & Emergency','pe'=>'Physical Environment','eod'=>'End of Day','tmp'=>'Temp & Safety','sec'=>'Security','san'=>'Sanitation'];
$ft = $input['formType'] ?? '';
if ($table === 'Facility Submissions' && $ft !== '' && isset($ftok[$ft])){
if ((strtotime($to) - strtotime($from)) > 400 * 86400) fail('Date range too long');
$formulas[] = "FIND('" . $ftok[$ft] . "',{Form Type}&'')>0";
} elseif ((strtotime($to) - strtotime($from)) > 62 * 86400) fail('Date range too long (62 days max)');
$f = $DATE_FIELD[$table];
$formulas[] = "IS_AFTER({" . $f . "},'" . date('Y-m-d', strtotime($from . ' -1 day')) . "')";
$formulas[] = "IS_BEFORE({" . $f . "},'" . date('Y-m-d', strtotime($to . ' +1 day')) . "')";
}
if ($table === 'Room Children') $formulas[] = "{Status}='Active'";
if ($table === 'Monthly Forms'){ $m = $input['month'] ?? ''; if (!preg_match('/^\d{4}-\d{2}$/', $m)) fail('Bad month'); $formulas[] = "{Month}='" . $m . "'"; }
if ($table === 'Staff Roster') $formulas[] = "{Active}=TRUE()";
$q = ['pageSize' => 100, 'filterByFormula' => 'AND(' . implode(',', $formulas) . ')'];
$out = at_request('GET', [$table], $q);
$all = $out['records'] ?? [];
$pages = 0;
while (isset($out['offset']) && $pages < 12){
$q['offset'] = $out['offset'];
$out = at_request('GET', [$table], $q);
$all = array_merge($all, $out['records'] ?? []);
$pages++;
}
echo json_encode(['records' => $all, 'truncated' => isset($out['offset'])]); exit;
}

if ($action === 'create'){
if (!in_array($table, $CREATE)) fail('Not allowed', 403);
$f = array_intersect_key($input['fields'] ?? [], array_flip($CREATE_FIELDS));
if ($table === 'Monthly Forms'){
if (empty($f['Form']) || empty($f['Month']) || !preg_match('/^\d{4}-\d{2}$/', $f['Month'])) fail('Missing form or month');
} elseif ($table === 'Room Attendance'){
if (empty($f['Key']) || empty($f['Child']) || empty($f['Date']) || !valid_date($f['Date'])) fail('Missing child or date');
} elseif (!$f || empty($f['Form Type']) || empty($f['Date']) || !valid_date($f['Date'])) fail('Missing form type or date');
$f['School'] = $school;
$out = at_request('POST', [$table], null, ['records' => [['fields' => $f]], 'typecast' => true]);
echo json_encode($out); exit;
}

if ($action === 'update'){
if (!isset($UPDATE[$table])) fail('Not allowed', 403);
$fields = array_intersect_key($input['fields'] ?? [], array_flip($UPDATE[$table]));
$recId = $input['recordId'] ?? '';
if (!$fields || !preg_match('/^rec[A-Za-z0-9]{14}$/', $recId)) fail('Bad update');
$chk = at_request('GET', [$table, $recId]);
$recSchool = $chk['fields']['School']['name'] ?? $chk['fields']['School'] ?? '';
if ($recSchool !== $school) fail('Not your school\'s record', 403);
$out = at_request('PATCH', [$table, $recId], null, ['fields' => $fields, 'typecast' => true]);
echo json_encode($out); exit;
}

function upload_dir($school){
$cands = [dirname(__DIR__, 2).'/hive-uploads', dirname(__DIR__).'/hive-uploads'];
foreach ($cands as $c){
if (!is_dir($c)) @mkdir($c, 0750, true);
if (is_dir($c) && is_writable($c)){
$d = $c.'/'.preg_replace('/[^a-z0-9]+/', '-', strtolower($school));
if (!is_dir($d)) @mkdir($d, 0750, true);
if (is_dir($d) && is_writable($d)) return $d;
}
}
return null;
}

if ($action === 'upload'){
// Signed parent forms (photo or PDF) filed against a child + month. Directors only, own school only.
$m = $input['month'] ?? '';
$child = trim(preg_replace('/[^A-Za-z0-9 ,\.\'-]/', '', $input['child'] ?? ''));
$kind = ($input['kind'] ?? '') === 'INFANT' ? 'INFANT' : 'FR';
$b64 = $input['b64'] ?? '';
if (!preg_match('/^\d{4}-\d{2}$/', $m) || $child === '' || strlen($child) > 80 || $b64 === '') fail('Missing month, child or file');
$raw = base64_decode($b64, true);
if ($raw === false || strlen($raw) < 200) fail('That file could not be read');
if (strlen($raw) > 6 * 1024 * 1024) fail('File too large (6 MB max) - take the photo again at a lower size');
if (substr($raw, 0, 4) === "%PDF") { $mime = 'application/pdf'; $ext = 'pdf'; }
elseif (substr($raw, 0, 3) === "\xFF\xD8\xFF") { $mime = 'image/jpeg'; $ext = 'jpg'; }
elseif (substr($raw, 0, 8) === "\x89PNG\r\n\x1a\n") { $mime = 'image/png'; $ext = 'png'; }
else fail('Only photos (JPG/PNG) or PDFs can be uploaded');
$dir = upload_dir($school);
if (!$dir) fail('The server could not store the file. Tell Mrs. Bear.', 500);
$id = bin2hex(random_bytes(12));
if (file_put_contents($dir.'/'.$id.'.'.$ext, $raw) === false) fail('The server could not save the file', 500);
$orig = substr(preg_replace('/[^A-Za-z0-9 ._-]/', '', $input['name'] ?? 'signed-form'), 0, 80);
$data = ['child'=>$child, 'kind'=>$kind, 'file'=>$id.'.'.$ext, 'name'=>$orig, 'mime'=>$mime, 'size'=>strlen($raw), 'at'=>gmdate('c'), 'by'=>substr($input['by'] ?? '', 0, 60)];
$f = ['Entry'=>$school.' · '.$m.' · SIGNED · '.$child, 'School'=>$school, 'Month'=>$m, 'Form'=>'SIGNED', 'Employee'=>$child.'|'.$kind.'|'.$id, 'Data'=>json_encode($data), 'Updated By'=>$data['by'], 'Updated At'=>$data['at']];
$out = at_request('POST', ['Monthly Forms'], null, ['records' => [['fields' => $f]], 'typecast' => true]);
if (empty($out['records'][0]['id'])){ @unlink($dir.'/'.$id.'.'.$ext); fail('Saved the file but could not record it. Try again.', 502); }
echo json_encode($out); exit;
}

if ($action === 'pfstore'){
// A prefilled parent form (child's details already typed in) kept on the server, behind the director PIN, instead of the public website folder. Own school only.
$m = $input['month'] ?? '';
$child = trim(preg_replace('/[^A-Za-z0-9 ,\.\'-]/', '', $input['child'] ?? ''));
$kind = ($input['kind'] ?? '') === 'INFANT' ? 'INFANT' : 'FR';
$raw = base64_decode($input['b64'] ?? '', true);
if (!preg_match('/^\d{4}-\d{2}$/', $m) || $child === '' || strlen($child) > 80 || $raw === false) fail('Missing month, child or file');
if (substr($raw, 0, 4) !== "%PDF" || strlen($raw) < 200 || strlen($raw) > 6 * 1024 * 1024) fail('Only a PDF up to 6 MB');
$dir = upload_dir($school);
if (!$dir) fail('The server could not store the file. Tell Mrs. Bear.', 500);
$id = bin2hex(random_bytes(12)).'.pdf';
if (file_put_contents($dir.'/'.$id, $raw) === false) fail('The server could not save the file', 500);
$data = ['child'=>$child, 'kind'=>$kind, 'file'=>$id, 'at'=>gmdate('c'), 'by'=>substr($input['by'] ?? '', 0, 60)];
$f = ['Entry'=>$school.' · '.$m.' · PREFILL · '.$child, 'School'=>$school, 'Month'=>$m, 'Form'=>'PREFILL', 'Employee'=>$child.'|'.$kind.'|'.$id, 'Data'=>json_encode($data), 'Updated By'=>$data['by'], 'Updated At'=>$data['at']];
$out = at_request('POST', ['Monthly Forms'], null, ['records' => [['fields' => $f]], 'typecast' => true]);
if (empty($out['records'][0]['id'])){ @unlink($dir.'/'.$id); fail('Saved the file but could not record it. Try again.', 502); }
echo json_encode($out); exit;
}

if ($action === 'rcupload'){
// A receipt (photo or PDF) for the month's food program packet. Directors only, own school only. One Monthly Forms row per file (Form=RECEIPT).
$m = $input['month'] ?? '';
$date = $input['date'] ?? '';
$b64 = $input['b64'] ?? '';
if (!preg_match('/^\d{4}-\d{2}$/', $m) || !valid_date($date) || $b64 === '') fail('Missing month, order date or file');
$raw = base64_decode($b64, true);
if ($raw === false || strlen($raw) < 200) fail('That file could not be read');
if (strlen($raw) > 6 * 1024 * 1024) fail('File too large (6 MB max) - take the photo again at a lower size');
if (substr($raw, 0, 4) === "%PDF") { $mime = 'application/pdf'; $ext = 'pdf'; }
elseif (substr($raw, 0, 3) === "\xFF\xD8\xFF") { $mime = 'image/jpeg'; $ext = 'jpg'; }
elseif (substr($raw, 0, 8) === "\x89PNG\r\n\x1a\n") { $mime = 'image/png'; $ext = 'png'; }
else fail('Only photos (JPG/PNG) or PDFs can be uploaded');
$dir = upload_dir($school);
if (!$dir) fail('The server could not store the file. Tell Mrs. Bear.', 500);
$id = bin2hex(random_bytes(12));
if (file_put_contents($dir.'/'.$id.'.'.$ext, $raw) === false) fail('The server could not save the file', 500);
$clean = function($v, $n){ return substr(trim(preg_replace('/[^A-Za-z0-9 .,\'\/&()#$:-]/u', '', (string)$v)), 0, $n); };
$data = ['store'=>$clean($input['store'] ?? 'Walmart', 40), 'date'=>$date, 'amount'=>substr(preg_replace('/[^0-9.]/', '', $input['amount'] ?? ''), 0, 12), 'note'=>$clean($input['note'] ?? '', 120),
 'file'=>$id.'.'.$ext, 'name'=>$clean($input['name'] ?? 'receipt', 80), 'mime'=>$mime, 'size'=>strlen($raw), 'at'=>gmdate('c'), 'by'=>$clean($input['by'] ?? '', 60)];
$f = ['Entry'=>$school.' · '.$m.' · RECEIPT · '.$data['store'].' '.$date, 'School'=>$school, 'Month'=>$m, 'Form'=>'RECEIPT', 'Employee'=>$id, 'Data'=>json_encode($data), 'Updated By'=>$data['by'], 'Updated At'=>$data['at']];
$out = at_request('POST', ['Monthly Forms'], null, ['records' => [['fields' => $f]], 'typecast' => true]);
if (empty($out['records'][0]['id'])){ @unlink($dir.'/'.$id.'.'.$ext); fail('Saved the file but could not record it. Try again.', 502); }
echo json_encode($out); exit;
}

if ($action === 'secdoc'){
$n = basename($input['name'] ?? '');
if (!isset($SECDOCS[$n]) || $SECDOCS[$n] !== $school) fail('Not found', 404);
$p = secdoc_path($school, $n);
if (!$p || !is_file($p)){ $p = __DIR__.'/files/food-program/'.$n; if (!is_file($p)) fail('File missing on the server', 404); }
echo json_encode(['b64'=>base64_encode(file_get_contents($p)), 'file'=>$n]); exit;
}

if ($action === 'getfile'){
$fid = $input['id'] ?? '';
if (!preg_match('/^[a-f0-9]{24}\.(jpg|png|pdf)$/', $fid)) fail('Bad file');
$chk = at_request('GET', ['Monthly Forms'], ['maxRecords'=>1, 'filterByFormula'=>"AND({School}='".$school."',OR({Form}='SIGNED',{Form}='PREFILL',{Form}='RECEIPT'),FIND('".$fid."',{Data}))"]);
if (empty($chk['records'][0])) fail('Not found', 404);
$dir = upload_dir($school);
$p = $dir ? $dir.'/'.$fid : '';
if (!$p || !is_file($p)) fail('File missing on the server', 404);
echo json_encode(['b64'=>base64_encode(file_get_contents($p)), 'file'=>$fid]); exit;
}

fail('Unknown action');
