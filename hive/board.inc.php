<?php
/* ============================================================
PAPERWORK BOARD (Mrs. Bear, 12/5/26, both schools). Same look as Month-End Reconciliation: one card per child or staff member,
one box per paper. Green = on file, red = missing/expired, yellow = pending (asked for, promised, started, expires soon),
orange = needs the director (sent in and waiting to be checked, signed, or a date typed in). Dashed = does not apply.
Used by: files-api.php action "board" (director, whole school), reenroll.inc.php mc_home (parent, their own child only)
and staffpkt.inc.php sp_home (staff member, only themselves). It only READS the same files the Student/Staff Files,
Re-Enrollment, Staff Packets and Parent Uploads already use, so everything stays connected.
============================================================ */
if (!defined('HIVE_FILES_API')) { http_response_code(404); exit; }

/* [key, short English, short Spanish]. Box 1 is the 2026-27 packet. */
$BD_STUDENT = [['reg','2026-27 Packet','Paquete'], ['imm','Shot record','Vacunas'], ['phys','Physical','Examen físico'], ['pid','Parent ID','Identificación'],
 ['em','Emergency contacts','Contactos'], ['med','Medical OK','Permiso médico'], ['special','About my child','Sobre mi hijo'], ['nut','Nutrition','Nutrición'],
 ['photo','Photo release','Fotos'], ['foodp','Food permission','Permiso comida'], ['fin','Financial','Financiero'], ['hb','Handbook','Manual'],
 ['disc','Discipline policy','Disciplina'], ['broch','DCF brochure','Folleto DCF'], ['cacfp','Food Program','Programa comida'], ['fr','Free & reduced','Comida gratis'],
 ['dd','Distracted driver','Conductor distraído'], ['flu','Flu info','Gripe'], ['elcpay','ELC certificate','Certificado ELC'], ['vpkcoe','VPK certificate','Certificado VPK'], ['vpkapp','VPK application','Solicitud VPK']];
/* Student File items the signed packet files by itself (re_file_packet) */
$BD_PKT_STUDENT = ['reg', 'med', 'em', 'special', 'nut', 'foodp', 'fin', 'hb', 'flu', 'dd', 'fr', 'broch', 'photo'];
$BD_STAFF = [['pkt','2026-27 Packet'], ['app','Application'], ['appcc','Child care app.'], ['ref','References'], ['gm','Good Moral'], ['ack','Annual Ack.'],
 ['bg','Background'], ['sop','Offender search'], ['dl','License / ID'], ['tax','W-4 / I-9'], ['edu','Education'], ['dcf','DCF 40/10 hr'],
 ['orient','Orientation'], ['cpr','CPR'], ['fa','First Aid'], ['fire','Fire extinguisher'], ['usp','Bloodborne / USP'], ['ss','Safe Sleep'],
 ['lit','Early Literacy'], ['fare','FARE'], ['can','Abuse reporting'], ['priv','Privacy'], ['jd','Job description'], ['conf','Confidentiality'],
 ['coc','Code of conduct'], ['hns','Health & safety'], ['emg','Emergency plan'], ['pdp','PD plan'], ['inserv','In-service hours'], ['f5131','CF-FSP 5131']];

function bd_d($ymd){ $t = strtotime((string)$ymd); return $t ? date('n/j/y', $t) : ''; }
function bd_vpk_ids($school){ static $c = []; if (isset($c[$school])) return $c[$school]; $o = [];
  try { if (!function_exists('vpk_kids')) require_once __DIR__.'/vpk.inc.php'; foreach (vpk_kids($school) as $k) $o[(string)$k['pid']] = true; } catch (Throwable $e) {}
  return $c[$school] = $o; }
/* One box from a Student/Staff File checklist row plus what is waiting around it. */
function bd_cell($key, $d, $x){
  /* $x: up => ['id','at'] parent/staff upload waiting, rq => open request ['id','at'], prom => promised, pkt => packet status if the packet covers it */
  if (!$d) return ['k'=>$key, 's'=>'na', 't'=>''];
  $st = $d['status']; $nf = count((array)($d['files'] ?? [])) + (!empty($d['marked']) ? 1 : 0) + (!empty($d['drive']) ? 1 : 0);
  $c = ['k'=>$key, 'exp'=>(string)($d['exp'] ?? ''), 'n'=>$nf, 'needsExp'=>!empty($d['needsExp'])];
  if (!empty($x['up'])) return $c + ['s'=>'or', 't'=>'Sent '.bd_d($x['up']['at']).' · check it', 'up'=>$x['up']['id']];
  if ($st === 'ok'){ if (!empty($d['nodate'])) return $c + ['s'=>'or', 't'=>'On file · type the date']; return $c + ['s'=>'ok', 't'=>'On file'.($d['exp'] ? ' · to '.bd_d($d['exp']) : '')]; }
  if ($st === 'soon') return $c + ['s'=>'yel', 't'=>'Expires '.bd_d($d['exp'])];
  if ($st === 'needdate') return $c + ['s'=>'or', 't'=>'On file · type the date'];
  if ($st === 'expired') return $c + ['s'=>'red', 't'=>'Expired '.bd_d($d['exp']), 'rq'=>$x['rq']['id'] ?? ''];
  /* missing (or optional but asked for on this board) */
  if (!empty($x['rq'])) return $c + ['s'=>'yel', 't'=>'Asked '.bd_d($x['rq']['at']), 'rq'=>$x['rq']['id']];
  if (!empty($x['prom'])) return $c + ['s'=>'yel', 't'=>'Promised'];
  if (!empty($x['pkt'])){ $p = $x['pkt'];
    if (in_array($p, ['parent', 'emp'], true)) return $c + ['s'=>'or', 't'=>'In the signed packet · sign it', 'pk'=>1];
    if ($p === 'draft') return $c + ['s'=>'yel', 't'=>'In the packet (started)', 'pk'=>1];
    if ($p !== 'done') return $c + ['s'=>'red', 't'=>'In the packet', 'pk'=>1]; }
  return $c + ['s'=>'red', 't'=>'Missing'];
}
function bd_packet_cell($key, $status, $at){
  if ($status === 'done') return ['k'=>$key, 's'=>'ok', 't'=>'Signed & filed'.($at ? ' '.bd_d($at) : ''), 'pk'=>1];
  if ($status === 'parent' || $status === 'emp') return ['k'=>$key, 's'=>'or', 't'=>'Signed'.($at ? ' '.bd_d($at) : '').' · sign it', 'pk'=>1];
  if ($status === 'draft') return ['k'=>$key, 's'=>'yel', 't'=>'Started, not signed', 'pk'=>1];
  return ['k'=>$key, 's'=>'red', 't'=>'Not started', 'pk'=>1];
}
/* All boxes for one child. $p = roster row (Room Children). $ups/$rqs = up_all()/rq_all() for the school (pass once for the whole board). */
function bd_student($school, $p, $ups, $rqs){
  global $BD_STUDENT, $BD_PKT_STUDENT;
  $v = person_view($school, 'student', $p['id'], $p); $docs = []; foreach ($v['docs'] as $d) $docs[$d['key']] = $d;
  $vpk = isset(bd_vpk_ids($school)[$p['id']]);
  $rk = re_key($p['name']); $st = re_state($school, $rk); $ps = $st['status'] ?? 'new'; $prom = (array)($st['promised'] ?? []);
  $up = []; foreach ($ups as $u){ if (($u['status'] ?? '') !== 'new') continue; if ((($u['childId'] ?? '') === $p['id']) || re_key($u['child'] ?? '') === $rk){ $k = $u['doc']; if (!isset($up[$k])) $up[$k] = ['id'=>$u['id'], 'at'=>$u['at']]; } }
  $rq = []; foreach ($rqs as $q){ if (($q['status'] ?? '') === 'open' && ($q['childId'] ?? '') === $p['id'] && !isset($rq[$q['doc']])) $rq[$q['doc']] = ['id'=>$q['id'], 'at'=>$q['at']]; }
  $cells = [];
  foreach ($BD_STUDENT as $b){ $k = $b[0];
    if ($k === 'reg'){ $c = bd_packet_cell('reg', $ps, $st['parentAt'] ?? ''); if ($ps === 'done') $c['t'] = 'Signed & filed'.(!empty($st['dirAt']) ? ' '.bd_d($st['dirAt']) : ''); $cells[] = $c; continue; }
    if (($k === 'vpkcoe' || $k === 'vpkapp') && !$vpk){ $cells[] = ['k'=>$k, 's'=>'na', 't'=>'']; continue; }
    $d = $docs[$k] ?? null;
    if ($d && !$d['req'] && $d['status'] === 'optional' && !in_array($k, ['vpkcoe', 'vpkapp'], true)) $d = null;
    if ($d && $d['status'] === 'optional') $d['status'] = 'missing';
    $cells[] = bd_cell($k, $d, ['up'=>$up[$k] ?? null, 'rq'=>$rq[$k] ?? null, 'prom'=>!empty($prom[$k]), 'pkt'=>in_array($k, $BD_PKT_STUDENT, true) ? $ps : '']);
  }
  /* anything a parent sent for a paper that has no box (custody, allergy plan, ...) still shows as orange */
  $extra = []; foreach ($up as $k => $u){ $has = false; foreach ($BD_STUDENT as $b) if ($b[0] === $k) $has = true; if (!$has) $extra[] = ['k'=>$k, 'up'=>$u['id'], 'at'=>$u['at']]; }
  return ['id'=>$p['id'], 'key'=>$rk, 'name'=>$p['name'], 'room'=>$p['sub'], 'sr'=>!empty($p['sr']), 'vpk'=>$vpk, 'packet'=>$ps, 'cells'=>$cells, 'extra'=>$extra, 'face'=>!empty($v['face'])];
}
/* A new family's child that is not on the Rooms board yet: packet + shot record + physical + parent ID. */
function bd_student_new($school, $st, $ups){
  global $BD_STUDENT; $ps = $st['status'] ?? 'new'; $sent = (array)($st['sent'] ?? []); $prom = (array)($st['promised'] ?? []); $cells = [];
  foreach ($BD_STUDENT as $b){ $k = $b[0];
    if ($k === 'reg'){ $cells[] = bd_packet_cell('reg', $ps, $st['parentAt'] ?? ''); continue; }
    if (!in_array($k, ['imm', 'phys', 'pid'], true)){ $cells[] = ['k'=>$k, 's'=>'na', 't'=>'']; continue; }
    if (isset($sent[$k])) $cells[] = ['k'=>$k, 's'=>'or', 't'=>'Sent · being checked', 'up'=>$sent[$k]];
    elseif (!empty($prom[$k])) $cells[] = ['k'=>$k, 's'=>'yel', 't'=>'Promised'];
    else $cells[] = ['k'=>$k, 's'=>'red', 't'=>'Missing'];
  }
  return ['id'=>'', 'key'=>$st['key'], 'name'=>re_new_name($st), 'room'=>'New enrollment', 'sr'=>false, 'vpk'=>false, 'packet'=>$ps, 'cells'=>$cells, 'extra'=>[], 'new'=>true];
}
/* All boxes for one staff member. TB screening is left off (drivers only, Mrs. Bear 12/4). */
function bd_staff($school, $p){
  global $BD_STAFF, $SP_FILE_KEYS;
  $v = person_view($school, 'staff', $p['id'], $p); $docs = []; foreach ($v['docs'] as $d) $docs[$d['key']] = $d;
  $key = 's-'.$p['id']; $st = function_exists('sp_state') ? sp_state($school, $key) : ['status'=>'new']; $ps = $st['status'] ?? 'new'; $prom = (array)($st['promised'] ?? []);
  $up = []; if (function_exists('sp_uploads')) foreach (sp_uploads($school, $key) as $u){ if (($u['status'] ?? '') !== 'new') continue; $k = $u['doc']; if (!isset($up[$k])) $up[$k] = ['id'=>$u['id'] ?? '', 'at'=>$u['at'] ?? '']; }
  $cov = is_array($SP_FILE_KEYS ?? null) ? $SP_FILE_KEYS : [];
  $cells = [];
  foreach ($BD_STAFF as $b){ $k = $b[0];
    if ($k === 'pkt'){ $cells[] = bd_packet_cell('pkt', $ps, $st['empAt'] ?? ''); continue; }
    $cells[] = bd_cell($k, $docs[$k] ?? null, ['up'=>$up[$k] ?? null, 'prom'=>!empty($prom[$k]), 'pkt'=>in_array($k, $cov, true) ? $ps : '']);
  }
  $extra = []; foreach ($up as $k => $u){ $has = false; foreach ($BD_STAFF as $b) if ($b[0] === $k) $has = true; if (!$has) $extra[] = ['k'=>$k, 'up'=>$u['id'], 'at'=>$u['at']]; }
  return ['id'=>$p['id'], 'key'=>$key, 'name'=>$p['name'], 'room'=>$p['sub'], 'role'=>$p['sub'], 'packet'=>$ps, 'cells'=>$cells, 'extra'=>$extra, 'face'=>!empty($v['face'])];
}
function bd_labels($kind){ global $BD_STUDENT, $BD_STAFF, $DEFS; $o = [];
  foreach ($kind === 'staff' ? $BD_STAFF : $BD_STUDENT as $b){ $o[$b[0]] = ['s'=>$b[1], 'es'=>$b[2] ?? '', 'full'=>($b[0] === 'reg' || $b[0] === 'pkt') ? ($kind === 'staff' ? 'Kid City USA employee packet 2026-27 (signed on screen)' : 'Kid City USA enrollment packet 2026-27 (signed on screen)') : ($DEFS[$kind][$b[0]][0] ?? $b[1]), 'hint'=>$DEFS[$kind][$b[0]][3] ?? '', 'exp'=>!empty($DEFS[$kind][$b[0]][1])]; }
  return $o; }
/* A new hire who is not on the staff list yet: packet + the training/papers from the onboarding steps, with due dates. */
function bd_staff_new($school, $st){
  global $BD_STAFF; $ps = $st['status'] ?? 'new'; $prom = (array)($st['promised'] ?? []); $it = []; foreach (sp_new_items($school, $st) as $x) $it[$x['doc']] = $x;
  $cells = [];
  foreach ($BD_STAFF as $b){ $k = $b[0];
    if ($k === 'pkt'){ $cells[] = bd_packet_cell('pkt', $ps, $st['empAt'] ?? ''); continue; }
    if (!isset($it[$k])){ $cells[] = ['k'=>$k, 's'=>'na', 't'=>'']; continue; }
    $x = $it[$k];
    if ($x['filed']) $cells[] = ['k'=>$k, 's'=>'ok', 't'=>'On file'];
    elseif ($x['sent']) $cells[] = ['k'=>$k, 's'=>'or', 't'=>'Sent · check it'];
    elseif ($x['late']) $cells[] = ['k'=>$k, 's'=>'red', 't'=>'Past due '.bd_d($x['due'])];
    elseif (!empty($prom[$k])) $cells[] = ['k'=>$k, 's'=>'yel', 't'=>'Promised'];
    else $cells[] = ['k'=>$k, 's'=>'red', 't'=>'Due '.bd_d($x['due'])];
  }
  return ['id'=>'', 'key'=>$st['key'], 'name'=>trim((string)($st['name'] ?? '')) ?: 'New hire', 'room'=>'New hire', 'role'=>'New hire', 'packet'=>$ps, 'cells'=>$cells, 'extra'=>[], 'new'=>true];
}
