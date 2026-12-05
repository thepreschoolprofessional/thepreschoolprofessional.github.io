<?php
/* ============================================================
STAFF RE-EMPLOYMENT + NEW-HIRE PACKET (Kid City USA Employee Packet, Florida 2020, 62 pages, signed on screen). Built 12/2/26 for Mrs. Bear.
Same idea as the children's re-enrollment (reenroll.inc.php):
- Current staff: Teacher Portal > My Packet > their own 4-digit Bear Line clock-in PIN (checked server-to-server, never stored).
- New hires: free link my-packet.html?new=1&school=... (from the onboarding page / onboarding email). They get a 6-letter code to come back.
They fill and sign every employee line, upload their papers, then the packet waits for the director, who signs on screen (no printing).
When the director signs, the packet is filed in the Staff File and the checklist items turn green. Uploads are filed by the director with one tap.
Social Security and bank numbers are stamped on the signed PDF only. They are never saved in the JSON (strip_staff_private).
Files: hive-vault/<school>/staffpkt/ (never GitHub). Due for current staff: Friday, December 18.
Included by files-api.php. With SP_PUBLIC defined only NEW-hire packets can be reached (no PIN).
============================================================ */
if (!defined('HIVE_FILES_API')) { http_response_code(404); exit; }
if (!function_exists('re_tok_make')){ define('RE_LIB_ONLY', 1); require __DIR__.'/reenroll.inc.php'; }
define('SP_DUE', '2026-12-18');
define('SP_DUE_TXT', 'Friday, December 18');
define('SP_YEAR', '2026-27');
/* Papers staff upload (keys match the Staff File checklist in files-api.php $DEFS['staff']). */
$SP_DOCS = ['dl'=>'Driver\'s license or photo ID', 'edu'=>'Education credentials (diploma, transcript, degree)', 'dcf'=>'DCF training transcript (40-hour / 10-hour)', 'cred'=>'Staff credential (CDA, FCCPC, etc.)',
 'cpr'=>'Infant & child CPR certificate', 'fa'=>'First Aid certificate', 'tb'=>'TB / health screening', 'ss'=>'Safe Sleep certificate', 'lit'=>'Early Literacy training certificate', 'fare'=>'FARE training certificate',
 'srori'=>'School Readiness preservice training certificates', 'usp'=>'Universal safety precautions training', 'orient'=>'Orientation certificate', 'inf'=>'Infant training certificate', 'med'=>'Medication administration training', 'ce'=>'Other training certificate', 'bg'=>'Background screening result', 'other'=>'Something else'];
$SP_ASK = ['dl', 'edu', 'dcf', 'cpr', 'fa', 'tb'];           /* (old list; new hires now use $SP_TRAIN) */
/* 12/3/26 Mrs. Bear: ONE place for new hires. The Onboarding email's training steps live on their packet To do list with due dates.
   Nothing counts as done until the director has seen the proof and filed it in the Staff File. days = days after the start date. */
$SP_TRAIN = [
 ['doc'=>'srori', 'days'=>7,  'en'=>'Step 1: School Readiness preservice courses (DEVSR, HNSR, SAFESR, SSSR, TRSSR). Upload your certificates or your DCF training transcript'],
 ['doc'=>'usp',   'days'=>30, 'en'=>'Step 2: Bloodborne Pathogens certificate (Beei Training)'],
 ['doc'=>'cpr',   'days'=>30, 'en'=>'Step 2: Infant & child CPR certificate'],
 ['doc'=>'fa',    'days'=>30, 'en'=>'Step 2: First Aid certificate'],
 ['doc'=>'dcf',   'days'=>60, 'en'=>'Step 3: Child Care Facility Part 1 + SNP and your DCF test. Upload your DCF training transcript or test results'],
 ['doc'=>'dl',    'days'=>0,  'en'=>'Driver\'s license or photo ID'],
 ['doc'=>'edu',   'days'=>0,  'en'=>'Education papers (diploma, transcript or degree)'],
];
function sp_start_date($st){ $h = (string)($st['data']['hiredate'] ?? ''); if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', trim($h), $m) && checkdate((int)$m[1], (int)$m[2], (int)$m[3])) return sprintf('%04d-%02d-%02d', $m[3], $m[1], $m[2]);
  $c = strtotime((string)($st['createdAt'] ?? '')); return date('Y-m-d', $c ?: time()); }
/* Each training/paper item for a new hire: due date, sent (waiting for the director) or filed (done). */
function sp_new_items($school, $st){
  global $SP_TRAIN; $start = sp_start_date($st); $today = date('Y-m-d'); $o = [];
  $up = []; foreach (sp_uploads($school, $st['key']) as $u){ $d0 = $u['filedAs'] ?? $u['doc']; $ss = $u['status'] ?? 'new'; if ($ss === 'filed') $up[$d0] = 'filed'; elseif ($ss === 'new' && ($up[$d0] ?? '') !== 'filed') $up[$d0] = 'sent'; }
  foreach ($SP_TRAIN as $t){ $due = date('Y-m-d', strtotime($start.' +'.$t['days'].' days')); $state = $up[$t['doc']] ?? '';
    $o[] = ['doc'=>$t['doc'], 'en'=>$t['en'], 'due'=>$due, 'dueTxt'=>($t['days'] ? 'due '.date('D n/j', strtotime($due)) : 'bring before your first day ('.date('n/j', strtotime($due)).')'), 'sent'=>$state === 'sent', 'filed'=>$state === 'filed', 'late'=>$state !== 'filed' && $today > $due]; }
  return $o;
}
/* Red / orange items for the director's Needs Attention box (called from files-api.php "attention"). */
function sp_attention($school){
  $o = []; $today = date('Y-m-d');
  foreach (sp_new_all($school) as $st){ if (($st['status'] ?? 'new') === 'new' && !sp_uploads($school, $st['key'])) continue;
    $nm = sp_short((string)($st['name'] ?? '')) ?: 'A new hire';
    if (($st['status'] ?? '') === 'done' && empty($st['staffRec']) && empty($st['recId'])) $o[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'staffpkt', 'href'=>'staffpkt.html', 'label'=>$nm.' (new hire): '.'Signed packet is not in a Staff File yet. Open Staff Packets, New hires, and tap Add to staff list', 'status'=>'missing', 'red'=>true];
    $late = []; $chk = 0; foreach (sp_new_items($school, $st) as $it){ if ($it['late'] && !$it['sent']) $late[] = explode(' (', preg_replace('/^Step \d: /', '', explode('. ', $it['en'])[0]))[0].' (due '.date('n/j', strtotime($it['due'])).')'; if ($it['sent']) $chk++; }
    if ($late) $o[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'staffpkt', 'href'=>'staffpkt.html', 'label'=>$nm.' (new hire): '.'Past due: '.implode(', ', $late), 'status'=>'expired', 'red'=>true];
    if ($chk) $o[] = ['kind'=>'school', 'id'=>'', 'name'=>$school, 'sub'=>'School', 'doc'=>'staffpkt', 'href'=>'staffpkt.html', 'label'=>$nm.' (new hire): '.$chk.' paper'.($chk === 1 ? '' : 's').' sent to check and file in their Staff File', 'status'=>'missing', 'red'=>false];
  }
  return $o;
}
/* Staff File items the signed packet covers (+ yearly ones get a renewal date one year out). */
$SP_FILE_KEYS = ['app', 'appcc', 'ref', 'gm', 'ack', 'priv', 'tax', 'can', 'conf', 'coc', 'hns', 'emg', 'f5131', 'fire', 'jd'];
$SP_YEARLY = ['gm', 'ack', 'can', 'fire'];
/* Every employee signature slot (must match packet-kcemp.js EMP_SLOTS). */
$SP_SLOTS = ['e5', 'e9', 'e10', 'e13', 'e18', 'e19', 'e20', 'e21', 'e23', 'e24', 'e25', 'e26', 'e27', 'e29', 'e30', 'e31', 'e43', 'e45', 'e62'];

function sp_dir($school, $sub = ''){ $d = school_dir($school); if (!$d) fail('The server could not open the vault. Tell Mrs. Bear.', 500); $p = $d.'/staffpkt'.($sub ? '/'.$sub : ''); if (!is_dir($p)) @mkdir($p, 0750, true); return $p; }
function sp_file($school, $key){ return sp_dir($school, 'people').'/'.preg_replace('/[^A-Za-z0-9-]/', '', $key).'.json'; }
function sp_state($school, $key){ return jread(sp_file($school, $key), ['key'=>$key, 'status'=>'new']); }
function sp_save_state($school, $st){ $st['upd'] = gmdate('c'); jwrite(sp_file($school, $st['key']), $st); }
function sp_new_all($school){ $o = []; foreach ((glob(sp_dir($school, 'people').'/h-*.json') ?: []) as $f){ $st = json_decode((string)file_get_contents($f), true); if (is_array($st) && !empty($st['new'])) $o[] = $st; } return $o; }
function sp_label($s){ return ['new'=>'Not started', 'draft'=>'Started', 'emp'=>'Signed: waiting for the director', 'done'=>'Complete and filed'][$s] ?? $s; }
function strip_staff_private($D){
  foreach (array_keys($D) as $k){ if (preg_match('/^(ssn|ssn9|ssn2|ssn3|ssn4b|ddRouting|ddAcct1|ddAcct2)$/', (string)$k) || preg_match('/ssn|social|routing|acct/i', (string)$k)) unset($D[$k]); }
  return $D;
}
function sp_short($full){ $p = preg_split('/\s+/', trim(preg_replace('/[^A-Za-z\' -]/', ' ', (string)$full))); $p = array_values(array_filter($p, 'strlen')); if (!$p) return ''; return ucfirst($p[0]).(count($p) > 1 ? ' '.strtoupper(substr(end($p), 0, 1)).'.' : ''); }
/* Find the Staff Roster person for a Bear Line clock-in name (usually just a first name). */
function sp_match_staff($school, $blName){
  $r = roster($school, 'staff'); if ($r === null) return [null, 'roster'];
  $bn = strtolower(trim(preg_replace('/[^A-Za-z\' -]/', ' ', (string)$blName))); if ($bn === '') return [null, 'none'];
  $bw = preg_split('/\s+/', $bn); $hits = [];
  foreach ($r as $p){ if (strpos($p['id'], 'recTEST') === 0) continue; $nm = strtolower($p['name']); $w = preg_split('/\s+/', $nm);
    if ($nm === $bn){ $hits = [$p]; break; }
    if (count($bw) === 1 && in_array($bw[0], $w, true)) $hits[] = $p;
    elseif (count($bw) > 1 && in_array($bw[0], $w, true) && in_array(end($bw), $w, true)) $hits[] = $p; }
  if (count($hits) === 1) return [$hits[0], ''];
  return [null, $hits ? 'many' : 'none'];
}
function sp_find_by_id($school, $id){ $r = roster($school, 'staff'); foreach ((array)$r as $p){ if ($p['id'] === $id) return $p; } return null; }
/* What a staff member still needs to send (missing or expired Staff File items they can upload). */
function sp_needs($school, $p){
  global $SP_DOCS;
  if (!$p || strpos($p['id'], 'recTEST') === 0) return [];
  $v = person_view($school, 'staff', $p['id'], $p); $o = [];
  foreach ($v['docs'] as $d){ if (!isset($SP_DOCS[$d['key']]) || !$d['req']) continue; if (in_array($d['status'], ['missing', 'expired', 'soon'], true)) $o[$d['key']] = $d['status']; }
  return $o;
}
function sp_uploads($school, $key){ $o = []; foreach ((glob(sp_dir($school, 'up').'/*.json') ?: []) as $f){ $x = json_decode((string)file_get_contents($f), true); if (is_array($x) && ($x['key'] ?? '') === $key) $o[] = $x; } usort($o, function($a, $b){ return strcmp((string)$b['at'], (string)$a['at']); }); return $o; }
function sp_todo($school, $st, $p){
  global $SP_DOCS, $SP_ASK;
  $o = []; $s = $st['status'] ?? 'new'; $NEW = !empty($st['new']); $late = !$NEW && date('Y-m-d') > SP_DUE;
  if ($s === 'new' || $s === 'draft') $o[] = ['kind'=>'packet', 'red'=>true, 'en'=>$NEW ? 'Fill out and sign your Kid City USA employee packet' : 'Fill out and sign your '.SP_YEAR.' employee packet by '.SP_DUE_TXT.($late ? ' (past due)' : '')];
  elseif ($s === 'emp') $o[] = ['kind'=>'info', 'red'=>false, 'en'=>'Packet signed. Thank you! Your director will sign her lines next.'];
  else $o[] = ['kind'=>'info', 'red'=>false, 'en'=>'Your employee packet is complete and in your Staff File.'];
  $sent = []; foreach (sp_uploads($school, $st['key']) as $u){ if (($u['status'] ?? '') !== 'rejected') $sent[$u['doc']] = 1; }
  $prom = (array)($st['promised'] ?? []);
  if ($NEW){ foreach (sp_new_items($school, $st) as $it) $o[] = ['kind'=>'doc', 'doc'=>$it['doc'], 'red'=>!$it['sent'] && !$it['filed'], 'sent'=>$it['sent'] || $it['filed'], 'filed'=>$it['filed'], 'promised'=>!empty($prom[$it['doc']]), 'late'=>$it['late'], 'due'=>$it['due'], 'status'=>'missing', 'en'=>$it['en'].' ('.($it['late'] ? 'PAST DUE, was due '.date('n/j', strtotime($it['due'])) : $it['dueTxt']).')'];
    return $o; }
  $need = sp_needs($school, $p);
  foreach ($need as $k => $why) $o[] = ['kind'=>'doc', 'doc'=>$k, 'red'=>!isset($sent[$k]), 'sent'=>isset($sent[$k]), 'promised'=>!empty($prom[$k]), 'status'=>$why, 'en'=>$SP_DOCS[$k].($why === 'expired' ? ' (expired)' : ($why === 'soon' ? ' (expires soon)' : ''))];
  return $o;
}
function sp_file_packet($school, $st, $recId, $pdfPath){
  global $SP_FILE_KEYS, $SP_YEARLY;
  $pd = pdir($school, 'staff', $recId); $fn = date('Ymd-His').'_KidCity-employee-packet-'.SP_YEAR.'.pdf';
  if (!@copy($pdfPath, $pd.'/'.$fn)) return false;
  $mf = $pd.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]); if (!is_array($meta['files'] ?? null)) $meta['files'] = []; $meta['docs'] = (array)($meta['docs'] ?? []);
  $sz = filesize($pd.'/'.$fn); foreach ($SP_FILE_KEYS as $dk) $meta['files'][] = ['doc'=>$dk, 'name'=>$fn, 'at'=>gmdate('c'), 'size'=>$sz];
  $ex = date('Y-m-d', strtotime('+1 year')); foreach ($SP_YEARLY as $dk){ $cur = (array)($meta['docs'][$dk] ?? []); $cur['exp'] = $ex; $meta['docs'][$dk] = $cur; }
  jwrite($mf, $meta); return $fn;
}
function sp_file_upload($school, $u, $recId, $doc, $exp){
  $src = sp_dir($school, 'up').'/'.basename((string)$u['file']); if (!is_file($src)) return false;
  $pd = pdir($school, 'staff', $recId); $fn = date('Ymd-His').'_'.$doc.'_'.preg_replace('/[^a-z0-9]/', '', $u['id']).'.'.$u['ext'];
  if (!@copy($src, $pd.'/'.$fn)) return false;
  $mf = $pd.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]); if (!is_array($meta['files'] ?? null)) $meta['files'] = []; $meta['docs'] = (array)($meta['docs'] ?? []);
  $meta['files'][] = ['doc'=>$doc, 'name'=>$fn, 'at'=>gmdate('c'), 'size'=>filesize($pd.'/'.$fn)];
  if ($exp !== ''){ $cur = (array)($meta['docs'][$doc] ?? []); $cur['exp'] = $exp; $meta['docs'][$doc] = $cur; }
  jwrite($mf, $meta); return $fn;
}

if (defined('SP_LIB_ONLY')) return;
/* ---------------- Staff side (Teacher Portal PIN + their own Bear Line clock-in PIN, or the free new-hire link) ---------------- */
if (strpos($action, 'sp_') === 0){
if (!defined('SP_PUBLIC') && !$isTeacher && !$isDir) fail('Please open My Packet from the Teacher Portal.', 403);
if ($action === 'sp_login'){
  if (defined('SP_PUBLIC')) fail('Please open My Packet from the Teacher Portal.', 403);
  $bp = preg_replace('/\D/', '', (string)($input['blpin'] ?? '')); if (strlen($bp) !== 4) fail('Type the 4-digit PIN you use to clock in on the Bear Line.');
  list($rf, $ra, $over) = re_rate('sp', 8); if ($over) fail('Too many tries. Please wait 10 minutes, or ask your director.', 429);
  $j = re_bl($school, ['action'=>'staff_pin', 'pin'=>$bp]);
  if (empty($j['ok'])){ if (($j['error'] ?? '') === 'wrong_pin'){ $ra[] = time(); file_put_contents($rf, json_encode($ra)); fail('That PIN did not match. Use the same 4-digit PIN you clock in with at '.$school.'.', 401); } fail('The Bear Line did not answer. Please try again in a minute.', 502); }
  list($p, $why) = sp_match_staff($school, (string)($j['name'] ?? ''));
  if (!$p) fail($why === 'many' ? 'Two people on the staff list share that name. Please ask your director to open your packet.' : 'We could not find you on the '.$school.' staff list. Please ask your director.', 404);
  $key = 's-'.$p['id'];
  echo json_encode(['token'=>re_tok_make(['s'=>$school, 'sp'=>1, 'k'=>$key, 'n'=>$p['name'], 'r'=>$p['id'], 'exp'=>time() + 7200]), 'name'=>$p['name'], 'school'=>$school, 'due'=>SP_DUE]); exit;
}
if ($action === 'sp_new_start'){
  list($rf, $ra, $over) = re_rate('spn', 6); if ($over) fail('Too many packets were started from this device. Please wait 10 minutes.', 429); $ra[] = time(); file_put_contents($rf, json_encode($ra));
  $key = 'h-'.substr(bin2hex(random_bytes(5)), 0, 8); $code = re_new_code();
  sp_save_state($school, ['key'=>$key, 'status'=>'new', 'new'=>true, 'code'=>re_code_hash($code), 'name'=>'', 'createdAt'=>gmdate('c')]);
  echo json_encode(['token'=>re_tok_make(['s'=>$school, 'sp'=>1, 'k'=>$key, 'n'=>'', 'new'=>1, 'exp'=>time() + 14400]), 'code'=>$code]); exit;
}
if ($action === 'sp_new_resume'){
  $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($input['code'] ?? ''))); if (strlen($code) !== 6) fail('Type the 6-letter code you got when you started.');
  list($rf, $ra, $over) = re_rate('spr', 10); if ($over) fail('Too many tries. Please wait 10 minutes, or call the office.', 429);
  $h = re_code_hash($code); $hit = null; foreach (sp_new_all($school) as $st0){ if (hash_equals((string)($st0['code'] ?? ''), $h)){ $hit = $st0; break; } }
  if (!$hit){ $ra[] = time(); file_put_contents($rf, json_encode($ra)); fail('That code did not match a packet at '.$school.'. Check the code, or start a new packet.', 401); }
  echo json_encode(['token'=>re_tok_make(['s'=>$school, 'sp'=>1, 'k'=>$hit['key'], 'n'=>(string)($hit['name'] ?? ''), 'new'=>1, 'exp'=>time() + 14400])]); exit;
}
$tk = re_tok_read($input['token'] ?? ''); if (!$tk || empty($tk['sp']) || $tk['s'] !== $school) fail('Your sign-in timed out. Please type your PIN again.', 401);
$NEW = !empty($tk['new']); $key = (string)$tk['k'];
if (defined('SP_PUBLIC') && !$NEW) fail('Please open My Packet from the Teacher Portal.', 403);
$st = sp_state($school, $key);
if ($NEW){ if (empty($st['new'])) fail('That packet was not found.', 404); $p = null; $nm = trim((string)($st['name'] ?? '')) ?: 'New team member'; }
else { $p = sp_find_by_id($school, (string)$tk['r']); $nm = (string)$tk['n']; if (!isset($st['recId'])){ $st['recId'] = $tk['r']; $st['name'] = $nm; } }
if ($action === 'sp_home'){
  require_once __DIR__.'/board.inc.php'; /* 12/5/26 Paperwork Board: this staff member's own boxes only */
  $bdc = $NEW ? bd_staff_new($school, $st)['cells'] : ($p ? bd_staff($school, $p)['cells'] : []);
  echo json_encode(['board'=>$bdc, 'labels'=>bd_labels('staff'), 'upTypes'=>array_keys($SP_DOCS), 'name'=>$nm, 'status'=>$st['status'] ?? 'new', 'label'=>sp_label($st['status'] ?? 'new'), 'todo'=>sp_todo($school, $st, $p), 'due'=>$NEW ? '' : SP_DUE, 'new'=>$NEW, 'role'=>$p['sub'] ?? '']); exit;
}
if ($action === 'sp_get'){
  $D = $st['data'] ?? [];
  $D['school'] = $school; $D['facility'] = 'Kid City USA '.$school; $D['county'] = ($school === 'Sanford') ? 'Seminole' : 'Volusia';
  if (!$NEW && empty($D['fullname'])) $D['fullname'] = $nm;
  echo json_encode(['data'=>$D, 'sigs'=>(object)($st['sigs'] ?? []), 'dates'=>(object)($st['dates'] ?? []), 'status'=>$st['status'] ?? 'new', 'step'=>(int)($st['step'] ?? 0), 'new'=>$NEW, 'locked'=>in_array($st['status'] ?? 'new', ['emp', 'done'], true), 'note'=>$st['reopenNote'] ?? '']); exit;
}
if ($action === 'sp_save' || $action === 'sp_submit'){
  if (in_array($st['status'] ?? 'new', ['emp', 'done'], true)) fail('This packet is already signed. Ask your director if something needs to change.');
  if (strlen(json_encode($input)) > 24000000) fail('That is too big to save.');
  $D = is_array($input['data'] ?? null) ? $input['data'] : []; $D = strip_private(strip_staff_private($D));
  foreach ($D as $dk => $dv){ if (!is_scalar($dv) || strpos((string)$dk, 'd_') === 0) unset($D[$dk]); else $D[$dk] = mb_substr(strip_tags((string)$dv), 0, 600); }
  $sg = []; foreach ((array)($input['sigs'] ?? []) as $sk => $sv){ if (in_array($sk, $GLOBALS['SP_SLOTS'], true) && is_string($sv) && strpos($sv, 'data:image/png;base64,') === 0 && strlen($sv) < 300000) $sg[$sk] = $sv; }
  $dt = []; foreach ((array)($input['dates'] ?? []) as $sk => $sv){ if (isset($sg[$sk])) $dt[$sk] = mb_substr((string)$sv, 0, 12); }
  $pr = []; foreach ((array)($input['promised'] ?? []) as $pk => $pv){ if (isset($SP_DOCS[$pk]) && $pv) $pr[$pk] = true; }
  $st['data'] = $D; $st['sigs'] = $sg; $st['dates'] = $dt; $st['promised'] = $pr; $st['step'] = (int)($input['step'] ?? 0);
  if ($NEW){ $fn0 = trim((string)($D['fullname'] ?? '')); $st['name'] = $fn0; $nm = $fn0 ?: 'New team member'; }
  if (($st['status'] ?? 'new') === 'new'){ $st['status'] = 'draft'; $st['startedAt'] = gmdate('c'); }
  if ($action === 'sp_save'){ sp_save_state($school, $st); echo json_encode(['ok'=>true]); exit; }
  $miss = array_values(array_filter($SP_SLOTS, function($s) use ($sg){ return !isset($sg[$s]); })); if ($miss) fail('Please sign every page first ('.count($miss).' left).');
  $raw = base64_decode((string)($input['pdf'] ?? ''), true); if (!$raw || substr($raw, 0, 4) !== '%PDF' || strlen($raw) > 18 * 1024 * 1024) fail('The signed packet did not build. Please tap Submit again.');
  file_put_contents(sp_dir($school, 'people').'/'.$key.'-emp.pdf', $raw);
  $st['status'] = 'emp'; $st['empAt'] = gmdate('c'); $st['signer'] = mb_substr(trim(strip_tags((string)($D['fullname'] ?? $nm))), 0, 80); unset($st['reopenNote']);
  sp_save_state($school, $st);
  hive_notify($school, ($NEW ? 'NEW HIRE employee packet to sign: ' : 'Staff packet to sign: ').sp_short($nm), [($NEW ? 'A new hire' : sp_short($nm)).' signed the Kid City USA employee packet on screen.', 'Open Staff Packets in the director portal and sign your lines on screen (no printing). It is filed in the Staff File when you sign.']);
  echo json_encode(['ok'=>true, 'todo'=>sp_todo($school, $st, $p)]); exit;
}
if ($action === 'sp_promise'){ $dk = (string)($input['doc'] ?? ''); if (!isset($SP_DOCS[$dk])) fail('Unknown document.'); $pr = (array)($st['promised'] ?? []); if (!empty($input['on'])) $pr[$dk] = true; else unset($pr[$dk]); $st['promised'] = $pr; sp_save_state($school, $st); echo json_encode(['ok'=>true]); exit; }
if ($action === 'sp_upload'){
  $dk = (string)($input['doc'] ?? ''); if (!isset($SP_DOCS[$dk])) fail('Pick which document this is.');
  $raw = base64_decode((string)($input['b64'] ?? ''), true); if ($raw === false || strlen($raw) < 100) fail('Please choose a file or take a photo first.');
  if (strlen($raw) > 10 * 1024 * 1024) fail('That file is too large (10 MB max). Take the picture again or send a smaller PDF.');
  $ext = up_sniff($raw); if ($ext === '') fail('Please send a photo (JPG or PNG) or a PDF.');
  if (count(array_filter(sp_uploads($school, $key), function($u){ return strtotime((string)$u['at']) > time() - 3600; })) >= 20) fail('That is a lot of files at once. Please wait a little while and try again.', 429);
  $id = 'su'.substr(md5(uniqid('', true)), 0, 10); $d = sp_dir($school, 'up');
  if (file_put_contents($d.'/'.$id.'.'.$ext, $raw) === false) fail('Could not save the file', 500);
  jwrite($d.'/'.$id.'.json', ['id'=>$id, 'key'=>$key, 'name'=>$nm, 'doc'=>$dk, 'file'=>$id.'.'.$ext, 'ext'=>$ext, 'size'=>strlen($raw), 'orig'=>clean_name($input['name'] ?? ''), 'at'=>gmdate('c'), 'status'=>'new']);
  $pr = (array)($st['promised'] ?? []); unset($pr[$dk]); $st['promised'] = $pr; sp_save_state($school, $st);
  hive_notify($school, 'Staff document waiting: '.sp_short($nm), [sp_short($nm).' sent '.$SP_DOCS[$dk].' from My Packet.', 'Open Staff Packets in the director portal to file it in the Staff File.']);
  echo json_encode(['ok'=>true]); exit;
}
fail('Unknown request.');
}

/* ---------------- Director / owner side ---------------- */
if (!$isDir) fail('Directors only.', 403);
function spd_row($school, $p, $st){
  $ups = sp_uploads($school, $st['key']); $nu = count(array_filter($ups, function($u){ return ($u['status'] ?? '') === 'new'; }));
  $miss = []; if ($p) foreach (sp_needs($school, $p) as $dk => $w) $miss[] = $dk;
  return ['key'=>$st['key'], 'id'=>$p['id'] ?? '', 'name'=>$p ? $p['name'] : (trim((string)($st['name'] ?? '')) ?: 'New hire (no name yet)'), 'role'=>$p['sub'] ?? ($st['new'] ? 'New hire' : ''), 'status'=>$st['status'] ?? 'new', 'label'=>sp_label($st['status'] ?? 'new'),
    'empAt'=>$st['empAt'] ?? '', 'dirAt'=>$st['dirAt'] ?? '', 'newUploads'=>$nu, 'miss'=>$miss, 'new'=>!empty($st['new']), 'needsFile'=>!empty($st['needsFile']),
    'train'=>!empty($st['new']) ? sp_new_items($school, $st) : [], 'start'=>!empty($st['new']) ? sp_start_date($st) : '', 'staffRec'=>(string)($st['staffRec'] ?? ($st['recId'] ?? '')), 'bearline'=>$st['bearline'] ?? null];
}
if ($action === 'spd_list'){
  $r = roster($school, 'staff'); if ($r === null) fail('Could not read the staff list right now. Try again in a minute.', 502);
  $rows = []; $c = ['total'=>0, 'new'=>0, 'draft'=>0, 'emp'=>0, 'done'=>0, 'uploads'=>0];
  foreach ($r as $p){ if (strpos($p['id'], 'recTEST') === 0) continue; $st = sp_state($school, 's-'.$p['id']); $row = spd_row($school, $p, $st); $rows[] = $row; $c['total']++; $c[$row['status']]++; $c['uploads'] += $row['newUploads']; }
  $nrows = []; foreach (sp_new_all($school) as $st0){ if (($st0['status'] ?? 'new') === 'new' && !sp_uploads($school, $st0['key'])) continue; $row = spd_row($school, null, $st0); $nrows[] = $row; $c['uploads'] += $row['newUploads']; }
  echo json_encode(['school'=>$school, 'due'=>SP_DUE, 'counts'=>$c, 'rows'=>$rows, 'newRows'=>$nrows, 'docs'=>$SP_DOCS]); exit;
}
if ($action === 'spd_counts'){
  $r = roster($school, 'staff'); if ($r === null) fail('roster', 502); $c = ['total'=>0, 'new'=>0, 'draft'=>0, 'emp'=>0, 'done'=>0];
  foreach ($r as $p){ if (strpos($p['id'], 'recTEST') === 0) continue; $st = sp_state($school, 's-'.$p['id']); $c['total']++; $c[$st['status'] ?? 'new']++; }
  $n = 0; foreach (sp_new_all($school) as $st0){ if (($st0['status'] ?? '') === 'emp') $n++; } $c['newEmp'] = $n;
  echo json_encode(['counts'=>$c]); exit;
}
$key = preg_replace('/[^A-Za-z0-9-]/', '', (string)($input['key'] ?? '')); if ($key === '' || !preg_match('/^(s-rec[A-Za-z0-9]{14}|h-[a-f0-9]{8})$/', $key)) fail('Pick a person.');
$st = sp_state($school, $key); $p = (strpos($key, 's-') === 0) ? sp_find_by_id($school, substr($key, 2)) : null;
if (strpos($key, 's-') === 0 && !$p) fail('That person is not on the '.$school.' staff list.', 404);
if ($action === 'spd_get'){
  $ups = array_map(function($u){ unset($u['file']); return $u; }, sp_uploads($school, $key));
  echo json_encode(['state'=>['status'=>$st['status'] ?? 'new', 'data'=>$st['data'] ?? [], 'sigs'=>(object)($st['sigs'] ?? []), 'dates'=>(object)($st['dates'] ?? []), 'signer'=>$st['signer'] ?? '', 'empAt'=>$st['empAt'] ?? '', 'dirAt'=>$st['dirAt'] ?? '', 'dirName'=>$st['dirName'] ?? '', 'filed'=>$st['filed'] ?? '', 'needsFile'=>!empty($st['needsFile']), 'new'=>!empty($st['new'])], 'row'=>spd_row($school, $p, $st), 'uploads'=>$ups]); exit;
}
if ($action === 'spd_pdf'){ $f = sp_dir($school, 'people').'/'.$key.'-'.(($st['status'] ?? '') === 'done' ? 'final' : 'emp').'.pdf'; if (!is_file($f)) fail('No signed packet yet.', 404); echo json_encode(['b64'=>base64_encode(file_get_contents($f))]); exit; }
if ($action === 'spd_up_get'){ $id = preg_replace('/[^a-z0-9]/', '', (string)($input['id'] ?? '')); $u = jread(sp_dir($school, 'up').'/'.$id.'.json', null); if (!$u || ($u['key'] ?? '') !== $key) fail('Not found.', 404);
  echo json_encode(['b64'=>base64_encode((string)file_get_contents(sp_dir($school, 'up').'/'.basename($u['file']))), 'ext'=>$u['ext']]); exit; }
if ($action === 'spd_up_file'){
  $id = preg_replace('/[^a-z0-9]/', '', (string)($input['id'] ?? '')); $uf = sp_dir($school, 'up').'/'.$id.'.json'; $u = jread($uf, null); if (!$u || ($u['key'] ?? '') !== $key) fail('Not found.', 404);
  $doc = (string)($input['doc'] ?? $u['doc']); if (!isset($DEFS['staff'][$doc])) fail('Pick which Staff File item this is.');
  $exp = (string)($input['exp'] ?? ''); if ($exp !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp)) fail('Pick the expiration date.'); if ($DEFS['staff'][$doc][1] && $exp === '') fail('This item needs its expiration or renewal date.');
  $rid = $p['id'] ?? ($st['staffRec'] ?? ''); if ($rid === '' && !empty($st['new'])){ list($p2) = sp_match_staff($school, (string)($st['name'] ?? '')); if ($p2) $rid = $p2['id']; }
  if ($rid === '') fail('Tap Add to staff list first (top of this page), then file their papers.');
  $fn = sp_file_upload($school, $u, $rid, $doc, $exp); if (!$fn) fail('Could not file it. Tell Mrs. Bear.', 500);
  $u['status'] = 'filed'; $u['filedAs'] = $doc; $u['filedAt'] = gmdate('c'); jwrite($uf, $u); echo json_encode(['ok'=>true]); exit;
}
if ($action === 'spd_up_reject'){ $id = preg_replace('/[^a-z0-9]/', '', (string)($input['id'] ?? '')); $uf = sp_dir($school, 'up').'/'.$id.'.json'; $u = jread($uf, null); if (!$u || ($u['key'] ?? '') !== $key) fail('Not found.', 404); $u['status'] = 'rejected'; $u['why'] = mb_substr(strip_tags((string)($input['why'] ?? '')), 0, 200); jwrite($uf, $u); echo json_encode(['ok'=>true]); exit; }
if ($action === 'spd_sign'){
  if (($st['status'] ?? '') !== 'emp') fail('The employee has not signed this packet yet.');
  $sg = (string)($input['sig'] ?? ''); if (strpos($sg, 'data:image/png;base64,') !== 0 || strlen($sg) > 300000) fail('Please sign in the box first.');
  $dn = mb_substr(trim(strip_tags((string)($input['name'] ?? ''))), 0, 60); if ($dn === '') fail('Type your name.');
  $raw = base64_decode((string)($input['pdf'] ?? ''), true); if (!$raw || substr($raw, 0, 4) !== '%PDF') fail('The final packet did not build. Tap Sign again.');
  $kd = sp_dir($school, 'people'); file_put_contents($kd.'/'.$key.'-final.pdf', $raw);
  $dd = []; foreach ((array)($input['dirData'] ?? []) as $k0 => $v0){ if (strpos((string)$k0, 'd_') === 0 && is_scalar($v0)) $dd[$k0] = mb_substr(strip_tags((string)$v0), 0, 120); }
  $st['dirData'] = $dd; $st['sigs']['d'] = $sg; $st['dates']['d'] = date('n/j/Y');
  $rid = $p['id'] ?? ($st['staffRec'] ?? ''); if ($rid === '' && !empty($st['new'])){ list($p2) = sp_match_staff($school, (string)($st['name'] ?? '')); if ($p2) $rid = $p2['id']; }
  if ($rid !== ''){ $fn = sp_file_packet($school, $st, $rid, $kd.'/'.$key.'-final.pdf'); if (!$fn) fail('Could not file it in the Staff File. Tell Mrs. Bear.', 500); $st['needsFile'] = false; $st['recId'] = $rid; }
  else { $fn = ''; $st['needsFile'] = true; }
  $st['status'] = 'done'; $st['dirAt'] = gmdate('c'); $st['dirName'] = $dn; $st['filed'] = $fn; sp_save_state($school, $st);
  echo json_encode(['ok'=>true, 'filed'=>$fn, 'needsFile'=>$rid === '']); exit;
}
if ($action === 'spd_file_new'){
  if (empty($st['new']) || ($st['status'] ?? '') !== 'done' || empty($st['needsFile'])) fail('This packet is already filed.');
  $p2 = !empty($st['staffRec']) ? ['id'=>$st['staffRec']] : sp_match_staff($school, (string)($st['name'] ?? ''))[0]; if (!$p2) fail('Tap Add to staff list first, then File it now.');
  $fn = sp_file_packet($school, $st, $p2['id'], sp_dir($school, 'people').'/'.$key.'-final.pdf'); if (!$fn) fail('Could not file it in the Staff File. Tell Mrs. Bear.', 500);
  $st['needsFile'] = false; $st['recId'] = $p2['id']; $st['filed'] = $fn; sp_save_state($school, $st); echo json_encode(['ok'=>true, 'filed'=>$fn]); exit;
}
if ($action === 'spd_add'){
  if (empty($st['new'])) fail('Only new hires are added here.');
  if (!empty($st['staffRec'])) fail('Already on the staff list.');
  $rl = (string)($input['role'] ?? 'Teacher'); if (!in_array($rl, ['Teacher', 'Director', 'Support'], true)) fail('Pick a role');
  $name = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9 .\'-]/', '', (string)($st['data']['fullname'] ?? ($st['name'] ?? '')))));
  $name = trim(preg_replace('/\s[A-Z]\.?\s/', ' ', ' '.$name.' ')); /* drop the middle initial for the roster */
  if (strlen($name) < 3 || strpos($name, ' ') === false) fail('Their packet needs a first and last name first.');
  foreach (roster($school, 'staff') ?: [] as $p0){ if (strcasecmp($p0['name'], $name) === 0) fail($name.' is already on the staff list.'); }
  $hrs = (float)($input['hours'] ?? 0); if ($hrs < 0 || $hrs > 80) $hrs = 0;
  $rf0 = ['Name'=>$name, 'School'=>$school, 'Role'=>$rl, 'Active'=>true]; if ($hrs > 0) $rf0['Weekly Scheduled Hours'] = $hrs;
  $res = at_request('POST', ['Staff Roster'], null, ['fields'=>$rf0]); if (!isset($res['id'])) fail('Could not add them: '.($res['error']['message'] ?? 'the roster did not accept it').'.', 502);
  roster_cache_clear($school); $st['staffRec'] = $res['id']; $st['addedAt'] = gmdate('c'); $st['hours'] = $hrs;
  $short = trim(preg_replace('/[^A-Za-z\' -]/', '', (string)($input['short'] ?? ''))); $st['blName'] = $short !== '' ? $short : explode(' ', $name)[0];
  $bj = bl_post($school, ['action'=>'hive_add_staff', 'name'=>$st['blName'], 'role'=>($rl === 'Director' ? 'Director' : 'Staff')]);
  $st['bearline'] = !empty($bj['ok']) ? ['ok'=>true, 'at'=>gmdate('c'), 'name'=>$bj['name'] ?? '', 'pin'=>$bj['pin'] ?? ''] : ['ok'=>false, 'at'=>gmdate('c'), 'error'=>($bj['message'] ?? ($bj['error'] ?? 'failed'))];
  if (($st['status'] ?? '') === 'done' && !empty($st['needsFile'])){ $fn = sp_file_packet($school, $st, $res['id'], sp_dir($school, 'people').'/'.$key.'-final.pdf'); if ($fn){ $st['needsFile'] = false; $st['recId'] = $res['id']; $st['filed'] = $fn; } }
  sp_save_state($school, $st); echo json_encode(['ok'=>true, 'name'=>$name, 'bearline'=>$st['bearline']]); exit;
}
if ($action === 'spd_blpin'){
  if (empty($st['staffRec'])) fail('Tap Add to staff list first.'); if (!empty($st['bearline']['ok'])){ echo json_encode(['ok'=>true, 'bearline'=>$st['bearline']]); exit; }
  $short = trim(preg_replace('/[^A-Za-z\' -]/', '', (string)($input['short'] ?? ''))); if ($short !== '') $st['blName'] = $short;
  $bj = bl_post($school, ['action'=>'hive_add_staff', 'name'=>$st['blName'] ?? 'Staff', 'role'=>'Staff']);
  $st['bearline'] = !empty($bj['ok']) ? ['ok'=>true, 'at'=>gmdate('c'), 'name'=>$bj['name'] ?? '', 'pin'=>$bj['pin'] ?? ''] : ['ok'=>false, 'at'=>gmdate('c'), 'error'=>($bj['message'] ?? ($bj['error'] ?? 'failed'))];
  sp_save_state($school, $st); echo json_encode(['ok'=>!empty($st['bearline']['ok']), 'bearline'=>$st['bearline']]); exit;
}
if ($action === 'spd_reopen'){
  if (($st['status'] ?? '') !== 'emp') fail('Only a packet waiting for you can be sent back.');
  $st['status'] = 'draft'; $st['reopenNote'] = mb_substr(strip_tags((string)($input['note'] ?? '')), 0, 300); $st['sigs'] = []; $st['dates'] = [];
  @rename(sp_dir($school, 'people').'/'.$key.'-emp.pdf', sp_dir($school, 'people').'/'.$key.'-emp-replaced-'.date('Ymd-His').'.pdf');
  sp_save_state($school, $st); echo json_encode(['ok'=>true]); exit;
}
if ($action === 'spd_undo'){
  if (($st['status'] ?? '') !== 'done') fail('Only a signed packet can be undone.');
  $kd = sp_dir($school, 'people'); $fn = (string)($st['filed'] ?? ''); $rid = (string)($st['recId'] ?? '');
  if ($fn !== '' && preg_match('/^[A-Za-z0-9_.-]+$/', $fn) && preg_match('/^rec[A-Za-z0-9]{14}$/', $rid)){
    $pd = pdir($school, 'staff', $rid); if (is_file($pd.'/'.$fn)){ @mkdir($pd.'/_replaced', 0775, true); @rename($pd.'/'.$fn, $pd.'/_replaced/'.$fn); }
    $mf = $pd.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]); $meta['files'] = array_values(array_filter((array)($meta['files'] ?? []), function($x) use ($fn){ return ($x['name'] ?? '') !== $fn; })); jwrite($mf, $meta);
  }
  if (is_file($kd.'/'.$key.'-final.pdf')) @rename($kd.'/'.$key.'-final.pdf', $kd.'/'.$key.'-final-replaced-'.date('Ymd-His').'.pdf');
  unset($st['sigs']['d'], $st['dates']['d'], $st['dirData'], $st['dirAt'], $st['dirName'], $st['filed'], $st['needsFile']); $st['status'] = 'emp'; sp_save_state($school, $st);
  echo json_encode(['ok'=>true]); exit;
}
fail('Unknown request.');
