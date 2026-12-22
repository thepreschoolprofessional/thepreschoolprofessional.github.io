<?php
require_once __DIR__.'/photo-perm.inc.php';
/* ============================================================
THE HIVE — Staff Files & Student Files API, built 11/5/26.
Directors (and the owner, who enters through the same director door) work on their OWN school only.
Teachers may only (1) list their school's staff names and (2) submit a training certificate for the file. They can never sign, edit, view or remove anything.
Files live OUTSIDE public_html in hive-vault/<school>/people/<staff|student>/<airtable record id>/ and never in GitHub.
Remove only moves a file to _removed (kept for the audit record), never erases it.
Separate from api.php, rooms-api.php and reporting-api.php on purpose: nothing here can affect the live portal pages.
============================================================ */
$__t = 'PASTE_YOUR_AIRTABLE_TOKEN_HERE';
if ($__t === 'PASTE_YOUR_AIRTABLE_TOKEN_HERE'){
$__candidates = [dirname(__DIR__, 2).'/hive-token.php', dirname(__DIR__).'/hive-token.php', __DIR__.'/hive-token.php'];
foreach ($__candidates as $__f){
if (file_exists($__f)){ include $__f; if (defined('HIVE_TOKEN') && HIVE_TOKEN !== 'PASTE_YOUR_AIRTABLE_TOKEN_HERE'){ $__t = HIVE_TOKEN; break; } }
}
}
define('AIRTABLE_TOKEN', $__t);
define('HIVE_FILES_API', 1);
define('BASE_ID', 'app2HNkUSJqx9IkYZ');
define('PIN_TABLE', 'Portal Access');
define('PIN_CACHE', sys_get_temp_dir() . '/hive_pins_cache.json');
define('PIN_CACHE_TTL', 300);
date_default_timezone_set('America/New_York');
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

$ROLE_SCHOOL = ['director-sanford' => 'Sanford', 'director-deland' => 'DeLand 2'];
$SCHOOLS = ['Sanford', 'DeLand 2'];
$KINDS = ['staff', 'student'];
/* What each file needs. [label, needs an expiration date?, required?] — change here and re-upload this one file to change the checklist. */
$DEFS = [
/* [label, has an expiration/renewal date?, required?, hint]. Built from Mrs. Bear's own SOP-14 Employee and Student File Checklists (the Airtable Onboarding & Compliance bases) plus the Florida DCF personnel-file list. */
'staff' => [
 'app'   => ['Application for Employment', false, true, ''],
 'appcc' => ['Application for Child Care Applicant', false, true, ''],
 'ref'   => ['Employment history / reference check (5-year)', false, true, ''],
 'gm'    => ['Affidavit of Good Moral Character', true, true, 'Renew every year'],
 'ack'   => ['Annual Acknowledgment Form', true, true, 'Renew every year'],
 'bg'    => ['Background screening (Clearinghouse, DCF Child Care Eligible)', true, true, 'Enter the 5-year rescreen date'],
 'sop'   => ['Sexual predator / offender search', true, true, 'Enter the next re-check date'],
 'dl'    => ['Driver\'s license copy', true, true, 'Enter the license expiration'],
 'priv'  => ['Privacy policy signed', false, true, ''],
 'jd'    => ['Job description signed', false, true, ''],
 'tax'   => ['Direct deposit / W-4 / I-9', false, true, ''],
 'edu'   => ['Education credentials', false, true, ''],
 'dcf'   => ['DCF training transcript (40-hour / 10-hour)', false, true, 'Within 90 days of hire; finish within 12 months'],
 'cred'  => ['Staff / Director credential (CDA, etc.)', true, false, 'Only if they hold one'],
 'orient'=> ['Orientation certificate', false, true, ''],
 'fire'  => ['Fire extinguisher training', true, true, 'Within 30 days of hire, then renew'],
 'usp'   => ['Universal safety precautions training', true, true, 'Renew every year'],
 'cpr'   => ['Infant & child CPR certificate', true, true, ''],
 'fa'    => ['First Aid certificate', true, true, ''],
 'tb'    => ['TB / health screening', true, true, 'Enter the screening date'],
 'ss'    => ['Safe Sleep certificate', false, true, 'Within 30 days of hire if children under 1'],
 'inf'   => ['Approved infant training', false, false, 'Only if caring for infants (within 90 days)'],
 'lit'   => ['Early Literacy training (5 hours)', false, true, 'Within 1 year of hire'],
 'fare'  => ['FARE training', false, true, ''],
 'med'   => ['Medication administration training', false, false, 'Only if they give medication'],
 'trans' => ['Transportation training', false, false, 'Drivers only, before transporting children'],
 'dphys' => ['Driver physical exam', true, false, 'Drivers only, yearly'],
 'cah'   => ['Central Abuse Hotline records search', false, false, 'Directors and owners'],
 'can'   => ['Child abuse / neglect reporting', true, true, 'Renew every year'],
 'pay'   => ['Signed weekly time sheets', false, false, 'Filed automatically each week from the Bear Line'],
 'warn'  => ['Written notices / corrective action (signed)', false, false, 'Filed automatically when the employee signs on screen'],
 'conf'  => ['Confidentiality agreement', false, true, ''],
 'coc'   => ['Employee code of conduct', false, true, ''],
 'hns'   => ['Health / nutrition / safety policy', false, true, ''],
 'emg'   => ['Emergency procedures acknowledgment', false, true, ''],
 'pdp'   => ['Professional development plan', false, true, ''],
 'rev'   => ['90-day and performance reviews', false, false, ''],
 'inserv'=> ['In-service training record (CF-FSP 5268), 10 hours each July-June', true, true, 'Enter the date this fiscal year (June 30) is complete'],
 'disab' => ['Disabilities training (operators/directors)', true, false, 'Operators: within 5 years. Enter the next due date'],
 'civ'   => ['Civil Rights training (Food Program)', true, false, 'Staff who serve or record meals. Renew every year'],
 'srori' => ['School Readiness orientation / health & safety training', false, false, 'Only staff who care for School Readiness (ELC) children'],
 'f5131' => ['Personnel file form CF-FSP 5131 (Background Screening and Personnel File Requirements)', false, true, ''],
 'oos'   => ['Out-of-state registry searches (lived outside Florida in last 5 years)', false, false, 'Only if they did'],
 'vol'   => ['Volunteer acknowledgment CF-FSP 5217', false, false, 'Volunteers only, before they start'],
 'ce'    => ['Other training certificates (outside classes)', false, false, 'Bear’s Den lesson certificates are added automatically below'],
 'sodoc' => ['Other documents (Director Uploads)', false, false, 'Anything else a director uploads'],
],
'student' => [
 'reg'   => ['Registration form / enrollment packet', false, true, ''],
 'med'   => ['Medical treatment authorization', false, true, ''],
 'em'    => ['Emergency contacts & authorized pickup', false, true, ''],
 'imm'   => ['Immunization record (Florida DH 680 / 681)', true, true, 'Enter the expiration shown on the form'],
 'phys'  => ['Physical exam (DH 3040)', true, true, 'Enter the expiration date'],
 'special'=> ['What makes my child special', false, true, ''],
 'allg'  => ['Allergy / special needs care plan', false, false, 'Only if the child has one'],
 'nut'   => ['Nutrition & physical activity policy', false, true, ''],
 'photo' => ['Photo / video release', false, true, ''],
 'foodp' => ['Food and activity permission', false, true, ''],
 'pid'   => ['Parent ID copy', false, true, ''],
 'fin'   => ['Financial agreement', false, true, ''],
 'hb'    => ['Handbook receipt', false, true, ''],
 'por'   => ['Parent orientation completed (signed)', false, false, 'Marked automatically when the parent finishes orientation'],
 'vpkb'  => ['VPK winter break sign-up (approved weeks)', false, false, 'Filed automatically when the director approves a VPK winter break sign-up'],
 'dd'    => ['Distracted driver information', true, true, 'Every year (Apr / Sep). Enter the next due date'],
 'flu'   => ['Influenza information', true, true, 'Every year (Aug / Sep). Enter the next due date'],
 'fr'    => ['Free & reduced meal application', true, true, 'Renew every year'],
 'disc'  => ['Discipline & expulsion policy receipt (signed)', false, true, ''],
 'cacfp' => ['Food Program enrollment (days, hours, meals)', false, true, 'Child Participation form'],
 'infant'=> ['Infant feeding form', false, false, 'Infants only'],
 'dmed'  => ['Medical statement / dietary request (meal changes)', false, false, 'Only if the child needs a meal substitution'],
 'tcons' => ['Emergency medical consent for transport', false, false, 'Only if the child rides the vehicle or goes on trips'],
 'sleep' => ['Physician authorization (sleep position / feeding device)', false, false, 'Only if a doctor requires one'],
 'broch' => ['Know Your Child Care Facility brochure receipt (CF/PI 175-24)', false, true, 'Signed by parent'],
 'medauth'=> ['Medication authorization (signed, dated, dose and time)', false, false, 'Only if we give any medication. Keep 12 months after the last dose'],
 'incp'  => ['Incident / accident reports (paper copies)', false, false, 'Reports signed on screen are listed in the Incident Reports box above automatically. Put older paper reports here'],
 'elcpay'=> ['ELC / School Readiness payment certificate (eligibility)', true, true, 'School Readiness children only. Enter the date the certificate EXPIRES so the red alert comes before it runs out'],
 'elc'   => ['Other ELC / 4C paperwork', false, false, 'Only if the family has any'],
 'cust'  => ['Custody / court papers', false, false, 'Only if any'],
 'obs'   => ['Teacher notes and observations (parent saw them on the tablet)', false, false, 'Filed by Talk to Bear Line'],
 'vpkcoe'=> ['VPK Certificate of Eligibility', false, false, 'Only for VPK children (12/3/26)'],
 'vpkapp'=> ['VPK application (long and short form)', false, false, 'Only for VPK children (12/3/26)'],
 'bc'    => ['Birth certificate', false, false, ''],
 'iep'   => ['IEP / 504 / therapy paperwork', false, false, 'Only if any'],
 'odoc'  => ['Other documents (Director Uploads)', false, false, 'Anything else a director uploads'],
 'vpkatt'=> ['VPK monthly attendance forms (long + short form)', false, false, 'Filed each month from VPK Forms (12/3/26)'],
],
];
$CE_GOAL = 24; // yearly in-service hours goal shown on each staff file

function fail($msg, $code = 400){ http_response_code($code); echo json_encode(['error'=>$msg]); exit; }

function at_request($method, $path, $query = null, $body = null){
$url = 'https://api.airtable.com/v0/' . BASE_ID . '/' . rawurlencode($path[0]) . (isset($path[1]) ? '/'.$path[1] : '');
if ($query) $url .= '?' . (is_string($query) ? $query : http_build_query($query));
$opts = ['http' => ['method' => $method, 'header' => "Authorization: Bearer " . AIRTABLE_TOKEN . "\r\nContent-Type: application/json\r\n", 'ignore_errors' => true, 'timeout' => 25]];
if ($body !== null) $opts['http']['content'] = json_encode($body);
$res = file_get_contents($url, false, stream_context_create($opts));
return json_decode($res, true);
}
function get_pins(){
if (file_exists(PIN_CACHE) && time() - filemtime(PIN_CACHE) < PIN_CACHE_TTL){ return json_decode(file_get_contents(PIN_CACHE), true); }
$res = at_request('GET', [PIN_TABLE], ['maxRecords' => 10]);
$pins = [];
foreach (($res['records'] ?? []) as $r){
$role = strtolower(trim($r['fields']['Role'] ?? '')); $pin = strtoupper(trim($r['fields']['PIN'] ?? ''));
if ($role && $pin) $pins[$pin] = $role;
}
if ($pins) file_put_contents(PIN_CACHE, json_encode($pins));
return $pins;
}
function vault_root(){
$cands = [dirname(__DIR__, 2).'/hive-vault', dirname(__DIR__).'/hive-vault'];
foreach ($cands as $c){ if (!is_dir($c)) @mkdir($c, 0750, true); if (is_dir($c) && is_writable($c)) return $c; }
return null;
}
function school_dir($school){ $r = vault_root(); if (!$r) return null; $d = $r.'/'.preg_replace('/[^a-z0-9]+/', '-', strtolower($school)); if (!is_dir($d)) @mkdir($d, 0750, true); return (is_dir($d) && is_writable($d)) ? $d : null; }
function clean_name($n){ $n = preg_replace('/[^A-Za-z0-9 ._()&,\'-]/', '', $n); $n = trim(preg_replace('/\.{2,}/', '.', $n)); return substr($n, 0, 100); }
function jread($f, $def){ return is_file($f) ? (json_decode(file_get_contents($f), true) ?: $def) : $def; }
function jwrite($f, $v){ file_put_contents($f, json_encode($v), LOCK_EX); }
/* Incident Reports (Airtable, written by pack-api.php). Child is saved as "First L." (pack-api child_fl). */
function inc_fl($s){ $p = preg_split('/\s+/', trim((string)$s)); if (!$p || $p[0] === '') return ''; $f = mb_convert_case(mb_substr($p[0], 0, 30), MB_CASE_TITLE); return count($p) > 1 ? $f.' '.mb_strtoupper(mb_substr(end($p), 0, 1)).'.' : $f; }
function inc_for_child($school, $name, $completeOnly = false, $full = false){
  $fl = inc_fl($name); if ($fl === '') return [];
  $qs = function($v){ return str_replace(['\\', '"'], '', (string)$v); };
  $fm = 'AND({School}="'.$qs($school).'",LOWER(TRIM({Child}))="'.$qs(mb_strtolower($fl)).'"'.($completeOnly ? ',{Status}="Complete"' : '').')';
  $o = []; $off = null; $g = 0;
  do { $q = ['filterByFormula'=>$fm, 'pageSize'=>100, 'sort[0][field]'=>'Incident Date', 'sort[0][direction]'=>'desc']; if ($off) $q['offset'] = $off;
    $res = at_request('GET', ['Incident Reports'], http_build_query($q)); if (isset($res['error'])) fail('Could not read the incident reports right now. Try again in a minute.', 502);
    foreach (($res['records'] ?? []) as $r){ $f = $r['fields'] ?? [];
      $x = ['id'=>$r['id'], 'rid'=>$f['Report ID'] ?? '', 'status'=>$f['Status'] ?? '', 'child'=>$f['Child'] ?? '', 'room'=>$f['Room'] ?? '', 'teacher'=>$f['Teacher'] ?? '', 'age'=>$f['Age / Gender'] ?? '',
        'date'=>$f['Incident Date'] ?? '', 'time'=>$f['Incident Time'] ?? '', 'desc'=>$f['Description'] ?? '', 'body'=>$f['Body Parts'] ?? '', 'loc'=>$f['Location'] ?? '', 'nature'=>$f['Nature of Injury'] ?? '',
        'treat'=>$f['Medical Treatment'] ?? '', 'action'=>$f['Action Taken'] ?? '', 'contacted'=>$f['Parent Contacted'] ?? '', 'ctime'=>$f['Contact Time'] ?? '', 'chow'=>$f['Contact How'] ?? '',
        'by'=>$f['Entered By'] ?? '', 'staffAt'=>$f['Staff Signed At'] ?? '', 'dirName'=>$f['Director Name'] ?? '', 'dirAt'=>$f['Director Signed At'] ?? '', 'parentName'=>$f['Parent Name'] ?? '', 'parentAt'=>$f['Parent Signed At'] ?? '',
        'finalName'=>$f['Director Final Name'] ?? '', 'finalAt'=>$f['Director Final Signed At'] ?? ''];
      if ($full){ $x['staffSig'] = $f['Staff Signature'] ?? ''; $x['dirSig'] = $f['Director Signature'] ?? ''; $x['parentSig'] = $f['Parent Signature'] ?? ''; $x['finalSig'] = $f['Director Final Signature'] ?? ''; }
      $o[] = $x; }
    $off = $res['offset'] ?? null;
  } while ($off && ++$g < 10);
  return $o;
}

/* Roster comes from Airtable (Staff Roster / Room Children); the files themselves never touch Airtable. */
function roster_cache_clear($school){ foreach (glob(sys_get_temp_dir().'/hive_people_'.preg_replace('/[^a-z0-9]/', '', strtolower($school)).'_*.json') ?: [] as $f) @unlink($f); }
function roster($school, $kind, $inactive = false){
$cache = sys_get_temp_dir().'/hive_people_'.preg_replace('/[^a-z0-9]/', '', strtolower($school)).'_'.$kind.($inactive ? '_former' : '').'.json';
if (file_exists($cache) && time() - filemtime($cache) < 60){ $c = json_decode(file_get_contents($cache), true); if (is_array($c)) return $c; }
$sc = str_replace("'", "", $school);
$table = $kind === 'staff' ? 'Staff Roster' : 'Room Children';
if ($inactive) $formula = $kind === 'staff' ? "AND({School}='".$sc."',NOT({Active}))" : "AND({School}='".$sc."',{Status}='Withdrawn')";
else $formula = $kind === 'staff' ? "AND({School}='".$sc."',{Active})" : "AND({School}='".$sc."',{Status}='Active')";
$out = []; $offset = null; $guard = 0;
do {
$q = ['filterByFormula'=>$formula, 'pageSize'=>100]; if ($offset) $q['offset'] = $offset;
$res = at_request('GET', [$table], http_build_query($q));
if (isset($res['error'])) return null;
foreach (($res['records'] ?? []) as $r){
$f = $r['fields'];
if ($kind === 'staff'){ $nm = trim($f['Name'] ?? ''); $sub = $f['Role'] ?? ''; }
else { $nm = trim($f['Child'] ?? ''); $sub = $f['Room'] ?? ''; if (is_array($sub)) $sub = $sub['name'] ?? ''; }
if ($nm === '') continue;
$out[] = ['id'=>$r['id'], 'name'=>$nm, 'sub'=>(string)$sub, 'dob'=>$f['DOB'] ?? '', 'former'=>$inactive, 'sr'=>!empty($f['SR (ELC)']), 'atrisk'=>!empty($f['At Risk (ELC)']), 'since'=>substr($r['createdTime'] ?? '', 0, 10)];
}
$offset = $res['offset'] ?? null;
} while ($offset && ++$guard < 10);
if (!$inactive) // practice person (not in Airtable, never counted on the card badges) so directors can try everything safely
$out[] = $kind === 'staff' ? ['id'=>'recTESTSTAFF00001', 'name'=>'Test Teacher (practice)', 'sub'=>'Practice only', 'dob'=>''] : ['id'=>'recTESTSTUDENT001', 'name'=>'Test Student (practice)', 'sub'=>'Practice only', 'dob'=>'2022-01-15'];
usort($out, function($a, $b){ return strcasecmp($a['name'], $b['name']); });
file_put_contents($cache, json_encode($out));
return $out;
}
function find_person($school, $kind, $id){ foreach ([false, true] as $inact){ $r = roster($school, $kind, $inact); if ($r === null) fail('Could not read the roster right now. Try again in a minute.', 502); foreach ($r as $p){ if ($p['id'] === $id) return $p; } } return null; }
function pdir($school, $kind, $id){
$b = school_dir($school); if (!$b) fail('The server could not open the vault. Tell Mrs. Bear.', 500);
if (!preg_match('/^rec[A-Za-z0-9]{10,20}$/', $id)) fail('Bad person');
$d = $b.'/people/'.$kind.'/'.$id; if (!is_dir($d) && !@mkdir($d, 0750, true)) fail('Could not create the folder', 500);
return $d;
}
function status_for($def, $files, $exp, $today, $done = false){
// returns [status, label]. red: missing / expired. amber: expires soon / date needed. ok / optional.
$label = $def[0]; $needsExp = $def[1]; $req = $def[2];
if (!$files && !$done) return $req ? 'missing' : 'optional';
if ($needsExp){
if (!$exp) return 'ok';
if ($exp < $today) return 'expired';
if ($exp <= date('Y-m-d', strtotime($today.' +30 days'))) return 'soon';
}
return 'ok';
}

/* Drive fallback: one private Drive folder per person (table "File Drive Links"). Doc Links JSON = {docKey:{url,label,verified}} */
function drive_links($school){
static $mem = [];
if (isset($mem[$school])) return $mem[$school];
$cache = sys_get_temp_dir().'/hive_drive_'.preg_replace('/[^a-z0-9]/', '', strtolower($school)).'.json';
if (is_file($cache) && time() - filemtime($cache) < 60){ $mem[$school] = json_decode(file_get_contents($cache), true) ?: []; return $mem[$school]; }
$out = []; $off = null;
do {
$q = ['filterByFormula'=>"{School}='".str_replace("'", "", $school)."'", 'pageSize'=>100]; if ($off) $q['offset'] = $off;
$res = at_request('GET', ['File Drive Links'], http_build_query($q));
if (!is_array($res) || isset($res['error'])) { $mem[$school] = []; return []; }
foreach (($res['records'] ?? []) as $r){
$f = $r['fields'] ?? []; $k = $f['Key'] ?? ''; if ($k === '') continue;
$dl = json_decode($f['Doc Links'] ?? '', true); if (!is_array($dl)) $dl = [];
$out[$k] = ['rid'=>$r['id'], 'folder'=>($f['Folder URL'] ?? ''), 'docs'=>$dl, 'sort'=>!empty($f['Needs Sorting'])];
}
$off = $res['offset'] ?? null;
} while ($off);
@file_put_contents($cache, json_encode($out));
$mem[$school] = $out; return $out;
}
function drive_cache_clear($school){ @unlink(sys_get_temp_dir().'/hive_drive_'.preg_replace('/[^a-z0-9]/', '', strtolower($school)).'.json'); }
function person_view($school, $kind, $id, $p){
global $DEFS, $CE_GOAL;
$d = pdir($school, $kind, $id); $meta = jread($d.'/meta.json', ['docs'=>new stdClass, 'files'=>[]]);
$today = date('Y-m-d'); $docs = []; $red = 0; $amber = 0;
$mdocs = (array)($meta['docs'] ?? []);
$dv = drive_links($school)[$kind.':'.$id] ?? null;
foreach ($DEFS[$kind] as $k => $def){
if ($kind === 'student' && $k === 'elcpay' && empty($p['sr'])) continue; // only School Readiness children
if ($kind === 'student' && $k === 'vpkb' && empty($mdocs['vpkb'])) { $hasv = false; foreach (($meta['files'] ?? []) as $f0){ if (($f0['doc'] ?? '') === 'vpkb') $hasv = true; } if (!$hasv) continue; } // only children with an approved VPK break sign-up
$fl = []; foreach (($meta['files'] ?? []) as $f){ if (($f['doc'] ?? '') === $k) $fl[] = $f; }
$exp = $mdocs[$k]['exp'] ?? '';
$dn = !empty($mdocs[$k]['done']);
$dl = $dv['docs'][$k] ?? null; $dok = ($dl && !empty($dl['url']) && !empty($dl['verified']));
$st = status_for($def, $fl, $exp, $today, $dn || $dok);
if ($k === 'elcpay' && ($fl || $dn || $dok)){ if (!$exp) $st = 'needdate'; elseif ($st === 'ok' && $exp <= date('Y-m-d', strtotime($today.' +45 days'))) $st = 'soon'; }
if ($st === 'missing' || $st === 'expired') $red++; elseif ($st === 'soon' || $st === 'needdate') $amber++;
$docs[] = ['key'=>$k, 'label'=>$def[0], 'needsExp'=>$def[1], 'req'=>$def[2], 'hint'=>($def[3] ?? ''), 'status'=>$st, 'exp'=>$exp, 'files'=>$fl, 'marked'=>($dn && !$fl && !$dok), 'nodate'=>($def[1] && !$exp && ($fl || $dn || $dok)), 'drive'=>(($dl && !empty($dl['url'])) ? ['url'=>$dl['url'], 'label'=>($dl['label'] ?? 'Page in Drive'), 'verified'=>$dok] : null)];
}
$out = ['id'=>$id, 'name'=>$p['name'], 'sub'=>$p['sub'], 'dob'=>$p['dob'], 'red'=>$red, 'amber'=>$amber, 'docs'=>$docs, 'former'=>!empty($p['former']), 'left'=>($meta['left'] ?? null), 'practice'=>(strpos($id, 'recTEST') === 0), 'sr'=>!empty($p['sr']), 'atrisk'=>!empty($p['atrisk']), 'driveFolder'=>($dv['folder'] ?? ''), 'driveSort'=>!empty($dv['sort'])];
$po = false; foreach ($docs as $dd0){ if ($dd0['key'] === 'photo' && (!empty($dd0['files']) || !empty($dd0['marked']) || !empty($dd0['drive']))) $po = true; }
$out['face'] = is_file($d.'/face.jpg'); $out['photoOk'] = $po; if ($kind === 'student'){ $out['photoPerm'] = photo_perm($school, $id, $p['name'] ?? ''); if ($out['photoPerm'] === 'no') $out['photoOk'] = false; }
if ($kind === 'student'){ $ej = jread($d.'/elc.json', null); if (is_array($ej)) $out['elc'] = $ej; }
if ($kind === 'staff'){
$certs = jread($d.'/certs.json', []); $sign = 0; $hrs = [];
foreach ($certs as &$c){ if (empty($c['signedAt'])) $sign++; $y = $c['year'] ?? substr($c['date'] ?? '', 0, 4); $hrs[$y] = round(($hrs[$y] ?? 0) + (float)($c['hrs'] ?? 0), 2); } unset($c);
$out['certs'] = $certs; $out['sign'] = $sign; $out['hours'] = $hrs; $out['goal'] = $CE_GOAL;
}
return $out;
}

if (AIRTABLE_TOKEN === 'PASTE_YOUR_AIRTABLE_TOKEN_HERE') fail('The Airtable token has not been added yet.', 503);
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) fail('Bad request');
/* ---- Notifications: plain emails to the school's own office inbox (first name + last initial only, no private details). Failure is silent; the red Needs Attention banner is the main alert. ---- */
/* Bear’s Den -> Bear Line bridge: add a family (after enrollment approval) or a staff clock PIN (after a new hire is added). Authorised by the private ELC sync code; never throws. */
function bl_post($school, $payload){
  foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d0){ if (file_exists($d0.'/elc-sync-code.php')) include_once $d0.'/elc-sync-code.php'; }
  if (!defined('ELC_SYNC_CODE')) return ['ok'=>false, 'error'=>'not_connected', 'message'=>'Bear Line is not connected from here yet.'];
  $bl = ($school === 'Sanford') ? 'https://bearphonicsacademy.com/elc-94f077be04/bearline-api.php' : (($school === 'DeLand 2') ? 'https://bearphonicsacademy.com/elc-1ce53ee46c/bearline-api.php' : '');
  if ($bl === '') return ['ok'=>false, 'error'=>'bad_school', 'message'=>'Unknown school.'];
  $payload['code'] = ELC_SYNC_CODE;
  $ctx = stream_context_create(['http'=>['method'=>'POST', 'header'=>"Content-Type: application/json\r\n", 'content'=>json_encode($payload), 'timeout'=>20, 'ignore_errors'=>true]]);
  $r = @file_get_contents($bl, false, $ctx); $j = json_decode($r ?: '', true);
  if (!is_array($j)) return ['ok'=>false, 'error'=>'unreachable', 'message'=>'Could not reach Bear Line right now.'];
  return $j;
}
function bl_stripe($school, $payload){ /* 12/16/26 online tuition payments: server-to-server call to the Bear Line's bearline-stripe.php (same private sync code). Card and bank details never pass through here. */
  foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d0){ if (file_exists($d0.'/elc-sync-code.php')) include_once $d0.'/elc-sync-code.php'; }
  if (!defined('ELC_SYNC_CODE')) return ['ok'=>false, 'error'=>'not_connected'];
  $u = ($school === 'Sanford') ? 'https://bearphonicsacademy.com/elc-94f077be04/bearline-stripe.php' : (($school === 'DeLand 2') ? 'https://bearphonicsacademy.com/elc-1ce53ee46c/bearline-stripe.php' : '');
  if ($u === '') return ['ok'=>false, 'error'=>'bad_school'];
  $payload['code'] = ELC_SYNC_CODE;
  $ctx = stream_context_create(['http'=>['method'=>'POST', 'header'=>"Content-Type: application/json\r\n", 'content'=>json_encode($payload), 'timeout'=>30, 'ignore_errors'=>true]]);
  $j = json_decode((string)@file_get_contents($u, false, $ctx), true); return is_array($j) ? $j : ['ok'=>false, 'error'=>'unreachable'];
}
function bl_family_from_packet($pk, $room){
  $D = $pk['data'] ?? []; $ps = [];
  foreach ([1, 2] as $k){ $nm = trim((string)($D['p'.$k.'name'] ?? '')); if ($nm === '') continue; $ps[] = ['name'=>$nm, 'rel'=>(string)($D['p'.$k.'rel'] ?? ''), 'phone'=>(string)($D['p'.$k.'cell'] ?? ''), 'email'=>(string)($D['p'.$k.'email'] ?? '')]; }
  if (!$ps && !empty($pk['parents'][0]['name'])) $ps[] = ['name'=>$pk['parents'][0]['name'], 'rel'=>'', 'phone'=>$pk['parents'][0]['phone'] ?? '', 'email'=>$pk['parents'][0]['email'] ?? ''];
  return ['action'=>'hive_add_family', 'first'=>$pk['child']['first'] ?? '', 'last'=>$pk['child']['last'] ?? '', 'dob'=>$pk['child']['dob'] ?? '', 'room'=>$room, 'elc'=>(($pk['assist']['elc'] ?? '') === 'yes'), 'parents'=>$ps];
}
function bl_summary($j){
  if (!empty($j['ok'])) return ['ok'=>true, 'at'=>gmdate('c'), 'childId'=>$j['childId'] ?? '', 'pins'=>$j['pins'] ?? [], 'existed'=>!empty($j['existed'])];
  return ['ok'=>false, 'at'=>gmdate('c'), 'error'=>($j['message'] ?? ($j['error'] ?? 'failed'))];
}
function bl_left_payload($kind, $name, $dt){
  $w = preg_split('/\s+/', trim((string)$name));
  if ($kind === 'staff') return ['action'=>'hive_remove_staff', 'name'=>$name, 'date'=>$dt];
  return ['action'=>'hive_remove_family', 'first'=>$w[0] ?? '', 'last'=>count($w) > 1 ? end($w) : '', 'date'=>$dt];
}
function bl_left_do($school, $kind, $name, $dt){
  $j = bl_post($school, bl_left_payload($kind, $name, $dt));
  $d = school_dir($school); $pf = $d ? $d.'/bl-left-pending.json' : '';
  $pend = $pf ? jread($pf, []) : [];
  $pend = array_values(array_filter($pend, function($x) use ($kind, $name){ return !(($x['kind'] ?? '') === $kind && ($x['name'] ?? '') === $name); }));
  if (empty($j['ok'])) $pend[] = ['kind'=>$kind, 'name'=>$name, 'date'=>$dt, 'at'=>gmdate('c'), 'error'=>($j['message'] ?? ($j['error'] ?? 'failed'))];
  if ($pf) jwrite($pf, $pend);
  return !empty($j['ok']) ? ['ok'=>true, 'at'=>gmdate('c'), 'found'=>!empty($j['found'])] : ['ok'=>false, 'at'=>gmdate('c'), 'error'=>($j['message'] ?? ($j['error'] ?? 'failed'))];
}
function bl_left_retry($school){
  $d = school_dir($school); if (!$d) return; $pf = $d.'/bl-left-pending.json'; $pend = jread($pf, []); $n = 0;
  foreach ($pend as $x){ if ($n++ >= 3) break; bl_left_do($school, $x['kind'], $x['name'], $x['date']); }
}
require_once __DIR__.'/alerts.inc.php'; /* 12/11/26 Bear Line alerts: every email note also becomes a pop-up + phone alert */
function hive_notify($school, $subject, $lines){
$to = ($school === 'Sanford') ? 'sanfordoffice.1320@gmail.com' : 'delandoffice.238@gmail.com';
$body = implode("\n", (array)$lines)."\n\nOpen the director portal to review: https://thepreschoolprofessional.net/hive/\n(This is an automatic note from the Bear’s Den. Names are shortened on purpose.)";
$hdr = "From: Bear’s Den <noreply@thepreschoolprofessional.net>\r\nContent-Type: text/plain; charset=utf-8";
$ok = function_exists('mail') ? @mail($to, '=?UTF-8?B?'.base64_encode('[Bear’s Den] '.$subject).'?=', $body, $hdr) : false;
$d = school_dir($school); if ($d){ $lf = $d.'/notify-log.json'; $lg = jread($lf, []); $lg[] = ['at'=>gmdate('c'), 'subject'=>$subject, 'sent'=>(bool)$ok]; if (count($lg) > 60) $lg = array_slice($lg, -60); jwrite($lf, $lg); }
if (function_exists('hive_alert_from_notify')) hive_alert_from_notify($school, $subject, $lines);
return (bool)$ok; }
function short_child($full){ $p = preg_split('/\s+/', trim(preg_replace('/[^A-Za-z\' -]/', ' ', (string)$full))); if (count($p) < 2) return trim((string)$full); return ucfirst(strtolower($p[0])).' '.strtoupper(substr(end($p), 0, 1)).'.'; }
function strip_private($D){ foreach (array_keys($D) as $k){ if (preg_match('/ssn|social|sec(urity)?num/i', (string)$k)) unset($D[$k]); } return $D; }
/* ---- Parent orientation: who is taking it, progress, and filing in the child's folder ---- */
function ori_clean($input){ $t = function($v, $n){ return mb_substr(trim(strip_tags((string)$v)), 0, $n); };
return ['parent'=>$t($input['parent'] ?? '', 60), 'child'=>$t($input['child'] ?? '', 60), 'phone'=>$t($input['phone'] ?? '', 30), 'email'=>$t($input['email'] ?? '', 80), 'rel'=>$t($input['rel'] ?? '', 30)]; }
function ori_upsert($pd, $w, $done, $total, $signed, $isNew){
$o = jread($pd.'/orientation.json', []); $key = strtolower($w['parent'].'|'.$w['child']); $hit = -1;
foreach ($o as $i => $x){ if (strtolower(($x['parent'] ?? '').'|'.($x['child'] ?? '')) === $key && empty($x['signed']) && !$signed) { $hit = $i; break; } if (strtolower(($x['parent'] ?? '').'|'.($x['child'] ?? '')) === $key && empty($x['signed']) && $signed) { $hit = $i; break; } }
if ($hit < 0){ $o[] = ['parent'=>$w['parent'], 'child'=>$w['child'], 'at'=>gmdate('c'), 'date'=>date('Y-m-d'), 'started'=>date('Y-m-d')]; $hit = count($o) - 1; }
$o[$hit] = array_merge($o[$hit], ['phone'=>$w['phone'], 'email'=>$w['email'], 'rel'=>$w['rel'], 'done'=>max((int)($o[$hit]['done'] ?? 0), (int)$done), 'total'=>(int)$total, 'updated'=>gmdate('c')]);
if ($isNew) $o[$hit]['new'] = true;
if ($signed){ $o[$hit]['signed'] = true; $o[$hit]['date'] = date('Y-m-d'); $o[$hit]['at'] = gmdate('c'); if (!isset($o[$hit]['filed'])) $o[$hit]['filed'] = false; }
jwrite($pd.'/orientation.json', $o); return $hit; }
function ori_refile($school){ $pd = pp_dir($school); if (!$pd) return []; $o = jread($pd.'/orientation.json', []); $un = []; $ch = false;
foreach ($o as $i => $x){ if (empty($x['signed']) || !empty($x['filed'])) continue; $id = ori_file($school, ['child'=>$x['child'] ?? '', 'parent'=>$x['parent'] ?? '']); if ($id !== ''){ $o[$i]['filed'] = true; $ch = true; } else $un[] = $x; }
if ($ch) jwrite($pd.'/orientation.json', $o); return $un; }
function ori_file($school, $w){
$parts = preg_split('/\s+/', trim(preg_replace('/[^A-Za-z\' -]/', ' ', $w['child']))); if (count($parts) < 2) return '';
$name = strtolower($parts[0].' '.substr(end($parts), 0, 1).'.'); $m = [];
foreach (roster($school, 'student') ?: [] as $p){ if (strtolower($p['name']) === $name) $m[] = $p; }
if (count($m) !== 1) return ''; $d = pdir($school, 'student', $m[0]['id']); if (!$d) return '';
$mf = $d.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]); if (!is_array($meta['docs'])) $meta['docs'] = [];
$cur = (array)($meta['docs']['por'] ?? []); $cur['done'] = true; $cur['doneAt'] = gmdate('c'); $cur['by'] = $w['parent']; $meta['docs']['por'] = $cur; jwrite($mf, $meta); return $m[0]['id']; }
/* ---- New hires: helpers ---- */
$NH_KEYS = ['a0','a1','a2','a3','a4','b0','b1','c0','c1','c2','c3','c4','c5','c6','c7','d0','d1','d2','d3','d4','d5','d6','d7'];
$NH_TRAIN = ['a0','a1','a2','a3','a4','b0','b1','c0','c1','c2','c3','c4','c5','c6','c7'];
function nh_dir($school){ $d = school_dir($school); if (!$d) return null; $p = $d.'/hires'; if (!is_dir($p)) @mkdir($p, 0750, true); return is_dir($p) ? $p : null; }
function nh_list_all($school){ $d = nh_dir($school); $o = []; if (!$d) return $o; foreach (glob($d.'/nh*.json') ?: [] as $f){ $x = json_decode(file_get_contents($f), true); if (is_array($x)) $o[] = $x; } usort($o, function($a, $b){ return strcmp($b['at'] ?? '', $a['at'] ?? ''); }); return $o; }
function nh_train_done($h){ global $NH_TRAIN; $n = 0; foreach ($NH_TRAIN as $k){ if (!empty($h['steps'][$k])) $n++; } return $n; }
/* ---- PUBLIC: new-hire onboarding (no PIN). Only nh_start, nh_save, nh_packet work without a PIN. ---- */
if (in_array((string)($input['action'] ?? ''), ['nh_start', 'nh_save', 'nh_packet'], true)){
$na = $input['action']; $ns = trim((string)($input['school'] ?? ''));
if (!in_array($ns, $SCHOOLS, true)) fail('Pick a school.');
$rf = sys_get_temp_dir().'/hive_nh_'.md5(($_SERVER['REMOTE_ADDR'] ?? 'x').date('YmdH').$na); $cnt = is_file($rf) ? (int)file_get_contents($rf) : 0;
$lim = ($na === 'nh_save') ? 200 : 15; if ($cnt >= $lim) fail('Too many tries. Please call the school office.', 429); file_put_contents($rf, $cnt + 1);
$nd = nh_dir($ns); if (!$nd) fail('Could not open storage.', 500);
$t = function($v, $n = 300){ return mb_substr(trim(strip_tags((string)$v)), 0, $n); };
if ($na === 'nh_start'){
$nm = $t($input['name'] ?? '', 60); $rl = (string)($input['role'] ?? ''); $cell = $t($input['cell'] ?? '', 30); $em = $t($input['email'] ?? '', 80); $st = $t($input['start'] ?? '', 12);
if (strlen($nm) < 4 || strpos($nm, ' ') === false) fail('Please type your first and last name.');
if (!in_array($rl, ['New hire', 'Intern', 'Volunteer', 'Existing staff'], true)) fail('Pick New hire, Intern, Volunteer or Existing staff.');
if (strlen(preg_replace('/\D/', '', $cell)) < 7) fail('Please enter your cell phone.');
if (strpos($em, '@') === false) fail('Please enter your email.');
$id = 'nh'.date('ymdHis').substr(md5(uniqid('', true)), 0, 5); $tok = bin2hex(random_bytes(12));
jwrite($nd.'/'.$id.'.json', ['id'=>$id, 'token'=>$tok, 'school'=>$ns, 'name'=>$nm, 'role'=>$rl, 'cell'=>$cell, 'email'=>$em, 'start'=>$st, 'at'=>gmdate('c'), 'updated'=>gmdate('c'), 'status'=>'new', 'steps'=>(object)[], 'packet'=>null]);
hive_notify($ns, 'New hire signed up: '.$nm.' ('.$rl.')', [$nm.' signed up on the new-staff page as '.$rl.'.', 'You can watch their progress in New Hires.']);
echo json_encode(['ok'=>true, 'id'=>$id, 'token'=>$tok]); exit;
}
$id = preg_replace('/[^a-z0-9]/', '', strtolower((string)($input['id'] ?? ''))); $hf = $nd.'/'.$id.'.json';
if (strpos($id, 'nh') !== 0 || !is_file($hf)) fail('We could not find your sign-up. Please sign up again.', 404);
$h = jread($hf, []); if (!hash_equals((string)($h['token'] ?? ''), (string)($input['token'] ?? ''))) fail('That sign-up link is not valid.', 403);
if ($na === 'nh_save'){
$stp = is_array($input['steps'] ?? null) ? $input['steps'] : []; $cur = is_array($h['steps'] ?? null) ? $h['steps'] : [];
foreach ($NH_KEYS as $k){ if (array_key_exists($k, $stp)) $cur[$k] = !empty($stp[$k]); }
$h['steps'] = $cur; $h['updated'] = gmdate('c');
if (nh_train_done($h) >= count($NH_TRAIN) && empty($h['notifiedTrain'])){ $h['notifiedTrain'] = true; hive_notify($ns, 'New hire finished all training steps: '.($h['name'] ?? ''), [($h['name'] ?? '').' ('.($h['role'] ?? '').') ticked every training step. Please check their certificates.']); }
jwrite($hf, $h); echo json_encode(['ok'=>true]); exit;
}
if ($na === 'nh_packet'){
$raw0 = is_array($input['data'] ?? null) ? $input['data'] : []; $D = [];
foreach ($raw0 as $k => $v0){ if (!preg_match('/^[A-Za-z0-9_]{1,30}$/', (string)$k) || is_array($v0)) continue; $D[$k] = $t($v0); if (count($D) >= 400) break; } $D = strip_private($D);
$sp = array_values(array_unique(array_map('intval', (array)($input['sigPages'] ?? [])))); if (count($sp) < 3) fail('Please sign the pages first.');
$pdf = base64_decode((string)($input['pdf'] ?? ''), true); if ($pdf === false || substr($pdf, 0, 4) !== '%PDF' || strlen($pdf) < 20000) fail('The signed packet did not come through. Please try again.');
if (strlen($pdf) > 14 * 1024 * 1024) fail('The packet is too large.');
file_put_contents($nd.'/'.$id.'-packet.pdf', $pdf);
$sg = []; foreach ((is_array($input['sigs'] ?? null) ? $input['sigs'] : []) as $pg => $png){ $pg = (int)$pg; if ($pg < 1 || $pg > 60 || !is_string($png) || strpos($png, 'data:image/png;base64,') !== 0 || strlen($png) > 160000) continue; $sg[$pg] = $png; if (count($sg) >= 30) break; }
jwrite($nd.'/'.$id.'-sigs.json', $sg); @unlink($nd.'/'.$id.'-final.pdf'); unset($h['final']);
$h['packet'] = ['at'=>gmdate('c'), 'pages'=>$sp, 'signer'=>$t($input['signer'] ?? '', 60), 'data'=>$D, 'bytes'=>strlen($pdf)]; $h['updated'] = gmdate('c'); if (($h['status'] ?? '') === 'reviewed') $h['status'] = 'new';
jwrite($hf, $h); hive_notify($ns, 'New hire signed their employee packet: '.($h['name'] ?? ''), [($h['name'] ?? '').' ('.($h['role'] ?? '').') filled in and signed the Employee Packet. It is waiting for your signature in New Hires.']); echo json_encode(['ok'=>true]); exit;
}
fail('Unknown request.');
}
/* ---- PUBLIC: Welcome portal for new / inquiring families (no PIN). Only these wl_ actions work without a PIN. ---- */
if (strpos((string)($input['action'] ?? ''), 'wl_') === 0){
$wa = $input['action']; $ws = trim((string)($input['school'] ?? ''));
if (!in_array($ws, $SCHOOLS, true)) fail('Pick a school.');
if ($wa === 'wl_bios'){
$r = roster($ws, 'staff'); if ($r === null) fail('Could not read the staff list right now.', 502);
$out = []; foreach ($r as $p){ if (strpos($p['id'], 'recTEST') === 0) continue; $row = bio_public_row($ws, $p); if ($row) $out[] = $row; }
$out = array_merge($out, bio_volunteers($ws, $out));
$out = array_merge($out, bio_pending($ws, $r, $out));
echo json_encode(['school'=>$ws, 'staff'=>$out]); exit;
}
/* Things to Do + Teddy Bear Talk for the free Welcome portal (Mrs. Bear 12/10/26). Only the newest weekly post of each; no child data. */
if ($wa === 'wl_weekly'){
$cf = sys_get_temp_dir().'/hive_wlweekly_'.preg_replace('/[^a-z0-9]/', '', strtolower($ws)).'_'.date('YmdH').intdiv((int)date('i'), 10).'.json';
if (is_file($cf)){ echo file_get_contents($cf); exit; }
$weekly = []; $td = date('Y-m-d'); $off = null;
for ($i = 0; $i < 6; $i++){ $q = []; if ($off) $q['offset'] = $off; $res = at_request('GET', ['tbl88lfmyoO6ImePK'], $q); if (isset($res['error'])) fail('Could not load right now.', 502);
foreach (($res['records'] ?? []) as $x){ $f = $x['fields']; $sc = $f['School'] ?? 'Both'; if ($sc !== 'Both' && $sc !== $ws) continue; $kd = $f['Kind'] ?? ''; if ($kd !== 'Things to do' && $kd !== 'Teddy Bear Talk') continue;
$fr = $f['Show From'] ?? ''; $un = $f['Show Until'] ?? ''; if (($fr !== '' && $fr > $td) || ($un !== '' && $un < $td && $kd !== 'Things to do')) continue;
$weekly[] = ['title'=>$f['Title'] ?? '', 'kind'=>$kd, 'body'=>$f['Body'] ?? '', 'from'=>$fr]; }
$off = $res['offset'] ?? null; if (!$off) break; }
foreach (['Things to do', 'Teddy Bear Talk'] as $k1){ $top = null; foreach ($weekly as $w){ if ($w['kind'] === $k1 && ($top === null || strcmp($w['from'], $top['from']) > 0)) $top = $w; }
$weekly = array_values(array_filter($weekly, function($w) use ($k1, $top){ return $w['kind'] !== $k1 || $w === $top; })); }
$j = json_encode(['school'=>$ws, 'weekly'=>$weekly]); @file_put_contents($cf, $j); echo $j; exit;
}
/* simple abuse guard: 12 public writes per hour per address */
$rf = sys_get_temp_dir().'/hive_wl_'.md5(($_SERVER['REMOTE_ADDR'] ?? 'x').date('YmdH')); $cnt = is_file($rf) ? (int)file_get_contents($rf) : 0;
if ($cnt >= ($wa === 'wl_orient_start' ? 80 : ($wa === 'wl_orient_sign' ? 40 : 12))) fail('Too many tries. Please call the school office.', 429); file_put_contents($rf, $cnt + 1);
$wd = school_dir($ws); if (!$wd) fail('Could not open storage.', 500);
if ($wa === 'wl_orient_start' || $wa === 'wl_orient_sign'){
$w = ori_clean($input); $signed = ($wa === 'wl_orient_sign');
if (strlen($w['parent']) < 3 || strlen($w['child']) < 2) fail('Please type your full name and your child\'s name.');
if (strlen(preg_replace('/\D/', '', $w['phone'])) < 7) fail('Please add your phone number.');
if ($w['email'] !== '' && strpos($w['email'], '@') === false) $w['email'] = '';
$pd = pp_dir($ws); if (!$pd) fail('Could not open storage.', 500);
ori_upsert($pd, $w, (int)($input['done'] ?? 0), (int)($input['total'] ?? 9), $signed, true);
$filed = ''; if ($signed){ $filed = ori_file($ws, $w); if ($filed !== ''){ $o2 = jread($pd.'/orientation.json', []); foreach ($o2 as $i2 => $x2){ if (strtolower(($x2['parent'] ?? '').'|'.($x2['child'] ?? '')) === strtolower($w['parent'].'|'.$w['child']) && !empty($x2['signed'])) $o2[$i2]['filed'] = true; } jwrite($pd.'/orientation.json', $o2); } hive_notify($ws, 'Parent orientation signed: '.short_child($w['child']), ['A parent finished and signed Parent Orientation for '.short_child($w['child']).'.', $filed !== '' ? 'It was filed in the Student File automatically.' : 'The child is not on the roster yet (or the name did not match), so it will be filed when the child is added.']); }
echo json_encode(['ok'=>true, 'filed'=>($filed !== '')]); exit;
}
if ($wa === 'wl_register'){
$ed = $wd.'/enroll'; if (!is_dir($ed)) @mkdir($ed, 0750, true); if (!is_dir($ed)) fail('Could not open storage.', 500);
$t = function($v, $n = 300){ return mb_substr(trim(strip_tags((string)$v)), 0, $n); };
$raw0 = is_array($input['data'] ?? null) ? $input['data'] : []; $D = [];
foreach ($raw0 as $k => $v0){ if (!preg_match('/^[A-Za-z0-9_]{1,30}$/', (string)$k) || is_array($v0)) continue; $D[$k] = $t($v0); } $D = strip_private($D);
$cn = trim(preg_replace('/\s+/', ' ', $D['cname'] ?? '')); $parts = explode(' ', $cn);
if ($cn === '' || count($parts) < 2) fail('Please enter your child\'s first and last name.');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $D['dobISO'] ?? '')) fail('Please enter your child\'s date of birth.');
if (($D['p1name'] ?? '') === '' || strlen($D['p1cell'] ?? '') < 7 || strpos($D['p1email'] ?? '', '@') === false) fail('Please enter a parent name, cell phone and email.');
$sp = array_values(array_unique(array_map('intval', (array)($input['sigPages'] ?? [])))); foreach ([1, 2, 5, 10, 11] as $rq) if (!in_array($rq, $sp, true)) fail('Please sign every page that needs a signature.');
$pdf = base64_decode((string)($input['pdf'] ?? ''), true); if ($pdf === false || substr($pdf, 0, 4) !== '%PDF' || strlen($pdf) < 20000) fail('The signed packet did not come through. Please try again.');
if (strlen($pdf) > 14 * 1024 * 1024) fail('The packet is too large. Try without the photos.');
$asv = $input['assist'] ?? []; $as = ['elc'=>(in_array($asv['elc'] ?? '', ['yes', 'no', 'unsure'], true) ? $asv['elc'] : 'unsure'), 'note'=>$t($asv['note'] ?? '', 300)];
$pl = $input['plan'] ?? []; $plan = ['start'=>$t($pl['start'] ?? '', 10), 'schedule'=>$t($pl['schedule'] ?? '', 40)];
$id = 'en'.date('ymdHis').substr(md5(uniqid('', true)), 0, 5);
file_put_contents($ed.'/'.$id.'-packet.pdf', $pdf);
$ph = [];
foreach (['child', 'family'] as $pk0){ $b = $input['photos'][$pk0] ?? ''; if ($b === '') continue; $rw = base64_decode($b, true);
if ($rw === false || strlen($rw) < 200 || strlen($rw) > 2 * 1024 * 1024 || substr($rw, 0, 3) !== "\xFF\xD8\xFF") continue; file_put_contents($ed.'/'.$id.'-'.$pk0.'.jpg', $rw); $ph[$pk0] = true; }
$pk_ = ['id'=>$id, 'school'=>$ws, 'at'=>gmdate('c'), 'status'=>'new', 'child'=>['first'=>$parts[0], 'last'=>end($parts), 'dob'=>$D['dobISO']], 'parents'=>[['name'=>$D['p1name'], 'phone'=>$D['p1cell'], 'email'=>$D['p1email']]], 'data'=>$D, 'assist'=>$as, 'plan'=>$plan, 'sigPages'=>$sp, 'signer'=>$t($input['signer'] ?? '', 60), 'photos'=>$ph, 'photoRelease'=>(($D['photo'] ?? '') === 'yes' || ($D['photo'] ?? '') === 'class'), 'pdf'=>true];
jwrite($ed.'/'.$id.'.json', $pk_);
hive_notify($ws, 'New enrollment packet: '.short_child($cn), ['A family finished and signed the registration packet for '.short_child($cn).'.', 'Review it under New Enrollments and approve it to add the child to the roster.']);
echo json_encode(['ok'=>true, 'id'=>$id]); exit;
}
fail('Unknown request.');
}
/* ---- Server-to-server only (from the Bear Line, authorised by the private ELC sync code): what each staff member still needs to do, so "My items" on the Bear Line can show it. Labels and dates only. ---- */
if (($input['action'] ?? '') === 'bl_staff_items'){
foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d0){ if (file_exists($d0.'/elc-sync-code.php')) include_once $d0.'/elc-sync-code.php'; }
if (!defined('ELC_SYNC_CODE') || !hash_equals(ELC_SYNC_CODE, (string)($input['code'] ?? ''))) fail('Not allowed.', 403);
$cs = (($input['school'] ?? '') === 'Sanford') ? 'Sanford' : ((($input['school'] ?? '') === 'DeLand 2') ? 'DeLand 2' : ''); if ($cs === '') fail('Bad school.');
$sr = roster($cs, 'staff'); if ($sr === null) fail('Could not read the staff list.', 502);
$tof = to_file($cs); $tos = ($tof && is_file($tof)) ? jread($tof, []) : []; $cut = date('Y-m-d', strtotime('-14 days')); $yr = date('Y'); $res = [];
$sidf = function($n){ $w = preg_split('/\s+/', trim((string)$n)); return strtolower(preg_replace('/[^a-z]/i', '', $w[0] ?? '')); };
foreach ($sr as $p0){
if (strpos($p0['id'], 'recTEST') === 0) continue; $sid = $sidf($p0['name']); if ($sid === '') continue;
$v = person_view($cs, 'staff', $p0['id'], $p0); $fl = [];
foreach ($v['docs'] as $dd){ if (in_array($dd['status'], ['missing', 'expired', 'soon', 'needdate'], true)) $fl[] = ['key'=>$dd['key'], 'label'=>$dd['label'], 'status'=>$dd['status'], 'exp'=>$dd['exp']]; }
$to = []; foreach ($tos as $q){ if ($sidf($q['name'] ?? '') === $sid && ($q['to'] ?? '') >= $cut) $to[] = ['type'=>$q['type'], 'from'=>$q['from'], 'to'=>$q['to'], 'status'=>$q['status'] ?? 'pending', 'note'=>mb_substr((string)($q['note'] ?? ''), 0, 200)]; }
$row = ['files'=>$fl, 'hrs'=>(float)($v['hours'][$yr] ?? 0), 'goal'=>$CE_GOAL, 'timeoff'=>$to];
if (isset($res[$sid])){ $res[$sid]['files'] = array_merge($res[$sid]['files'], $fl); $res[$sid]['timeoff'] = array_merge($res[$sid]['timeoff'], $to); } else $res[$sid] = $row;
}
echo json_encode(['ok'=>true, 'staff'=>$res]); exit;
}
/* ---- Server-to-server only (from the Bear Line, authorised by the private ELC sync code): flyers staff sent that are waiting for the director. Subject, kind and first name only. ---- */
if (($input['action'] ?? '') === 'bl_flyers'){
foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d0){ if (file_exists($d0.'/elc-sync-code.php')) include_once $d0.'/elc-sync-code.php'; }
if (!defined('ELC_SYNC_CODE') || !hash_equals(ELC_SYNC_CODE, (string)($input['code'] ?? ''))) fail('Not allowed.', 403);
$cs = (($input['school'] ?? '') === 'Sanford') ? 'Sanford' : ((($input['school'] ?? '') === 'DeLand 2') ? 'DeLand 2' : ''); if ($cs === '') fail('Bad school.');
echo json_encode(['ok'=>true, 'pending'=>sub_pending_rows($cs)]); exit;
}
/* ---- Staff flyers (built 11/18/26): staff send a flyer or message from the Bear Line, the school's director approves it and picks the Parent Portal card it goes on. ---- */
$SUB_CARDS = ['tutor'=>'Reading & Math Tutor', 'board'=>'Message Board & Reminders', 'news'=>'Newsletter', 'lessons'=>'Lesson Plans'];
function sub_dir($school){ $p = pp_dir($school); if (!$p) return null; $d = $p.'/submissions'; if (!is_dir($d)) @mkdir($d, 0750, true); return is_dir($d) ? $d : null; }
function sub_all($school){ $d = sub_dir($school); $o = []; if (!$d) return $o; foreach (glob($d.'/s*.json') ?: [] as $f){ $x = json_decode(file_get_contents($f), true); if (is_array($x) && !empty($x['id'])) $o[] = $x; } usort($o, function($a, $b){ return strcmp((string)($b['at'] ?? ''), (string)($a['at'] ?? '')); }); return $o; }
function sub_pending_rows($school){ $o = []; foreach (sub_all($school) as $x){ if (($x['status'] ?? '') === 'pending') $o[] = ['id'=>$x['id'], 'subject'=>$x['subject'], 'kind'=>$x['kindText'], 'by'=>$x['by'], 'at'=>$x['at'], 'tutor'=>!empty($x['tutor'])]; } return $o; }
/* ---- Server-to-server only (from elc-sync.php, authorised by the private ELC sync code): what a child added on the ELC tablet still needs ---- */
if (($input['action'] ?? '') === 'elc_catchup'){
foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d0){ if (file_exists($d0.'/elc-sync-code.php')) include_once $d0.'/elc-sync-code.php'; }
if (!defined('ELC_SYNC_CODE') || !hash_equals(ELC_SYNC_CODE, (string)($input['code'] ?? ''))) fail('Not allowed.', 403);
$cs = (($input['school'] ?? '') === 'sanford') ? 'Sanford' : 'DeLand 2';
$cf = strtolower(preg_replace('/[^A-Za-z]/', '', (string)($input['first'] ?? ''))); $ci = strtolower(preg_replace('/[^A-Za-z]/', '', (string)($input['ini'] ?? '')));
if ($cf === '' || $ci === '') fail('Bad child.');
roster_cache_clear($cs);
$rs = roster($cs, 'student'); if ($rs === null) fail('Could not read the roster.', 502);
$hit = null;
foreach ($rs as $p0){ if (strpos($p0['id'], 'recTEST') === 0) continue; $w = preg_split('/\s+/', trim($p0['name'])); $f0 = strtolower(preg_replace('/[^A-Za-z]/', '', $w[0] ?? '')); $l0 = strtolower(preg_replace('/[^A-Za-z]/', '', end($w) ?: '')); if ($f0 === $cf && substr($l0, 0, 1) === $ci){ $hit = $p0; break; } }
$out = ['found'=>false, 'missing'=>[], 'amber'=>[], 'enroll'=>[], 'sr'=>false];
foreach (en_list_all($cs) as $x){ $fx = strtolower(preg_replace('/[^A-Za-z]/', '', (string)($x['child']['first'] ?? ''))); $lx = strtolower(preg_replace('/[^A-Za-z]/', '', (string)($x['child']['last'] ?? ''))); if ($fx === $cf && substr($lx, 0, 1) === $ci) $out['enroll'][] = ['status'=>($x['status'] ?? 'new'), 'at'=>substr((string)($x['at'] ?? ''), 0, 10)]; }
if ($hit){
$v = person_view($cs, 'student', $hit['id'], $hit); $out['found'] = true; $out['sr'] = !empty($v['sr']);
foreach ($v['docs'] as $dd){
if ($dd['status'] === 'missing' || $dd['status'] === 'expired') $out['missing'][] = ($dd['status'] === 'expired' ? 'EXPIRED: ' : '').$dd['label'];
elseif ($dd['status'] === 'soon' || $dd['status'] === 'needdate') $out['amber'][] = $dd['label'].($dd['status'] === 'needdate' ? ' (enter the date)' : ' (expires soon)');
}
}
$nm = ucfirst($cf).' '.strtoupper($ci).'.';
$ln = [$nm.' was just added to the ELC list on the tablet by a director or the owner.'];
if (!$out['found']) $ln[] = 'They are not on the Rooms board yet. Add them there first (room, birth date) so Student Files can track them.';
else { $ln[] = count($out['missing']).' required item(s) are missing or expired in Student Files.'; foreach (array_slice($out['missing'], 0, 25) as $m0) $ln[] = ' - '.$m0; }
if ($out['enroll']) $ln[] = 'An online enrollment packet is on file (status: '.$out['enroll'][0]['status'].').'; else $ln[] = 'No online enrollment packet found for this child.';
$ln[] = 'Also: add them in ProCare and KidKare, and get their Free & Reduced application and Food Program enrollment.';
$out['mailed'] = hive_notify($cs, 'ELC child added: '.$nm.' - paperwork to catch up', $ln);
echo json_encode($out); exit;
}
/* ---- PUBLIC: New Family Enrollment (11/30/26). The free Welcome page opens the Kid City USA packet on screen (my-child.html?new=1&school=...).
   No PIN: the family starts a packet and gets a 6-letter code. Only NEW-family packets can be reached this way (reenroll.inc.php checks RE_PUBLIC). ---- */
if (empty($input['pin']) && in_array(($input['action'] ?? ''), ['mc_new_start', 'mc_new_resume', 'mc_new_add', 'mc_home', 'mc_get', 'mc_save', 'mc_submit', 'mc_promise', 'mc_upload'], true)){
$action = $input['action']; $school = trim((string)($input['school'] ?? '')); if (!in_array($school, $SCHOOLS, true)) fail('Pick your school first.');
$role = 'public'; $isOwner = false; $isDir = false; $isTeacher = false; $isParent = true; define('RE_PUBLIC', 1);
$UP_TYPES = ['imm'=>'Immunization record (DH 680 / 681)', 'phys'=>'Physical exam (DH 3040)', 'pid'=>'Parent ID copy', 'elcpay'=>'ELC / School Readiness payment certificate', 'cust'=>'Custody / court papers'];
require __DIR__.'/reenroll.inc.php'; exit;
}
/* ---- PUBLIC: New-hire employee packet (12/2/26). The onboarding page links to my-packet.html?new=1&school=... No PIN: the new hire starts a packet
   and gets a 6-letter code. Only NEW-hire packets can be reached this way (staffpkt.inc.php checks SP_PUBLIC). ---- */
if (empty($input['pin']) && in_array(($input['action'] ?? ''), ['sp_new_start', 'sp_new_resume', 'sp_home', 'sp_get', 'sp_save', 'sp_submit', 'sp_promise', 'sp_upload'], true)){
$action = $input['action']; $school = trim((string)($input['school'] ?? '')); if (!in_array($school, $SCHOOLS, true)) fail('Pick your school first.');
$role = 'public'; $isOwner = false; $isDir = false; $isTeacher = false; $isParent = false; define('SP_PUBLIC', 1);
require __DIR__.'/staffpkt.inc.php'; exit;
}
/* ---- Director Only QR poster, page 14 (12/8/26 Mrs. Bear, both schools; for DCF inspections, but nothing on the poster or page says so):
   rec.html?s=deland|sanford&k=a|b asks for the director code
   (that school's director PIN, the owner PIN, or Mrs. Bear's own clock-in PIN) and gets a pass good for 4 hours, for that school only.
   The pass then works like that school's director PIN here, so Staff Files and Student Files open. ---- */
function dr_secret(){ return hash('sha256', 'dir-rec|'.AIRTABLE_TOKEN); }
function dr_pass_ok($t){ $x = explode('.', strtolower(trim((string)$t))); if (count($x) !== 4 || $x[0] !== 'drp1' || !in_array($x[1], ['deland', 'sanford'], true) || !ctype_digit($x[2]) || (int)$x[2] < time()) return null; return hash_equals(hash_hmac('sha256', $x[1].'|'.$x[2], dr_secret()), $x[3]) ? $x[1] : null; }
if (($input['action'] ?? '') === 'dr_login'){
$sk = strtolower(trim((string)($input['s'] ?? ''))); if (!in_array($sk, ['deland', 'sanford'], true)) fail('This code is missing its school. Use the poster for your school.');
$code = strtoupper(trim((string)($input['code'] ?? ''))); if ($code === '' || strlen($code) > 40) fail('Type the director code.');
$lk = sys_get_temp_dir().'/drlogin_'.md5($_SERVER['REMOTE_ADDR'] ?? 'x'); $n = (int)@file_get_contents($lk);
if (@filemtime($lk) < time() - 900) $n = 0;
if ($n >= 12) fail('Too many wrong tries on this Wi-Fi. Wait 15 minutes, then type the code again.', 429);
$pins = get_pins(); $r0 = $pins[$code] ?? ''; $ok = ($r0 === 'owner' || $r0 === 'director-'.$sk);
if (!$ok && preg_match('/^\d{4}$/', $code)){ require_once __DIR__.'/staff-pin.inc.php'; $ok = sp_owner_pin($code); }
if (!$ok){ @file_put_contents($lk, (string)($n + 1)); fail('That code did not work. Use the director code.', 403); }
@unlink($lk);
$e = time() + 14400; echo json_encode(['ok'=>true, 'pass'=>'drp1.'.$sk.'.'.$e.'.'.hash_hmac('sha256', $sk.'|'.$e, dr_secret()), 'exp'=>$e, 'school'=>$sk === 'deland' ? 'DeLand 2' : 'Sanford']); exit;
}
$pin = strtoupper(trim($input['pin'] ?? ''));
$pins = get_pins();
if (strpos($pin, 'DRP1.') === 0){ $dsk = dr_pass_ok($pin); if (!$dsk) fail('The sign-in ran out. Scan the poster and type the director code again.', 401); $pins[$pin] = 'director-'.$dsk; }
if (!$pin || !isset($pins[$pin])) fail('That PIN isn\'t right. Double-check with Mrs. Bear.', 401);
$role = $pins[$pin];
$action = $input['action'] ?? '';
$TEACHER_SCHOOL = ['teacher-sanford' => 'Sanford', 'teacher-deland' => 'DeLand 2'];
$isOwner = ($role === 'owner'); /* the owner PIN acts for whichever school the request names (Owner Talk, 11/25/26) */
$isDir = isset($ROLE_SCHOOL[$role]) || $isOwner;
$isTeacher = (strpos($role, 'teacher') === 0);
$isParent = (strpos($role, 'parent') === 0);
if ($isParent && !in_array(($input['action'] ?? ''), ['bios_public', 'sop_public', 'pp_list', 'pp_get', 'pp_orient_sign', 'pp_orient_start', 'pp_auto', 'pp_ev_list', 'pp_ev_claim', 'pp_doc_send', 'pp_req_list', 'pp_vpkb_send'], true) && strpos((string)($input['action'] ?? ''), 'mc_') !== 0) fail('Files are only available with a director PIN.', 403);
if (!$isDir && !$isTeacher && !$isParent) fail('Files are only available with a director PIN.', 403);
$PARENT_SCHOOL = ['parent-sanford' => 'Sanford', 'parent-deland' => 'DeLand 2'];
$school = $isDir ? ($isOwner ? trim($input['school'] ?? '') : $ROLE_SCHOOL[$role]) : (isset($TEACHER_SCHOOL[$role]) ? $TEACHER_SCHOOL[$role] : (isset($PARENT_SCHOOL[$role]) ? $PARENT_SCHOOL[$role] : trim($input['school'] ?? '')));
if (!in_array($school, $SCHOOLS, true)) fail('Pick your school first.');

if ($action === 'whoami'){ echo json_encode(['role'=>$isDir ? 'director' : 'teacher', 'school'=>$school]); exit; }
/* ---- My saved signature (12/8/26, Mrs. Bear): a director saves her signature once and reuses it on any director signature box (my-sig.js).
   Owner door + DeLand 2 director door = Mrs. Bear. Sanford director door = the Sanford director. Kept in the vault, never in GitHub. ---- */
if ($action === 'mysig_get' || $action === 'mysig_save'){
  if (!$isDir) fail('Only directors have a saved signature.', 403);
  $sigSan = ($role === 'director-sanford');
  $who = $sigSan ? 'Sanford director' : 'Mrs. Bear';
  $sd = school_dir($sigSan ? 'Sanford' : 'DeLand 2'); if (!$sd) fail('Storage is not ready.', 500);
  $sf = $sd.'/director-signature.json';
  if ($action === 'mysig_get'){ $v = jread($sf, []); echo json_encode(['who'=>$who, 'png'=>(string)($v['png'] ?? ''), 'at'=>(string)($v['at'] ?? '')]); exit; }
  $png = (string)($input['png'] ?? '');
  if (strlen($png) > 400000 || !preg_match('#^data:image/png;base64,[A-Za-z0-9+/=]+$#', $png)) fail('That signature could not be saved. Clear the box and sign again.');
  jwrite($sf, ['png'=>$png, 'at'=>date('c'), 'by'=>$role]);
  echo json_encode(['ok'=>true, 'who'=>$who]); exit;
}
/* ---- Medication Administration Log (12/11/26, Mrs. Bear, both schools): behind the DCF-C (children's files) poster code and the director portal.
   Directors see every medicine order and every dose (with staff + parent signatures) for the last 12 months, and can enter an order from the parent's
   signed form (active right away). Same Airtable tables the classroom / Rooms board / Bear Line use. ---- */
if ($action === 'ml_list' || $action === 'ml_add' || $action === 'ml_stop' || $action === 'ml_details' || $action === 'ml_supply'){
  if (!$isDir) fail('Directors only.', 403);
  require_once __DIR__.'/med-supply.inc.php';
  $sv = function($v){ return is_array($v) ? (string)($v['name'] ?? '') : (string)$v; };
  $cl = function($s, $n){ return mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string)$s))), 0, $n); };
  $fl = function($s){ $p = preg_split('/\s+/', trim((string)$s)); if (!$p || $p[0] === '') return ''; $f = mb_convert_case(mb_substr($p[0], 0, 30), MB_CASE_TITLE); return count($p) > 1 ? $f.' '.mb_strtoupper(mb_substr(end($p), 0, 1)).'.' : $f; };
  $tz = new DateTime('now', new DateTimeZone('America/New_York')); $today = $tz->format('Y-m-d');
  $rc = at_request('GET', ['Room Children'], ['maxRecords'=>300, 'filterByFormula'=>"AND({School}='".$school."',{Status}='Active')"]); $kids = [];
  foreach (($rc['records'] ?? []) as $r){ $c = trim((string)($r['fields']['Child'] ?? '')); if ($c !== '') $kids[$fl($c)] = (string)($r['fields']['Room'] ?? ''); }
  /* the top of the official Kid City form (child full name, DOB, parents, phones, strength, prescriber...). Kept as JSON in Form Details. */
  $det = function($x) use ($cl){ $x = is_array($x) ? $x : []; $o = [];
    foreach (['full'=>60,'dob'=>10,'room'=>40,'parents'=>90,'work'=>30,'home'=>30,'strength'=>60,'dosage'=>90,'exp'=>10,'prescriber'=>90,'side'=>120,'ins'=>140,'ins2'=>120,'end'=>30,'sig'=>60,'up'=>20] as $k => $n){ $v = $cl($x[$k] ?? '', $n); if ($v !== '') $o[$k] = $v; }
    if (!empty($x['paper'])) $o['paper'] = true; return $o; };
  if ($action === 'ml_details'){
    $id = (string)($input['id'] ?? ''); if (!preg_match('/^rec[A-Za-z0-9]{14}$/', $id)) fail('Bad request');
    $r = at_request('GET', ['Medication Orders', $id]); if ($sv($r['fields']['School'] ?? '') !== $school) fail('Not found', 404);
    $u = at_request('PATCH', ['Medication Orders', $id], null, ['fields'=>['Form Details'=>json_encode($det($input['details'] ?? []))], 'typecast'=>true]); if (empty($u['id'])) fail('Did not save.', 502);
    echo json_encode(['ok'=>true]); exit;
  }
  if ($action === 'ml_supply'){ /* 12/17/26: director counts what is left (after a refill or a recount). "after" = the count is after today's dose. */
    $id = (string)($input['id'] ?? ''); if (!preg_match('/^rec[A-Za-z0-9]{14}$/', $id)) fail('Bad request');
    $r = at_request('GET', ['Medication Orders', $id]); if ($sv($r['fields']['School'] ?? '') !== $school) fail('Not found', 404);
    $n = $input['count'] ?? ''; $unit = $cl($input['unit'] ?? '', 20);
    if ($n === '' || $n === null){ $u = at_request('PATCH', ['Medication Orders', $id], null, ['fields'=>['Supply Count'=>null, 'Supply As Of'=>null]]); if (empty($u['id'])) fail('Did not save.', 502); echo json_encode(['ok'=>true]); exit; }
    if (!is_numeric($n) || $n < 0 || $n > 9999) fail('Type how many are left (a number).');
    $asof = !empty($input['after']) ? $today : (new DateTime('yesterday', new DateTimeZone('America/New_York')))->format('Y-m-d');
    $u = at_request('PATCH', ['Medication Orders', $id], null, ['fields'=>['Supply Count'=>(float)$n, 'Supply As Of'=>$asof, 'Supply Unit'=>($unit !== '' ? $unit : 'tablets')], 'typecast'=>true]); if (empty($u['id'])) fail('Did not save.', 502);
    echo json_encode(['ok'=>true]); exit;
  }
  if ($action === 'ml_stop'){
    $id = (string)($input['id'] ?? ''); if (!preg_match('/^rec[A-Za-z0-9]{14}$/', $id)) fail('Bad request');
    $r = at_request('GET', ['Medication Orders', $id]); if ($sv($r['fields']['School'] ?? '') !== $school) fail('Not found', 404);
    $u = at_request('PATCH', ['Medication Orders', $id], null, ['fields'=>['Status'=>'Stopped'], 'typecast'=>true]); if (empty($u['id'])) fail('Did not save.', 502);
    echo json_encode(['ok'=>true]); exit;
  }
  if ($action === 'ml_add'){
    $c = $fl($input['child'] ?? ''); if ($c === '' || !isset($kids[$c])) fail('Pick the child from the list.');
    $med = $cl($input['med'] ?? '', 100); $dose = $cl($input['dose'] ?? '', 80); $how = $cl($input['how'] ?? '', 80); $times = $cl($input['times'] ?? '', 120); $reason = $cl($input['reason'] ?? '', 120); $notes = $cl($input['notes'] ?? '', 400); $auth = $cl($input['auth'] ?? '', 80); $who = $cl($input['name'] ?? '', 60);
    if ($med === '' || $dose === '' || $times === '') fail('Type the medicine, the dose and when it is given (for example 11:30 AM daily).');
    if ($auth === '' || empty($input['form'])) fail('The parent must sign the medication form first. Type who signed it and tick that the form is on file.');
    if ($who === '') fail('Type your name.');
    $sd = (string)($input['start'] ?? '') ?: $today; $ed = (string)($input['end'] ?? '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sd) || ($ed !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ed))) fail('Check the dates.');
    $f = ['Order ID'=>($school === 'Sanford' ? 'S' : 'D').'-MED-'.date('ymdHis').rand(10, 99), 'School'=>$school, 'Child'=>$c, 'Room'=>$kids[$c], 'Medication'=>$med, 'Dose'=>$dose, 'How Given'=>$how, 'Times'=>$times, 'Reason'=>$reason, 'Notes'=>$notes, 'Start Date'=>$sd, 'Parent Authorized By'=>$auth, 'Form On File'=>true, 'Status'=>'Active', 'Entered By'=>$who, 'Approved By'=>$who, 'Approved At'=>$tz->format('n/j/Y g:i A')];
    if ($ed !== '') $f['End Date'] = $ed;
    $dd = $det($input['details'] ?? []); if ($dd) $f['Form Details'] = json_encode($dd);
    $res = at_request('POST', ['Medication Orders'], null, ['records'=>[['fields'=>$f]], 'typecast'=>true]); if (empty($res['records'][0]['id'])) fail('Did not save. Try again.', 502);
    echo json_encode(['ok'=>true]); exit;
  }
  $since = date('Y-m-d', strtotime('-366 days'));
  $mo = at_request('GET', ['Medication Orders'], ['maxRecords'=>500, 'filterByFormula'=>"{School}='".$school."'", 'sort[0][field]'=>'Start Date', 'sort[0][direction]'=>'desc']); $O = [];
  foreach (($mo['records'] ?? []) as $r){ $f = $r['fields'] ?? []; $O[] = ['id'=>$r['id'], 'oid'=>(string)($f['Order ID'] ?? ''), 'child'=>(string)($f['Child'] ?? ''), 'room'=>(string)($f['Room'] ?? ''), 'med'=>(string)($f['Medication'] ?? ''), 'dose'=>(string)($f['Dose'] ?? ''), 'how'=>(string)($f['How Given'] ?? ''), 'times'=>(string)($f['Times'] ?? ''), 'reason'=>(string)($f['Reason'] ?? ''), 'notes'=>(string)($f['Notes'] ?? ''), 'start'=>(string)($f['Start Date'] ?? ''), 'end'=>(string)($f['End Date'] ?? ''), 'auth'=>(string)($f['Parent Authorized By'] ?? ''), 'status'=>$sv($f['Status'] ?? ''), 'by'=>(string)($f['Entered By'] ?? ''), 'details'=>(json_decode((string)($f['Form Details'] ?? ''), true) ?: (object)[]), 'supply'=>($sv($f['Status'] ?? '') === 'Active' ? med_supply($f, $school) : null)]; }
  $md = at_request('GET', ['Medication Doses'], ['maxRecords'=>1000, 'filterByFormula'=>"AND({School}='".$school."',IS_AFTER({Date},'".$since."'))", 'sort[0][field]'=>'Date', 'sort[0][direction]'=>'desc']);
  $D = []; $pages = 0;
  while (true){ foreach (($md['records'] ?? []) as $r){ $f = $r['fields'] ?? []; $D[] = ['oid'=>(string)($f['Order'] ?? ''), 'child'=>(string)($f['Child'] ?? ''), 'med'=>(string)($f['Medication'] ?? ''), 'dose'=>(string)($f['Dose Given'] ?? ''), 'date'=>(string)($f['Date'] ?? ''), 'time'=>(string)($f['Time'] ?? ''), 'by'=>(string)($f['Given By'] ?? ''), 'note'=>(string)($f['Note'] ?? ''), 'status'=>$sv($f['Status'] ?? ''), 'parent'=>(string)($f['Parent Name'] ?? ''), 'staffSig'=>(string)($f['Staff Signature'] ?? ''), 'parentSig'=>(string)($f['Parent Signature'] ?? '')]; }
    if (empty($md['offset']) || ++$pages > 5) break;
    $md = at_request('GET', ['Medication Doses'], ['maxRecords'=>1000, 'filterByFormula'=>"AND({School}='".$school."',IS_AFTER({Date},'".$since."'))", 'sort[0][field]'=>'Date', 'sort[0][direction]'=>'desc', 'offset'=>$md['offset']]); }
  $K = array_keys($kids); sort($K);
  echo json_encode(['ok'=>true, 'school'=>$school, 'today'=>$today, 'orders'=>$O, 'doses'=>$D, 'kids'=>$K]); exit;
}
/* ---- Parent document uploads (built 11/11/26). Parents send a document from the Parent Portal; it waits in a private holding area
   (hive-vault/<school>/uploads/) until a director checks it and files it in the child's Student File (or keeps it under Pending Enrollment). Never public. ---- */
$UP_TYPES = ['imm'=>'Immunization record (DH 680 / 681)', 'phys'=>'Physical exam (DH 3040)', 'pid'=>'Parent ID copy', 'allg'=>'Allergy / special needs care plan', 'face'=>'Child photo (face picture for the file)', 'dmed'=>'Medical statement / dietary request', 'medauth'=>'Medication authorization', 'elcpay'=>'ELC / School Readiness payment certificate', 'elc'=>'Other ELC / 4C paperwork', 'fr'=>'Free & reduced meal application', 'cust'=>'Custody / court papers', 'vpkcoe'=>'VPK Certificate of Eligibility', 'vpkapp'=>'VPK application', 'other'=>'Something else'];
function up_dir($school){ $d = school_dir($school); if (!$d) return null; $p = $d.'/uploads'; if (!is_dir($p)) @mkdir($p, 0750, true); return is_dir($p) ? $p : null; }
function up_all($school){ $d = up_dir($school); $o = []; if (!$d) return $o; foreach (glob($d.'/up*.json') ?: [] as $f){ $x = json_decode(file_get_contents($f), true); if (is_array($x) && !empty($x['id'])) $o[] = $x; } usort($o, function($a, $b){ return strcmp((string)$b['at'], (string)$a['at']); }); return $o; }
function up_find($school, $id){ $id = preg_replace('/[^a-z0-9]/', '', strtolower((string)$id)); if ($id === '') return [null, null]; $d = up_dir($school); if (!$d) return [null, null]; $f = $d.'/'.$id.'.json'; if (!is_file($f)) return [null, null]; $x = json_decode(file_get_contents($f), true); return is_array($x) ? [$x, $f] : [null, null]; }
function up_path($school, $x){ $d = up_dir($school); if (!empty($x['pend'])) return $d.'/pending/'.preg_replace('/[^a-z0-9-]/', '', (string)$x['pend']).'/'.basename((string)$x['file']); return $d.'/'.basename((string)$x['file']); }
function up_sniff($raw){ if (substr($raw, 0, 4) === "%PDF") return 'pdf'; if (substr($raw, 0, 3) === "\xFF\xD8\xFF") return 'jpg'; if (substr($raw, 0, 8) === "\x89PNG\r\n\x1a\n") return 'png'; return ''; }
/* Photo permission from the parents' signed packets: shared with pack-api.php (photo-perm.inc.php). */
function photo_perm_map($school){ static $memo = []; if (!isset($memo[$school])) $memo[$school] = photo_perm_map_dir(school_dir($school)); return $memo[$school]; }
function photo_perm($school, $id, $name){ return photo_perm_lookup(photo_perm_map($school), $id, $name); }
/* ---- Document requests (11/11/26): a director asks for a document for one child; the family sees it when they sign in, uploads it, the director files it and the notice goes away. ---- */
function rq_all($school){ $d = up_dir($school); $o = []; if (!$d) return $o; foreach (glob($d.'/rq*.json') ?: [] as $f){ $x = json_decode(file_get_contents($f), true); if (is_array($x) && !empty($x['id'])) $o[] = $x; } usort($o, function($a, $b){ return strcmp((string)$b['at'], (string)$a['at']); }); return $o; }
function rq_find($school, $id){ $id = preg_replace('/[^a-z0-9]/', '', strtolower((string)$id)); if ($id === '' || strpos($id, 'rq') !== 0) return [null, null]; $d = up_dir($school); if (!$d) return [null, null]; $f = $d.'/'.$id.'.json'; if (!is_file($f)) return [null, null]; $x = json_decode(file_get_contents($f), true); return is_array($x) ? [$x, $f] : [null, null]; }
function rq_close($school, $x, $to){ if (empty($x['reqId'])) return; list($q, $qf) = rq_find($school, $x['reqId']); if ($q && in_array($q['status'], ['open', 'received'], true)){ $q['status'] = $to; $q['on'] = gmdate('c'); jwrite($qf, $q); } }
function rq_label($x, $T){ return ($x['doc'] === 'other') ? (($x['other'] ?? '') ?: 'Something else') : ($T[$x['doc']] ?? $x['doc']); }
/* 2026-27 re-enrollment (Kid City USA packet signed on screen, My Child, director signing). Built 11/30/26. */
if (strpos($action, 're_') === 0 || strpos($action, 'mc_') === 0){ require __DIR__.'/reenroll.inc.php'; exit; }
/* 2026-27 staff re-employment + new-hire packet (Kid City USA employee packet signed on screen). Built 12/2/26. */
if (strpos($action, 'sp_') === 0 || strpos($action, 'spd_') === 0){ require __DIR__.'/staffpkt.inc.php'; exit; }
/* Staff Sign-In Codes + add a sub or new staff to Bear Line (directors only). Built 12/10/26. */
if (strpos($action, 'stc_') === 0){ require __DIR__.'/staffcodes.inc.php'; exit; }
if ($action === 'pp_req_list'){
if (!$isParent) fail('Families only.', 403);
/* PRIVACY FIX 12/1/26 (Mrs. Bear): the Parent Portal PIN is shared by every family, so it must NEVER list any child's needs.
   Document requests now show ONLY inside My Child, after the parent types their own Bear Line PIN (reenroll.inc.php re_todo, kind 'req'). */
echo json_encode(['requests'=>[]]); exit;
}
if ($action === 'pp_doc_send'){
if (!$isParent) fail('Only families can send documents here.', 403);
$parent = pp_txt($input['parent'] ?? '', 80); $child = pp_txt($input['child'] ?? '', 80); $key = (string)($input['doc'] ?? ''); $other = pp_txt($input['other'] ?? '', 80);
$rq = null; $rqf = null; if (!empty($input['req'])){ list($rq, $rqf) = rq_find($school, $input['req']); if (!$rq || ($rq['status'] ?? '') !== 'open') fail('That request was already answered. Thank you!'); $child = $rq['childName']; $key = $rq['doc']; $other = (string)($rq['other'] ?? ''); }
if ($parent === '') fail('Please type your name.'); if ($child === '') fail("Please type your child's name."); if (!isset($UP_TYPES[$key])) fail('Pick which document you are sending.');
if ($key === 'other' && $other === '') fail('Please type what the document is.');
$raw = base64_decode($input['b64'] ?? '', true); if ($raw === false || strlen($raw) < 100) fail('Please choose a file or take a photo first.');
if (strlen($raw) > 10 * 1024 * 1024) fail('That file is too large (10 MB max). Take the picture again or send a smaller PDF.');
$ext = up_sniff($raw); if ($ext === '') fail('Please send a photo (JPG or PNG) or a PDF.');
$d = up_dir($school); if (!$d) fail('The server could not save this. Please tell the office.', 500);
$ip = md5(($_SERVER['REMOTE_ADDR'] ?? '').'hive'); $recent = 0; foreach (up_all($school) as $q){ if (($q['ip'] ?? '') === $ip && ($q['status'] ?? '') === 'new' && strtotime((string)$q['at']) > time() - 3600) $recent++; }
if ($recent >= 15) fail('That is a lot of files at once. Please wait a little while and try again, or bring them to the office.', 429);
$id = 'up'.substr(md5(uniqid('', true)), 0, 10);
if (file_put_contents($d.'/'.$id.'.'.$ext, $raw) === false) fail('Could not save the file', 500);
$rec = ['id'=>$id, 'at'=>gmdate('c'), 'parent'=>$parent, 'child'=>$child, 'doc'=>$key, 'other'=>($key === 'other' ? $other : ''), 'file'=>$id.'.'.$ext, 'ext'=>$ext, 'size'=>strlen($raw), 'orig'=>clean_name($input['name'] ?? ''), 'status'=>'new', 'ip'=>$ip];
if ($rq){ $rec['reqId'] = $rq['id']; $rec['childId'] = $rq['childId']; }
jwrite($d.'/'.$id.'.json', $rec);
if ($rq){ $rq['status'] = 'received'; $rq['upId'] = $id; $rq['rcvd'] = gmdate('c'); jwrite($rqf, $rq); }
hive_notify($school, 'Parent document waiting: '.short_child($child), ['A parent sent a document through the Parent Portal: '.$UP_TYPES[$key].($key === 'other' ? ' ('.$other.')' : '').' for '.short_child($child).'.', 'Open Parent Uploads in the director portal to check it and file it.']);
echo json_encode(['ok'=>true]); exit;
}
/* ---- Director Uploads (Mrs. Bear, 12/3/26): ONE place in the Director Portal where a director uploads any document for a CHILD, a STAFF
   member or the SCHOOL, picking what it is from a list (for example VPK certificates, the VPK long and short forms). It waits in a private queue
   (hive-vault/<school>/director-uploads/, never public, never Airtable, never GitHub) until Mrs. Bear (or Claude, when she asks) files it
   and marks it done. No more email or Slack for documents. ---- */
$DU_TYPES = [
 'child' => ['vpkcoe'=>'VPK Certificate of Eligibility', 'vpklong'=>'VPK application, long form', 'vpkshort'=>'VPK application, short form', 'elccert'=>'ELC (School Readiness) certificate',
   'imm'=>'Immunization record (DH 680 / 681)', 'phys'=>'Physical exam (DH 3040)', 'bc'=>'Birth certificate', 'pid'=>'Parent ID copy', 'custody'=>'Custody / court order',
   'allg'=>'Allergy / special needs care plan', 'iep'=>'IEP / 504 / therapy paperwork', 'enroll'=>'Enrollment packet page', 'incident'=>'Incident / accident report', 'medauth'=>'Medication authorization', 'other'=>'Something else (type it)'],
 'staff' => ['bg'=>'Background screening / clearinghouse', 'train'=>'Training certificate (DCF 45 hrs, in-service)', 'cpr'=>'CPR / First Aid card', 'diploma'=>'Diploma / transcript / CDA',
   'id'=>'ID / driver license copy', 'i9'=>'I-9 / W-4 / direct deposit', 'app'=>'Application / resume', 'eval'=>'Evaluation / write-up', 'other'=>'Something else (type it)'],
 'school' => ['vpkcontract'=>'VPK contract / provider agreement', 'vpkatt'=>'VPK attendance / roster', 'elc'=>'ELC paperwork', 'dcf'=>'DCF inspection / license', 'fire'=>'Fire / health inspection',
   'food'=>'Food program paperwork', 'ins'=>'Insurance', 'drill'=>'Fire / emergency drill log', 'receipt'=>'Receipt / invoice', 'other'=>'Something else (type it)'],
];
function du_dir($school){ $d = school_dir($school); if (!$d) return null; $p = $d.'/director-uploads'; if (!is_dir($p)) @mkdir($p, 0750, true); return is_dir($p) ? $p : null; }
function du_find($school, $id){ $id = preg_replace('/[^a-z0-9]/', '', strtolower((string)$id)); if ($id === '' || strpos($id, 'du') !== 0) return [null, null]; $d = du_dir($school); if (!$d) return [null, null]; $f = $d.'/'.$id.'.json'; if (!is_file($f)) return [null, null]; $x = json_decode(file_get_contents($f), true); return is_array($x) ? [$x, $f] : [null, null]; }
 /* ---------- VPK monthly forms (12/3/26, both schools): the director checks what the parent signed at the Bear Line and files it ---------- */
 if (strpos($action, 'vpk_') === 0){
  if (!$isDir) fail('Only a director can use VPK Forms.', 403);
  require_once __DIR__.'/vpk.inc.php';
  $month = (string)($input['month'] ?? '');
  if ($action === 'vpk_list'){
    if (!preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $month)) fail('Pick a month.');
    $o = [];
    foreach (vpk_kids($school) as $k){ $r = vpk_month_ok($month) ? vpk_rec($school, $month, $k['pid']) : null; unset($k['keys']); $k['rec'] = vpk_pub_rec($r); $k['recDays'] = $r['days'] ?? []; $k['history'] = $r['history'] ?? []; $o[] = $k; }
    usort($o, function($a, $b){ return strcmp($a['name'], $b['name']); });
    echo json_encode(['school'=>$school, 'month'=>$month, 'start'=>VPK_START, 'open'=>vpk_month_ok($month), 'kids'=>$o, 'provider'=>vpk_provider_default($school)]); exit;
  }
  $pid = (string)($input['pid'] ?? ''); $kid = null; foreach (vpk_kids($school) as $k) if ($k['pid'] === $pid) $kid = $k;
  if ($action === 'vpk_kid_save'){   // the details printed on the forms
    if (!$kid && empty($input['manual'])) fail('That child is not on the VPK list.');
    if (!$kid){ $p = find_person($school, 'student', $pid); if (!$p) fail('Pick the child from the list.'); }
    $d = vpk_dir($school); $reg = jread($d.'/registry.json', ['kids'=>[]]); $r = (array)($reg['kids'][$pid] ?? []);
    foreach (['full'=>80, 'fullLong'=>80, 'dob'=>10, 'cls'=>30, 'provider'=>80, 'aka'=>80] as $f => $n) if (isset($input[$f])) $r[$f] = pp_txt($input[$f], $n);
    if (!empty($r['dob']) && !preg_match('#^\d{2}/\d{2}/\d{4}$#', $r['dob'])) fail('Birth date must look like 05/18/2022.');
    if (!$kid){ $r['manual'] = 1; $r['name'] = $p['name']; }
    if (isset($input['off'])) $r['off'] = !empty($input['off']);
    $reg['kids'][$pid] = $r; jwrite($d.'/registry.json', $reg); echo json_encode(['ok'=>true]); exit;
  }
  if (!$kid) fail('That child is not on the VPK list.', 404);
  if ($action === 'vpk_short'){   // the short form the next line goes on (the latest filed one, else the uploaded scan)
    if (!$kid['short']) fail('No short form on file for this child yet. Upload it in Director Uploads (Child, VPK application, short form).', 404);
    $f = school_dir($school).'/'.$kid['short']['file']; if (!is_file($f)) fail('The short form file is missing.', 404);
    echo json_encode(['b64'=>base64_encode(file_get_contents($f)), 'ext'=>$kid['short']['ext'], 'src'=>$kid['short']['src']]); exit;
  }
  if (!vpk_month_ok($month)) fail('VPK forms in the system start with '.vpk_month_name(VPK_START).'.');
  $rf = vpk_rec_file($school, $month, $pid); $rec = jread($rf, null);
  if ($action === 'vpk_rec'){ if (!$rec) fail('Not signed yet.', 404); echo json_encode(['rec'=>$rec]); exit; }
  $who = pp_txt($input['by'] ?? '', 60); if ($who === '') fail('Type your name first.');
  if ($action === 'vpk_reopen'){   // send it back so the parent can sign again (wrong days, wrong signature)
    if (!$rec) fail('Not signed yet.');
    if (($rec['status'] ?? '') === 'filed') fail('This month is already filed. Ask Mrs. Bear.');
    $rec['status'] = 'reopened'; $rec['history'][] = ['at'=>gmdate('c'), 'by'=>$who, 'what'=>'Sent back to the parent to sign again'.(($n = pp_txt($input['note'] ?? '', 200)) !== '' ? ': '.$n : '')];
    jwrite($rf, $rec); echo json_encode(['ok'=>true]); exit;
  }
  if ($action === 'vpk_file'){   // director checked it: save the long form + updated short form
    if (!$rec || ($rec['status'] ?? '') !== 'signed') fail('There is no signed form waiting for this month.');
    $long = base64_decode((string)($input['long'] ?? ''), true); $short = base64_decode((string)($input['short'] ?? ''), true);
    foreach ([$long, $short] as $b) if ($b === false || substr($b, 0, 4) !== '%PDF' || strlen($b) < 500 || strlen($b) > 12 * 1024 * 1024) fail('The forms did not come through. Try again.');
    $mn = vpk_month_name($month); $nm = vpk_short_name($kid['name']);
    // 1) Monthly Reporting -> ELC (same folders the Reporting page shows)
    $rd = school_dir($school).'/'.$month.'/elc'; if (!is_dir($rd)) @mkdir($rd, 0750, true);
    $put = function($dir, $name, $raw){ $p = $dir.'/'.$name.'.pdf'; if (is_file($p)) $p = $dir.'/'.$name.' (v'.date('mdHi').').pdf'; return file_put_contents($p, $raw) !== false ? basename($p) : ''; };
    $rl = $put($rd, clean_name('VPK Long Form - '.$nm.' - '.$mn), $long); $rs = $put($rd, clean_name('VPK Short Form - '.$nm.' - through '.$mn), $short);
    if ($rl === '' || $rs === '') fail('Could not save in Monthly Reporting.', 500);
    // 2) the child's Student File
    $pd = pdir($school, 'student', $pid); $mf = $pd.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]); $pg = 1; foreach ((array)$meta['files'] as $f0) if (($f0['doc'] ?? '') === 'vpkatt') $pg++;
    foreach (['long'=>$long, 'short'=>$short] as $kk => $raw){ $fn = date('Ymd-His').'_vpkatt_p'.($pg++).'_'.$month.'-'.$kk.'-form.pdf'; file_put_contents($pd.'/'.$fn, $raw); $meta['files'][] = ['doc'=>'vpkatt', 'name'=>$fn, 'at'=>gmdate('c'), 'size'=>strlen($raw), 'by'=>$who, 'src'=>'VPK Forms '.$month]; }
    jwrite($mf, $meta); drive_cache_clear($school);
    // 3) the updated short form is the one next month's line goes on
    $sd = vpk_dir($school, 'short'); $sb = preg_replace('/[^A-Za-z0-9]/', '', $pid);
    foreach (['pdf', 'jpg', 'png'] as $e) if (is_file($sd.'/'.$sb.'.'.$e)) @rename($sd.'/'.$sb.'.'.$e, $sd.'/'.$sb.'.before-'.$month.'-'.date('YmdHis').'.'.$e);
    file_put_contents($sd.'/'.$sb.'.pdf', $short);
    $rec['status'] = 'filed'; $rec['filed'] = ['by'=>$who, 'at'=>gmdate('c'), 'reporting'=>[$rl, $rs]];
    $rec['history'][] = ['at'=>gmdate('c'), 'by'=>$who, 'what'=>'Checked and filed in '.$kid['name'].'\'s Student File and Monthly Reporting (ELC, '.$mn.')'];
    jwrite($rf, $rec);
    echo json_encode(['ok'=>true, 'reporting'=>[$rl, $rs]]); exit;
  }
  fail('Unknown VPK action.');
 }
if (strpos($action, 'du_') === 0){
 if (!$isDir) fail('Only a director can use Director Uploads.', 403);
 if ($action === 'du_meta'){
  $kids = []; $r = roster($school, 'student'); foreach ((array)$r as $p) $kids[] = ['id'=>$p['id'], 'name'=>$p['name']];
  $stf = []; $r2 = roster($school, 'staff'); foreach ((array)$r2 as $p) $stf[] = ['id'=>$p['id'], 'name'=>$p['name']];
  echo json_encode(['school'=>$school, 'kids'=>$kids, 'staff'=>$stf, 'types'=>$DU_TYPES]); exit;
 }
 /* where each upload type goes in the person's folder (Student / Staff File checklist item) */
 $DU_MAP = ['child'=>['vpkcoe'=>'vpkcoe','vpklong'=>'vpkapp','vpkshort'=>'vpkapp','elccert'=>'elcpay','imm'=>'imm','phys'=>'phys','bc'=>'bc','pid'=>'pid','custody'=>'cust','allg'=>'allg','iep'=>'iep','enroll'=>'reg','incident'=>'incp','medauth'=>'medauth','other'=>'odoc'],
            'staff'=>['bg'=>'bg','train'=>'ce','cpr'=>'cpr','diploma'=>'edu','id'=>'dl','i9'=>'tax','app'=>'app','eval'=>'rev','other'=>'sodoc']];
 /* file one library item into the person's folder: a COPY goes to the folder, the library keeps the original, and the history says who/when/where */
 $du_file_into = function(&$x, $xf, $who) use ($school, $DEFS, $DU_MAP){
  $kind = $x['kind']; $pk = $kind === 'child' ? 'student' : 'staff'; $dk = $DU_MAP[$kind][$x['doc']] ?? ''; if ($dk === '' || !isset($DEFS[$pk][$dk])) return 'This document has no folder spot.';
  if (!in_array($x['ext'], ['pdf','jpg','png'], true)) return 'Only PDFs and photos can go in the folder. It stays here in the library.';
  $p = find_person($school, $pk, (string)$x['personId']); if (!$p) return 'That person is not on the roster any more.';
  $src = du_dir($school).'/'.basename((string)$x['file']); if (!is_file($src)) return 'The file is missing.';
  $pd = pdir($school, $pk, (string)$x['personId']); $mf = $pd.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]);
  $pg = 1; foreach ((array)$meta['files'] as $f0){ if (($f0['doc'] ?? '') === $dk) $pg++; }
  $fname = date('Ymd-His').'_'.$dk.'_p'.$pg.'_director-upload.'.$x['ext'];
  if (!@copy($src, $pd.'/'.$fname)) return 'Could not save it in the folder.';
  $meta['files'][] = ['doc'=>$dk, 'name'=>$fname, 'at'=>gmdate('c'), 'size'=>(int)$x['size'], 'by'=>$who, 'src'=>'Director Uploads '.$x['id']];
  if (!empty($x['exp']) && !empty($DEFS[$pk][$dk][1])){ if (!is_array($meta['docs'])) $meta['docs'] = []; $meta['docs'][$dk] = array_merge((array)($meta['docs'][$dk] ?? []), ['exp'=>$x['exp']]); }
  jwrite($mf, $meta); drive_cache_clear($school);
  $x['status'] = 'filed'; $x['filed'] = ['to'=>$p['name'], 'folder'=>($kind === 'child' ? 'Student File' : 'Staff File'), 'item'=>$DEFS[$pk][$dk][0], 'at'=>gmdate('c'), 'by'=>$who];
  $x['history'][] = ['at'=>gmdate('c'), 'by'=>$who, 'what'=>'Filed in '.$p['name'].'\'s '.$x['filed']['folder'].' under "'.$DEFS[$pk][$dk][0].'"'];
  jwrite($xf, $x); return '';
 };
 if ($action === 'du_add'){
  $kind = (string)($input['kind'] ?? ''); if (!isset($DU_TYPES[$kind])) fail('Pick Child, Staff or School.');
  $doc = (string)($input['doc'] ?? ''); if (!isset($DU_TYPES[$kind][$doc])) fail('Pick what the document is.');
  $other = pp_txt($input['other'] ?? '', 80); if ($doc === 'other' && $other === '') fail('Type what the document is.');
  $note = pp_txt($input['note'] ?? '', 300); $who = pp_txt($input['by'] ?? '', 60); if ($who === '') fail('Type your name.');
  $exp = (string)($input['exp'] ?? ''); if ($exp !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp)) fail('That expiration date is not a real date.');
  $pid = ''; $pname = '';
  if ($kind !== 'school'){ $pid = (string)($input['personId'] ?? ''); $p = find_person($school, $kind === 'child' ? 'student' : 'staff', $pid); if (!$p) fail($kind === 'child' ? 'Pick the child from the list.' : 'Pick the staff member from the list.'); $pname = $p['name']; }
  $raw = base64_decode((string)($input['b64'] ?? ''), true); if ($raw === false || $raw === '') fail('The file did not come through. Try again.');
  if (strlen($raw) > 15 * 1024 * 1024) fail('That file is too big (15 MB max). Scan at a lower setting or split it.');
  $ext = up_sniff($raw); $nm = clean_name((string)($input['name'] ?? 'document'));
  if ($ext === ''){ $e2 = strtolower(pathinfo($nm, PATHINFO_EXTENSION)); if (in_array($e2, ['doc','docx','xls','xlsx','heic','webp'], true)) $ext = $e2; }
  if ($ext === '') fail('Please send a PDF, photo (JPG/PNG), Word or Excel file.');
  $d = du_dir($school); if (!$d) fail('Could not save.', 500);
  $id = 'du'.substr(md5(uniqid('', true)), 0, 12);
  if (file_put_contents($d.'/'.$id.'.'.$ext, $raw, LOCK_EX) === false) fail('Could not save the file.', 500);
  $rec = ['id'=>$id, 'at'=>gmdate('c'), 'kind'=>$kind, 'personId'=>$pid, 'person'=>$pname, 'doc'=>$doc, 'label'=>($doc === 'other' ? $other : $DU_TYPES[$kind][$doc]), 'note'=>$note, 'by'=>$who, 'exp'=>$exp,
          'name'=>$nm, 'file'=>$id.'.'.$ext, 'ext'=>$ext, 'size'=>strlen($raw), 'status'=>'library', 'history'=>[['at'=>gmdate('c'), 'by'=>$who, 'what'=>'Uploaded']]];
  $xf = $d.'/'.$id.'.json'; jwrite($xf, $rec);
  /* child: straight into the child's folder (the director's upload is the approval). staff: only when the director said yes. school: stays in the library. */
  $msg = '';
  if ($kind === 'child' || ($kind === 'staff' && !empty($input['fileNow']))) $msg = $du_file_into($rec, $xf, $who);
  echo json_encode(['ok'=>true, 'id'=>$id, 'filed'=>$rec['filed'] ?? null, 'note'=>$msg]); exit;
 }
 if ($action === 'du_list'){
  $d = du_dir($school); $o = [];
  foreach (glob(($d ?: '/nonexistent').'/du*.json') ?: [] as $f){ $x = json_decode(file_get_contents($f), true); if (!is_array($x)) continue; $o[] = $x; }
  usort($o, function($a, $b){ return strcmp((string)$b['at'], (string)$a['at']); });
  echo json_encode(['school'=>$school, 'items'=>$o]); exit;
 }
 list($x, $xf) = du_find($school, $input['id'] ?? ''); if (!$x) fail('That upload was not found.', 404);
 if ($action === 'du_file'){ $f = du_dir($school).'/'.basename((string)$x['file']); if (!is_file($f)) fail('The file is missing.', 404); echo json_encode(['b64'=>base64_encode(file_get_contents($f)), 'ext'=>$x['ext'], 'name'=>$x['name']]); exit; }
 if ($action === 'du_fileto'){   // a staff (or older child) item that is still only in the library: put it in the folder now
  if (($x['status'] ?? '') === 'filed') fail('That one is already in the folder.');
  if ($x['kind'] === 'school') fail('School documents stay in the library.');
  $who = pp_txt($input['by'] ?? '', 60); if ($who === '') fail('Type your name first.');
  $m = $du_file_into($x, $xf, $who); if ($m !== '') fail($m);
  echo json_encode(['ok'=>true, 'filed'=>$x['filed']]); exit;
 }
 fail('Unknown action.');
}
if (strpos($action, 'up_') === 0){
if (!$isDir) fail('Only a director can review uploads.', 403);
if ($action === 'up_list'){
$o = []; foreach (up_all($school) as $x){ $o[] = ['id'=>$x['id'], 'at'=>$x['at'], 'parent'=>$x['parent'], 'child'=>$x['child'], 'doc'=>$x['doc'], 'label'=>($x['doc'] === 'other' ? ($x['other'] ?: 'Something else') : ($UP_TYPES[$x['doc']] ?? $x['doc'])), 'ext'=>$x['ext'], 'status'=>$x['status'], 'note'=>$x['note'] ?? '', 'filedTo'=>$x['filedTo'] ?? '', 'filedDoc'=>$x['filedDoc'] ?? '', 'pendName'=>$x['pendName'] ?? '', 'by'=>$x['by'] ?? '', 'on'=>$x['on'] ?? '']; }
echo json_encode(['school'=>$school, 'items'=>$o]); exit;
}
if ($action === 'up_req_list'){
$o = []; foreach (rq_all($school) as $x){ if (!in_array($x['status'], ['open', 'received'], true)) continue; $o[] = ['id'=>$x['id'], 'at'=>$x['at'], 'childName'=>$x['childName'], 'label'=>rq_label($x, $UP_TYPES), 'note'=>$x['note'] ?? '', 'status'=>$x['status']]; }
echo json_encode(['requests'=>$o]); exit;
}
if ($action === 'up_req_create'){
$cid = (string)($input['childId'] ?? ''); $dk = (string)($input['doc'] ?? ''); $other = pp_txt($input['other'] ?? '', 80); $note = pp_txt($input['note'] ?? '', 200);
if (!isset($UP_TYPES[$dk])) fail('Pick which document you need.'); if ($dk === 'other' && $other === '') fail('Type what the document is called.');
$p = find_person($school, 'student', $cid); if (!$p) fail('Pick the child from the list.');
foreach (rq_all($school) as $q){ if ($q['status'] === 'open' && (string)$q['childId'] === $cid && $q['doc'] === $dk && ($q['other'] ?? '') === ($dk === 'other' ? $other : '')) fail('That request is already waiting for the family.'); }
$d = up_dir($school); if (!$d) fail('Could not save.', 500);
$id = 'rq'.substr(md5(uniqid('', true)), 0, 10);
jwrite($d.'/'.$id.'.json', ['id'=>$id, 'at'=>gmdate('c'), 'childId'=>$cid, 'childName'=>$p['name'], 'doc'=>$dk, 'other'=>($dk === 'other' ? $other : ''), 'note'=>$note, 'status'=>'open']);
echo json_encode(['ok'=>true, 'id'=>$id]); exit;
}
if ($action === 'up_req_cancel'){
list($q, $qf) = rq_find($school, $input['id'] ?? ''); if (!$q) fail('That request was not found.', 404);
$q['status'] = 'cancelled'; $q['on'] = gmdate('c'); jwrite($qf, $q); echo json_encode(['ok'=>true]); exit;
}
if ($action === 'up_children'){
$r = roster($school, 'student'); if ($r === null) fail('Could not read the roster right now. Try again in a minute.', 502);
$kids = []; foreach ($r as $p){ $kids[] = ['id'=>$p['id'], 'name'=>$p['name'], 'sub'=>$p['sub']]; }
$docs = []; foreach ($DEFS['student'] as $k => $df){ $docs[] = ['key'=>$k, 'label'=>$df[0], 'exp'=>$df[1]]; } $docs[] = ['key'=>'face', 'label'=>'Child photo (face picture for the file)', 'exp'=>false];
echo json_encode(['kids'=>$kids, 'docs'=>$docs]); exit;
}
list($x, $xf) = up_find($school, $input['id'] ?? '');
if (!$x) fail('That upload was not found.', 404);
if ($action === 'up_file'){ $f = up_path($school, $x); if (!is_file($f)) fail('The file is missing.', 404); echo json_encode(['b64'=>base64_encode(file_get_contents($f)), 'ext'=>$x['ext']]); exit; }
if ($action === 'up_approve'){
if (!in_array($x['status'], ['new', 'pending'], true)) fail('That upload was already handled.');
$src = up_path($school, $x); if (!is_file($src)) fail('The file is missing.', 404);
$mode = (string)($input['mode'] ?? 'child');
if ($mode === 'pending'){
$nm = pp_txt($input['name'] ?? '', 80); if ($nm === '') fail("Type the child's name for the Pending Enrollment folder.");
$slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($nm)), '-'); if ($slug === '') fail('That name does not work as a folder name.');
$dest = up_dir($school).'/pending/'.$slug; if (!is_dir($dest) && !@mkdir($dest, 0750, true)) fail('Could not create the folder', 500);
if ($x['status'] === 'new'){ if (!@rename($src, $dest.'/'.basename($x['file']))) fail('Could not move the file', 500); }
elseif (($x['pend'] ?? '') !== $slug){ if (!@rename($src, $dest.'/'.basename($x['file']))) fail('Could not move the file', 500); }
$x['status'] = 'pending'; $x['pend'] = $slug; $x['pendName'] = $nm; $x['by'] = 'Director'; $x['on'] = gmdate('c'); jwrite($xf, $x); rq_close($school, $x, 'done');
echo json_encode(['ok'=>true]); exit;
}
$cid = (string)($input['childId'] ?? ''); $dk = (string)($input['docKey'] ?? '');
if ($dk === 'face'){
$p = find_person($school, 'student', $cid); if (!$p) fail('Pick the child from the list.');
$raw = file_get_contents($src); if (up_sniff($raw) !== 'jpg') fail('A child photo must be a JPG picture. Send it back and ask for a new photo.');
$pd = pdir($school, 'student', $cid); if (file_put_contents($pd.'/face.jpg', $raw) === false) fail('Could not save the photo', 500);
drive_cache_clear($school); @unlink($src);
$x['status'] = 'filed'; $x['filedTo'] = $p['name']; $x['filedDoc'] = 'Child photo'; $x['by'] = 'Director'; $x['on'] = gmdate('c'); unset($x['pend']); jwrite($xf, $x); rq_close($school, $x, 'done');
echo json_encode(['ok'=>true, 'filedTo'=>$p['name']]); exit;
}
if (!isset($DEFS['student'][$dk])) fail('Pick which document this is.');
$p = find_person($school, 'student', $cid); if (!$p) fail('Pick the child from the list.');
$exp = (string)($input['exp'] ?? ''); if ($exp !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp)) fail('That expiration date is not a real date');
$raw = file_get_contents($src); $ext = up_sniff($raw); if ($ext === '') fail('This file type cannot be filed.');
$pd = pdir($school, 'student', $cid); $mf = $pd.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]);
$pg = 1; foreach ($meta['files'] as $f0){ if (($f0['doc'] ?? '') === $dk) $pg++; }
$fname = date('Ymd-His').'_'.$dk.'_p'.$pg.'_parent-upload.'.$ext;
if (file_put_contents($pd.'/'.$fname, $raw) === false) fail('Could not save the file', 500);
$meta['files'][] = ['doc'=>$dk, 'name'=>$fname, 'at'=>gmdate('c'), 'size'=>strlen($raw)];
if (!is_array($meta['docs'])) $meta['docs'] = [];
if ($exp !== '') $meta['docs'][$dk] = array_merge((array)($meta['docs'][$dk] ?? []), ['exp'=>$exp]);
jwrite($mf, $meta); drive_cache_clear($school);
@unlink($src);
$x['status'] = 'filed'; $x['filedTo'] = $p['name']; $x['filedDoc'] = $DEFS['student'][$dk][0]; $x['by'] = 'Director'; $x['on'] = gmdate('c'); unset($x['pend']); jwrite($xf, $x); rq_close($school, $x, 'done');
echo json_encode(['ok'=>true, 'filedTo'=>$p['name']]); exit;
}
if ($action === 'up_reject'){
if (!in_array($x['status'], ['new', 'pending'], true)) fail('That upload was already handled.');
$src = up_path($school, $x); $rd = up_dir($school).'/_removed'; if (!is_dir($rd)) @mkdir($rd, 0750, true);
if (is_file($src)) @rename($src, $rd.'/'.basename($x['file']));
$x['status'] = 'rejected'; $x['note'] = pp_txt($input['note'] ?? '', 300); $x['by'] = 'Director'; $x['on'] = gmdate('c'); unset($x['pend']); jwrite($xf, $x);
if (!empty($x['reqId'])){ list($q, $qf) = rq_find($school, $x['reqId']); if ($q && $q['status'] === 'received'){ $q['status'] = 'open'; $q['note'] = trim(($q['note'] ?? '').' (The last one could not be used. Please send it again.)'); jwrite($qf, $q); } }
echo json_encode(['ok'=>true]); exit;
}
fail('Unknown action.');
}
/* ---- Parent portal content: menu, newsletter, lesson plans, flyers, message board.
   Parents, teachers and directors can READ. Only directors (and the owner through a director door) can change anything. ---- */
function pp_dir($school){ $d = school_dir($school); if (!$d) return null; $p = $d.'/parent'; if (!is_dir($p)) @mkdir($p, 0750, true); return is_dir($p) ? $p : null; }
function pp_txt($v, $max){ $v = strip_tags((string)$v); $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v); return mb_substr(trim($v), 0, $max); }
function pp_status_list($school){
$d = pp_dir($school); $it = $d ? jread($d.'/items.json', []) : []; $out = [];
$months = [date('Y-m')]; if ((int)date('j') >= 25) $months[] = date('Y-m', strtotime('first day of next month'));
foreach ([['menu', 'menu'], ['newsletter', 'newsletter']] as $k){
foreach ($months as $m){ $have = false; foreach ($it as $x){ if (($x['kind'] ?? '') === $k[0] && ($x['month'] ?? '') === $m) $have = true; }
$out[] = ['kind'=>$k[0], 'label'=>$k[1], 'month'=>$m, 'monthName'=>date('F', strtotime($m.'-01')), 'ok'=>$have]; }
}
return $out;
}
/* ---- Child photos on the Rooms / Attendance Board (12/17/26 Mrs. Bear, both schools). For every active child, the first picture found:
   1) the cubby photo in the child's Student File (face.jpg), 2) a child photo the parent sent through Parent Uploads,
   3) the child photo from the parent's online registration packet, 4) the photo in the 2026-27 re-enrollment packet.
   rbf_list = small pictures for the board (cached in <school>/face-thumbs), rbf_get = the full picture for one child (cubby label). Read only. ---- */
if ($action === 'rbf_list' || $action === 'rbf_get' || $action === 'rbf_set'){
if (!$isDir && !$isTeacher) fail('Sign in to the board first.', 403);
$rbk = function($n){ $n = strtolower(trim(preg_replace('/\(.*?\)/', ' ', (string)$n))); $n = trim(preg_replace('/[^a-z ]+/', ' ', $n)); $p = array_values(array_filter(preg_split('/\s+/', $n), 'strlen')); if (!$p) return ''; return $p[0].(count($p) > 1 ? '-'.substr(end($p), 0, 1) : ''); };
$isImg = function($f){ if (!is_file($f) || filesize($f) < 200) return ''; $h = (string)file_get_contents($f, false, null, 0, 8); if (substr($h, 0, 3) === "\xFF\xD8\xFF") return 'jpeg'; if ($h === "\x89PNG\r\n\x1a\n") return 'png'; return ''; };
$sd = school_dir($school); if (!$sd) fail('Could not open storage.', 500);
$kids = roster($school, 'student'); if ($kids === null) fail('Could not read the roster right now.', 502);
/* parent-sent photos, newest first, by child id and by first-name + last-initial */
$byId = []; $byName = [];
foreach (up_all($school) as $x){
  if (($x['doc'] ?? '') !== 'face' || ($x['status'] ?? '') === 'rejected') continue;
  $f = up_path($school, $x); if (!$isImg($f)) continue;
  if (!empty($x['childId']) && !isset($byId[$x['childId']])) $byId[$x['childId']] = [$f, 'parent'];
  $k = $rbk($x['child'] ?? ''); if ($k !== '' && !isset($byName[$k])) $byName[$k] = [$f, 'parent'];
}
$ed = $sd.'/enroll';
if (is_dir($ed)) foreach (en_list_all($school) as $en){ $id0 = basename((string)($en['id'] ?? '')); $f = $ed.'/'.$id0.'-child.jpg'; if ($id0 === '' || !$isImg($f)) continue;
  $k = $rbk(($en['child']['first'] ?? '').' '.($en['child']['last'] ?? '')); if ($k !== '' && !isset($byName[$k])) $byName[$k] = [$f, 'registration']; }
$kd = $sd.'/reenroll/kids';
if (is_dir($kd)) foreach (glob($kd.'/*-photo.jpg') ?: [] as $f){ if (!$isImg($f)) continue; $key = substr(basename($f), 0, -10);
  $k = $key; if (strpos($key, 'n-') === 0){ $st = jread($kd.'/'.$key.'.json', []); $k = $rbk($st['data']['cname'] ?? ''); }
  if ($k !== '' && !isset($byName[$k])) $byName[$k] = [$f, 're-enrollment']; }
$src = function($p) use ($school, $byId, $byName, $rbk, $isImg){
  $fp = pdir($school, 'student', $p['id']).'/face.jpg'; if ($isImg($fp)) return [$fp, 'file'];
  if (isset($byId[$p['id']])) return $byId[$p['id']];
  $k = $rbk($p['name']); return $byName[$k] ?? null;
};
if ($action === 'rbf_set'){ /* a teacher or director takes the child's picture right on the board: it becomes the cubby photo in the Student File */
  $id = (string)($input['id'] ?? ''); $p = null; foreach ($kids as $p0){ if ($p0['id'] === $id) $p = $p0; } if (!$p || strpos($id, 'recTEST') === 0) fail('That child is not on the roster.', 404);
  if (photo_perm($school, $id, $p['name']) === 'no') fail('Photo permission: NOT allowed. The parent said no photos for '.$p['name'].' on the signed packet.', 403);
  $raw = base64_decode((string)($input['b64'] ?? ''), true);
  if ($raw === false || strlen($raw) < 200 || strlen($raw) > 2 * 1024 * 1024 || substr($raw, 0, 3) !== "\xFF\xD8\xFF") fail('That picture did not come through. Take it again.');
  $d = pdir($school, 'student', $id); $f = $d.'/face.jpg';
  if (is_file($f)){ $rd = $d.'/_removed'; if (!is_dir($rd)) @mkdir($rd, 0750, true); @rename($f, $rd.'/'.date('Ymd-His').'_face.jpg'); }
  if (file_put_contents($f, $raw) === false) fail('Could not save the picture', 500);
  $action = 'rbf_list';
}
if ($action === 'rbf_get'){
  $id = (string)($input['id'] ?? ''); $p = null; foreach ($kids as $p0){ if ($p0['id'] === $id) $p = $p0; } if (!$p) fail('That child is not on the roster.', 404);
  $s = $src($p); if (!$s) fail('No picture yet for '.$p['name'].'.', 404);
  $v = person_view($school, 'student', $p['id'], $p);
  echo json_encode(['id'=>$id, 'name'=>$p['name'], 'from'=>$s[1], 'photoOk'=>!empty($v['photoOk']), 'perm'=>$v['photoPerm'] ?? '', 'src'=>'data:image/'.$isImg($s[0]).';base64,'.base64_encode(file_get_contents($s[0]))]); exit;
}
$td = $sd.'/face-thumbs'; if (!is_dir($td)) @mkdir($td, 0750, true);
$gd = function_exists('imagecreatefromstring') && function_exists('imagecopyresampled');
$out = []; $n = 0; $noPh = [];
foreach ($kids as $p){
  if (strpos($p['id'], 'recTEST') === 0) continue;
  $pm = photo_perm($school, $p['id'], $p['name']); if ($pm === 'no') $noPh[] = $p['id'];
  $s = $src($p); if (!$s) continue;
  $sig = md5($s[0].'|'.filemtime($s[0]).'|'.filesize($s[0])); $tf = $td.'/'.$p['id'].'-'.substr($sig, 0, 12).'.jpg';
  if (!is_file($tf)){
    foreach (glob($td.'/'.$p['id'].'-*.jpg') ?: [] as $old) @unlink($old);
    $raw = file_get_contents($s[0]); $ok = false;
    if ($gd && ++$n <= 80){ $im = @imagecreatefromstring($raw);
      if ($im){
        if ($isImg($s[0]) === 'jpeg' && function_exists('exif_read_data')){ $ex = @exif_read_data($s[0]); $o = (int)($ex['Orientation'] ?? 1); if ($o === 3) $im = imagerotate($im, 180, 0); elseif ($o === 6) $im = imagerotate($im, -90, 0); elseif ($o === 8) $im = imagerotate($im, 90, 0); }
        $w = imagesx($im); $h = imagesy($im); $c = min($w, $h); $T = 160; $t = imagecreatetruecolor($T, $T); imagefill($t, 0, 0, imagecolorallocate($t, 255, 255, 255));
        imagecopyresampled($t, $im, 0, 0, (int)(($w - $c) / 2), (int)(($h - $c) / 4), $T, $T, $c, $c);
        $ok = imagejpeg($t, $tf, 78); imagedestroy($t); imagedestroy($im); }
    }
    if (!$ok){ if ($isImg($s[0]) === 'jpeg' && strlen($raw) < 600000) @file_put_contents($tf, $raw); else continue; }
  }
  if (is_file($tf)) $out[$p['id']] = ['src'=>'data:image/jpeg;base64,'.base64_encode(file_get_contents($tf)), 'from'=>$s[1]];
}
echo json_encode(['school'=>$school, 'faces'=>(object)$out, 'noPhoto'=>$noPh]); exit;
}
if ($action === 'rn_list' || $action === 'rn_set'){
$d = school_dir($school); if (!$d) fail('Could not open storage.', 500); $nf = $d.'/room-notes.json'; $n = jread($nf, []);
if ($action === 'rn_set'){
if (!$isDir) fail('Only an owner or director can post staff notes.', 403);
$room = trim((string)($input['room'] ?? 'ALL')); if ($room === '' || strlen($room) > 60) fail('Pick a room');
$txt = mb_substr(trim(strip_tags((string)($input['text'] ?? ''))), 0, 300); $until = $input['until'] ?? '';
if ($until !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $until)) fail('That date is not a real date');
if ($txt === '') unset($n[$room]); else $n[$room] = ['text'=>$txt, 'by'=>mb_substr(trim(strip_tags((string)($input['by'] ?? 'Director'))), 0, 40), 'at'=>gmdate('c'), 'until'=>$until];
jwrite($nf, $n);
}
$today = date('Y-m-d'); foreach ($n as $k => $v){ if (!empty($v['until']) && $v['until'] < $today) unset($n[$k]); }
echo json_encode(['notes'=>(object)$n]); exit;
}
/* ---- System check (directors): is every connection working? ---- */
if ($action === 'sys_check' || $action === 'sys_test_mail'){
if (!$isDir) fail('Directors only.', 403);
if ($action === 'sys_test_mail'){ $ok = hive_notify($school, 'Test notification', ['This is a test from the System Check page. If you can read this, Bear’s Den email alerts reach this inbox.']); echo json_encode(['sent'=>$ok, 'to'=>($school === 'Sanford' ? 'sanfordoffice.1320@gmail.com' : 'delandoffice.238@gmail.com')]); exit; }
$sd = school_dir($school); $out = [];
$out[] = ['k'=>'Private vault (where signed packets are kept)', 'ok'=>(bool)($sd && is_writable($sd)), 'note'=>($sd ? 'Writable' : 'Cannot write')];
$pins = get_pins(); $out[] = ['k'=>'PIN list (Airtable Portal Access)', 'ok'=>count($pins) > 0, 'note'=>count($pins).' PINs loaded'];
$rs = roster($school, 'staff'); $rc = roster($school, 'student');
$out[] = ['k'=>'Staff list (Airtable Staff Roster)', 'ok'=>$rs !== null, 'note'=>($rs !== null ? count($rs).' active staff' : 'Could not read')];
$out[] = ['k'=>'Child roster (Airtable Room Children)', 'ok'=>$rc !== null, 'note'=>($rc !== null ? count($rc).' active children' : 'Could not read')];
$en = en_list_all($school); $nhs = nh_list_all($school); $pdx = pp_dir($school); $oo = $pdx ? jread($pdx.'/orientation.json', []) : [];
$out[] = ['k'=>'New enrollments waiting', 'ok'=>true, 'note'=>count(array_filter($en, function($x){ return ($x['status'] ?? '') === 'new'; })).' waiting, '.count($en).' total'];
$out[] = ['k'=>'New hires', 'ok'=>true, 'note'=>count(array_filter($nhs, function($x){ return ($x['status'] ?? 'new') === 'new'; })).' active, '.count($nhs).' total'];
$out[] = ['k'=>'Parent orientation', 'ok'=>true, 'note'=>count(array_filter($oo, function($x){ return !empty($x['signed']); })).' signed, '.count(array_filter($oo, function($x){ return empty($x['signed']); })).' in progress'];
$lg = $sd ? jread($sd.'/notify-log.json', []) : []; $last = $lg ? end($lg) : null;
$out[] = ['k'=>'Email alerts to the school office', 'ok'=>function_exists('mail') && (!$last || !empty($last['sent'])), 'note'=>($last ? 'Last: '.$last['subject'].' ('.($last['sent'] ? 'sent' : 'FAILED').' '.substr($last['at'], 0, 10).')' : 'None sent yet. Use the test button.')];
echo json_encode(['school'=>$school, 'checks'=>$out]); exit;
}
/* ---- New hires (directors only) ---- */
if (strpos($action, 'nh_') === 0){
if (!$isDir) fail('Only a director can see New Hires.', 403);
$nd = nh_dir($school); if (!$nd) fail('Could not open storage.', 500);
if ($action === 'nh_list'){ $o = []; foreach (nh_list_all($school) as $h){ $o[] = ['id'=>$h['id'], 'name'=>$h['name'], 'role'=>$h['role'], 'status'=>$h['status'] ?? 'new', 'at'=>$h['at'], 'updated'=>$h['updated'] ?? $h['at'], 'start'=>$h['start'] ?? '', 'train'=>nh_train_done($h), 'trainTotal'=>count($NH_TRAIN), 'final'=>!empty($h['final']), 'packet'=>!empty($h['packet']), 'packetAt'=>$h['packet']['at'] ?? '']; } echo json_encode(['items'=>$o]); exit; }
$id = preg_replace('/[^a-z0-9]/', '', strtolower((string)($input['id'] ?? ''))); $hf = $nd.'/'.$id.'.json';
if (strpos($id, 'nh') !== 0 || !is_file($hf)) fail('That new hire was not found.', 404);
$h = jread($hf, []);
if ($action === 'nh_get'){ unset($h['token']); echo json_encode(['hire'=>$h]); exit; }
if ($action === 'nh_sigs'){ echo json_encode(['sigs'=>(object)jread($nd.'/'.$id.'-sigs.json', [])]); exit; }
if ($action === 'nh_final'){
$pdf = base64_decode((string)($input['pdf'] ?? ''), true); if ($pdf === false || substr($pdf, 0, 4) !== '%PDF' || strlen($pdf) < 20000) fail('The signed packet did not come through. Please try again.');
if (strlen($pdf) > 14 * 1024 * 1024) fail('The packet is too large.');
file_put_contents($nd.'/'.$id.'-final.pdf', $pdf); $h['final'] = ['at'=>gmdate('c'), 'by'=>mb_substr(trim(strip_tags((string)($input['by'] ?? 'Director'))), 0, 60)]; if (($h['status'] ?? '') === 'new') $h['status'] = 'reviewed'; jwrite($hf, $h); echo json_encode(['ok'=>true]); exit;
}
if ($action === 'nh_pdf'){ $f = $nd.'/'.$id.'-packet.pdf'; if (!empty($input['final']) && is_file($nd.'/'.$id.'-final.pdf')) $f = $nd.'/'.$id.'-final.pdf'; if (!is_file($f)) fail('No packet PDF yet.', 404); echo json_encode(['b64'=>base64_encode(file_get_contents($f))]); exit; }
if ($action === 'nh_archive'){ $h['status'] = !empty($input['undo']) ? 'new' : 'archived'; jwrite($hf, $h); echo json_encode(['ok'=>true]); exit; }
if ($action === 'nh_reviewed'){ $h['status'] = 'reviewed'; jwrite($hf, $h); echo json_encode(['ok'=>true]); exit; }
if ($action === 'nh_bl'){
if (empty($h['staffRec'])) fail('Add them to Staff Files first.');
if (!empty($h['bearline']['ok'])) { echo json_encode(['ok'=>true, 'bearline'=>$h['bearline']]); exit; }
$shortNm = trim(preg_replace('/[^A-Za-z\' -]/', '', (string)($input['short'] ?? ''))); if ($shortNm !== '') $h['blName'] = $shortNm;
$bj = bl_post($school, ['action'=>'hive_add_staff', 'name'=>($h['blName'] ?? $h['name']), 'role'=>(($h['role'] ?? '') === 'Director' ? 'Director' : 'Staff')]);
$h['bearline'] = !empty($bj['ok']) ? ['ok'=>true, 'at'=>gmdate('c'), 'name'=>$bj['name'] ?? '', 'pin'=>$bj['pin'] ?? ''] : ['ok'=>false, 'at'=>gmdate('c'), 'error'=>($bj['message'] ?? ($bj['error'] ?? 'failed'))];
jwrite($hf, $h); echo json_encode(['ok'=>!empty($h['bearline']['ok']), 'bearline'=>$h['bearline']]); exit;
}
if ($action === 'nh_add'){
if (!empty($h['staffRec'])) fail('Already added to Staff Files.');
$rl = $input['role'] ?? 'Teacher'; if (!in_array($rl, ['Teacher', 'Director', 'Support'], true)) fail('Pick a role');
$name = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9 .\'-]/', '', $h['name'])));
if (strlen($name) < 3 || strpos($name, ' ') === false) fail('The name needs a first and last name.');
foreach (roster($school, 'staff') ?: [] as $p){ if (strcasecmp($p['name'], $name) === 0) fail($name.' is already on the staff list.'); }
$hrs = (float)($input['hours'] ?? 0); if ($hrs < 0 || $hrs > 80) $hrs = 0;
$rf0 = ['Name'=>$name, 'School'=>$school, 'Role'=>$rl, 'Active'=>true]; if ($hrs > 0) $rf0['Weekly Scheduled Hours'] = $hrs;
$res = at_request('POST', ['Staff Roster'], null, ['fields'=>$rf0]);
if (!isset($res['id'])) fail('Could not add them: '.($res['error']['message'] ?? 'the roster did not accept it').'.', 502);
roster_cache_clear($school); $pd = pdir($school, 'staff', $res['id']); $pf2 = $nd.'/'.$id.'-packet.pdf'; if (is_file($nd.'/'.$id.'-final.pdf')) $pf2 = $nd.'/'.$id.'-final.pdf'; $filed = false;
if (is_file($pf2) && $pd){ $fn2 = date('Ymd-His').'_new-hire-packet_'.$id.'.pdf'; if (@copy($pf2, $pd.'/'.$fn2)){ $mf = $pd.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]); if (!is_array($meta['files'])) $meta['files'] = [];
$keys = ['app', 'priv', 'can', 'coc', 'emg', 'hns']; if (in_array(($h['role'] ?? ''), ['New hire', 'Existing staff'], true)) $keys[] = 'ref';
foreach ($keys as $dk){ $meta['files'][] = ['doc'=>$dk, 'name'=>$fn2, 'at'=>gmdate('c'), 'size'=>filesize($pf2)]; } jwrite($mf, $meta); $filed = true; } }
$h['status'] = 'added'; $h['staffRec'] = $res['id']; $h['addedAt'] = gmdate('c'); $h['hours'] = $hrs;
$shortNm = trim(preg_replace('/[^A-Za-z\' -]/', '', (string)($input['short'] ?? ''))); $h['blName'] = ($shortNm !== '') ? $shortNm : $name;
$bj = bl_post($school, ['action'=>'hive_add_staff', 'name'=>$h['blName'], 'role'=>($rl === 'Director' ? 'Director' : 'Staff')]);
$h['bearline'] = !empty($bj['ok']) ? ['ok'=>true, 'at'=>gmdate('c'), 'name'=>$bj['name'] ?? '', 'pin'=>$bj['pin'] ?? ''] : ['ok'=>false, 'at'=>gmdate('c'), 'error'=>($bj['message'] ?? ($bj['error'] ?? 'failed'))];
jwrite($hf, $h); echo json_encode(['ok'=>true, 'name'=>$name, 'filed'=>$filed, 'bearline'=>$h['bearline']]); exit;
}
fail('Unknown request.');
}
/* ---- Enrollment inbox (directors only): packets from the Welcome portal ---- */
function en_dir($school){ $d = school_dir($school); if (!$d) return null; $p = $d.'/enroll'; if (!is_dir($p)) @mkdir($p, 0750, true); return is_dir($p) ? $p : null; }
function en_list_all($school){ $d = en_dir($school); $o = []; if (!$d) return $o; foreach (glob($d.'/en*.json') ?: [] as $f){ $x = json_decode(file_get_contents($f), true); if (is_array($x)) $o[] = $x; } usort($o, function($a, $b){ return strcmp($b['at'] ?? '', $a['at'] ?? ''); }); return $o; }
if (strpos($action, 'en_') === 0){
if (!$isDir) fail('Only a director can use Enrollment.', 403);
$d = en_dir($school); if (!$d) fail('Could not open the enrollment storage.', 500);
if ($action === 'en_list'){ $o = []; foreach (en_list_all($school) as $x){ $o[] = ['id'=>$x['id'], 'at'=>$x['at'], 'status'=>$x['status'], 'name'=>($x['child']['first'] ?? '').' '.($x['child']['last'] ?? ''), 'dob'=>$x['child']['dob'] ?? '', 'parent'=>$x['parents'][0]['name'] ?? '', 'elc'=>($x['assist']['elc'] ?? ''), 'start'=>$x['plan']['start'] ?? '', 'steps'=>(object)($x['steps'] ?? []), 'filed'=>!empty($x['filed']), 'bl'=>!empty($x['bearline']['ok']), 'room'=>(string)($x['approvedRoom'] ?? '')]; } echo json_encode(['items'=>$o]); exit; }
$id = preg_replace('/[^a-z0-9]/', '', strtolower($input['id'] ?? '')); $pf = $d.'/'.$id.'.json';
if ($id === '' || !is_file($pf)) fail('That packet was not found.', 404);
$pk = jread($pf, []);
if ($action === 'en_get'){
$files = []; foreach (glob($d.'/'.$id.'-*') ?: [] as $f){ if (substr($f, -4) === '.pdf') continue; $files[basename($f)] = base64_encode(file_get_contents($f)); }
$ori = ['state'=>'none']; $pdo = pp_dir($school); $fn0 = strtolower($pk['child']['first'] ?? '');
foreach (($pdo ? jread($pdo.'/orientation.json', []) : []) as $ox){ $cf = strtolower(preg_split('/\s+/', trim($ox['child'] ?? ''))[0] ?? ''); if ($cf !== '' && $cf === $fn0){ if (!empty($ox['signed'])){ $ori = ['state'=>'signed', 'date'=>$ox['date'] ?? '', 'parent'=>$ox['parent'] ?? '']; break; } $ori = ['state'=>'started', 'done'=>(int)($ox['done'] ?? 0), 'total'=>(int)($ox['total'] ?? 9), 'parent'=>$ox['parent'] ?? '']; } }
echo json_encode(['packet'=>$pk, 'files'=>(object)$files, 'orient'=>$ori]); exit;
}
if ($action === 'en_pdf'){ $f = $d.'/'.$id.'-packet.pdf'; if (!is_file($f)) fail('No packet PDF.', 404); echo json_encode(['b64'=>base64_encode(file_get_contents($f))]); exit; }
if ($action === 'en_approve'){
if (($pk['status'] ?? '') === 'approved') fail('Already approved.');
$room = trim((string)($input['room'] ?? '')); if ($room === '') fail('Pick the room first.');
$c = $pk['child']; $fn = trim(preg_replace('/[^A-Za-z\'-]/', '', $c['first'])); $ln = trim(preg_replace('/[^A-Za-z]/', '', $c['last']));
if ($fn === '' || $ln === '') fail('The child name needs letters. Edit it on paper and add them in Rooms.');
$name = ucfirst($fn).' '.strtoupper(substr($ln, 0, 1)).'.';
foreach (roster($school, 'student') ?: [] as $p){ if (strcasecmp($p['name'], $name) === 0) fail($name.' is already on the roster. Add a different letter in Rooms or decline this packet.'); }
$sr = (($pk['assist']['elc'] ?? '') === 'yes');
$res = at_request('POST', ['Room Children'], null, ['fields'=>['Child'=>$name, 'School'=>$school, 'Room'=>$room, 'DOB'=>$c['dob'], 'Status'=>'Active', 'Order'=>99, 'SR (ELC)'=>$sr]]);
if (!isset($res['id'])) fail('Could not add the child: '.($res['error']['message'] ?? 'the roster did not accept it').'.', 502);
roster_cache_clear($school);
$pd = pdir($school, 'student', $res['id']);
if (!empty($pk['photos']['child']) && is_file($d.'/'.$id.'-child.jpg') && !empty($pk['photoRelease'])) @copy($d.'/'.$id.'-child.jpg', $pd.'/face.jpg');
$pf2 = $d.'/'.$id.'-packet.pdf';
if (is_file($pf2)){ $fn2 = date('Ymd-His').'_registration-packet_'.$id.'.pdf'; if (@copy($pf2, $pd.'/'.$fn2)){ $mf = $pd.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]); if (!is_array($meta['files'])) $meta['files'] = [];
foreach (['reg', 'med', 'em', 'special', 'nut', 'photo', 'foodp', 'fin', 'hb'] as $dk){ if ($dk === 'photo' && empty($pk['photoRelease']) && ($pk['data']['photo'] ?? '') !== 'no') continue; $meta['files'][] = ['doc'=>$dk, 'name'=>$fn2, 'at'=>gmdate('c'), 'size'=>filesize($pf2)]; }
jwrite($mf, $meta); $pk['filed'] = true; } }
$pk['status'] = 'approved'; $pk['approvedAt'] = gmdate('c'); $pk['approvedRoom'] = $room; $pk['childRec'] = $res['id']; $pk['childName'] = $name;
$pk['bearline'] = bl_summary(bl_post($school, bl_family_from_packet($pk, $room)));
jwrite($pf, $pk); ori_refile($school); echo json_encode(['ok'=>true, 'name'=>$name, 'recId'=>$res['id'], 'sr'=>$sr, 'bearline'=>$pk['bearline']]); exit;
}
if ($action === 'en_bl'){ if (($pk['status'] ?? '') !== 'approved') fail('Approve the packet first.'); $pk['bearline'] = bl_summary(bl_post($school, bl_family_from_packet($pk, $pk['approvedRoom'] ?? ''))); jwrite($pf, $pk); echo json_encode(['ok'=>!empty($pk['bearline']['ok']), 'bearline'=>$pk['bearline']]); exit; }
if ($action === 'en_decline'){ $pk['status'] = 'declined'; $pk['note'] = mb_substr(trim(strip_tags((string)($input['note'] ?? ''))), 0, 300); jwrite($pf, $pk); echo json_encode(['ok'=>true]); exit; }
if ($action === 'en_done'){ $k = preg_replace('/[^a-z]/', '', (string)($input['step'] ?? '')); if (!in_array($k, ['food', 'procare', 'welcome', 'cert', 'notary', 'id'], true)) fail('Unknown step'); $pk['steps'][$k] = !empty($input['on']); jwrite($pf, $pk); echo json_encode(['ok'=>true]); exit; }
fail('Unknown request.');
}
/* ---- VPK Winter Break sign-up (Mrs. Bear 12/2/26). VPK is closed Dec 21 - Jan 4; the preschool stays open (closed Dec 24, 25 and Jan 1).
   Parents (shared Parent Portal PIN) send a request: child name, "my child is in VPK", "VPK certificate on file", weeks. Nothing is echoed back
   and nothing is kept in the browser. The request waits in hive-vault/<school>/vpkbreak/ (Hostinger, never Airtable, never GitHub).
   The director approves it on vpk-break.html: a record is filed in the child's Student File (doc "vpkb") and, for VPK-only children,
   the charges are QUEUED (never posted) for the normal weekly billing run: $130 per break week, $26 for Mon Jan 4 alone.
   VPK Wraparound children already pay $130/wk, so they get no extra charge. Prices are never shown on the Parent Portal. ---- */
$VB_CHOICES = [
 'w1221' => ['label'=>'Week of Dec 21 (Mon 12/21 - Wed 12/23; closed Dec 24 and 25)', 'short'=>'Week of Dec 21', 'start'=>'2026-12-21', 'amount'=>130.00, 'bill'=>'2026-12-21'],
 'w1228' => ['label'=>'Week of Dec 28 (Mon 12/28 - Thu 12/31; closed Jan 1)', 'short'=>'Week of Dec 28', 'start'=>'2026-12-28', 'amount'=>130.00, 'bill'=>'2026-12-28'],
 'd0104' => ['label'=>'Monday, January 4', 'short'=>'Mon Jan 4', 'start'=>'2027-01-04', 'amount'=>26.00, 'bill'=>'2027-01-04'],
];
function vb_dir($school){ $d = school_dir($school); if (!$d) return null; $p = $d.'/vpkbreak'; if (!is_dir($p)) @mkdir($p, 0750, true); return is_dir($p) ? $p : null; }
function vb_all($school){ $d = vb_dir($school); $o = []; if (!$d) return $o; foreach (glob($d.'/vb*.json') ?: [] as $f){ $x = json_decode((string)file_get_contents($f), true); if (is_array($x) && !empty($x['id'])) $o[] = $x; } usort($o, function($a, $b){ return strcmp((string)$b['at'], (string)$a['at']); }); return $o; }
function vb_find($school, $id){ $id = preg_replace('/[^a-z0-9]/', '', strtolower((string)$id)); if ($id === '' || strpos($id, 'vb') !== 0) return [null, null]; $d = vb_dir($school); if (!$d) return [null, null]; $f = $d.'/'.$id.'.json'; if (!is_file($f)) return [null, null]; $x = json_decode((string)file_get_contents($f), true); return is_array($x) ? [$x, $f] : [null, null]; }
function vb_match($school, $typed){ /* match the typed child name to ONE active roster child (full name, or first name + last initial) */
  $t = strtolower(trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z\' -]/', ' ', (string)$typed)))); $w = explode(' ', $t); if (count($w) < 2) return null;
  $fl = $w[0].' '.substr(end($w), 0, 1); $full = []; $short = [];
  foreach (roster($school, 'student') ?: [] as $p){ if (strpos($p['id'], 'recTEST') === 0) continue; $n = strtolower(trim(preg_replace('/[^A-Za-z\' -]/', ' ', $p['name']))); $n = preg_replace('/\s+/', ' ', $n); $nw = explode(' ', $n);
    if ($n === $t) $full[] = $p; elseif ($nw[0].' '.substr(end($nw), 0, 1) === $fl) $short[] = $p; }
  if (count($full) === 1) return $full[0]; if (!$full && count($short) === 1) return $short[0]; return null; }
function vb_pdf_txt($s){ $s = @iconv('UTF-8', 'ASCII//TRANSLIT', (string)$s); return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string)$s); }
function vb_pdf($title, $lines){ /* one-page PDF, Helvetica, no libraries */
  $c = "BT /F2 18 Tf 54 740 Td (".vb_pdf_txt($title).") Tj ET\n"; $y = 708;
  foreach ($lines as $ln){ foreach (explode("\n", wordwrap((string)$ln, 90, "\n", true)) as $l){ $c .= "BT /F1 11 Tf 54 ".$y." Td (".vb_pdf_txt($l).") Tj ET\n"; $y -= 16; if ($y < 60) break 2; } $y -= 4; }
  $o = []; $o[] = "<< /Type /Catalog /Pages 2 0 R >>"; $o[] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
  $o[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>";
  $o[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>"; $o[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";
  $o[] = "<< /Length ".strlen($c)." >>\nstream\n".$c."endstream";
  $pdf = "%PDF-1.4\n"; $off = [];
  foreach ($o as $i => $b){ $off[] = strlen($pdf); $pdf .= ($i + 1)." 0 obj\n".$b."\nendobj\n"; }
  $x = strlen($pdf); $pdf .= "xref\n0 ".(count($o) + 1)."\n0000000000 65535 f \n"; foreach ($off as $f) $pdf .= sprintf("%010d 00000 n \n", $f);
  return $pdf."trailer\n<< /Size ".(count($o) + 1)." /Root 1 0 R >>\nstartxref\n".$x."\n%%EOF\n"; }
function vb_queue_f($school){ $d = vb_dir($school); return $d ? $d.'/charges-queue.json' : ''; }

if ($action === 'pp_vpkb_send'){
  if (!$isParent) fail('Please use the Parent Portal for this sign-up.', 403);
  $rf = sys_get_temp_dir().'/hive_vb_'.md5(($_SERVER['REMOTE_ADDR'] ?? 'x').date('YmdH')); $cnt = is_file($rf) ? (int)file_get_contents($rf) : 0;
  if ($cnt >= 12) fail('Too many sign-ups from this device. Please call the school office.', 429);
  $child = mb_substr(trim(strip_tags((string)($input['child'] ?? ''))), 0, 60);
  if (count(preg_split('/\s+/', $child)) < 2) fail('Please type your child\'s first AND last name.');
  if (empty($input['vpk'])) fail('Please confirm your child is in VPK. This sign-up is for VPK children only.');
  if (empty($input['cert'])) fail('Please confirm your child\'s VPK certificate is on file with us.');
  $today = date('Y-m-d'); $wk = [];
  foreach ((array)($input['weeks'] ?? []) as $k){ $k = (string)$k; if (!isset($VB_CHOICES[$k])) continue; if ($VB_CHOICES[$k]['start'] <= $today) fail('Sign-ups for '.$VB_CHOICES[$k]['short'].' are closed. Please call the school office.'); $wk[] = $k; }
  $wk = array_values(array_unique($wk)); if (!$wk) fail('Please pick at least one week.');
  $d = vb_dir($school); if (!$d) fail('Could not save right now. Please call the school office.', 500);
  file_put_contents($rf, $cnt + 1);
  $m = vb_match($school, $child); $id = 'vb'.date('ymdHis').substr(bin2hex(random_bytes(3)), 0, 5);
  jwrite($d.'/'.$id.'.json', ['id'=>$id, 'school'=>$school, 'typed'=>$child, 'childShort'=>short_child($child), 'childId'=>$m ? $m['id'] : '', 'childName'=>$m ? $m['name'] : '', 'room'=>$m ? $m['sub'] : '', 'weeks'=>$wk, 'vpk'=>true, 'cert'=>true, 'at'=>gmdate('c'), 'status'=>'new']);
  $wl = implode(', ', array_map(function($k) use ($VB_CHOICES){ return $VB_CHOICES[$k]['short']; }, $wk));
  if ($school === 'DeLand 2'){ /* standing rule 12/1/26: no DeLand 2 director notices while the director seat is open; route to Mrs. Bear (Owner alert) */
    at_request('POST', ['Portal Alerts'], null, ['records'=>[['fields'=>['Alert'=>'DeLand 2: new VPK winter break sign-up ('.short_child($child).', '.$wl.'). Approve it in the DeLand 2 Director Portal > VPK Winter Break.', 'School'=>'Owner', 'Status'=>'Open', 'Source'=>'VPK winter break', 'Link'=>'https://thepreschoolprofessional.net/hive/vpk-break.html', 'Created'=>date('Y-m-d')]]], 'typecast'=>true]);
  } else hive_notify($school, 'VPK winter break sign-up: '.short_child($child), ['A family signed up for the VPK winter break.', 'Child: '.short_child($child), 'Weeks: '.$wl, 'Approve or decline it in the Director Portal > VPK Winter Break.']);
  echo json_encode(['ok'=>true]); exit; /* nothing about the child is sent back: the portal PIN is shared */
}
if ($action === 'pp_list' || $action === 'pp_mark'){ /* 12/16/26 Payments to post in ProCare (payments.html): every payment taken in the Bear Line (online with Stripe, or money orders etc. in Bear's Den) that still has to be typed into ProCare, so both balances match. */
  if (!$isDir) fail('Only a director can see payments.', 403);
  if ($action === 'pp_mark'){ $by = mb_substr(trim(strip_tags((string)($input['by'] ?? ''))), 0, 50); if (mb_strlen($by) < 2) fail('Type your name at the top first.');
    $j = bl_stripe($school, ['action'=>'pay_mark', 'id'=>(string)($input['id'] ?? ''), 'by'=>$by, 'undo'=>!empty($input['undo'])]); if (empty($j['ok'])) fail('Could not save that. Please try again.', 502); echo json_encode(['ok'=>true]); exit; }
  $j = bl_stripe($school, ['action'=>'pay_list']); if (empty($j['ok'])) fail(($j['error'] ?? '') === 'unreachable' ? 'Could not reach the Bear Line right now. Try again in a minute.' : 'Online payments are not set up on the Bear Line yet.', 502);
  echo json_encode(['school'=>$school, 'rows'=>$j['rows'] ?? [], 'pending'=>$j['pending'] ?? [], 'autopay'=>$j['autopay'] ?? [], 'ready'=>!empty($j['ready']), 'test'=>!empty($j['test'])]); exit;
}
if (strpos($action, 'vb_') === 0){
  if (!$isDir) fail('Only a director can review VPK winter break sign-ups.', 403);
  if ($action === 'vb_list'){
    $L = vb_all($school); $q = jread(vb_queue_f($school), []); $kids = [];
    foreach (roster($school, 'student') ?: [] as $p){ if (strpos($p['id'], 'recTEST') === 0) continue; $kids[] = ['id'=>$p['id'], 'name'=>$p['name'], 'room'=>$p['sub']]; }
    $ch = []; foreach ($VB_CHOICES as $k => $c) $ch[] = ['key'=>$k, 'label'=>$c['label'], 'short'=>$c['short'], 'amount'=>$c['amount'], 'start'=>$c['start']];
    echo json_encode(['school'=>$school, 'list'=>$L, 'queue'=>$q, 'kids'=>$kids, 'choices'=>$ch]); exit;
  }
  if ($action === 'vb_decide'){
    list($x, $xf) = vb_find($school, $input['id'] ?? ''); if (!$x) fail('That sign-up was not found.');
    if (($x['status'] ?? '') !== 'new') fail('This sign-up was already '.($x['status'] ?? 'handled').'.');
    $by = mb_substr(trim(strip_tags((string)($input['by'] ?? ''))), 0, 50); if (strlen($by) < 2) fail('Type your name so the file shows who approved it.');
    $note = mb_substr(trim(strip_tags((string)($input['note'] ?? ''))), 0, 300);
    if (($input['decision'] ?? '') === 'decline'){ $x['status'] = 'declined'; $x['by'] = $by; $x['note'] = $note; $x['on'] = gmdate('c'); jwrite($xf, $x); echo json_encode(['ok'=>true]); exit; }
    if (($input['decision'] ?? '') !== 'approve') fail('Pick approve or decline.');
    $cid = (string)($input['childId'] ?? ''); $p = $cid !== '' ? find_person($school, 'student', $cid) : null; if (!$p || !empty($p['former'])) fail('Pick the child from the list first.');
    $plan = (string)($input['plan'] ?? ''); if (!in_array($plan, ['vpkonly', 'wrap'], true)) fail('Pick VPK only or VPK Wraparound.');
    $wk = []; foreach ((array)($input['weeks'] ?? $x['weeks']) as $k){ if (isset($VB_CHOICES[(string)$k])) $wk[] = (string)$k; } $wk = array_values(array_unique($wk)); if (!$wk) fail('Keep at least one week, or decline the sign-up.');
    $qf = vb_queue_f($school); $fh = fopen($qf.'.lock', 'c'); flock($fh, LOCK_EX); $q = jread($qf, []); $added = []; $skipped = [];
    if ($plan === 'vpkonly'){
      foreach ($wk as $k){ $dup = false; foreach ($q as $c0){ if (($c0['childId'] ?? '') === $p['id'] && ($c0['choice'] ?? '') === $k && ($c0['status'] ?? '') !== 'cancelled') $dup = true; }
        if ($dup){ $skipped[] = $VB_CHOICES[$k]['short']; continue; }
        $c = ['id'=>'vc'.substr(bin2hex(random_bytes(5)), 0, 10), 'signup'=>$x['id'], 'childId'=>$p['id'], 'child'=>short_child($p['name']), 'choice'=>$k, 'desc'=>'VPK Winter Break - '.$VB_CHOICES[$k]['short'], 'amount'=>$VB_CHOICES[$k]['amount'], 'billWeek'=>$VB_CHOICES[$k]['bill'], 'status'=>'queued', 'queuedAt'=>gmdate('c'), 'queuedBy'=>$by];
        $q[] = $c; $added[] = $c; }
      jwrite($qf, $q); }
    flock($fh, LOCK_UN); fclose($fh);
    $wl = array_map(function($k) use ($VB_CHOICES){ return $VB_CHOICES[$k]['label']; }, $wk);
    $lines = ['School: Kid City USA '.$school, 'Child: '.short_child($p['name']).($p['sub'] ? ' ('.$p['sub'].')' : ''), 'Signed up on the Parent Portal: '.date('M j, Y g:i A', strtotime($x['at'])), 'Parent confirmed: child is in VPK, and the VPK certificate is on file.', 'Weeks approved:'];
    foreach ($wl as $w) $lines[] = '   - '.$w;
    $lines[] = 'Plan: '.($plan === 'wrap' ? 'VPK Wraparound (regular weekly tuition covers these weeks, no extra charge)' : 'VPK only (break weeks added to the account at the normal weekly billing run)');
    $lines[] = 'Approved by: '.$by.' on '.date('M j, Y g:i A'); if ($note !== '') $lines[] = 'Note: '.$note;
    $pd = pdir($school, 'student', $p['id']); $fn = date('Ymd-His').'-'.substr($x['id'], -4).'_VPK-winter-break-signup-2026.pdf'; file_put_contents($pd.'/'.$fn, vb_pdf('VPK Winter Break Sign-Up (Dec 21, 2026 - Jan 4, 2027)', $lines));
    $mf = $pd.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]); if (!is_array($meta['files'] ?? null)) $meta['files'] = []; $meta['docs'] = (array)($meta['docs'] ?? []);
    $meta['files'][] = ['doc'=>'vpkb', 'name'=>$fn, 'at'=>gmdate('c'), 'size'=>filesize($pd.'/'.$fn)]; $cur = (array)($meta['docs']['vpkb'] ?? []); $cur['done'] = true; $cur['doneAt'] = gmdate('c'); $cur['by'] = $by; $meta['docs']['vpkb'] = $cur; jwrite($mf, $meta);
    $x['status'] = 'approved'; $x['by'] = $by; $x['note'] = $note; $x['on'] = gmdate('c'); $x['childId'] = $p['id']; $x['childName'] = $p['name']; $x['room'] = $p['sub']; $x['weeks'] = $wk; $x['plan'] = $plan; $x['filed'] = $fn; $x['charges'] = array_column($added, 'id'); jwrite($xf, $x);
    echo json_encode(['ok'=>true, 'filed'=>$fn, 'queued'=>count($added), 'skipped'=>$skipped]); exit;
  }
  if ($action === 'vb_charge'){ /* weekly billing marks a queued charge as billed (or a director cancels it). Never deletes. */
    $to = (string)($input['to'] ?? ''); if (!in_array($to, ['billed', 'cancelled', 'queued'], true)) fail('Bad status.');
    $by = mb_substr(trim(strip_tags((string)($input['by'] ?? ''))), 0, 50); if (strlen($by) < 2) fail('Type your name first.');
    $qf = vb_queue_f($school); $fh = fopen($qf.'.lock', 'c'); flock($fh, LOCK_EX); $q = jread($qf, []); $hit = false;
    foreach ($q as &$c){ if (($c['id'] ?? '') === (string)($input['id'] ?? '')){ $c['status'] = $to; $c[$to.'At'] = gmdate('c'); $c[$to.'By'] = $by; $hit = true; } } unset($c);
    if ($hit) jwrite($qf, $q); flock($fh, LOCK_UN); fclose($fh); if (!$hit) fail('Charge not found.');
    echo json_encode(['ok'=>true]); exit;
  }
  fail('Unknown request.');
}

if ($action === 'pp_orient_sign' || $action === 'pp_orient_start'){
if (!$isParent) fail('Only a parent signs the orientation.', 403);
$d = pp_dir($school); if (!$d) fail('Could not open the parent portal storage.', 500);
$w = ori_clean($input); $signed = ($action === 'pp_orient_sign');
if (strlen($w['parent']) < 3 || strlen($w['child']) < 2) fail('Please type your full name and your child\'s name.');
if (strlen(preg_replace('/\D/', '', $w['phone'])) < 7) fail('Please add your phone number.');
if ($w['email'] !== '' && strpos($w['email'], '@') === false) $w['email'] = '';
ori_upsert($d, $w, (int)($input['done'] ?? 0), (int)($input['total'] ?? 9), $signed, false);
$filed = ''; if ($signed){ $filed = ori_file($school, $w); if ($filed !== ''){ $o2 = jread($d.'/orientation.json', []); foreach ($o2 as $i2 => $x2){ if (strtolower(($x2['parent'] ?? '').'|'.($x2['child'] ?? '')) === strtolower($w['parent'].'|'.$w['child']) && !empty($x2['signed'])) $o2[$i2]['filed'] = true; } jwrite($d.'/orientation.json', $o2); } hive_notify($school, 'Parent orientation signed: '.short_child($w['child']), ['A parent finished and signed Parent Orientation for '.short_child($w['child']).'.', $filed !== '' ? 'It was filed in the Student File automatically.' : 'The child did not match a roster name yet, so it will be filed when the child is added.']); }
echo json_encode(['ok'=>true, 'filed'=>($filed !== '')]); exit;
}
if ($action === 'pp_orient_list'){
if (!$isDir) fail('Directors only.', 403);
$d = pp_dir($school); if (!$d) fail('Could not open the parent portal storage.', 500);
echo json_encode(['items'=>array_reverse(jread($d.'/orientation.json', []))]); exit;
}
function sub_is_tutor($school, $name){ $first = strtolower(preg_replace('/[^a-z]/i', '', (preg_split('/\s+/', trim((string)$name))[0] ?? ''))); if ($first === '') return false; $r = roster($school, 'staff'); if (!is_array($r)) return ($school === 'DeLand 2' && $first === 'lori');
foreach ($r as $p){ $w = strtolower(preg_replace('/[^a-z]/i', '', (preg_split('/\s+/', trim((string)($p['name'] ?? '')))[0] ?? ''))); if ($w === $first && preg_match('/tutor/i', (string)($p['sub'] ?? ''))) return true; }
return ($school === 'DeLand 2' && $first === 'lori'); }
if (strpos($action, 'sub_') === 0){
$sd = sub_dir($school); if (!$sd) fail('Could not open the flyer storage.', 500);
if ($action === 'sub_send'){
$subject = pp_txt($input['subject'] ?? '', 100); if ($subject === '') fail('Add a subject.');
$kindText = pp_txt($input['kind'] ?? '', 80); if ($kindText === '') fail('Tell us what kind of flyer it is.');
$note = pp_txt($input['note'] ?? '', 600);
$by = pp_txt($input['name'] ?? '', 40); if ($by === '') $by = $isDir ? 'Director' : 'Staff';
$raw = base64_decode((string)($input['b64'] ?? ''), true); if ($raw === false || strlen($raw) < 100) fail('Add a picture or choose a file.');
if (strlen($raw) > 10 * 1024 * 1024) fail('That file is too big (10 MB max). Try a smaller picture.');
$ext = up_sniff($raw); if ($ext === '') fail('Only a picture (JPG or PNG) or a PDF can be sent.');
$pend = 0; foreach (sub_all($school) as $x0){ if (($x0['status'] ?? '') === 'pending') $pend++; } if ($pend >= 40) fail('There are already a lot waiting for the director. Please ask the director to check them first.');
$id = 's'.substr(md5(uniqid('', true)), 0, 9); $fn = $id.'.'.$ext;
if (file_put_contents($sd.'/'.$fn, $raw) === false) fail('Could not save the file.', 500);
$rec = ['id'=>$id, 'subject'=>$subject, 'kindText'=>$kindText, 'note'=>$note, 'by'=>$by, 'at'=>gmdate('c'), 'status'=>'pending', 'file'=>$fn, 'ext'=>$ext, 'tutor'=>sub_is_tutor($school, $by), 'want'=>(isset($SUB_CARDS[(string)($input['want'] ?? '')]) ? (string)$input['want'] : '')];
jwrite($sd.'/'.$id.'.json', $rec);
hive_notify($school, 'Staff flyer to approve: '.$subject, [$by.' sent a flyer to go to parents: "'.$subject.'" ('.$kindText.').', 'Open the Parent Portal page, "Staff flyers waiting for you", pick which Parent Portal card it goes on, and approve it.']);
echo json_encode(['ok'=>true, 'id'=>$id]); exit;
}
if ($action === 'sub_mine'){
$me = strtolower(preg_replace('/[^a-z]/i', '', (preg_split('/\s+/', trim((string)($input['name'] ?? '')))[0] ?? ''))); $out = [];
foreach (sub_all($school) as $x){ $w = strtolower(preg_replace('/[^a-z]/i', '', (preg_split('/\s+/', trim((string)($x['by'] ?? '')))[0] ?? ''))); if ($me === '' || $w !== $me) continue; if (count($out) >= 15) break;
$out[] = ['id'=>$x['id'], 'subject'=>$x['subject'], 'kind'=>$x['kindText'], 'at'=>$x['at'], 'status'=>$x['status'], 'card'=>($x['cardLabel'] ?? ''), 'reason'=>($x['reason'] ?? '')]; }
echo json_encode(['ok'=>true, 'items'=>$out]); exit;
}
if (!$isDir) fail('Only the director can review these.', 403);
if ($action === 'sub_list'){
$pend = []; $done = []; foreach (sub_all($school) as $x){ $row = ['id'=>$x['id'], 'subject'=>$x['subject'], 'kind'=>$x['kindText'], 'note'=>($x['note'] ?? ''), 'by'=>$x['by'], 'at'=>$x['at'], 'ext'=>$x['ext'], 'tutor'=>!empty($x['tutor']), 'want'=>($x['want'] ?? ''), 'status'=>$x['status'], 'card'=>($x['cardLabel'] ?? ''), 'reason'=>($x['reason'] ?? '')]; if (($x['status'] ?? '') === 'pending') $pend[] = $row; elseif (count($done) < 12) $done[] = $row; }
echo json_encode(['ok'=>true, 'pending'=>$pend, 'done'=>$done, 'cards'=>$SUB_CARDS]); exit;
}
$sid = preg_replace('/[^a-z0-9]/', '', strtolower((string)($input['id'] ?? ''))); $sf = $sid !== '' ? $sd.'/'.$sid.'.json' : ''; $rec = ($sf && is_file($sf)) ? jread($sf, null) : null;
if (!is_array($rec)) fail('That flyer was not found.', 404);
if ($action === 'sub_file'){
$fp = $sd.'/'.basename((string)($rec['file'] ?? '')); if (!is_file($fp)) fail('The file is gone.', 404);
echo json_encode(['ok'=>true, 'b64'=>base64_encode(file_get_contents($fp)), 'ext'=>$rec['ext']]); exit;
}
if ($action === 'sub_decide'){
if (($rec['status'] ?? '') !== 'pending') fail('This one was already handled.');
$by = pp_txt($input['by'] ?? 'Director', 40);
if (($input['decision'] ?? '') === 'decline'){
$rec['status'] = 'declined'; $rec['reason'] = pp_txt($input['reason'] ?? '', 200); $rec['decidedAt'] = gmdate('c'); $rec['decidedBy'] = $by;
if (!empty($rec['file'])){ @unlink($sd.'/'.basename($rec['file'])); $rec['file'] = ''; }
jwrite($sf, $rec); echo json_encode(['ok'=>true, 'status'=>'declined']); exit;
}
$card = (string)($input['card'] ?? ''); if (!isset($SUB_CARDS[$card])) fail('Pick which Parent Portal card it goes on.');
$pd = pp_dir($school); if (!$pd) fail('Could not open the parent portal storage.', 500);
$src = $sd.'/'.basename((string)($rec['file'] ?? '')); if (!is_file($src)) fail('The file is gone. Ask the sender to send it again.', 404);
$title = pp_txt($input['title'] ?? '', 80); if ($title === '') $title = $rec['subject'];
$iid = substr(md5(uniqid('', true)), 0, 10); $fn = 'staff-'.$iid.'.'.$rec['ext'];
if (!@copy($src, $pd.'/'.$fn)) fail('Could not post the file.', 500);
$items = jread($pd.'/items.json', []);
$items[] = ['id'=>$iid, 'kind'=>'staff', 'card'=>$card, 'title'=>$title, 'desc'=>$rec['kindText'], 'note'=>($rec['note'] ?? ''), 'by'=>$rec['by'], 'month'=>date('Y-m'), 'at'=>gmdate('c'), 'file'=>$fn, 'ext'=>$rec['ext'], 'from'=>$rec['id']];
jwrite($pd.'/items.json', $items);
@unlink($src); $rec['file'] = ''; $rec['status'] = 'approved'; $rec['card'] = $card; $rec['cardLabel'] = $SUB_CARDS[$card]; $rec['itemId'] = $iid; $rec['decidedAt'] = gmdate('c'); $rec['decidedBy'] = $by; jwrite($sf, $rec);
echo json_encode(['ok'=>true, 'status'=>'approved', 'card'=>$SUB_CARDS[$card]]); exit;
}
fail('Unknown request.');
}
if ($action === 'pp_list'){
$d = pp_dir($school); if (!$d) fail('Could not open the parent portal storage.', 500);
$it = jread($d.'/items.json', []); $bd = jread($d.'/board.json', []); $today = date('Y-m-d');
$bd = array_values(array_filter($bd, function($b) use ($today){ return empty($b['expires']) || $b['expires'] >= $today; }));
usort($bd, function($a, $b){ $pa = !empty($a['pinned']) ? 1 : 0; $pb = !empty($b['pinned']) ? 1 : 0; if ($pa !== $pb) return $pb - $pa; return strcmp($b['at'] ?? '', $a['at'] ?? ''); });
$it = array_values(array_filter($it, function($x) use ($today){ return empty($x['expires']) || $x['expires'] >= $today; }));
echo json_encode(['school'=>$school, 'month'=>date('Y-m'), 'items'=>$it, 'board'=>$bd]); exit;
}
if ($action === 'pp_ev_list' || $action === 'pp_ev_claim'){
/* Parent Portal events: read and claim through the Bear Line saver (same list the directors see in Staff > Events). */
foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d0){ if (file_exists($d0.'/elc-sync-code.php')) include_once $d0.'/elc-sync-code.php'; }
if (!defined('ELC_SYNC_CODE')) fail('Events are not connected yet.', 503);
$bl = ($school === 'Sanford') ? 'https://bearphonicsacademy.com/elc-94f077be04/bearline-api.php' : (($school === 'DeLand 2') ? 'https://bearphonicsacademy.com/elc-1ce53ee46c/bearline-api.php' : '');
if ($bl === '') fail('Pick your school first.');
$pl = ['code'=>ELC_SYNC_CODE, 'action'=>($action === 'pp_ev_list' ? 'ev_list' : 'ev_claim')];
if ($action === 'pp_ev_claim'){ $pl['event'] = (string)($input['event'] ?? ''); $pl['items'] = array_slice((array)($input['items'] ?? []), 0, 30); $pl['other'] = (string)($input['other'] ?? ''); $pl['family'] = (string)($input['family'] ?? ''); $pl['kids'] = (string)($input['kids'] ?? ''); }
$ctx = stream_context_create(['http'=>['method'=>'POST', 'header'=>"Content-Type: application/json\r\n", 'content'=>json_encode($pl), 'timeout'=>15, 'ignore_errors'=>true]]);
$r = @file_get_contents($bl, false, $ctx); $j = json_decode($r ?: '', true);
if (!is_array($j)) fail('Could not reach the events list right now. Please try again in a minute.', 502);
{ /* PRIVACY 12/1/26: never send who signed up (family / child names) to the shared Parent Portal (list AND claim replies). */
  $scrub = function($v) use (&$scrub){ if (!is_array($v)) return $v; $o = []; foreach ($v as $k => $x){ if (is_string($k) && preg_match('/^(claims?|claimed_?by|by|who|family|families|kids|child|children|parent|parents|signups?|people|takers?|log)$/i', $k)) continue; $o[$k] = $scrub($x); } return $o; };
  $j = $scrub($j);
}
if ($action === 'pp_ev_claim' && !empty($j['ok']) && !empty($j['claimed'])){ hive_notify($school, 'Parent Portal event sign-up', ['A parent signed up for an event in the Parent Portal.', 'Family: '.trim((string)($input['family'] ?? '')).' ('.trim((string)($input['kids'] ?? '')).')', 'Bringing: '.implode(', ', $j['claimed']), 'See it in Bear Line > Staff > Events.']); }
echo json_encode($j); exit;
}
if ($action === 'pp_auto'){
/* Automatic parent content: lesson plans (from the teacher Lesson Plan Index), food program forms, and a prebuilt monthly newsletter. */
function pp_at_all($tbl, $q = []){ $out = []; $off = null; for ($i = 0; $i < 6; $i++){ $qq = $q; if ($off) $qq['offset'] = $off; $r = at_request('GET', [$tbl], $qq); foreach (($r['records'] ?? []) as $x) $out[] = $x['fields']; $off = $r['offset'] ?? null; if (!$off) break; } return $out; }
$cf = sys_get_temp_dir().'/hive_ppauto_'.preg_replace('/[^a-z0-9]/', '', strtolower($school)).'_'.date('YmdH').intdiv((int)date('i'), 10).'.json';
if (is_file($cf)){ echo file_get_contents($cf); exit; }
$mk = date('Y-m'); if ((int)date('j') >= 25) $mk = date('Y-m', strtotime('first day of next month'));
$mt = strtotime($mk.'-01'); $mname = date('F', $mt);
$L = pp_at_all('tblSVP23UQnBu0YFo'); $lessons = [];
foreach ($L as $f){ $mo = $f['Month'] ?? ''; $lk = $f['File Link'] ?? ''; if ($mo === '' || $lk === '') continue; $lessons[] = ['month'=>$mo, 'age'=>$f['Age Group'] ?? '', 'plan'=>$f['Plan'] ?? ($mo.' '.($f['Age Group'] ?? '')), 'link'=>$lk]; }
$cur = []; foreach ($lessons as $x){ if (stripos($x['month'], $mname) === 0) $cur[] = $x; }
/* backups: keep only this month and the two months before it */
$keepM = [$mname, date('F', strtotime('-1 month', $mt)), date('F', strtotime('-2 months', $mt))];
$lessons = array_values(array_filter($lessons, function($x) use ($keepM){ foreach ($keepM as $k){ if (stripos($x['month'], $k) === 0) return true; } return false; }));
$F = pp_at_all('tblffsVYZDodfNiCV'); $forms = [];
foreach ($F as $f){ $cat = $f['Category'] ?? ''; $doc = $f['Document'] ?? ''; $sc = $f['School'] ?? ''; $lk = $f['File Link'] ?? '';
if ($lk === '' || ($sc !== 'Both' && $sc !== $school)) continue;
$ok = ($cat === 'Dietary & Infant Forms') || (stripos($doc, 'Free & Reduced') !== false);
if ($ok) $forms[] = ['doc'=>$doc, 'cat'=>$cat, 'link'=>$lk]; }
usort($forms, function($a, $b){ return strcmp($a['cat'].$a['doc'], $b['cat'].$b['doc']); });
/* closures (copy of sop-data.js) */
$CLA = ['2026-11-11'=>'Veterans Day','2026-11-26'=>'Thanksgiving','2026-11-27'=>'Day after Thanksgiving','2026-12-23'=>'Christmas Break','2026-12-24'=>'Christmas Break','2026-12-25'=>'Christmas Day','2027-01-01'=>"New Year's Day",'2027-01-18'=>'Martin Luther King Jr. Day','2027-03-26'=>'Good Friday','2027-05-31'=>'Memorial Day','2027-06-18'=>'Juneteenth'];
$CLP = ['2026-11-23'=>'Thanksgiving Break','2026-11-24'=>'Thanksgiving Break','2026-11-25'=>'Thanksgiving Break','2026-12-21'=>'Winter Break','2026-12-22'=>'Winter Break','2026-12-28'=>'Winter Break','2026-12-29'=>'Winter Break','2026-12-30'=>'Winter Break','2026-12-31'=>"New Year's Eve (we close early at 5 PM)",'2027-01-04'=>'District holiday','2027-01-05'=>'District holiday','2027-02-15'=>"Presidents' Day",'2027-03-15'=>'Spring Break','2027-03-16'=>'Spring Break','2027-03-17'=>'Spring Break','2027-03-18'=>'Spring Break','2027-03-19'=>'Spring Break','2027-03-22'=>'District holiday'];
$dates = []; $dim = (int)date('t', $mt);
for ($d = 1; $d <= $dim; $d++){ $ymd = $mk.'-'.sprintf('%02d', $d); $lab = date('D, M j', strtotime($ymd));
if (isset($CLA[$ymd]) && !($ymd === '2026-12-23' && $school === 'Sanford')) $dates[] = [$lab, 'CLOSED: '.$CLA[$ymd].(in_array($ymd, ['2026-11-26','2026-11-27'], true) ? ' (preschool closed, VPK closed all week)' : '')];
elseif (isset($CLP[$ymd]) && !($ymd === '2027-01-05' && $school === 'DeLand 2')) $dates[] = [$lab, ($ymd === '2026-12-31' ? $CLP[$ymd] : (strpos($CLP[$ymd], 'Thanksgiving') !== false ? (in_array($ymd, ['2026-11-23','2026-11-24','2026-11-25'], true) ? 'Preschool is open. VPK is closed all week. Holiday Break Camp is open for VPK and school-age: sign up on the Parent Portal under Events & Sign-Ups.' : 'Thanksgiving Break') : 'Partial closure: '.$CLP[$ymd]))]; }
/* birthdays: children (first name + last initial + day only) and staff (director-kept list) */
$bd = []; $RC = pp_at_all('tblpEsTQ8EKbe63FA');
foreach ($RC as $f){ if (($f['School'] ?? '') !== $school) continue; $st = strtolower($f['Status'] ?? 'active'); if ($st !== '' && $st !== 'active' && $st !== 'enrolled') continue;
$dob = $f['DOB'] ?? ''; if (!preg_match('/^\d{4}-(\d{2})-(\d{2})/', $dob, $m) || $m[1] !== date('m', $mt)) continue;
$nm = trim($f['Child'] ?? ''); if ($nm === '') continue; $p = preg_split('/\s+/', $nm); $short = $p[0].(count($p) > 1 ? ' '.mb_substr(end($p), 0, 1).'.' : '');
$bd[] = [(int)$m[2], $short]; }
$sd = school_dir($school); $sb = $sd ? jread($sd.'/staff-birthdays.json', []) : [];
foreach ($sb as $s){ if (preg_match('/^(\d{2})-(\d{2})$/', $s['md'] ?? '', $m) && $m[1] === date('m', $mt)) $bd[] = [(int)$m[2], trim($s['name'] ?? '').' (teacher)']; }
usort($bd, function($a, $b){ return $a[0] - $b[0]; });
$bt = implode("\n", array_map(function($x) use ($mname){ return $mname.' '.$x[0].': '.$x[1]; }, $bd));
$weekly = []; $td = date('Y-m-d');
foreach (pp_at_all('tbl88lfmyoO6ImePK') as $f){ $sc = $f['School'] ?? 'Both'; if ($sc !== 'Both' && $sc !== $school) continue; $fr = $f['Show From'] ?? ''; $un = $f['Show Until'] ?? ''; $kd = $f['Kind'] ?? 'Update';
/* Things to Do stays on its card until the next list is posted, so its end date is ignored */
if (($fr !== '' && $fr > $td) || ($un !== '' && $un < $td && $kd !== 'Things to do')) continue; $weekly[] = ['title'=>$f['Title'] ?? '', 'kind'=>$kd, 'body'=>$f['Body'] ?? '', 'from'=>$fr]; }
/* 12/22/26 (Mrs. Bear): DeLand 2 is closed Wed-Fri Dec 23-25, but the Nov/Dec 2026 Monday and Friday emails said Dec 24-25 only. Fixed here so the portal and Bear Chat show the right days.
   DeLand 2 only: Sanford is open Dec 23. */
if ($school === 'DeLand 2'){ foreach ($weekly as $wi => $w){ if ($w['kind'] !== 'Monday Overview' && $w['kind'] !== 'Friday Briefing') continue; if ($w['from'] < '2026-11-01' || $w['from'] > '2026-12-31') continue;
$weekly[$wi]['body'] = strtr($w['body'], [
', and return Wednesday, Dec 23. Preschool is open Monday through Wednesday. Everyone is closed Thursday and Friday, Dec 24–25, for Christmas Eve and Christmas Day.' => '. Preschool is open Monday and Tuesday. <b>Everyone is closed Wednesday, Thursday and Friday, Dec 23–25, for Christmas.</b> We reopen Monday, Dec 28. <i>(Dates corrected Dec 22.)</i>',
'closed Thursday and Friday, Dec 24–25, for Christmas Eve and Christmas Day' => 'closed Wednesday, Thursday and Friday, Dec 23–25, for Christmas',
'closed Thursday and Friday, Dec 24–25' => 'closed Wednesday, Thursday and Friday, Dec 23–25',
'Thursday–Friday, Dec 24–25:</b> Closed for Christmas Eve and Christmas Day' => 'Wednesday–Friday, Dec 23–25:</b> Closed for Christmas',
'Dec 24-25 (Christmas Eve and Christmas Day)' => 'Dec 23-25 (everyone, for Christmas)']); } }
/* one Things to Do list and one Teddy Bear Talk at a time: the newest one that has started */
foreach (['Things to do', 'Teddy Bear Talk'] as $k1){ $top = null; foreach ($weekly as $w){ if ($w['kind'] === $k1 && ($top === null || strcmp($w['from'], $top['from']) > 0)) $top = $w; }
$weekly = array_values(array_filter($weekly, function($w) use ($k1, $top){ return $w['kind'] !== $k1 || $w === $top; })); }
$QS = ['Children learn more from what you are than what you teach. - W.E.B. Du Bois', 'Play is the highest form of research. - Albert Einstein', 'It is easier to build strong children than to repair broken men. - Frederick Douglass', 'Every child is a different kind of flower, and all together make this world a beautiful garden.', 'Tell me and I forget. Teach me and I remember. Involve me and I learn. - Benjamin Franklin', 'A child who is loved and encouraged can do anything.', 'The more that you read, the more things you will know. - Dr. Seuss'];
$quote = $QS[(int)date('z') % count($QS)];
$rem = ['Please bring 160 wipes and 1 box of tissues each month. If we have not received them, a $5 supply fee is added.', 'Uniform shirts are $18. Ask the office if your child needs a new one.', 'Send a labeled change of clothes: 3 sets for infants and toddlers, 2 for preschoolers.', 'Please sign your child in and out on the tablet every day.'];
$out = ['school'=>$school, 'month'=>$mk, 'monthName'=>$mname, 'weekly'=>$weekly, 'lessons'=>$cur, 'allLessons'=>$lessons, 'forms'=>$forms,
'newsletter'=>['title'=>$mname.' at Kid City USA '.$school, 'month'=>$mk, 'auto'=>true, 'form'=>['welcome'=>'Welcome to '.$mname.' at Kid City USA '.$school.'! Here is everything you need to know this month.', 'dates'=>$dates, 'reminders'=>$rem, 'news'=>[], 'weekly'=>$weekly, 'quote'=>$quote, 'birthdays'=>$bt, 'thanks'=>'Thank you for trusting us with your little ones. We love being part of your family!', 'lessonsMonth'=>count($cur) > 0]]];
$j = json_encode($out); @file_put_contents($cf, $j); echo $j; exit;
}
if ($action === 'pp_get'){
$d = pp_dir($school); $name = basename($input['name'] ?? ''); if (!$d || !preg_match('/^[a-z0-9._-]+\.(pdf|jpg|png)$/i', $name)) fail('File not found', 404);
/* PRIVACY 12/1/26 (Mrs. Bear QC): the shared Parent Portal PIN may only open files a director actually POSTED (listed in items.json and not expired).
   Before this, any file in the parent folder could be asked for by name, including orientation.json (every family's names, phones, emails). */
$okNames = []; $td0 = date('Y-m-d'); foreach (jread($d.'/items.json', []) as $x0){ if (!empty($x0['file']) && (empty($x0['expires']) || $x0['expires'] >= $td0)) $okNames[basename((string)$x0['file'])] = true; }
if ($isParent && !isset($okNames[$name])) fail('File not found', 404);
$path = $d.'/'.$name; if (!is_file($path)) fail('File not found', 404);
echo json_encode(['b64'=>base64_encode(file_get_contents($path)), 'name'=>$name]); exit;
}
if (strpos($action, 'pp_') === 0){
if (!$isDir) fail('Only a director can change the parent portal.', 403);
$d = pp_dir($school); if (!$d) fail('Could not open the parent portal storage.', 500);
$KINDS_PP = ['menu', 'newsletter', 'lessons', 'flyer'];
if ($action === 'pp_status'){ echo json_encode(['school'=>$school, 'status'=>pp_status_list($school)]); exit; }
if ($action === 'pp_upload' || $action === 'pp_form_save'){
$kind = $input['kind'] ?? ''; if (!in_array($kind, $KINDS_PP, true)) fail('Pick what you are posting');
$month = $input['month'] ?? ''; if ($kind !== 'flyer' && !preg_match('/^\d{4}-\d{2}$/', $month)) fail('Pick the month this is for');
$exp = $input['expires'] ?? ''; if ($exp !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp)) fail('That expiration date is not a real date');
$title = pp_txt($input['title'] ?? '', 80); if ($title === '') fail('Add a title');
$item = ['id'=>substr(md5(uniqid('', true)), 0, 10), 'kind'=>$kind, 'title'=>$title, 'month'=>($kind === 'flyer' ? '' : $month), 'at'=>gmdate('c'), 'by'=>pp_txt($input['by'] ?? 'Director', 40)];
if ($exp !== '') $item['expires'] = $exp;
if ($action === 'pp_upload'){
$raw = base64_decode($input['b64'] ?? '', true); if ($raw === false || strlen($raw) < 100) fail('Missing file');
if (strlen($raw) > 10 * 1024 * 1024) fail('File too large (10 MB max).');
if (substr($raw, 0, 4) === "%PDF") $ext = 'pdf'; elseif (substr($raw, 0, 3) === "\xFF\xD8\xFF") $ext = 'jpg'; elseif (substr($raw, 0, 8) === "\x89PNG\r\n\x1a\n") $ext = 'png'; else fail('Only PDF, JPG or PNG files can be posted.');
$item['file'] = $kind.'-'.($month !== '' ? $month : 'x').'-'.$item['id'].'.'.$ext; $item['ext'] = $ext;
if (file_put_contents($d.'/'.$item['file'], $raw) === false) fail('Could not save the file', 500);
} else {
$f = $input['form'] ?? []; if (!is_array($f)) fail('Missing newsletter');
$clean = ['welcome'=>pp_txt($f['welcome'] ?? '', 1500), 'thanks'=>pp_txt($f['thanks'] ?? '', 600), 'birthdays'=>pp_txt($f['birthdays'] ?? '', 600), 'dates'=>[], 'reminders'=>[], 'news'=>[]];
foreach (array_slice((array)($f['dates'] ?? []), 0, 20) as $r){ $t = pp_txt($r[1] ?? '', 160); if ($t !== '') $clean['dates'][] = [pp_txt($r[0] ?? '', 30), $t]; }
foreach (array_slice((array)($f['reminders'] ?? []), 0, 12) as $r){ $t = pp_txt($r, 240); if ($t !== '') $clean['reminders'][] = $t; }
foreach (array_slice((array)($f['news'] ?? []), 0, 10) as $r){ $t = pp_txt($r[1] ?? '', 600); if ($t !== '') $clean['news'][] = [pp_txt($r[0] ?? '', 60), $t]; }
$item['form'] = $clean;
}
$all = jread($d.'/items.json', []); $keep = [];
foreach ($all as $x){ if ($kind !== 'flyer' && ($x['kind'] ?? '') === $kind && ($x['month'] ?? '') === $month){ if (!empty($x['file'])) @unlink($d.'/'.basename($x['file'])); continue; } $keep[] = $x; }
$keep[] = $item; jwrite($d.'/items.json', $keep);
echo json_encode(['ok'=>true, 'item'=>$item]); exit;
}
if ($action === 'pp_remove'){
$id = preg_replace('/[^a-f0-9]/', '', $input['id'] ?? ''); $all = jread($d.'/items.json', []); $keep = [];
foreach ($all as $x){ if (($x['id'] ?? '') === $id){ if (!empty($x['file'])) @unlink($d.'/'.basename($x['file'])); continue; } $keep[] = $x; }
jwrite($d.'/items.json', $keep); echo json_encode(['ok'=>true]); exit;
}
if ($action === 'pp_board_post'){
$t = pp_txt($input['title'] ?? '', 80); $m = pp_txt($input['message'] ?? '', 1500); if ($t === '' || $m === '') fail('Add a title and a message');
$exp = $input['expires'] ?? ''; if ($exp !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp)) fail('That date is not a real date');
$bd = jread($d.'/board.json', []); $row = ['id'=>substr(md5(uniqid('', true)), 0, 10), 'title'=>$t, 'message'=>$m, 'pinned'=>!empty($input['pinned']), 'at'=>gmdate('c'), 'by'=>pp_txt($input['by'] ?? 'Director', 40)]; if ($exp !== '') $row['expires'] = $exp;
$bd[] = $row; jwrite($d.'/board.json', $bd); echo json_encode(['ok'=>true]); exit;
}
if ($action === 'pp_board_remove'){
$id = preg_replace('/[^a-f0-9]/', '', $input['id'] ?? ''); $bd = array_values(array_filter(jread($d.'/board.json', []), function($b) use ($id){ return ($b['id'] ?? '') !== $id; }));
jwrite($d.'/board.json', $bd); echo json_encode(['ok'=>true]); exit;
}
fail('Unknown parent portal action');
}


/* ---- Teacher-allowed actions (names list + submit a certificate). Nothing else. ---- */
/* 2026-11-18: training is counted by the handbook's training year, July 1 - June 30 (was calendar year). Undo: git revert this commit. */
function train_year($d = null){ $t = $d ? strtotime($d) : time(); if (!$t) $t = time(); $y = (int)date('Y', $t); if ((int)date('n', $t) < 7) $y--; return $y.'-'.substr((string)($y + 1), 2); }
function cert_ty($c){ if (!empty($c['date'])) return train_year($c['date']); return ''; }
if ($action === 'training_status'){
if (!$isDir) fail('Directors only.', 403);
$yr = train_year(); $r = roster($school, 'staff'); if ($r === null) fail('Could not read the staff list right now.', 502);
$out = []; foreach ($r as $p){ if (strpos($p['id'], 'recTEST') === 0) continue; $cs = [];
foreach (jread(pdir($school, 'staff', $p['id']).'/certs.json', []) as $c){ if (cert_ty($c) === $yr) $cs[] = ['lesson'=>$c['lesson'],'title'=>$c['title'] ?? '','hrs'=>$c['hrs'] ?? 0,'date'=>$c['date'] ?? '','signed'=>!empty($c['signedAt'])]; }
$out[] = ['id'=>$p['id'],'name'=>$p['name'],'role'=>$p['sub'] ?? '','certs'=>$cs]; }
$pf = pend_f($school); $pd = $pf ? jread($pf, []) : []; $pn = [];
foreach ($pd as $q){ $cs = []; foreach (($q['certs'] ?? []) as $c){ $cs[] = ['lesson'=>$c['lesson'],'title'=>$c['title'],'hrs'=>$c['hrs'],'date'=>$c['date'],'signed'=>false]; } $pn[] = ['id'=>$q['pid'],'name'=>$q['name'],'certs'=>$cs]; }
echo json_encode(['school'=>$school,'year'=>$yr,'staff'=>$out,'pending'=>$pn]); exit;
}
if ($action === 'cert_status'){
$id = (string)($input['id'] ?? ''); $out = []; $nm = ''; $yr = train_year();
if (strpos($id, 'pend_') === 0){ $f = pend_f($school); $pd = $f ? jread($f, []) : []; foreach ($pd as $q){ if (($q['pid'] ?? '') === $id){ $nm = $q['name']; foreach ($q['certs'] as $c){ if (cert_ty($c) === $yr) $out[] = ['lesson'=>$c['lesson'],'title'=>$c['title'],'hrs'=>$c['hrs'],'date'=>$c['date'],'signed'=>!empty($c['signedAt'])]; } } } }
else { $p = find_person($school, 'staff', $id); if (!$p) fail('That name is not on this school\'s staff list.'); $nm = $p['name']; foreach (jread(pdir($school, 'staff', $id).'/certs.json', []) as $c){ if (cert_ty($c) === $yr) $out[] = ['lesson'=>$c['lesson'],'title'=>$c['title'] ?? '','hrs'=>$c['hrs'] ?? 0,'date'=>$c['date'] ?? '','signed'=>!empty($c['signedAt'])]; } }
echo json_encode(['name'=>$nm,'school'=>$school,'year'=>$yr,'certs'=>$out]); exit;
}
/* ---- Staff Items card (director.html): things a director sends to ONE staff member, shown on that person's "My items" screen on the Bear Line. Stored on the Bear Line itself. ---- */
if (in_array($action, ['staff_task_list', 'staff_task_add', 'staff_task_remove', 'staff_task_lang', 'staff_msg_done'], true)){
if (!$isDir) fail('Directors only.', 403);
$bm = ['staff_task_list'=>'hive_task_list', 'staff_task_add'=>'hive_task_add', 'staff_task_remove'=>'hive_task_remove', 'staff_task_lang'=>'hive_task_lang', 'staff_msg_done'=>'hive_msg_done'];
$pl = ['action'=>$bm[$action], 'by'=>'Your director'];
foreach (['sid', 'text', 'es', 'kind', 'link', 'due', 'id', 'lang'] as $k0){ if (isset($input[$k0])) $pl[$k0] = (string)$input[$k0]; }
$j = bl_post($school, $pl); if (!is_array($j)) $j = ['ok'=>false, 'error'=>'failed'];
echo json_encode($j); exit;
}
if ($action === 'staff_names'){
$r = roster($school, 'staff'); if ($r === null) fail('Could not read the staff list right now.', 502);
$lm = bio_lang_map($school);
echo json_encode(['staff'=>array_map(function($p) use ($school, $lm){ return ['id'=>$p['id'], 'name'=>$p['name'], 'lang'=>bio_lang_of($school, $p, $lm)]; }, $r)]); exit;
}
function pend_f($school){ $d = school_dir($school); return $d ? $d.'/_pending_staff.json' : null; }
if ($action === 'staff_add_pending'){
$nm = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z .\'-]/', '', $input['name'] ?? ''))); if (strlen($nm) < 3 || strlen($nm) > 50) fail('Type your first name and last name.');
$r = roster($school, 'staff'); if ($r === null) fail('Could not read the staff list right now.', 502);
foreach ($r as $p){ if (strcasecmp($p['name'], $nm) === 0) { echo json_encode(['id'=>$p['id'], 'name'=>$p['name'], 'exists'=>true]); exit; } }
$f = pend_f($school); if (!$f) fail('Could not save right now.', 500); $pd = jread($f, []);
foreach ($pd as $q){ if (strcasecmp($q['name'], $nm) === 0) { echo json_encode(['id'=>$q['pid'], 'name'=>$q['name'], 'pending'=>true]); exit; } }
$pid = 'pend_'.substr(md5(uniqid('', true)), 0, 10); $pd[] = ['pid'=>$pid, 'name'=>$nm, 'at'=>gmdate('c'), 'certs'=>[]]; jwrite($f, $pd);
echo json_encode(['id'=>$pid, 'name'=>$nm, 'pending'=>true]); exit;
}
if ($action === 'cert_submit'){
$id = $input['id'] ?? ''; $lesson = preg_replace('/[^A-Za-z0-9]/', '', $input['lesson'] ?? '');
$title = substr(preg_replace('/[<>]/', '', strip_tags($input['title'] ?? '')), 0, 120);
$hrs = round((float)($input['hrs'] ?? 0), 2);
if ($lesson === '' || $title === '' || $hrs <= 0 || $hrs > 8) fail('Missing lesson details');
if (strpos($id, 'pend_') === 0){
$f = pend_f($school); $pd = $f ? jread($f, []) : []; $hit = false;
foreach ($pd as &$q){ if (($q['pid'] ?? '') === $id){ $hit = true; foreach ($q['certs'] as $c0){ if (($c0['lesson'] ?? '') === $lesson && cert_ty($c0) === train_year()) fail('This lesson is already recorded for the '.train_year().' training year.'); }
$c = ['cid'=>'c'.date('ymdHis').substr(md5(uniqid('', true)), 0, 4), 'lesson'=>$lesson, 'title'=>$title, 'hrs'=>$hrs, 'date'=>date('Y-m-d'), 'year'=>date('Y'), 'at'=>gmdate('c'), 'by'=>'self', 'signedAt'=>'', 'signer'=>'', 'sig'=>''];
$q['certs'][] = $c; $nmq = $q['name']; } } unset($q);
if (!$hit) fail('That name was not found. Add it again.'); jwrite($f, $pd);
echo json_encode(['ok'=>true, 'cert'=>array_merge($c, ['name'=>$nmq, 'school'=>$school])]); exit;
}
$p = find_person($school, 'staff', $id); if (!$p) fail('That name is not on this school\'s staff list.');
$d = pdir($school, 'staff', $id); $f = $d.'/certs.json'; $certs = jread($f, []);
$year = date('Y');
foreach ($certs as $c){ if (($c['lesson'] ?? '') === $lesson && cert_ty($c) === train_year()) fail('This lesson is already in the file for the '.train_year().' training year. Ask your director to open it.'); }
$c = ['cid'=>'c'.date('ymdHis').substr(md5(uniqid('', true)), 0, 4), 'lesson'=>$lesson, 'title'=>$title, 'hrs'=>$hrs, 'date'=>date('Y-m-d'), 'year'=>$year, 'at'=>gmdate('c'), 'by'=>'self', 'signedAt'=>'', 'signer'=>'', 'sig'=>''];
$certs[] = $c; jwrite($f, $certs);
echo json_encode(['ok'=>true, 'cert'=>array_merge($c, ['name'=>$p['name'], 'school'=>$school])]); exit;
}
/* ---- Staff bio cards: teachers submit their own answers; directors approve; families see approved ones ---- */
function bio_clean($v, $n = 700){ $v = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$v))); return mb_substr($v, 0, $n); }
$BIO_KEYS = ['why', 'edu', 'edufield', 'h45', 'years', 'hobbies', 'fav', 'fun'];
/* volunteers (not on the active staff list, e.g. Miss Lori): hive/volunteer-bios.json lists them by staff id + school; their approved bio shows under Meet Our Teachers */
function bio_volunteers($school, $have){
$v = @json_decode((string)@file_get_contents(__DIR__.'/volunteer-bios.json'), true); if (!is_array($v)) return [];
$ids = []; foreach ($have as $h) $ids[$h['id'] ?? ''] = true; $out = [];
foreach ($v as $e){ if (($e['school'] ?? '') !== $school || empty($e['id']) || isset($ids[$e['id']])) continue;
 $row = bio_public_row($school, ['id'=>$e['id'], 'name'=>$e['name'] ?? '', 'sub'=>$e['role'] ?? 'Volunteer']);
 if ($row){ $row['kicker'] = $e['kicker'] ?? 'Meet our volunteer'; $out[] = $row; } }
return $out;
}
/* Every active teacher shows on Meet Our Teachers (Mrs. Bear 12/10/26). Staff without an approved bio yet get a
   name + role card ("bio coming soon"). Mrs. Bear (Shanika Preston) is skipped: her founder card is featured-bios.json. */
function bio_pending($school, $roster, $have){
$ids = []; foreach ($have as $h) $ids[$h['id'] ?? ''] = true; $out = [];
foreach ($roster as $p){ $id = $p['id'] ?? ''; if ($id === '' || isset($ids[$id]) || strpos($id, 'recTEST') === 0) continue;
 if (stripos($p['name'] ?? '', 'Shanika Preston') !== false || trim($p['name'] ?? '') === '') continue;
 $row = ['id'=>$id, 'name'=>$p['name'], 'role'=>$p['sub'] ?? '', 'bio'=>'', 'soon'=>true, 'a'=>new stdClass, 'photo'=>''];
 $fp = pdir($school, 'staff', $id).'/face.jpg'; if (is_file($fp)) $row['photo'] = base64_encode(file_get_contents($fp));
 $out[] = $row; }
return $out;
}
function bio_public_row($school, $p){
$d = pdir($school, 'staff', $p['id']); $b = jread($d.'/bio.json', []);
if (empty($b['approved']) || empty($b['bio'])) return null;
$row = ['id'=>$p['id'], 'name'=>$p['name'], 'role'=>$p['sub'], 'bio'=>$b['bio'], 'a'=>($b['answers'] ?? new stdClass), 'photo'=>''];
$fp = $d.'/face.jpg'; if (is_file($fp)) $row['photo'] = base64_encode(file_get_contents($fp));
return $row;
}
if ($action === 'bios_public'){
$r = roster($school, 'staff'); if ($r === null) fail('Could not read the staff list right now.', 502);
$out = []; foreach ($r as $p){ if (strpos($p['id'], 'recTEST') === 0) continue; $row = bio_public_row($school, $p); if ($row) $out[] = $row; }
$out = array_merge($out, bio_volunteers($school, $out));
$out = array_merge($out, bio_pending($school, $r, $out));
/* featured bios (owner / founder): public site information kept in hive/featured-bios.json, shown first at every school */
$fb = @json_decode((string)@file_get_contents(__DIR__.'/featured-bios.json'), true); if (is_array($fb)) $out = array_merge($fb, $out);
echo json_encode(['school'=>$school, 'staff'=>$out]); exit;
}
/* ---- ELC Children Check (built 11/30/26). One row per School Readiness child: certificate, rates, copay, gap fee, what ProCare bills,
   days ELC paid vs days here, and what to fix. Directors and the owner (through the director door) only.
   Kept in hive-vault/<school>/elc-check/current.json (+ a dated copy in history/ on every save). Each child's row is also copied into
   their Student File (people/student/<rec>/elc.json) and the certificate date goes onto the ELC payment certificate item. ---- */
function elcchk_dir($school){ $d = school_dir($school); if (!$d) return null; $p = $d.'/elc-check'; if (!is_dir($p)) @mkdir($p, 0750, true); if (!is_dir($p.'/history')) @mkdir($p.'/history', 0750, true); return is_dir($p) ? $p : null; }
function elcchk_all($school){ $d = elcchk_dir($school); if (!$d) return ['rows'=>[]]; $c = jread($d.'/current.json', ['rows'=>[]]); if (!is_array($c['rows'] ?? null)) $c['rows'] = []; return $c; }
function elcchk_num($v){ if ($v === '' || $v === null) return ''; if (!is_numeric($v)) return ''; return round((float)$v, 2); }
function elcchk_calc($r){
  $rate = $r['rate'] ?? ''; $cp = $r['copay'] ?? ''; $pv = $r['priv'] ?? ''; $o = ['elcDay'=>'', 'copayWk'=>'', 'gap'=>'', 'issues'=>[], 'days'=>null];
  if ($rate !== '' && $cp !== '') $o['elcDay'] = round($rate - $cp, 2);
  if ($cp !== '') $o['copayWk'] = round($cp * 5, 2);
  if ($pv !== '' && $rate !== '') $o['gap'] = round(max(0, $pv - $rate * 5), 2);
  if (empty($r['ended'])){
    if ($o['elcDay'] !== '' && ($r['procElc'] ?? '') !== '' && abs($r['procElc'] - $o['elcDay']) > 0.005) $o['issues'][] = 'ELC daily in ProCare';
    if ($o['copayWk'] !== '' && ($r['procCopay'] ?? '') !== '' && abs($r['procCopay'] - $o['copayWk']) > 0.005) $o['issues'][] = 'Copay in ProCare';
    if ($o['gap'] !== '' && ($r['procGap'] ?? '') !== '' && abs($r['procGap'] - $o['gap']) > 0.005) $o['issues'][] = 'Gap fee in ProCare';
  }
  $t = (string)($r['through'] ?? ''); if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $t)) $o['days'] = (int)floor((strtotime($t) - strtotime(date('Y-m-d'))) / 86400);
  return $o;
}
function elcchk_alerts($school){
  $o = []; $c = elcchk_all($school); $fix = 0;
  foreach ($c['rows'] as $r){
    if (!empty($r['ended'])) continue;
    $k = elcchk_calc($r); $nm = (string)($r['name'] ?? 'A child');
    $h = !empty($r['rec']) ? 'files.html?kind=student&open='.rawurlencode($r['rec']).'&doc=elcpay' : 'elc-check.html';
    if ($k['days'] !== null && $k['days'] < 0) $o[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'ELC', 'doc'=>'elcchk', 'href'=>$h, 'label'=>'ELC certificate for '.$nm.' EXPIRED '.date('n/j', strtotime($r['through'])).'. Full private tuition applies until a new certificate is filed', 'status'=>'expired', 'red'=>true];
    elseif ($k['days'] !== null && $k['days'] <= 14) $o[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'ELC', 'doc'=>'elcchk', 'href'=>$h, 'label'=>'ELC certificate for '.$nm.' expires '.date('n/j', strtotime($r['through'])).' ('.$k['days'].' day'.($k['days'] === 1 ? '' : 's').'). The parent sees a 2-week notice in My Child', 'status'=>'soon', 'red'=>true];
    if ($k['issues'] || (($r['status'] ?? '') === 'open')) $fix++;
  }
  if ($fix) $o[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'ELC', 'doc'=>'elcchk', 'href'=>'elc-check.html', 'label'=>$fix.' ELC child'.($fix === 1 ? '' : 'ren').' with a billing or certificate item to fix. Open the ELC Children Check', 'status'=>'missing', 'red'=>false];
  return $o;
}
function elcchk_for_child($school, $rec){ foreach (elcchk_all($school)['rows'] as $r){ if (($r['rec'] ?? '') === $rec) return $r; } return null; }
if (strpos($action, 'elcchk_') === 0){
if (!$isDir) fail('Only a director or the owner can open the ELC Children Check.', 403);
$ed = elcchk_dir($school); if (!$ed) fail('Could not open the ELC storage.', 500);
if ($action === 'elcchk_get'){
  $c = elcchk_all($school); $rows = [];
  foreach ($c['rows'] as $r){ $r['calc'] = elcchk_calc($r); $rows[] = $r; }
  echo json_encode(['school'=>$school, 'rows'=>$rows, 'updated'=>$c['updated'] ?? '', 'by'=>$c['by'] ?? '', 'today'=>date('Y-m-d')]); exit;
}
if ($action === 'elcchk_save'){
  $in = $input['rows'] ?? null; if (!is_array($in)) fail('Nothing to save');
  if (count($in) > 300) fail('Too many rows');
  $T = function($v, $n = 120){ return mb_substr(trim(strip_tags((string)$v)), 0, $n); };
  $D = function($v){ $v = trim((string)$v); return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : ''; };
  $rows = [];
  foreach ($in as $x){ if (!is_array($x)) continue; $nm = $T($x['name'] ?? '', 60); if ($nm === '') continue;
    $rec = (string)($x['rec'] ?? ''); if ($rec !== '' && !preg_match('/^rec[A-Za-z0-9]{10,20}$/', $rec)) $rec = '';
    $st = in_array(($x['status'] ?? ''), ['open', 'fixed', 'ok'], true) ? $x['status'] : 'ok';
    $rows[] = ['id'=>preg_match('/^[a-z0-9]{6,16}$/', (string)($x['id'] ?? '')) ? $x['id'] : substr(md5(uniqid('', true)), 0, 10), 'name'=>$nm, 'rec'=>$rec,
      'care'=>$T($x['care'] ?? '', 6), 'unit'=>(($x['unit'] ?? 'FT') === 'PT' ? 'PT' : 'FT'), 'cert'=>$T($x['cert'] ?? '', 20), 'enroll'=>$T($x['enroll'] ?? '', 20), 'hh'=>$T($x['hh'] ?? '', 20),
      'start'=>$D($x['start'] ?? ''), 'through'=>$D($x['through'] ?? ''), 'redet'=>$D($x['redet'] ?? ''),
      'rate'=>elcchk_num($x['rate'] ?? ''), 'copay'=>elcchk_num($x['copay'] ?? ''), 'priv'=>elcchk_num($x['priv'] ?? ''), 'vpk'=>!empty($x['vpk']),
      'procElc'=>elcchk_num($x['procElc'] ?? ''), 'procCopay'=>elcchk_num($x['procCopay'] ?? ''), 'procGap'=>elcchk_num($x['procGap'] ?? ''), 'disc'=>elcchk_num($x['disc'] ?? ''),
      'month'=>preg_match('/^\d{4}-\d{2}$/', (string)($x['month'] ?? '')) ? $x['month'] : '', 'paid'=>elcchk_num($x['paid'] ?? ''), 'here'=>elcchk_num($x['here'] ?? ''),
      'ended'=>!empty($x['ended']), 'endNote'=>$T($x['endNote'] ?? '', 200), 'fix'=>$T($x['fix'] ?? '', 400), 'status'=>$st, 'notes'=>$T($x['notes'] ?? '', 600)];
  }
  $by = $T($input['by'] ?? '', 40);
  $c = ['rows'=>$rows, 'updated'=>gmdate('c'), 'by'=>$by];
  jwrite($ed.'/current.json', $c); jwrite($ed.'/history/'.date('Y-m-d').'.json', $c);
  foreach ($rows as $r){ if ($r['rec'] === '' || strpos($r['rec'], 'recTEST') === 0) continue;
    $pd = pdir($school, 'student', $r['rec']); jwrite($pd.'/elc.json', array_merge($r, ['calc'=>elcchk_calc($r), 'savedAt'=>gmdate('c')]));
    if ($r['through'] !== '' && empty($r['ended'])){ $mf = $pd.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]); if (!is_array($meta['docs'])) $meta['docs'] = []; $cur = (array)($meta['docs']['elcpay'] ?? []); if (($cur['exp'] ?? '') !== $r['through']){ $cur['exp'] = $r['through']; $meta['docs']['elcpay'] = $cur; jwrite($mf, $meta); } } }
  $out = []; foreach ($rows as $r){ $r['calc'] = elcchk_calc($r); $out[] = $r; }
  echo json_encode(['ok'=>true, 'rows'=>$out, 'updated'=>$c['updated'], 'by'=>$by]); exit;
}
if ($action === 'elcchk_history'){ $o = []; foreach (glob($ed.'/history/*.json') ?: [] as $f) $o[] = basename($f, '.json'); rsort($o); echo json_encode(['days'=>array_slice($o, 0, 60)]); exit; }
fail('Unknown ELC check action');
}
/* ---- Weekly FTE report (replaces the corporate Google Form). Directors only.
   Each school has its own sheet of up to 20 weeks in hive-vault/<school>/fte/current.json. When a sheet is full and the next week is saved,
   the full sheet is filed in hive-vault/<school>/fte/archive/ and a new sheet starts. ---- */
function fte_dir($school){ $d = school_dir($school); if (!$d) return null; $p = $d.'/fte'; if (!is_dir($p)) @mkdir($p, 0750, true); if (!is_dir($p.'/archive')) @mkdir($p.'/archive', 0750, true); return is_dir($p) ? $p : null; }
function fte_monday($date){ $t = strtotime($date.' 12:00:00'); $n = (int)date('N', $t); return date('Y-m-d', $t - ($n - 1) * 86400); }
function fte_target_week(){ $n = (int)date('N'); $mon = fte_monday(date('Y-m-d')); return $n >= 5 ? date('Y-m-d', strtotime($mon.' +7 days')) : $mon; }
function fte_have_week($school, $wk){ $d = fte_dir($school); if (!$d) return true; $c = jread($d.'/current.json', ['rows'=>[], 'carry'=>null]); foreach ($c['rows'] as $r){ if (($r['week'] ?? '') === $wk) return true; } foreach (glob($d.'/archive/*.json') ?: [] as $f){ $a = jread($f, ['rows'=>[]]); foreach ($a['rows'] as $r){ if (($r['week'] ?? '') === $wk) return true; } } return false; }
if (strpos($action, 'fte_') === 0){
if (!$isDir) fail('Only a director can use the FTE report.', 403);
$d = fte_dir($school); if (!$d) fail('Could not open the FTE storage.', 500);
$cf = $d.'/current.json';
if ($action === 'fte_list'){
$c = jread($cf, ['rows'=>[], 'carry'=>null]); $arch = [];
foreach (glob($d.'/archive/*.json') ?: [] as $f){ $a = jread($f, null); if (!$a || empty($a['rows'])) continue; $arch[] = ['file'=>basename($f), 'first'=>$a['rows'][0]['week'], 'last'=>$a['rows'][count($a['rows']) - 1]['week'], 'count'=>count($a['rows']), 'filed'=>$a['filed'] ?? '']; }
usort($arch, function($x, $y){ return strcmp($y['first'], $x['first']); });
echo json_encode(['school'=>$school, 'rows'=>$c['rows'], 'carry'=>$c['carry'] ?? null, 'archives'=>$arch, 'targetWeek'=>fte_target_week(), 'max'=>20]); exit;
}
if ($action === 'fte_archive_get'){
$name = basename($input['file'] ?? ''); if (!preg_match('/^[A-Za-z0-9._-]+\.json$/', $name)) fail('Bad file'); $p = $d.'/archive/'.$name; if (!is_file($p)) fail('Not found', 404);
echo json_encode(jread($p, ['rows'=>[]])); exit;
}
if ($action === 'fte_save'){
$in = $input['row'] ?? []; if (!is_array($in)) fail('Missing report');
$wk = $in['week'] ?? ''; if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $wk) || !strtotime($wk)) fail('Pick the week this report is for');
$wk = fte_monday($wk);
$num = function($k, $money = false) use ($in){ $v = $in[$k] ?? ''; if ($v === '' || $v === null) fail('Fill in every number (use 0 if none): '.$k); if (!is_numeric($v) || $v < 0) fail('Numbers cannot be negative: '.$k); return $money ? round((float)$v, 2) : round((float)$v, 2); };
$row = ['week'=>$wk, 'ar'=>$num('ar', true), 'selfpay'=>$num('selfpay', true), 'subsidy'=>$num('subsidy', true), 'fte'=>$num('fte'), 'capacity'=>$num('capacity'), 'enrolled'=>$num('enrolled'), 'payroll'=>$num('payroll', true), 'phone'=>$num('phone'), 'internet'=>$num('internet'), 'newstarts'=>$num('newstarts'), 'unenrolled'=>$num('unenrolled'), 'special'=>$num('special'), 'staff'=>$num('staff'), 'prereg'=>$num('prereg')];
if ($row['capacity'] <= 0) fail('License capacity must be more than 0');
$row['total'] = round($row['selfpay'] + $row['subsidy'], 2); $row['occupancy'] = round($row['fte'] / $row['capacity'] * 100, 2);
$row['by'] = mb_substr(trim(strip_tags((string)($in['by'] ?? ''))), 0, 40); $row['note'] = mb_substr(trim(strip_tags((string)($in['note'] ?? ''))), 0, 300); $row['savedAt'] = gmdate('c');
foreach (glob($d.'/archive/*.json') ?: [] as $f){ $a = jread($f, ['rows'=>[]]); foreach ($a['rows'] as $r0){ if (($r0['week'] ?? '') === $wk) fail('That week is already filed in a full sheet in the vault. Pick a different week.'); } }
$c = jread($cf, ['rows'=>[], 'carry'=>null]); $found = false;
foreach ($c['rows'] as $i => $r0){ if (($r0['week'] ?? '') === $wk){ $c['rows'][$i] = $row; $found = true; } }
if (!$found){
if (count($c['rows']) >= 20){ // the sheet is full: file it in the vault and start a new sheet
$first = $c['rows'][0]['week']; $last = $c['rows'][count($c['rows']) - 1]['week'];
jwrite($d.'/archive/FTE-sheet-'.$first.'-to-'.$last.'.json', ['school'=>$school, 'rows'=>$c['rows'], 'filed'=>gmdate('c')]);
$c = ['rows'=>[], 'carry'=>$c['rows'][count($c['rows']) - 1]];
}
$c['rows'][] = $row;
}
usort($c['rows'], function($a, $b){ return strcmp($a['week'], $b['week']); });
jwrite($cf, $c); echo json_encode(['ok'=>true, 'rows'=>$c['rows'], 'carry'=>$c['carry'] ?? null]); exit;
}
if ($action === 'fte_delete'){
$wk = $input['week'] ?? ''; $c = jread($cf, ['rows'=>[], 'carry'=>null]); $c['rows'] = array_values(array_filter($c['rows'], function($r) use ($wk){ return ($r['week'] ?? '') !== $wk; })); jwrite($cf, $c); echo json_encode(['ok'=>true, 'rows'=>$c['rows']]); exit;
}
if ($action === 'fte_file_sheet'){
$c = jread($cf, ['rows'=>[], 'carry'=>null]); if (!$c['rows']) fail('The sheet is empty.');
$first = $c['rows'][0]['week']; $last = $c['rows'][count($c['rows']) - 1]['week'];
jwrite($d.'/archive/FTE-sheet-'.$first.'-to-'.$last.'.json', ['school'=>$school, 'rows'=>$c['rows'], 'filed'=>gmdate('c')]);
jwrite($cf, ['rows'=>[], 'carry'=>$c['rows'][count($c['rows']) - 1]]); echo json_encode(['ok'=>true]); exit;
}
fail('Unknown FTE action');
}
/* ---- Standard Operating Procedures: everyone at the school can read; changing times needs a director PIN ---- */
function sop_file($school){ $d = school_dir($school); return $d ? $d.'/sop.json' : null; }
function sop_dir_ok($school, $isDir, $pins, $dp){
if ($isDir) return true;
$dp = strtoupper(trim((string)$dp)); if ($dp === '') return false;
$dr = $pins[$dp] ?? ''; $want = ($school === 'Sanford') ? 'director-sanford' : 'director-deland';
return ($dr === $want || $dr === 'owner');
}
if ($action === 'sop_public'){
$f = sop_file($school); $d = ($f && is_file($f)) ? jread($f, []) : [];
echo json_encode(['school'=>$school, 'rooms'=>(isset($d['rooms']) && is_array($d['rooms']) && $d['rooms']) ? $d['rooms'] : new stdClass]); exit;
}
if ($action === 'sop_get'){
$f = sop_file($school); $d = ($f && is_file($f)) ? jread($f, []) : [];
echo json_encode(['school'=>$school, 'data'=>(empty($d) ? new stdClass : $d), 'canEdit'=>$isDir]); exit;
}
if ($action === 'sop_auth'){
echo json_encode(['ok'=>sop_dir_ok($school, $isDir, $pins, $input['dirpin'] ?? '')]); exit;
}
if ($action === 'sop_save'){
if (!sop_dir_ok($school, $isDir, $pins, $input['dirpin'] ?? '')) fail('A director has to enter their PIN to change the schedule.', 403);
$data = $input['data'] ?? null; if (!is_array($data)) fail('Nothing to save.');
$keep = []; foreach (['rooms', 'staff', 'timeline', 'days', 'opening', 'closing', 'procVer'] as $k){ if (array_key_exists($k, $data)) $keep[$k] = $data[$k]; }
$json = json_encode($keep); if ($json === false || strlen($json) > 400000) fail('That is too much to save.');
$f = sop_file($school); if (!$f) fail('Could not save right now.', 500);
$old = is_file($f) ? jread($f, []) : []; foreach (['opening', 'closing'] as $k){ if (!array_key_exists($k, $keep) && isset($old[$k])) $keep[$k] = $old[$k]; }
jwrite($f, $keep);
$lf = dirname($f).'/sop_log.json'; $lg = jread($lf, []); $lg[] = ['at'=>gmdate('c'), 'by'=>($isDir ? 'director' : 'director PIN entered on a teacher login'), 'what'=>mb_substr((string)($input['what'] ?? ''), 0, 120)];
if (count($lg) > 300) $lg = array_slice($lg, -300); jwrite($lf, $lg);
echo json_encode(['ok'=>true]); exit;
}

/* Opening / Closing check-offs (12/8/26, Mrs. Bear): every step on the Opening and Closing checklists gets a check with who and when, per day, per school. Any staff or director of that school. */
function sopck_file($school){ $d = school_dir($school); return $d ? $d.'/sop_checks.json' : null; }
/* 12/16/26 (Mrs. Bear): every saved day (the file keeps 70 days) for the Checklist History tab. Directors and the owner only. */
if ($action === 'sop_chk_all'){
if (!$isDir) fail('Directors only.', 403);
$f = sopck_file($school); $all = ($f && is_file($f)) ? jread($f, []) : []; if (!is_array($all)) $all = []; ksort($all);
echo json_encode(['ok'=>true, 'days'=>$all ? $all : new stdClass]); exit;
}
if ($action === 'sop_chk_get' || $action === 'sop_chk_set'){
if ($isParent) fail('Not available.', 403);
$f = sopck_file($school); if (!$f) fail('Could not open the checklist right now.', 500);
$all = is_file($f) ? jread($f, []) : []; if (!is_array($all)) $all = [];
$tz = new DateTimeZone('America/New_York'); $today = (new DateTime('now', $tz))->format('Y-m-d');
$day = (string)($input['date'] ?? $today); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) $day = $today;
if ($action === 'sop_chk_set'){
  /* 12/21/26 (Mrs. Bear): directors can fill in a missed day from the 2-month calendar (Checklist History). Staff: today only. */
  $late = false;
  if ($day !== $today){ $lim = (new DateTime('now', $tz))->modify('-62 days')->format('Y-m-d');
    if (!$isDir) fail('Only today\'s checklist can be checked off. A director can fill in an earlier day.');
    if ($day > $today || $day < $lim) fail('Pick a day in the last 2 months.'); $late = true; }
  $list = (string)($input['list'] ?? ''); if (!in_array($list, ['opening', 'closing'], true)) fail('Pick opening or closing.');
  $key = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($input['key'] ?? '')); if ($key === '' || strlen($key) > 40) fail('Bad step.');
  $by = mb_substr(trim(preg_replace('/\s+/', ' ', (string)($input['by'] ?? ''))), 0, 40); if ($by === '') $by = $isDir ? 'Director' : 'Staff';
  if (!empty($input['on'])) $all[$day][$list][$key] = $late ? ['by'=>$by, 'at'=>gmdate('c'), 'late'=>true] : ['by'=>$by, 'at'=>gmdate('c')]; else unset($all[$day][$list][$key]);
  $cut = (new DateTime('now', $tz))->modify('-70 days')->format('Y-m-d'); foreach (array_keys($all) as $d0){ if ($d0 < $cut) unset($all[$d0]); }
  jwrite($f, $all);
}
echo json_encode(['ok'=>true, 'date'=>$day, 'checks'=>(isset($all[$day]) && $all[$day]) ? $all[$day] : new stdClass]); exit;
}

/* 12/15/26 (Mrs. Bear): today's Opening/Closing count ("5 of 11 done" + what is still missing), sent by sop-run.js each time the
   checklist changes. The Director Portal bar and the phone alerts (alerts.inc.php hive_sop_sum) read it. */
if ($action === 'sop_sum_set'){
if ($isParent) fail('Not available.', 403);
$list = (string)($input['list'] ?? ''); if (!in_array($list, ['opening', 'closing'], true)) fail('Pick opening or closing.');
$tot = max(0, min(200, (int)($input['total'] ?? 0))); $dn = max(0, min($tot, (int)($input['done'] ?? 0)));
$miss = []; foreach (array_slice((array)($input['missing'] ?? []), 0, 20) as $m0){ $m0 = mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string)$m0))), 0, 80); if ($m0 !== '') $miss[] = $m0; }
$d = school_dir($school); if (!$d) fail('Could not save right now.', 500);
$f = $d.'/sop_sum.json'; $all = jread($f, []); if (!is_array($all)) $all = [];
$day = (new DateTime('now', new DateTimeZone('America/New_York')))->format('Y-m-d');
$all[$day][$list] = ['done'=>$dn, 'total'=>$tot, 'missing'=>$miss, 'at'=>gmdate('c')];
ksort($all); $all = array_slice($all, -10, null, true); jwrite($f, $all);
echo json_encode(['ok'=>true]); exit;
}
function to_file($school){ $d = school_dir($school); return $d ? $d.'/timeoff.json' : null; }
function to_ymd($v){ $v=(string)$v; return preg_match('/^\d{4}-\d{2}-\d{2}$/',$v) ? $v : ''; }
if ($action === 'to_submit'){
$name = mb_substr(trim((string)($input['name'] ?? '')), 0, 60); if ($name === '') fail('Pick your name.');
$type = (string)($input['type'] ?? ''); if (!in_array($type, ['Vacation','Personal time','Bereavement','Unpaid time off','Other'], true)) fail('Pick the kind of time off.');
$from = to_ymd($input['from'] ?? ''); $to = to_ymd($input['to'] ?? ''); if (!$from || !$to || $to < $from) fail('Check the dates.');
$tz = new DateTimeZone('America/New_York'); $today = new DateTime('now', $tz); $today->setTime(0,0);
$fd = DateTime::createFromFormat('Y-m-d', $from, $tz); if (!$fd) fail('Check the dates.'); $fd->setTime(0,0);
$notice = (int)$today->diff($fd)->format('%r%a');
$esig = (string)($input['esig'] ?? ''); if ($esig !== '' && !(strpos($esig, 'data:image/png;base64,') === 0 && strlen($esig) < 120000)) $esig = '';
$f = to_file($school); if (!$f) fail('Could not save right now.', 500);
$all = jread($f, []); if (count($all) > 600) fail('Too many requests on file. Ask your director.');
$id = 'to_'.bin2hex(random_bytes(5));
$all[] = ['id'=>$id,'name'=>$name,'type'=>$type,'from'=>$from,'to'=>$to,'hours'=>mb_substr(trim((string)($input['hours'] ?? '')),0,40),'reason'=>mb_substr(trim((string)($input['reason'] ?? '')),0,400),'covered'=>mb_substr(trim((string)($input['covered'] ?? '')),0,200),'at'=>gmdate('c'),'notice'=>$notice,'short'=>($notice < 14),'status'=>'pending','note'=>'','esig'=>$esig];
jwrite($f, $all);
hive_notify($school, 'Time off request: '.preg_replace('/\s+\S+$/', '', $name).($notice < 14 ? ' (UNDER 2 WEEKS)' : ''), [$name.' sent an Employee Vacation Request for '.$from.($to !== $from ? ' to '.$to : '').'.', ($notice < 14 ? 'It is under the two-week requirement ('.$notice.' days ahead).' : 'It meets the two-week requirement.'), 'It is waiting for your signature in the Standard Operating Procedures card, Time Off tab.']);
echo json_encode(['ok'=>true,'short'=>($notice < 14),'notice'=>$notice]); exit;
}
if ($action === 'to_count'){
if (!$isDir){ echo json_encode(['count'=>0,'short'=>0]); exit; }
$f = to_file($school); $all = ($f && is_file($f)) ? jread($f, []) : []; $n = 0; $sh = 0;
foreach ($all as $r){ if (($r['status'] ?? '') === 'pending'){ $n++; if (!empty($r['short'])) $sh++; } }
$cw = 0; $sr = roster($school, 'staff');
if ($sr){ foreach ($sr as $p0){ if (strpos($p0['id'], 'recTEST') === 0) continue; foreach (jread(pdir($school, 'staff', $p0['id']).'/certs.json', []) as $c0){ if (empty($c0['signedAt'])) $cw++; } } }
$pf0 = pend_f($school); $pd0 = $pf0 ? jread($pf0, []) : []; $pn = 0; foreach ($pd0 as $q0){ $cw += count($q0['certs'] ?? []); $pn++; }
$cl = function_exists('hive_sop_sum') ? hive_sop_sum($school, 'closing') : null;
echo json_encode(['count'=>$n,'short'=>$sh,'certs'=>$cw,'newnames'=>$pn,'closing'=>$cl]); exit;
}
if ($action === 'to_approved'){
$f = to_file($school); $all = ($f && is_file($f)) ? jread($f, []) : []; $out = [];
$pend = [];
foreach ($all as $r){ $s0 = $r['status'] ?? ''; if ($s0 === 'approved') $out[] = ['name'=>$r['name'],'from'=>$r['from'],'to'=>$r['to'],'hours'=>(string)($r['hours'] ?? '')]; elseif ($s0 === 'pending') $pend[] = ['from'=>$r['from'],'to'=>$r['to'],'hours'=>(string)($r['hours'] ?? '')]; }
/* pending requests: dates only, never the name or reason (used for the clash warning) */
echo json_encode(['approved'=>$out,'pending'=>$pend]); exit;
}
if ($action === 'to_list'){
if (!sop_dir_ok($school, $isDir, $pins, $input['dirpin'] ?? '')) fail('Directors only.', 403);
$f = to_file($school); $all = ($f && is_file($f)) ? jread($f, []) : [];
echo json_encode(['requests'=>array_reverse($all)]); exit;
}
if ($action === 'to_decide'){
if (!sop_dir_ok($school, $isDir, $pins, $input['dirpin'] ?? '')) fail('Directors only.', 403);
$id = (string)($input['id'] ?? ''); $st = (string)($input['status'] ?? ''); if (!in_array($st, ['approved','denied','pending'], true)) fail('Bad choice.');
$f = to_file($school); $all = ($f && is_file($f)) ? jread($f, []) : []; $hit = null;
foreach ($all as $i => $r){ if (($r['id'] ?? '') === $id){ $all[$i]['status'] = $st; $all[$i]['note'] = mb_substr(trim((string)($input['note'] ?? '')),0,300); $all[$i]['decidedAt'] = gmdate('c'); $sg = (string)($input['sig'] ?? ''); if ($sg !== '' && strpos($sg, 'data:image/png;base64,') === 0 && strlen($sg) < 120000) $all[$i]['sig'] = $sg; $all[$i]['signer'] = mb_substr(trim((string)($input['signer'] ?? '')),0,60); $us = (string)($input['use'] ?? ''); $all[$i]['use'] = in_array($us, ['vacation','personal'], true) ? $us : ''; $hit = $all[$i]; } }
if (!$hit) fail('Request not found.', 404);
jwrite($f, $all);
/* approved time off goes onto the schedule as OUT days (weekdays only) */
$sf = sop_file($school); $sd = ($sf && is_file($sf)) ? jread($sf, []) : [];
if (!isset($sd['days']) || !is_array($sd['days'])) $sd['days'] = [];
$tag = 'Approved time off ['.$id.']';
foreach ($sd['days'] as $dk => $dv){ if (isset($dv['staff']) && is_array($dv['staff'])){ $sd['days'][$dk]['staff'] = array_values(array_filter($dv['staff'], function($o) use ($tag){ return ($o['note'] ?? '') !== $tag; })); } }
if ($st === 'approved'){
 $d = new DateTime($hit['from']); $e = new DateTime($hit['to']); $n = 0;
 while ($d <= $e && $n < 120){ if ((int)$d->format('N') <= 5){ $k = $d->format('Y-m-d'); if (!isset($sd['days'][$k]) || !is_array($sd['days'][$k])) $sd['days'][$k] = []; if (!isset($sd['days'][$k]['staff']) || !is_array($sd['days'][$k]['staff'])) $sd['days'][$k]['staff'] = []; $sd['days'][$k]['staff'][] = ['name'=>$hit['name'],'off'=>true,'note'=>$tag]; } $d->modify('+1 day'); $n++; }
}
if ($sf) jwrite($sf, $sd);
/* file the decision in the staff member's own file (director-only view in Files) */
try{
 $sr2 = roster($school, 'staff'); $pid = '';
 if (is_array($sr2)){ foreach ($sr2 as $p2){ if (mb_strtolower(trim($p2['name'])) === mb_strtolower(trim($hit['name']))){ $pid = $p2['id']; break; } } }
 if ($pid !== '' && strpos($pid, 'pend_') !== 0){
  $pd = pdir($school, 'staff', $pid); $tf2 = $pd.'/timeoff.json'; $tl = jread($tf2, []); if (!is_array($tl)) $tl = [];
  $tl = array_values(array_filter($tl, function($x) use ($id){ return ($x['id'] ?? '') !== $id; }));
  if ($st === 'approved' || $st === 'denied'){ $tl[] = ['id'=>$id,'status'=>$st,'type'=>$hit['type'],'from'=>$hit['from'],'to'=>$hit['to'],'hours'=>$hit['hours'] ?? '','reason'=>$hit['reason'] ?? '','use'=>$hit['use'] ?? '','signer'=>$hit['signer'] ?? '','decidedAt'=>$hit['decidedAt'] ?? '','requestedAt'=>$hit['at'] ?? '','short'=>!empty($hit['short']),'notice'=>$hit['notice'] ?? null,'note'=>$hit['note'] ?? '','esig'=>$hit['esig'] ?? '','sig'=>$hit['sig'] ?? '']; }
  usort($tl, function($a, $b){ return strcmp($b['from'], $a['from']); });
  jwrite($tf2, $tl);
 }
}catch(Throwable $e){}
echo json_encode(['ok'=>true]); exit;
}
/* ---- Spanish bios (12/8/26): a staff member can answer My Bio in Spanish. Her answers are translated to English for the bio card;
   the Spanish she wrote is kept as answers_es. Language per staff member: vault _staff_lang.json (director sets it on the bio box),
   else hive/staff-lang.json in the repo (matched by name). Translation: Claude (hive-claude-key.php), else Google Translate. ---- */
/* languages My Bio can ask in (12/8/26: Spanish for Damary, Farsi for Gul). Original answers kept as answers_orig (Spanish also as answers_es). */
function bio_lang_ok($l){ $l = (string)$l; return in_array($l, ['es', 'fa'], true) ? $l : 'en'; }
function bio_es_part($input, $keys){
 $l = bio_lang_ok($input['lang'] ?? ''); if ($l === 'en' || !is_array($input['a_es'] ?? null)) return [];
 $es = []; foreach ($keys as $k){ $es[$k] = bio_clean($input['a_es'][$k] ?? '', $k === 'years' ? 4 : 700); }
 return $l === 'es' ? ['lang'=>'es', 'answers_es'=>$es, 'answers_orig'=>$es] : ['lang'=>$l, 'answers_orig'=>$es];
}
function bio_lang_file($school){ $d = school_dir($school); return $d ? $d.'/_staff_lang.json' : null; }
function bio_lang_map($school){
 $f = bio_lang_file($school); $m = $f ? jread($f, []) : []; return is_array($m) ? $m : [];
}
function bio_lang_of($school, $p, $m){
 if (isset($m[$p['id']])) return bio_lang_ok($m[$p['id']]);
 $v = @json_decode((string)@file_get_contents(__DIR__.'/staff-lang.json'), true); if (!is_array($v)) return 'en';
 foreach ($v as $e){ if (($e['school'] ?? '') !== $school || empty($e['match'])) continue;
  foreach (explode('|', $e['match']) as $nm){ $nm = trim($nm); if ($nm !== '' && stripos($p['name'], $nm) !== false) return bio_lang_ok($e['lang'] ?? 'en'); } }
 return 'en';
}
function bio_claude_key(){
 foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d0){ if (file_exists($d0.'/hive-claude-key.php')){ include_once $d0.'/hive-claude-key.php'; } }
 return (defined('CLAUDE_KEY') && strpos(CLAUDE_KEY, 'sk-ant-') === 0) ? CLAUDE_KEY : '';
}
function bio_tr_claude($texts, $to){
 $key = bio_claude_key(); if ($key === '') return null;
 $props = []; foreach ($texts as $k => $v) $props[$k] = ['type' => 'string'];
 $lang = $to === 'es' ? 'Spanish (simple, warm, everyday Latin American Spanish)' : ($to === 'fa' ? 'Farsi / Persian (simple, warm, everyday Persian in Persian script)' : 'English (natural, warm American English)');
 $sys = 'You translate a preschool teacher\'s own words for her staff bio. Translate each value into '.$lang.'. Keep her meaning, voice and first person. Fix only obvious spelling. Do not add facts. Keep names of people and places as written. If a value is empty, return it empty. Values may mix another language (such as Spanish or Farsi/Persian/Dari) and English or have misspellings: translate every non-target-language word, so the result reads fully in the target language. If a value is already fully in the target language, return it as is (light spelling fixes only).';
 $req = ['model' => 'claude-sonnet-5-5', 'max_tokens' => 3000, 'system' => $sys,
  'output_config' => ['format' => ['type' => 'json_schema', 'schema' => ['type' => 'object', 'additionalProperties' => false, 'properties' => $props, 'required' => array_keys($props)]]],
  'messages' => [['role' => 'user', 'content' => json_encode($texts, JSON_UNESCAPED_UNICODE)]]];
 foreach (['claude-sonnet-5-5', 'claude-haiku-5-5'] as $model){
  $req['model'] = $model;
  $ch = curl_init('https://api.anthropic.com/v1/messages');
  curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 45,
   CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-api-key: '.$key, 'anthropic-version: 2026-10-21'], CURLOPT_POSTFIELDS => json_encode($req)]);
  $raw = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  if ($code !== 200) continue;
  $res = json_decode($raw ?: '{}', true); $txt = '';
  foreach (($res['content'] ?? []) as $b) if (($b['type'] ?? '') === 'text') $txt .= $b['text'];
  $o = json_decode($txt, true); if (!is_array($o)) continue;
  $out = []; foreach ($texts as $k => $v) $out[$k] = is_string($o[$k] ?? null) ? $o[$k] : $v;
  return $out;
 }
 return null;
}
function bio_tr_google($texts, $to, $from = 'auto'){
 $out = [];
 foreach ($texts as $k => $v){
  if (trim($v) === ''){ $out[$k] = ''; continue; }
  $u = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl='.($to === 'en' ? $from : 'en').'&tl='.$to.'&dt=t&q='.rawurlencode($v);
  $ch = curl_init($u); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
  $raw = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  $j = json_decode($raw ?: '', true); if ($code !== 200 || !is_array($j) || !is_array($j[0] ?? null)) return null;
  $s = ''; foreach ($j[0] as $seg) if (is_array($seg) && is_string($seg[0] ?? null)) $s .= $seg[0];
  $out[$k] = $s;
 }
 return $out;
}
if ($action === 'bio_translate'){
 if (!$isDir && !$isTeacher) fail('Staff only.', 403);
 $to = bio_lang_ok($input['to'] ?? 'en'); $from = bio_lang_ok($input['from'] ?? 'es'); if ($from === 'en') $from = 'auto';
 $texts = []; foreach ((array)($input['texts'] ?? []) as $k => $v){ $k = preg_replace('/[^a-z0-9_]/', '', strtolower((string)$k)); if ($k === '' || count($texts) >= 10) continue; $texts[$k] = bio_clean($v, 1500); }
 if (!$texts) fail('Nothing to translate.');
 $via = 'claude'; $out = bio_tr_claude($texts, $to);
 if ($out === null){ $via = 'google'; $out = bio_tr_google($texts, $to, $from); }
 if ($out === null) fail($to === 'en' ? ($from === 'fa' ? 'ترجمه الان کار نمی‌کند. یک دقیقه دیگر دوباره امتحان کنید. (Translation is not working right now.)' : 'No se pudo traducir ahora. Intente de nuevo en un minuto. (Translation is not working right now.)') : 'Translation is not working right now. Try again in a minute.', 502);
 foreach ($out as $k => $v) $out[$k] = bio_clean($v, 1500);
 echo json_encode(['texts' => $out, 'via' => $via], JSON_UNESCAPED_UNICODE); exit;
}
if ($action === 'staff_lang_set'){
 if (!$isDir) fail('Directors only.', 403);
 $id = (string)($input['id'] ?? ''); if (!preg_match('/^(rec[A-Za-z0-9]{10,20}|pend_[a-f0-9]{10})$/', $id)) fail('Bad person');
 $f = bio_lang_file($school); if (!$f) fail('Could not save right now.', 500);
 $m = bio_lang_map($school); $m[$id] = bio_lang_ok($input['lang'] ?? 'en'); jwrite($f, $m);
 echo json_encode(['ok' => true, 'lang' => $m[$id]]); exit;
}
if ($action === 'bio_submit'){
$id = $input['id'] ?? '';
if (strpos($id, 'pend_') === 0){
$ans = []; foreach ($BIO_KEYS as $k){ $ans[$k] = bio_clean($input['a'][$k] ?? '', $k === 'years' ? 4 : 700); }
$bio = bio_clean($input['bio'] ?? '', 1500);
if ($ans['why'] === '' || $bio === '') fail('Please answer at least the first question.');
$b64 = ''; if (!empty($input['b64'])){ $raw = base64_decode($input['b64'], true);
if ($raw === false || strlen($raw) < 200 || strlen($raw) > 2 * 1024 * 1024) fail('That picture is missing or too large.');
if (substr($raw, 0, 3) !== "\xFF\xD8\xFF") fail('Please use a JPG photo.'); $b64 = $input['b64']; }
$f = pend_f($school); $pd = $f ? jread($f, []) : []; $hit = false;
foreach ($pd as &$q){ if (($q['pid'] ?? '') === $id){ $hit = true; $q['bio'] = ['answers'=>$ans, 'bio'=>$bio, 'photo'=>$b64, 'at'=>gmdate('c')] + bio_es_part($input, $BIO_KEYS); $nmq = $q['name']; } } unset($q);
if (!$hit) fail('That name was not found. Add it again.'); jwrite($f, $pd);
echo json_encode(['ok'=>true, 'name'=>$nmq, 'pending'=>true]); exit;
}
$p = find_person($school, 'staff', $id); if (!$p || !empty($p['former'])) fail('Pick your name from the list.');
$d = pdir($school, 'staff', $id); $bf = $d.'/bio.json'; $old = jread($bf, []);
if (!empty($old['approved']) && !$isDir) fail('Your bio is already posted. Ask your director if you want to change it.');
$ans = []; foreach ($BIO_KEYS as $k){ $ans[$k] = bio_clean($input['a'][$k] ?? '', $k === 'years' ? 4 : 700); }
$bio = bio_clean($input['bio'] ?? '', 1500);
if ($ans['why'] === '' || $bio === '') fail('Please answer at least the first question.');
if (!empty($input['b64'])){
$raw = base64_decode($input['b64'], true);
if ($raw === false || strlen($raw) < 200 || strlen($raw) > 2 * 1024 * 1024) fail('That picture is missing or too large.');
if (substr($raw, 0, 3) !== "\xFF\xD8\xFF") fail('Please use a JPG photo.');
file_put_contents($d.'/face.jpg', $raw);
}
$new = ['answers'=>$ans, 'bio'=>$bio, 'approved'=>false, 'submittedAt'=>gmdate('c'), 'by'=>($isDir ? 'director' : 'staff')] + bio_es_part($input, $BIO_KEYS);
jwrite($bf, $new);
echo json_encode(['ok'=>true, 'name'=>$p['name']]); exit;
}
if (!$isDir) fail('Files are only available with a director PIN.', 403);

/* ---- Director actions (own school only) ---- */
$kind = $input['kind'] ?? 'staff';
if (!in_array($kind, $KINDS, true)) fail('Bad file type');
/* ---- Director Bear Chat: read-only counts across the Director Portal cards (built 11/17/26). Never writes, never calls 'attention'.
   Names come back as "First L." only. Undo: delete this block. ---- */
if ($action === 'chat_stats'){
$sn = function($n){ return short_child($n); }; $yr = date('Y'); $today = date('Y-m-d');
$st = ['school'=>$school, 'year'=>$yr];
$sr = roster($school, 'staff'); if ($sr === null) fail('Could not read the staff list right now.', 502);
$bio = ['staff'=>0, 'posted'=>[], 'waiting'=>[], 'none'=>[], 'nophoto'=>[]];
$tr = ['goal'=>$CE_GOAL, 'staff'=>0, 'met'=>[], 'some'=>[], 'none'=>[], 'unsigned'=>0, 'lessons'=>0];
$fs = ['staff'=>['people'=>0, 'peopleMissing'=>0, 'missing'=>0, 'soon'=>0, 'docs'=>[]], 'student'=>['people'=>0, 'peopleMissing'=>0, 'missing'=>0, 'soon'=>0, 'docs'=>[]]];
$addDoc = function(&$bucket, $dd, $who){ if (!in_array($dd['status'], ['missing', 'expired', 'soon', 'needdate'], true)) return; $k = $dd['key']; if (!isset($bucket[$k])) $bucket[$k] = ['label'=>$dd['label'], 'missing'=>[], 'soon'=>[]]; $bucket[$k][($dd['status'] === 'missing' || $dd['status'] === 'expired') ? 'missing' : 'soon'][] = $who; };
foreach ($sr as $p){ if (strpos($p['id'], 'recTEST') === 0) continue; $who = $sn($p['name']);
 $v = person_view($school, 'staff', $p['id'], $p); $fs['staff']['people']++; if ($v['red']) $fs['staff']['peopleMissing']++; $fs['staff']['missing'] += $v['red']; $fs['staff']['soon'] += $v['amber'];
 foreach ($v['docs'] as $dd) $addDoc($fs['staff']['docs'], $dd, $who);
 $bio['staff']++; $b = jread(pdir($school, 'staff', $p['id']).'/bio.json', []);
 if (!empty($b['approved']) && !empty($b['bio'])) $bio['posted'][] = $who; elseif (!empty($b['bio'])) $bio['waiting'][] = $who; else $bio['none'][] = $who;
 if (empty($v['face'])) $bio['nophoto'][] = $who;
 $tr['staff']++; $h = 0; $n = 0; foreach (($v['certs'] ?? []) as $c){ if (empty($c['signedAt'])) $tr['unsigned']++; if (($c['year'] ?? substr($c['date'] ?? '', 0, 4)) === $yr){ $n++; $h += (float)($c['hrs'] ?? 0); } }
 $tr['lessons'] += $n; $row = ['n'=>$who, 'hrs'=>round($h, 2), 'lessons'=>$n];
 if ($h >= $CE_GOAL) $tr['met'][] = $row; elseif ($n) $tr['some'][] = $row; else $tr['none'][] = $who;
}
$pf = pend_f($school); $pd = $pf ? jread($pf, []) : []; $bio['pendingNames'] = []; $tr['pendingNames'] = [];
foreach ($pd as $q){ $who = $sn($q['name'] ?? ''); if (!empty($q['bio']['bio'])) $bio['pendingNames'][] = $who; if (!empty($q['certs'])){ $tr['pendingNames'][] = $who; $tr['unsigned'] += count($q['certs']); } }
$stu = roster($school, 'student'); $rooms = [];
if ($stu !== null){ foreach ($stu as $p){ if (strpos($p['id'], 'recTEST') === 0) continue; $rm = $p['sub'] !== '' ? $p['sub'] : 'No room'; $rooms[$rm] = ($rooms[$rm] ?? 0) + 1;
 $v = person_view($school, 'student', $p['id'], $p); $fs['student']['people']++; if ($v['red']) $fs['student']['peopleMissing']++; $fs['student']['missing'] += $v['red']; $fs['student']['soon'] += $v['amber'];
 foreach ($v['docs'] as $dd) $addDoc($fs['student']['docs'], $dd, $sn($p['name'])); } }
$st['bios'] = $bio; $st['training'] = $tr; $st['files'] = $fs; $st['roomsEnrolled'] = $rooms;
$tf = to_file($school); $tl = ($tf && is_file($tf)) ? jread($tf, []) : []; $to = ['pending'=>[], 'short'=>0, 'upcoming'=>[]];
foreach ($tl as $r){ $s0 = $r['status'] ?? 'pending'; if ($s0 === 'pending'){ $to['pending'][] = ['n'=>$sn($r['name'] ?? ''), 'from'=>$r['from'] ?? '', 'to'=>$r['to'] ?? '', 'short'=>!empty($r['short'])]; if (!empty($r['short'])) $to['short']++; }
 elseif ($s0 === 'approved' && ($r['to'] ?? '') >= $today) $to['upcoming'][] = ['n'=>$sn($r['name'] ?? ''), 'from'=>$r['from'] ?? '', 'to'=>$r['to'] ?? '']; }
$st['timeoff'] = $to;
$nh = ['total'=>0, 'byStatus'=>[], 'packetIn'=>[], 'noPacket'=>[], 'trainDone'=>[], 'training'=>[], 'trainTotal'=>count($NH_TRAIN)];
foreach (nh_list_all($school) as $h){ $s0 = $h['status'] ?? 'new'; if ($s0 === 'archived') continue; $nh['total']++; $nh['byStatus'][$s0] = ($nh['byStatus'][$s0] ?? 0) + 1; $who = $sn($h['name'] ?? '');
 if (!empty($h['packet'])) $nh['packetIn'][] = $who; else $nh['noPacket'][] = $who; $d0 = nh_train_done($h); if ($d0 >= count($NH_TRAIN)) $nh['trainDone'][] = $who; else $nh['training'][] = ['n'=>$who, 'done'=>$d0]; }
$st['newhires'] = $nh;
$en = ['byStatus'=>[], 'new'=>[]]; foreach (en_list_all($school) as $x){ $s0 = $x['status'] ?? 'new'; $en['byStatus'][$s0] = ($en['byStatus'][$s0] ?? 0) + 1; if ($s0 === 'new') $en['new'][] = $sn(($x['child']['first'] ?? '').' '.($x['child']['last'] ?? '')); }
$st['enroll'] = $en;
$pdd = pp_dir($school); $oo = $pdd ? jread($pdd.'/orientation.json', []) : []; $or = ['signed'=>0, 'started'=>[]];
foreach ($oo as $x){ if (!empty($x['signed'])) $or['signed']++; else $or['started'][] = $sn($x['child'] ?? ''); }
$st['orientation'] = $or;
$up = ['byStatus'=>[], 'new'=>0]; foreach (up_all($school) as $x){ $s0 = $x['status'] ?? 'new'; $up['byStatus'][$s0] = ($up['byStatus'][$s0] ?? 0) + 1; if ($s0 === 'new') $up['new']++; }
$st['uploads'] = $up;
$st['parentPortal'] = pp_status_list($school);
echo json_encode($st); exit;
}

if ($action === 'attention'){
$items = [];
$pf = pend_f($school); $pd = $pf ? jread($pf, []) : []; $keep = [];
if ($pd){ $sr = roster($school, 'staff');
foreach ($pd as $q){ $m = null; if ($sr) foreach ($sr as $p0){ if (strcasecmp($p0['name'], $q['name']) === 0) $m = $p0; }
if ($m){ $cf = pdir($school, 'staff', $m['id']).'/certs.json'; $ex = jread($cf, []); foreach ($q['certs'] as $c){ $dup = false; foreach ($ex as $e){ if (($e['lesson'] ?? '') === $c['lesson'] && ($e['year'] ?? '') === $c['year']) $dup = true; } if (!$dup) $ex[] = $c; } jwrite($cf, $ex);
if (!empty($q['bio']['bio'])){ $bd = pdir($school, 'staff', $m['id']); if (!is_file($bd.'/bio.json')){ jwrite($bd.'/bio.json', ['answers'=>$q['bio']['answers'], 'bio'=>$q['bio']['bio'], 'approved'=>false, 'submittedAt'=>$q['bio']['at'], 'by'=>'staff']); if (!empty($q['bio']['photo'])) file_put_contents($bd.'/face.jpg', base64_decode($q['bio']['photo'])); } } }
else { $keep[] = $q; $items[] = ['kind'=>'staff', 'id'=>'', 'name'=>$q['name'], 'sub'=>'Not on staff list yet', 'doc'=>'addname', 'label'=>'Add '.$q['name'].' to the staff list ('.count($q['certs']).' training certificate'.(count($q['certs']) === 1 ? '' : 's').' waiting'.(!empty($q['bio']['bio']) ? ', bio waiting' : '').')', 'status'=>'missing', 'red'=>true]; } }
if (count($keep) !== count($pd)) jwrite($pf, $keep); }
foreach ($KINDS as $k){
$r = roster($school, $k); if ($r === null) continue;
foreach ($r as $p){ if (strpos($p['id'], 'recTEST') === 0) continue; $v = person_view($school, $k, $p['id'], $p);
foreach (($v['docs'] ?? []) as $d){
$st = $d['status'] ?? ''; if ($st !== 'missing' && $st !== 'expired' && $st !== 'soon' && $st !== 'needdate') continue;
if ($st === 'missing' && empty($d['req'])) continue;
$lbl = $d['label'];
if ($k === 'student' && $st === 'missing' && in_array($d['key'], ['imm', 'phys'], true) && !empty($p['since']) && strtotime($p['since']) < time() - 30 * 86400) $lbl = 'OVER 30 DAYS, child may not stay without it: '.$lbl;
$items[] = ['kind'=>$k, 'id'=>$p['id'], 'name'=>$p['name'], 'sub'=>$p['sub'], 'doc'=>$d['key'], 'label'=>$lbl, 'status'=>$st, 'red'=>($st === 'missing' || $st === 'expired')];
}
if ($k === 'staff'){ foreach ((jread(pdir($school, 'staff', $p['id']).'/certs.json', [])) as $c){ if (empty($c['signedAt'])) $items[] = ['kind'=>'staff', 'id'=>$p['id'], 'name'=>$p['name'], 'sub'=>$p['sub'], 'doc'=>'cert', 'label'=>'Training certificate to sign: '.($c['title'] ?? ''), 'status'=>'sign', 'red'=>true]; } }
}
}

/* ---- School-level alerts: drills, license / inspections, alerts posted by the scheduled tasks (ELC absence watch etc.) ---- */
$today0 = date('Y-m-d'); $sc0 = str_replace("'", "", $school);
$dr = at_request('GET', ['Facility Submissions'], http_build_query(['filterByFormula'=>"AND({School}='".$sc0."',FIND('DRILL:',{Details})>0)", 'pageSize'=>100, 'sort'=>[['field'=>'Date','direction'=>'desc']]]));
if (is_array($dr) && !isset($dr['error'])){
$drills = []; foreach (($dr['records'] ?? []) as $r0){ $f0 = $r0['fields'] ?? []; $dj = json_decode(explode("\n", substr($f0['Details'] ?? '', 6))[0], true); $dd0 = $f0['Date'] ?? ''; if ($dd0 === '' || !is_array($dj)) continue; $drills[] = ['date'=>$dd0, 'type'=>($dj['type'] ?? 'Fire')]; }
$sch = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School'];
if (!$drills){ $items[] = array_merge($sch, ['doc'=>'drill', 'href'=>'dcf.html?tab=drill', 'label'=>'No fire drill log on file. Enter your drills or upload the paper fire drill log', 'status'=>'missing', 'red'=>true]); }
else {
$mk = date('Y-m'); $fire = 0; foreach ($drills as $d0){ if (in_array($d0['type'], ['Fire', 'Nap-time', 'Alternate route'], true) && substr($d0['date'], 0, 7) === $mk) $fire++; }
if (!$fire){ $late = (int)date('j') >= 20; $items[] = array_merge($sch, ['doc'=>'drill', 'href'=>'dcf.html?tab=drill', 'label'=>'Fire drill for '.date('F').' not logged yet'.($late ? ' (month ends soon)' : ''), 'status'=>'missing', 'red'=>$late]); }
$since = date('Y-m-d', strtotime('-365 days')); $yr = ['Alternate route', 'Nap-time', 'Lockdown', 'Inclement weather'];
foreach ($yr as $ty){ $have = false; foreach ($drills as $d0){ if ($d0['type'] === $ty && $d0['date'] >= $since) $have = true; } if (!$have) $items[] = array_merge($sch, ['doc'=>'drill', 'href'=>'dcf.html?tab=drill', 'label'=>'Yearly '.strtolower($ty).' drill not logged in the last 12 months', 'status'=>'soon', 'red'=>false]); }
}
}
/* 12/1/26: monthly Physical Environment inspection (outdoor playground check is required every month) */
$pe = at_request('GET', ['Facility Submissions'], http_build_query(['filterByFormula'=>"AND({School}='".$sc0."',FIND('PHYSENV:',{Details})>0,IS_AFTER({Date},'".date('Y-m-d', strtotime(date('Y-m-01').' -1 day'))."'))", 'pageSize'=>20]));
if (is_array($pe) && !isset($pe['error']) && empty($pe['records'])){ $late = (int)date('j') >= 20; $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'drill', 'href'=>'dcf.html?tab=drill', 'label'=>'Physical environment / playground inspection for '.date('F').' not logged yet'.($late ? ' (required monthly)' : ''), 'status'=>'missing', 'red'=>$late]; }
$sd = jread(school_dir($school).'/_school_dates.json', []);
foreach (['license'=>'DCF child care license renewal', 'fireinsp'=>'Fire marshal inspection', 'healthinsp'=>'Health department inspection'] as $k0 => $lb0){
$dt0 = $sd[$k0] ?? '';
if ($dt0 === ''){ $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'dates', 'href'=>'director.html#schooldates', 'label'=>'Enter the date: '.$lb0, 'status'=>'needdate', 'red'=>false]; continue; }
$days = (int)floor((strtotime($dt0) - strtotime($today0)) / 86400);
if ($days < 0) $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'dates', 'href'=>'director.html#schooldates', 'label'=>$lb0.' was due '.$dt0, 'status'=>'expired', 'red'=>true];
elseif ($days <= 60) $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'dates', 'href'=>'director.html#schooldates', 'label'=>$lb0.' due '.$dt0.' ('.$days.' days)', 'status'=>'soon', 'red'=>($days <= 14)];
}
$pa = at_request('GET', ['Portal Alerts'], http_build_query(['filterByFormula'=>"AND({School}='".$sc0."',{Status}='Open')", 'pageSize'=>100]));
if (is_array($pa) && !isset($pa['error'])){ foreach (($pa['records'] ?? []) as $r0){ $f0 = $r0['fields'] ?? []; $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'alert', 'href'=>(($f0['Link'] ?? '') ?: ''), 'label'=>($f0['Alert'] ?? 'Needs attention'), 'status'=>'alert', 'red'=>!empty($f0['Red']), 'alertId'=>$r0['id']]; } }
foreach (elcchk_alerts($school) as $ea) $items[] = $ea;
foreach (vb_all($school) as $vb0){ if (($vb0['status'] ?? '') === 'new') $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'VPK break', 'doc'=>'vpkb', 'href'=>'vpk-break.html', 'label'=>'VPK winter break sign-up for '.($vb0['childShort'] ?? 'a child').' is waiting for your approval', 'status'=>'soon', 'red'=>false]; }
foreach (jread(vb_queue_f($school), []) as $vq0){ if (($vq0['status'] ?? '') === 'queued' && ($vq0['billWeek'] ?? '9') <= date('Y-m-d', strtotime('+11 days'))) { $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'VPK break', 'doc'=>'vpkb', 'href'=>'vpk-break.html', 'label'=>'VPK break charge for '.($vq0['child'] ?? 'a child').' ('.($vq0['desc'] ?? '').') goes on this week\'s billing run', 'status'=>'soon', 'red'=>false]; break; } }
if ((int)date('N') >= 4){ $tw = fte_target_week(); if (!fte_have_week($school, $tw)) $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'fte', 'href'=>'fte.html', 'label'=>'Weekly FTE report for the week of '.date('n/j', strtotime($tw)).' not filed yet', 'status'=>'missing', 'red'=>((int)date('N') >= 5)]; }
foreach (nh_list_all($school) as $nh0){ if (($nh0['status'] ?? 'new') !== 'new') continue; $nn = $nh0['name'] ?? ''; $lab = ''; if (!empty($nh0['packet']) && empty($nh0['final'])) $lab = 'New hire '.$nn.' signed their employee packet — review and sign your lines'; elseif (nh_train_done($nh0) >= count($NH_TRAIN)) $lab = 'New hire '.$nn.' finished all onboarding steps — check their certificates'; if ($lab !== '') $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'newhire', 'href'=>'newhires.html', 'label'=>$lab, 'status'=>'missing', 'red'=>false]; }
{ $spn = sub_pending_rows($school); if (count($spn)) $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'subflyer', 'href'=>'parent-manage.html#staffflyers', 'label'=>count($spn).' flyer'.(count($spn) === 1 ? '' : 's').' from staff waiting for you to approve ("'.mb_substr($spn[0]['subject'], 0, 40).'"'.(count($spn) > 1 ? ' and more' : '').')', 'status'=>'missing', 'red'=>false]; }
foreach (ori_refile($school) as $uo){ $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'orient', 'href'=>'parent-manage.html', 'label'=>'Parent orientation signed by '.($uo['parent'] ?? '').' for '.short_child($uo['child'] ?? '').' is not in a child\'s file yet (child not on the roster, or the name did not match)', 'status'=>'missing', 'red'=>false]; }
bl_left_retry($school);
{ $d1 = school_dir($school); $rqf = $d1 ? $d1.'/bl-staffreq-cache.json' : ''; $rqc = $rqf ? jread($rqf, []) : [];
  if (!$rqf || (time() - (int)($rqc['t'] ?? 0)) > 240){ $rqj = bl_post($school, ['action'=>'hive_staff_requests']); if (!empty($rqj['ok'])){ $rqc = ['t'=>time(), 'list'=>(array)($rqj['requests'] ?? [])]; if ($rqf) jwrite($rqf, $rqc); } }
  foreach (($rqc['list'] ?? []) as $rq){ $rd = strtotime((string)($rq['date'] ?? '')); $rn = trim((string)($rq['by'] ?? '')) !== '' ? ucfirst(strtolower(preg_split('/\s+/', trim((string)$rq['by']))[0])) : ucfirst((string)($rq['sid'] ?? 'Staff'));
    $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'blstaffreq', 'href'=>'files.html', 'label'=>trim($rn).' asked for a time change on '.($rd ? date('D n/j', $rd) : 'a day').'. Open the Bear Line, Staff hours tab, fix it and tap Mark fixed', 'status'=>'missing', 'red'=>true]; } }
{ $d0 = school_dir($school); foreach (($d0 ? jread($d0.'/bl-left-pending.json', []) : []) as $lp) $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'blleft', 'href'=>'files.html?kind='.(($lp['kind'] ?? '') === 'staff' ? 'staff' : 'student'), 'label'=>($lp['kind'] === 'staff' ? short_child($lp['name']) : short_child($lp['name'])).' was removed in the Bear’s Den but is still on the Bear Line. Bear’s Den keeps trying; tell Mrs. Bear if this stays here', 'status'=>'missing', 'red'=>true]; }
{ $rd0 = school_dir($school); $rn0 = 0; foreach (($rd0 ? (glob($rd0.'/reenroll/kids/*.json') ?: []) : []) as $rf0){ $rs0 = json_decode(file_get_contents($rf0), true); if (is_array($rs0) && ($rs0['status'] ?? '') === 'parent') $rn0++; }
if ($rn0) $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'reenroll', 'href'=>'reenroll.html', 'label'=>$rn0.' enrollment packet'.($rn0 === 1 ? ' is' : 's are').' (re-enrollment or new family) signed by the family and waiting for your signature. Open Re-Enrollment and sign your lines', 'status'=>'missing', 'red'=>true]; }
foreach (en_list_all($school) as $enb){ if (($enb['status'] ?? '') === 'approved' && isset($enb['bearline']) && empty($enb['bearline']['ok']) && strtotime($enb['approvedAt'] ?? 'now') > time() - 60 * 86400) $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'enroll', 'href'=>'enroll.html', 'label'=>short_child(($enb['child']['first'] ?? '').' '.($enb['child']['last'] ?? '')).' is on the roster but NOT set up on the Bear Line sign-in yet. Open the packet and press Add to Bear Line', 'status'=>'missing', 'red'=>true]; }
foreach (nh_list_all($school) as $nhb){ if (($nhb['status'] ?? '') === 'added' && isset($nhb['bearline']) && empty($nhb['bearline']['ok'])) $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'newhire', 'href'=>'newhires.html', 'label'=>($nhb['name'] ?? 'A new hire').' has no Bear Line clock PIN yet. Open New Hires and press Get Bear Line PIN', 'status'=>'missing', 'red'=>true]; }
foreach (en_list_all($school) as $en0){ if (($en0['status'] ?? '') === 'new') $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'enroll', 'href'=>'enroll.html', 'label'=>'New enrollment packet: '.($en0['child']['first'] ?? '').' '.mb_substr($en0['child']['last'] ?? '', 0, 1).'. — review and approve', 'status'=>'missing', 'red'=>false]; }
$upn = 0; foreach (up_all($school) as $uq){ if (($uq['status'] ?? '') === 'new') $upn++; }
if ($upn) $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'upload', 'href'=>'uploads.html', 'label'=>$upn.' document'.($upn === 1 ? '' : 's').' sent by parents to check and file', 'status'=>'missing', 'red'=>false];
foreach (pp_status_list($school) as $ps){ if ($ps['ok']) continue; $isNext = ($ps['month'] !== date('Y-m')); $items[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'pp', 'href'=>'parent-manage.html', 'label'=>'Parent portal: '.$ps['monthName'].' '.$ps['label'].' not posted yet'.($isNext ? ' (month ends soon)' : ''), 'status'=>'missing', 'red'=>(!$isNext && (int)date('j') >= 5)]; }
try { if (!function_exists('sp_attention')){ define('SP_LIB_ONLY', 1); require __DIR__.'/staffpkt.inc.php'; } foreach (sp_attention($school) as $spa) $items[] = $spa; } catch (Throwable $e) {} /* new-hire packets: past-due trainings, papers to file (12/3/26) */
echo json_encode(['school'=>$school, 'items'=>$items]);
/* After the answer is sent: refresh the re-enrollment tablet reminders once a day (does nothing if already done today). */
if (date('Y-m-d') <= '2027-01-15' && (function_exists('litespeed_finish_request') || function_exists('fastcgi_finish_request'))){ if (function_exists('litespeed_finish_request')) @litespeed_finish_request(); else @fastcgi_finish_request(); @set_time_limit(120); if (!function_exists('re_push_notes')){ define('RE_LIB_ONLY', 1); include __DIR__.'/reenroll.inc.php'; } @re_push_notes($school); }
exit;
}

/* 12/21/26 (Mrs. Bear, Families & Billing tab): billing reports (daily deposit, family statements, aging, agency split). Read-only copy of
   this school's Bear Line families.json / ledger.json / billing.json from bearline-billing.php. Directors and the owner only. Moves no money. */
if ($action === 'bill_report'){
if (!$isDir) fail('Directors only.', 403);
foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d0){ if (file_exists($d0.'/elc-sync-code.php')) include_once $d0.'/elc-sync-code.php'; }
if (!defined('ELC_SYNC_CODE')) fail('Bear Line is not connected from here yet.', 500);
$u = ($school === 'Sanford') ? 'https://bearphonicsacademy.com/elc-94f077be04/bearline-billing.php' : (($school === 'DeLand 2') ? 'https://bearphonicsacademy.com/elc-1ce53ee46c/bearline-billing.php' : '');
if ($u === '') fail('Pick a school first.');
$ctx = stream_context_create(['http'=>['method'=>'POST', 'header'=>"Content-Type: application/json\r\n", 'content'=>json_encode(['action'=>'hive_billing', 'code'=>ELC_SYNC_CODE]), 'timeout'=>25, 'ignore_errors'=>true]]);
$raw = (string)@file_get_contents($u, false, $ctx); $j = json_decode($raw, true);
if (!is_array($j) || empty($j['ok'])) fail('Could not reach this school\'s Bear Line right now.', 502);
header('Cache-Control: no-store'); echo $raw; exit;
}
/* 12/21/26 (Mrs. Bear, Settings tab): School settings. Room seats (for the Openings forecast), room ages, rate sheet, notes. Directors and the owner. */
if ($action === 'ss_get' || $action === 'ss_set'){
if (!$isDir) fail('Directors only.', 403);
$sf = school_dir($school); if (!$sf) fail('Could not open storage.', 500); $sf .= '/_school_settings.json';
if ($action === 'ss_get'){ echo json_encode(['ok'=>true, 'settings'=>jread($sf, new stdClass)]); exit; }
$v = $input['settings'] ?? null; if (!is_array($v)) fail('Nothing to save.');
$keep = []; foreach (['caps', 'ages', 'rates', 'fees', 'notes'] as $k){ if (array_key_exists($k, $v)) $keep[$k] = $v[$k]; }
$j = json_encode($keep); if ($j === false || strlen($j) > 60000) fail('That is too much to save.');
$keep['savedAt'] = gmdate('c'); jwrite($sf, $keep); echo json_encode(['ok'=>true]); exit;
}
if ($action === 'school_dates_get'){
echo json_encode(['dates'=>jread(school_dir($school).'/_school_dates.json', new stdClass)]); exit;
}
if ($action === 'school_dates_set'){
$sd = jread(school_dir($school).'/_school_dates.json', []); if (!is_array($sd)) $sd = [];
foreach (['license', 'fireinsp', 'healthinsp'] as $k0){ if (array_key_exists($k0, $input)){ $v0 = $input[$k0]; if ($v0 !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v0)) fail('That date is not a real date'); $sd[$k0] = $v0; } }
jwrite(school_dir($school).'/_school_dates.json', $sd); echo json_encode(['ok'=>true]); exit;
}
if ($action === 'due_dates'){
/* Read-only: every date that runs out, sorted. Built 11/18/26. Staff and student documents with an expiration date, school license and inspection dates, drills due. */
$rows = []; $today0 = date('Y-m-d'); $lim = date('Y-m-d', strtotime('+180 days'));
foreach ($KINDS as $k){
$r = roster($school, $k); if ($r === null) continue;
foreach ($r as $p){ if (strpos($p['id'], 'recTEST') === 0) continue; $v = person_view($school, $k, $p['id'], $p);
foreach (($v['docs'] ?? []) as $d){ $ex = $d['exp'] ?? ''; if ($ex === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ex) || $ex > $lim) continue;
$rows[] = ['date'=>$ex, 'kind'=>$k, 'who'=>$p['name'], 'label'=>$d['label'], 'href'=>'files.html?kind='.$k.'&open='.$p['id'].'&doc='.$d['key']]; }
}
}
$sd = jread(school_dir($school).'/_school_dates.json', []);
$nodate = [];
foreach (['license'=>'DCF child care license renewal', 'fireinsp'=>'Fire marshal inspection', 'healthinsp'=>'Health department inspection'] as $k0 => $lb0){
$dt0 = $sd[$k0] ?? ''; if ($dt0 === ''){ $nodate[] = $lb0; continue; } if ($dt0 <= $lim) $rows[] = ['date'=>$dt0, 'kind'=>'school', 'who'=>$school, 'label'=>$lb0, 'href'=>'director.html#schooldates'];
}
$sc0 = str_replace("'", "", $school);
$dr = at_request('GET', ['Facility Submissions'], http_build_query(['filterByFormula'=>"AND({School}='".$sc0."',FIND('DRILL:',{Details})>0)", 'pageSize'=>100, 'sort'=>[['field'=>'Date','direction'=>'desc']]]));
if (is_array($dr) && !isset($dr['error'])){
$last = []; foreach (($dr['records'] ?? []) as $r0){ $f0 = $r0['fields'] ?? []; $dj = json_decode(explode("\n", substr($f0['Details'] ?? '', 6))[0], true); $dd0 = $f0['Date'] ?? ''; if ($dd0 === '' || !is_array($dj)) continue; $ty = $dj['type'] ?? 'Fire'; if (!isset($last[$ty]) || $dd0 > $last[$ty]) $last[$ty] = $dd0; }
$fm = date('Y-m'); $fl = max($last['Fire'] ?? '', $last['Nap-time'] ?? '', $last['Alternate route'] ?? '');
if (substr($fl, 0, 7) !== $fm) $rows[] = ['date'=>date('Y-m-t'), 'kind'=>'drill', 'who'=>$school, 'label'=>'Fire drill for '.date('F').' (last one: '.($fl ?: 'none on file').')', 'href'=>'dcf.html?tab=drill'];
foreach (['Alternate route', 'Nap-time', 'Lockdown', 'Inclement weather'] as $ty){ $l0 = $last[$ty] ?? ''; $due = $l0 ? date('Y-m-d', strtotime($l0.' +365 days')) : $today0; if ($due <= $lim) $rows[] = ['date'=>$due, 'kind'=>'drill', 'who'=>$school, 'label'=>'Yearly '.strtolower($ty).' drill (last one: '.($l0 ?: 'none on file').')', 'href'=>'dcf.html?tab=drill']; }
}
usort($rows, function($a, $b){ return strcmp($a['date'], $b['date']); });
echo json_encode(['school'=>$school, 'today'=>$today0, 'rows'=>$rows, 'nodate'=>$nodate]); exit;
}
if ($action === 'alert_close'){
$aid = preg_replace('/[^A-Za-z0-9]/', '', $input['alertId'] ?? ''); if (strpos($aid, 'rec') !== 0) fail('Bad alert');
$res = at_request('PATCH', ['Portal Alerts', $aid], null, ['fields'=>['Status'=>'Resolved']]);
if (!isset($res['id'])) fail('Could not close it right now.', 502); echo json_encode(['ok'=>true]); exit;
}
if ($action === 'summary'){
$out = [];
foreach ($KINDS as $k){
$r = roster($school, $k); if ($r === null) fail('Could not read the roster right now.', 502);
$red = 0; $amber = 0; $sign = 0; $people = 0;
foreach ($r as $p){ if (strpos($p['id'], 'recTEST') === 0) continue; $v = person_view($school, $k, $p['id'], $p); if ($v['red']) $people++; $red += $v['red']; $amber += $v['amber']; if ($k === 'staff') $sign += $v['sign']; }
$out[$k] = ['people'=>count($r), 'peopleMissing'=>$people, 'missing'=>$red, 'soon'=>$amber, 'sign'=>$sign];
}
echo json_encode(['school'=>$school, 'summary'=>$out]); exit;
}
if ($action === 'roster'){
$inact = !empty($input['former']);
$r = roster($school, $kind, $inact); if ($r === null) fail('Could not read the roster right now.', 502);
$list = [];
foreach ($r as $p){ $v = person_view($school, $kind, $p['id'], $p); $list[] = ['id'=>$p['id'], 'name'=>$p['name'], 'sub'=>$p['sub'], 'red'=>$v['red'], 'amber'=>$v['amber'], 'sign'=>$v['sign'] ?? 0, 'left'=>$v['left'], 'driveSort'=>$v['driveSort']]; }
echo json_encode(['school'=>$school, 'kind'=>$kind, 'people'=>$list]); exit;
}

if ($action === 'rooms'){
$res = at_request('GET', ['Rooms'], http_build_query(['filterByFormula'=>"AND({School}='".str_replace("'", "", $school)."',{Active})", 'pageSize'=>50]));
if (isset($res['error'])) fail('Could not read the rooms right now.', 502);
$rows = []; foreach (($res['records'] ?? []) as $r){ $rows[] = [(float)($r['fields']['Order'] ?? 99), (string)($r['fields']['Room'] ?? '')]; }
usort($rows, function($a, $b){ return $a[0] <=> $b[0]; });
echo json_encode(['rooms'=>array_values(array_filter(array_map(function($x){ return $x[1]; }, $rows)))]); exit;
}
if ($action === 'add_person'){
$sc = str_replace("'", "", $school);
if ($kind === 'staff'){
$name = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9 .\'-]/', '', $input['name'] ?? '')));
$rl = $input['role'] ?? 'Teacher'; if (!in_array($rl, ['Teacher', 'Director', 'Support'], true)) fail('Pick a role');
if (strlen($name) < 3 || strpos($name, ' ') === false) fail('Enter the first AND last name.');
foreach (roster($school, 'staff') ?: [] as $p){ if (strcasecmp($p['name'], $name) === 0) fail($name.' is already on the staff list.'); }
$res = at_request('POST', ['Staff Roster'], null, ['fields'=>['Name'=>$name, 'School'=>$school, 'Role'=>$rl, 'Active'=>true]]);
} else {
$fn = trim(preg_replace('/[^A-Za-z\'-]/', '', $input['first'] ?? '')); $ln = trim(preg_replace('/[^A-Za-z]/', '', $input['last'] ?? ''));
$dob = $input['dob'] ?? ''; $room = trim($input['room'] ?? '');
if ($fn === '' || $ln === '') fail('Enter the child\'s first name and last name.');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) fail('Enter the date of birth.');
if ($room === '') fail('Pick the room.');
$name = ucfirst($fn).' '.strtoupper(substr($ln, 0, 1)).'.';
foreach (roster($school, 'student') ?: [] as $p){ if (strcasecmp($p['name'], $name) === 0) fail($name.' is already on the roster. Use a different last initial or letter.'); }
$res = at_request('POST', ['Room Children'], null, ['fields'=>['Child'=>$name, 'School'=>$school, 'Room'=>$room, 'DOB'=>$dob, 'Status'=>'Active', 'Order'=>99, 'SR (ELC)'=>(!empty($input['sr']) || !empty($input['atrisk'])), 'At Risk (ELC)'=>!empty($input['atrisk'])]]);
}
if (!isset($res['id'])) fail('Could not add them: '.($res['error']['message'] ?? 'the roster did not accept it').'.', 502);
roster_cache_clear($school);
echo json_encode(['ok'=>true, 'id'=>$res['id'], 'name'=>$name]); exit;
}

if ($action === 'faces'){
if ($kind !== 'student') fail('Cubby labels are for children.');
$r = roster($school, 'student', false); if ($r === null) fail('Could not read the roster right now.', 502);
$list = []; $nophoto = 0; $norelease = 0;
foreach ($r as $p0){
if (strpos($p0['id'], 'recTEST') === 0) continue;
$v = person_view($school, 'student', $p0['id'], $p0);
$fp = pdir($school, 'student', $p0['id']).'/face.jpg';
if (($v['photoPerm'] ?? '') === 'no'){ $norelease++; continue; }
if (!is_file($fp)){ $nophoto++; continue; }
$list[] = ['id'=>$p0['id'], 'name'=>$p0['name'], 'room'=>$p0['sub'], 'b64'=>base64_encode(file_get_contents($fp))];
}
echo json_encode(['school'=>$school, 'kids'=>$list, 'noPhoto'=>$nophoto, 'noRelease'=>$norelease]); exit;
}

/* ---- Paperwork Board (12/5/26, Mrs. Bear): the whole school's Student or Staff Files as one board of colored boxes (paperwork.html). Read only. ---- */
if ($action === 'board'){
if (!function_exists('re_state')){ if (!defined('RE_LIB_ONLY')) define('RE_LIB_ONLY', 1); require __DIR__.'/reenroll.inc.php'; }
if ($kind === 'staff' && !function_exists('sp_state')){ if (!defined('SP_LIB_ONLY')) define('SP_LIB_ONLY', 1); require __DIR__.'/staffpkt.inc.php'; }
require_once __DIR__.'/board.inc.php';
$r = roster($school, $kind); if ($r === null) fail('Could not read the roster right now. Try again in a minute.', 502);
$out = [];
if ($kind === 'student'){ $ups = up_all($school); $rqs = rq_all($school);
  foreach ($r as $p0){ if (strpos($p0['id'], 'recTEST') === 0) continue; $out[] = bd_student($school, $p0, $ups, $rqs); }
  foreach (re_new_all($school) as $st0){ $s0 = $st0['status'] ?? 'new'; if (!empty($st0['recId']) || re_find_child($school, re_key($st0['data']['cname'] ?? ''))) continue; if ($s0 === 'new' || trim((string)($st0['name'] ?? '')) === '') continue; $out[] = bd_student_new($school, $st0, $ups); }
} else { foreach ($r as $p0){ if (strpos($p0['id'], 'recTEST') === 0) continue; $out[] = bd_staff($school, $p0); } }
usort($out, function($a, $b){ return strcasecmp($a['name'], $b['name']); });
$askable = ($kind === 'student') ? array_keys($UP_TYPES) : [];
echo json_encode(['school'=>$school, 'kind'=>$kind, 'labels'=>bd_labels($kind), 'people'=>$out, 'askable'=>$askable, 'today'=>date('Y-m-d')]); exit;
}

$id = $input['id'] ?? '';
$p = find_person($school, $kind, $id);
if (!$p && !in_array($action, ['getfile'], true)) fail('That person is not on this school\'s roster.', 404);

if ($action === 'person'){ echo json_encode(person_view($school, $kind, $id, $p)); exit; }
/* ---- Incident reports in the Student File (Mrs. Bear 12/11/26, both schools). Reports written in the Classroom/Director Pack (pack-api.php inc_*)
   and signed by staff, director, parent (Bear Line) and the director's final signature live in Airtable "Incident Reports". Here they show in the
   child's Student File (every report, all time) and a director can print the official form (print-lock asks for the director PIN). ---- */
if ($action === 'inc_person' || $action === 'inc_person_get'){
  if (!$isDir) fail('Directors only.', 403);
  if ($kind !== 'student') fail('Incident reports are for children.');
  if (strpos($id, 'recTEST') === 0){ echo json_encode(['list'=>[]]); exit; }
  $rows = inc_for_child($school, $p['name'], false, $action === 'inc_person_get');
  if ($action === 'inc_person'){ echo json_encode(['list'=>$rows]); exit; }
  $rid = (string)($input['rec'] ?? ''); foreach ($rows as $r0){ if ($r0['id'] === $rid){ echo json_encode(['row'=>$r0]); exit; } }
  fail('That report was not found for this child.', 404);
}


if ($action === 'setflag'){
if ($kind !== 'student') fail('Bad request');
if (strpos($id, 'recTEST') === 0) fail('The practice child cannot be flagged.');
$f = [];
if (array_key_exists('sr', $input)) $f['SR (ELC)'] = !empty($input['sr']);
if (array_key_exists('atrisk', $input)) $f['At Risk (ELC)'] = !empty($input['atrisk']);
if (isset($f['SR (ELC)']) && !$f['SR (ELC)']) $f['At Risk (ELC)'] = false;
if (!empty($f['At Risk (ELC)'])) $f['SR (ELC)'] = true;
if (!$f) fail('Nothing to change');
$res = at_request('PATCH', ['Room Children', $id], null, ['fields'=>$f]);
if (!isset($res['id'])) fail('Could not save: '.($res['error']['message'] ?? 'not accepted').'.', 502);
roster_cache_clear($school); echo json_encode(['ok'=>true]); exit;
}
if ($action === 'drive_sort'){
$dv = drive_links($school)[$kind.':'.$id] ?? null;
if (!$dv) fail('This person does not have a Drive folder yet. Ask Mrs. Bear to add one.', 404);
$on = !empty($input['on']);
$res = at_request('PATCH', ['File Drive Links', $dv['rid']], null, ['fields'=>['Needs Sorting'=>$on]]);
if (!isset($res['id'])) fail('Could not save that right now.', 502);
drive_cache_clear($school);
echo json_encode(['ok'=>true, 'on'=>$on]); exit;
}

if ($action === 'upload'){
$doc = $input['doc'] ?? ''; if (!isset($DEFS[$kind][$doc])) fail('Pick which document this is');
$raw = base64_decode($input['b64'] ?? '', true);
if ($raw === false || strlen($raw) < 100) fail('Missing file');
if (strlen($raw) > 10 * 1024 * 1024) fail('File too large (10 MB max). Take the picture again or use a smaller PDF.');
if (substr($raw, 0, 4) === "%PDF") $ext = 'pdf'; elseif (substr($raw, 0, 3) === "\xFF\xD8\xFF") $ext = 'jpg'; elseif (substr($raw, 0, 8) === "\x89PNG\r\n\x1a\n") $ext = 'png';
else fail('Only photos (JPG/PNG) and PDF files can be filed. If this is an iPhone HEIC photo, take it with the Take photo button instead.');
$exp = $input['exp'] ?? ''; if ($exp !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp)) fail('That expiration date is not a real date');
$d = pdir($school, $kind, $id); $mf = $d.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]);
$pg = 1; foreach ($meta['files'] as $f){ if (($f['doc'] ?? '') === $doc) $pg++; }
$base = clean_name(preg_replace('/\.[A-Za-z0-9]+$/', '', $input['name'] ?? 'page'));
$fname = date('Ymd-His').'_'.$doc.'_p'.$pg.'_'.($base !== '' ? $base : 'page').'.'.$ext;
if (file_put_contents($d.'/'.$fname, $raw) === false) fail('Could not save the file', 500);
$meta['files'][] = ['doc'=>$doc, 'name'=>$fname, 'at'=>gmdate('c'), 'size'=>strlen($raw)];
if (!is_array($meta['docs'])) $meta['docs'] = [];
if ($exp !== '') $meta['docs'][$doc] = array_merge((array)($meta['docs'][$doc] ?? []), ['exp'=>$exp]);
jwrite($mf, $meta);
echo json_encode(['ok'=>true, 'name'=>$fname]); exit;
}
if ($action === 'mark'){
$doc = $input['doc'] ?? ''; if (!isset($DEFS[$kind][$doc])) fail('Bad document');
$d = pdir($school, $kind, $id); $mf = $d.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]);
if (!is_array($meta['docs'])) $meta['docs'] = [];
$cur = (array)($meta['docs'][$doc] ?? []);
if (!empty($input['on'])){ $cur['done'] = true; $cur['doneAt'] = gmdate('c'); } else { unset($cur['done'], $cur['doneAt']); }
$exp = $input['exp'] ?? null; if ($exp !== null && $exp !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp)) $cur['exp'] = $exp;
$meta['docs'][$doc] = $cur; jwrite($mf, $meta);
echo json_encode(['ok'=>true]); exit;
}
if ($action === 'setexp'){
$doc = $input['doc'] ?? ''; if (!isset($DEFS[$kind][$doc])) fail('Bad document');
$exp = $input['exp'] ?? ''; if ($exp !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp)) fail('That expiration date is not a real date');
$d = pdir($school, $kind, $id); $mf = $d.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]);
if (!is_array($meta['docs'])) $meta['docs'] = [];
$meta['docs'][$doc] = array_merge((array)($meta['docs'][$doc] ?? []), ['exp'=>$exp]); jwrite($mf, $meta);
echo json_encode(['ok'=>true]); exit;
}
if ($action === 'to_person'){
$d = pdir($school, 'staff', $id); $l = jread($d.'/timeoff.json', []);
echo json_encode(['list'=>is_array($l) ? $l : []]); exit;
}
if ($action === 'bio_get'){
$d = pdir($school, 'staff', $id); $b = jread($d.'/bio.json', []); $fp = $d.'/face.jpg';
echo json_encode(['bio'=>$b, 'photo'=>(is_file($fp) ? base64_encode(file_get_contents($fp)) : ''), 'lang'=>bio_lang_of($school, ['id'=>$id, 'name'=>(string)($input['name'] ?? '')], bio_lang_map($school))]); exit;
}
if ($action === 'bio_save'){
$d = pdir($school, 'staff', $id); $bf = $d.'/bio.json'; $b = jread($bf, []);
if (isset($input['a']) && is_array($input['a'])){ $ans = []; foreach ($BIO_KEYS as $k){ $ans[$k] = bio_clean($input['a'][$k] ?? '', $k === 'years' ? 4 : 700); } $b['answers'] = $ans; }
if (isset($input['bio'])) $b['bio'] = bio_clean($input['bio'], 1500);
$b['approved'] = !empty($input['approved']) && !empty($b['bio']) && is_file($d.'/face.jpg');
if (!empty($input['approved']) && !$b['approved']) fail('Add a photo and a bio before posting it to families.');
$b['updatedAt'] = gmdate('c'); jwrite($bf, $b);
echo json_encode(['ok'=>true, 'approved'=>$b['approved']]); exit;
}
if ($action === 'face_set'){
if ($kind === 'student' && photo_perm($school, $id, $p['name'] ?? '') === 'no') fail('Photo permission: NOT allowed. The parent said no photos on the signed packet.'); /* 12/18/26: no photo release needed for the cubby photo, only a parent NO blocks it */
$raw = base64_decode($input['b64'] ?? '', true);
if ($raw === false || strlen($raw) < 200 || strlen($raw) > 2 * 1024 * 1024) fail('That picture is missing or too large.');
if (substr($raw, 0, 3) !== "\xFF\xD8\xFF") fail('Please use a JPG photo (the Take photo button makes one).');
$d = pdir($school, $kind, $id);
if (file_put_contents($d.'/face.jpg', $raw) === false) fail('Could not save the picture', 500);
echo json_encode(['ok'=>true]); exit;
}
if ($action === 'face_get'){
$f = pdir($school, $kind, $id).'/face.jpg';
if (!is_file($f)) fail('No picture yet', 404);
echo json_encode(['b64'=>base64_encode(file_get_contents($f))]); exit;
}
if ($action === 'face_remove'){
$f = pdir($school, $kind, $id).'/face.jpg';
if (is_file($f)){ $rd = pdir($school, $kind, $id).'/_removed'; if (!is_dir($rd)) @mkdir($rd, 0750, true); @rename($f, $rd.'/'.date('Ymd-His').'_face.jpg'); }
echo json_encode(['ok'=>true]); exit;
}
if ($action === 'getfile'){
$name = basename($input['name'] ?? ''); if (!preg_match('/^[A-Za-z0-9._() &,\'-]+$/', $name)) fail('Bad file');
$d = pdir($school, $kind, $id); $path = $d.'/'.$name;
if (!is_file($path) || $name === 'meta.json' || $name === 'certs.json') fail('File not found', 404);
echo json_encode(['b64'=>base64_encode(file_get_contents($path)), 'name'=>$name]); exit;
}
if ($action === 'remove'){
$name = basename($input['name'] ?? '');
$d = pdir($school, $kind, $id); $mf = $d.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]);
$keep = []; $hit = false; foreach ($meta['files'] as $f){ if (($f['name'] ?? '') === $name){ $hit = true; } else $keep[] = $f; }
if (!$hit || !is_file($d.'/'.$name)) fail('File not found', 404);
$tr = school_dir($school).'/_removed'; if (!is_dir($tr) && !@mkdir($tr, 0750, true)) fail('Could not remove', 500);
if (!@rename($d.'/'.$name, $tr.'/'.date('Ymd-His').'_'.$kind.'_'.$id.'_'.$name)) fail('Could not remove the file', 500);
$meta['files'] = $keep; jwrite($mf, $meta);
echo json_encode(['ok'=>true]); exit;
}

if ($action === 'remove_person' || $action === 'reinstate_person'){
if (strpos($id, 'recTEST') === 0) fail('The practice person cannot be removed. They are only for trying things out.');
$d = pdir($school, $kind, $id); $mf = $d.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]);
if ($action === 'remove_person'){
$why = substr(preg_replace('/[^A-Za-z0-9 \/.,\'-]/', '', $input['reason'] ?? ''), 0, 60); $dt = $input['date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dt)) $dt = date('Y-m-d');
if ($kind === 'staff') $f = ['Active'=>false];
else $f = ['Status'=>'Withdrawn', 'Withdrawn Date'=>$dt, 'Withdrawn From Room'=>$p['sub'], 'Withdraw Reason'=>$why, 'KidKare Action'=>'Needs Remove'];
$meta['left'] = ['date'=>$dt, 'reason'=>$why, 'at'=>gmdate('c')];
} else {
if ($kind === 'staff') $f = ['Active'=>true];
else $f = ['Status'=>'Active', 'Withdrawn Date'=>null, 'Withdrawn From Room'=>'', 'Withdraw Reason'=>'', 'KidKare Action'=>null];
unset($meta['left']);
}
$res = at_request('PATCH', [$kind === 'staff' ? 'Staff Roster' : 'Room Children', $id], null, ['fields'=>$f]);
if (!isset($res['id'])) fail('Could not update the roster: '.($res['error']['message'] ?? 'not accepted').'.', 502);
$blres = null;
if ($action === 'remove_person'){ $blres = bl_left_do($school, $kind, $p['name'], $dt); $meta['blLeft'] = $blres; }
jwrite($mf, $meta); roster_cache_clear($school);
echo json_encode(['ok'=>true, 'bearline'=>$blres]); exit;
}
if ($action === 'cert_sign'){
if ($kind !== 'staff') fail('Bad request');
$cid = preg_replace('/[^A-Za-z0-9]/', '', $input['cid'] ?? '');
$signer = substr(preg_replace('/[^A-Za-z0-9 .\'-]/', '', $input['signer'] ?? ''), 0, 60);
$sig = $input['sig'] ?? '';
if ($signer === '' || strpos($sig, 'data:image/png;base64,') !== 0 || strlen($sig) > 150000) fail('Please sign on the screen and type your name.');
$png = base64_decode(substr($sig, 22), true); if ($png === false || substr($png, 0, 8) !== "\x89PNG\r\n\x1a\n") fail('That signature did not save. Sign again.');
$d = pdir($school, 'staff', $id); $f = $d.'/certs.json'; $certs = jread($f, []); $hit = false;
foreach ($certs as &$c){ if (($c['cid'] ?? '') === $cid){ if (!empty($c['signedAt'])) fail('This certificate is already signed and cannot be changed.'); $c['sig'] = $sig; $c['signer'] = $signer; $c['signedAt'] = gmdate('c'); $hit = true; } } unset($c);
if (!$hit) fail('Certificate not found', 404);
jwrite($f, $certs);
echo json_encode(['ok'=>true]); exit;
}

fail('Unknown action');
