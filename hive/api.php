<?php
/* ============================================================
THE HIVE v2 — Airtable messenger (server-side proxy)
Per-school director roles: each PIN only reaches its own school.
Per-school PARENT roles too: each family only sees their school.
Mrs. Bear: keep your Airtable token between the quotes below.
============================================================ */
$__t = 'PASTE_YOUR_AIRTABLE_TOKEN_HERE';
// Token lives OUTSIDE public_html (in the account home folder) so Git redeploys can never wipe it.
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

$SCHOOL_BY_ROLE = ['director-sanford' => 'Sanford', 'director-deland' => 'DeLand 2', 'parent-sanford' => 'Sanford', 'parent-deland' => 'DeLand 2', 'teacher-sanford' => 'Sanford', 'teacher-deland' => 'DeLand 2'];

// Tables that carry a School field (server injects the school filter for directors)
// NOTE: "Buzz Board — All-Time" is deliberately NOT in this list — it's a combined,
// cross-school leaderboard by design (Mrs. Bear wants one running total across both schools).
$SCHOOL_TABLES = ['Staff Family Posts','Briefing Checklist','Ratio Snapshots','FTE & Occupancy','Task Board','ProCare Message Requests','Staff Time Corrections','Onboarding Tracker','Staff Roster','Staff Hours Snapshot','Food Program Log','Email Automation Requests','Tab Notes','Sign-In Log','Weekly Schedule','Teacher Questions','Resource Links','Inventory','Parent Messages','Facility Checklists','Facility Submissions','Buzz Board','Buzz Board — Directors','Buzz Board — Director Weekly','Director Meeting','Transportation Trips','Transportation Riders','Packet Requests'];

$DIRECTOR_PERMS = [
'read' => ['Staff Family Posts','Lesson Plan Index','Forms Library','Food Program','Briefing Checklist','Ratio Snapshots','FTE & Occupancy','Task Board','ProCare Message Requests','Staff Time Corrections','Onboarding Tracker','Staff Roster','Staff Hours Snapshot','Food Program Log','Email Automation Requests','Tab Notes','Sign-In Log','Weekly Schedule','Teacher Questions','Resource Links','Parent Messages','Inventory','Facility Checklists','Facility Submissions','Buzz Board','Buzz Board — Directors','Buzz Board — Director Weekly','Buzz Board — All-Time','Director Meeting','Transportation Trips','Transportation Riders','Packet Requests'],
'create'=> ['ProCare Message Requests','Staff Time Corrections','Onboarding Tracker','Email Automation Requests','Tab Notes','Inventory','Facility Submissions','Transportation Trips','Packet Requests'],
'update'=> ['Briefing Checklist' => ['Done','Director Notes'], 'Director Meeting' => ['Director Response','Director Status','Responded At'], 'Onboarding Tracker' => ['Current Step','Status','Notes'], 'Parent Messages' => ['Status'], 'Inventory' => ['On-Hand Qty','Par / Reorder Level','Notes','Last Updated'], 'Facility Checklists' => ['Checked','Checked By','Time','Notes','Status','Room / Classroom'], 'Transportation Trips' => ['Departure Location','Departure Time','Arrival Time','Riders In','Riders Out','Driver Name','Driver Date','Second Staff Name','Second Staff Date','Sweep Confirmed','Status','Notes','Driver Signature','Second Staff Signature']]
];
$TEACHER_PERMS = ['read' => ['Staff Family Posts','Lesson Plan Index','Resource Links','Facility Checklists','Facility Submissions','Buzz Board','Buzz Board — All-Time','Transportation Trips','Transportation Riders'], 'create'=>['Teacher Questions','Facility Submissions','Transportation Trips'], 'update'=>['Facility Checklists' => ['Checked','Checked By','Time','Notes','Status','Room / Classroom'], 'Transportation Trips' => ['Departure Location','Departure Time','Arrival Time','Riders In','Riders Out','Driver Name','Driver Date','Second Staff Name','Second Staff Date','Sweep Confirmed','Status','Notes','Driver Signature','Second Staff Signature']]];
$PARENT_PERMS = ['read' => ['Resource Links'], 'create'=>['Parent Messages'], 'update'=>[]];
$PERMS = [
'teacher' => $TEACHER_PERMS,
'teacher-sanford' => $TEACHER_PERMS,
'teacher-deland' => $TEACHER_PERMS,
'parent' => $PARENT_PERMS,
'parent-sanford' => $PARENT_PERMS,
'parent-deland' => $PARENT_PERMS,
'director-sanford' => $DIRECTOR_PERMS,
'director-deland' => $DIRECTOR_PERMS
];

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

if (AIRTABLE_TOKEN === 'PASTE_YOUR_AIRTABLE_TOKEN_HERE') fail('The Airtable token has not been added yet. Mrs. Bear needs to paste it into api.php.', 503);

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) fail('Bad request');

$pin = strtoupper(trim($input['pin'] ?? ''));
$pins = get_pins();
if (!$pin || !isset($pins[$pin])) fail('That PIN isn\'t right. Double-check with Mrs. Bear — PINs change every couple of months.', 401);
$role = $pins[$pin];
if (!isset($PERMS[$role])) fail('Role not configured', 403);
$perm = $PERMS[$role];
$school = $SCHOOL_BY_ROLE[$role] ?? null;
$isTeacher = (strpos($role, 'teacher') === 0);
$action = $input['action'] ?? '';
$table = $input['table'] ?? '';

if ($action === 'whoami'){
echo json_encode(['role' => (strpos($role,'director')===0 ? 'director' : (strpos($role,'parent')===0 ? 'parent' : (strpos($role,'teacher')===0 ? 'teacher' : $role))), 'school' => $school]); exit;
}

if ($action === 'list'){
if (!in_array($table, $perm['read'])) fail('Not allowed', 403);
$q = ['maxRecords' => min(intval($input['maxRecords'] ?? 200), 500)];
$formulas = [];
if (!empty($input['filterByFormula'])) $formulas[] = '(' . $input['filterByFormula'] . ')';
if ($school && in_array($table, $SCHOOL_TABLES)) $formulas[] = "OR({School}='" . $school . "',{School}='Both')";
if (!empty($input['asParent']) && $table === 'Resource Links' && ($isTeacher || strpos($role,'director')===0)) $formulas[] = "{Audience}='Parents'"; // staff previewing the parent portal see exactly what parents see
elseif ($isTeacher && $table === 'Resource Links') $formulas[] = "{Audience}='Everyone'"; // teachers never see director-only links
if (strpos($role,'parent')===0 && $table === 'Resource Links') $formulas[] = "{Audience}='Parents'"; // parents only see parent-facing links
if ($isTeacher && $table === 'Facility Checklists') $formulas[] = "{Portal Visibility}='Both'";
if ($isTeacher && $table === 'Facility Submissions') $formulas[] = "{Form Type}!='🚨 Incident Report'";
if ($formulas) $q['filterByFormula'] = count($formulas) > 1 ? 'AND(' . implode(',', $formulas) . ')' : $formulas[0];
if (!empty($input['sortField'])) { $q['sort[0][field]'] = $input['sortField']; $q['sort[0][direction]'] = ($input['sortDir'] ?? 'asc') === 'desc' ? 'desc' : 'asc'; }
$out = at_request('GET', [$table], $q);
if (isset($out['offset']) && count($out['records'] ?? []) < 500){
$q['offset'] = $out['offset'];
$more = at_request('GET', [$table], $q);
$out['records'] = array_merge($out['records'], $more['records'] ?? []);
}
echo json_encode($out); exit;
}

if ($action === 'create'){
if (!in_array($table, $perm['create'])) fail('Not allowed', 403);
$fields = $input['fields'] ?? [];
if (!$fields) fail('No fields');
if ($isTeacher && $table === 'Facility Submissions' && !empty($fields['Staff Name'])){
// A name that belongs to the OTHER school's staff can never sign this school's forms.
$nz = function($x){ return preg_replace('/[^a-z]/', '', strtolower($x)); };
$nm = $nz($fields['Staff Name']); $sch = $school ?: trim($fields['School'] ?? ''); $here = false; $other = false;
$rr = at_request('GET', ['Staff Roster'], ['pageSize' => 100]);
foreach (($rr['records'] ?? []) as $r){ $f = $r['fields']; if ($nz($f['Name'] ?? '') !== $nm) continue; $rs = $f['School']['name'] ?? ($f['School'] ?? ''); if ($rs === $sch) $here = true; else $other = true; }
if ($other && !$here) fail('That name belongs to the other school\'s staff. Pick your own school and your own name.', 403);
}
if ($school && in_array($table, $SCHOOL_TABLES)) $fields['School'] = $school; // directors + school parents can only file for their own school
$out = at_request('POST', [$table], null, ['records' => [['fields' => $fields]], 'typecast' => true]);
/* 12/11/26 Bear Line alerts: parent messages, teacher questions and incident forms pop up for the director + owner */
if (!empty($out['records'][0]['id']) && in_array($table, ['Parent Messages', 'Teacher Questions', 'Facility Submissions'], true)){
  require_once __DIR__.'/alerts.inc.php';
  $__as = $school ?: ($fields['School'] ?? '');
  if ($table === 'Parent Messages') hive_alert($__as, 'parent-message', 'From the Parent Portal');
  elseif ($table === 'Teacher Questions') hive_alert($__as, 'teacher-message', 'A teacher sent a question in the Teacher Portal');
  elseif (stripos((string)($fields['Form Type'] ?? ''), 'incident') !== false) hive_alert($__as, 'incident-report', 'Incident form from '.trim(preg_replace('/\s+\S+$/', '', (string)($fields['Staff Name'] ?? 'a teacher'))));
}
echo json_encode($out); exit;
}

if ($action === 'update'){
if (!isset($perm['update'][$table])) fail('Not allowed', 403);
$allowed = $perm['update'][$table];
$fields = array_intersect_key($input['fields'] ?? [], array_flip($allowed));
$recId = $input['recordId'] ?? '';
if (!$fields || !preg_match('/^rec[A-Za-z0-9]{14}$/', $recId)) fail('Bad update');
if ($school && in_array($table, $SCHOOL_TABLES)){
// verify the record belongs to this school (or Both) before writing
$chk = at_request('GET', [$table, $recId]);
$recSchool = $chk['fields']['School']['name'] ?? $chk['fields']['School'] ?? '';
if ($recSchool !== $school && $recSchool !== 'Both') fail('Not your school\'s record', 403);
}
$out = at_request('PATCH', [$table, $recId], null, ['fields' => $fields, 'typecast' => true]);
echo json_encode($out); exit;
}

fail('Unknown action');
