<?php
/* ============================================================
2026-27 RE-ENROLLMENT (Kid City USA packet, signed on screen). Built 11/30/26 for Mrs. Bear.
Included by files-api.php after the PIN check, so $school, $role, $isDir, $isOwner, $isParent, $input and $action are already set.
Parents: Parent Portal > My Child > their own 4-digit Bear Line family PIN (checked server-to-server with the Bear Line, never stored).
They fill and sign every parent line, then the packet waits for the director, who signs Emergency Data only (12/2/26: the Free & Reduced
"For contractor use only" part is the food program's, never the director's). Then it is filed in the child's Student File and the checklist items turn green.
Uploads never hold a parent up: they can upload now, or tap "I will upload before Dec 18" and it stays on their My Child list and the tablet.
Files: hive-vault/<school>/reenroll/  (never GitHub). Child = Room Children name "First L." (same name the Bear Line uses).
Last four SSN digits are stamped into the PDF only, never saved in the JSON (strip_private).
NEW ENROLLMENTS (added 11/30/26): Parent Portal > New Family Enrollment opens my-child.html?new=1. The family starts a blank packet
(key n-xxxxxxx, flag new=true) and gets a 6-character code to come back on any device. Same pages, signatures and director lines.
When the director signs, it is filed in the Student File if the child is already on the Rooms board; otherwise it waits for "File it now".
============================================================ */
if (!defined('HIVE_FILES_API')) { http_response_code(404); exit; }
define('RE_DUE', '2026-12-18');
define('RE_YEAR', '2026-27');
define('RE_DUE_TXT', 'Friday, December 18');
define('GIFT_MIN', 10); define('GIFT_MAX', 30); /* 12/5/26 Mrs. Bear: $10-$30 depending on the holiday list; the same money covers gifts AND book fair books */
/* 12/5/26 Mrs. Bear: the gift shop is open all week, every school day from Mon 12/14 until the school closes for Christmas.
   School calendar: Sanford is open Wed 12/23, DeLand 2 is closed 12/23. Sign-up closes the day before the last shop day. */
$GIFT_DATES = ['Sanford'=>['start'=>'2026-12-14', 'end'=>'2026-12-23', 'close'=>'2026-12-15'], 'DeLand 2'=>['start'=>'2026-12-14', 'end'=>'2026-12-22', 'close'=>'2026-12-15']];
/* Virtual book fair (same day): kids pick books, books are mailed home. Put the school's book fair link here when Mrs. Bear has it. */
$GIFT_BOOK_URL = ['Sanford'=>'', 'DeLand 2'=>''];
function gift_info($school = ''){ global $GIFT_BOOK_URL, $GIFT_DATES; $g = $GIFT_DATES[$school] ?? $GIFT_DATES['Sanford']; return ['day'=>$g['start'], 'start'=>$g['start'], 'end'=>$g['end'], 'close'=>$g['close'], 'min'=>GIFT_MIN, 'max'=>GIFT_MAX, 'open'=>date('Y-m-d') <= $g['close'], 'bookUrl'=>(string)($GIFT_BOOK_URL[$school] ?? '')]; }
function gift_dir($school){ $d = school_dir($school); if (!$d) fail('The server could not save this. Please tell the office.', 500); $p = $d.'/giftshop'; if (!is_dir($p)) @mkdir($p, 0750, true); return $p; }
function gift_file($school, $key){ return gift_dir($school).'/'.preg_replace('/[^a-z0-9-]/', '', $key).'.json'; }
function gift_read($school, $key){ $f = gift_file($school, $key); return is_file($f) ? jread($f, null) : null; }
$RE_DOCS = ['imm'=>['Shot record (Florida DH 680)', 'Registro de vacunas (DH 680)'], 'phys'=>['Physical exam (DH 3040)', 'Examen físico (DH 3040)'], 'pid'=>['Copy of your photo ID', 'Copia de su identificación con foto'], 'elcpay'=>['ELC / School Readiness payment certificate', 'Certificado de pago de ELC'], 'cust'=>['Custody / court papers (only if you have them)', 'Papeles de custodia (solo si los tiene)']];
$RE_UPK = ['imm', 'phys', 'pid', 'elcpay', 'cust'];

function re_dir($school, $sub = ''){ $d = school_dir($school); if (!$d) fail('The server could not open the vault. Tell Mrs. Bear.', 500); $p = $d.'/reenroll'.($sub ? '/'.$sub : ''); if (!is_dir($p)) @mkdir($p, 0750, true); return $p; }
function re_key($name){ $n = strtolower(trim(preg_replace('/[^A-Za-z ]+/', ' ', (string)$name))); $p = preg_split('/\s+/', $n); $p = array_values(array_filter($p, 'strlen')); if (!$p) return ''; return $p[0].(count($p) > 1 ? '-'.substr(end($p), 0, 1) : ''); }
function re_secret(){ return hash('sha256', 're-enroll|'.AIRTABLE_TOKEN); }
function re_tok_make($d){ $p = rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '='); return $p.'.'.hash_hmac('sha256', $p, re_secret()); }
function re_tok_read($t){ if (!is_string($t) || strpos($t, '.') === false) return null; list($p, $h) = explode('.', $t, 2); if (!hash_equals(hash_hmac('sha256', $p, re_secret()), $h)) return null; $d = json_decode(base64_decode(strtr($p, '-_', '+/')), true); if (!is_array($d) || ($d['exp'] ?? 0) < time()) return null; return $d; }
function re_state_file($school, $key){ return re_dir($school, 'kids').'/'.preg_replace('/[^a-z0-9-]/', '', $key).'.json'; }
function re_state($school, $key){ return jread(re_state_file($school, $key), ['key'=>$key, 'status'=>'new']); }
function re_save_state($school, $st){ $st['upd'] = gmdate('c'); jwrite(re_state_file($school, $st['key']), $st); }
function re_first($name){ $p = preg_split('/\s+/', trim((string)$name)); return ucfirst(strtolower($p[0] ?? '')); }
function re_find_child($school, $key){ $r = roster($school, 'student'); if ($r === null) return null; foreach ($r as $p){ if (strpos($p['id'], 'recTEST') === 0) continue; if (re_key($p['name']) === $key) return $p; } return null; }
function re_prefill($school, $key){ $pf = jread(re_dir($school).'/prefill.json', []); $c = $pf['kids'][$key] ?? null; return is_array($c) ? $c : []; }
function re_center($school){ return $school === 'Sanford' ? 'Kid City USA Sanford, 1320 Hickory Ave, Sanford, FL 32771' : 'Kid City USA DeLand 2, 238 S Amelia Ave, DeLand, FL 32724'; }
/* What a parent still needs to send for one child (from the Student File checklist). Returns [docKey => status]. */
function re_needs($school, $p){
global $RE_UPK;
if (!$p) return [];
$v = person_view($school, 'student', $p['id'], $p); $o = [];
/* 12/21/26 Mrs. Bear (both schools): school-agers never need a shot record or physical. */
$sa = stripos((string)($p['sub'] ?? ''), 'schoolager') !== false || stripos((string)($p['sub'] ?? ''), 'school age') !== false;
foreach ($v['docs'] as $d){ if (!in_array($d['key'], $RE_UPK, true)) continue; if ($d['key'] === 'cust') continue; if ($sa && in_array($d['key'], ['imm', 'phys'], true)) continue; if (in_array($d['status'], ['missing', 'expired', 'soon', 'needdate'], true)) $o[$d['key']] = $d['status']; }
return $o;
}
function re_pending_uploads($school, $name){ $k = re_key($name); $o = []; foreach (up_all($school) as $x){ if (($x['status'] ?? '') === 'new' && re_key($x['child'] ?? '') === $k) $o[$x['doc']] = $x['at']; } return $o; }
function re_bl($school, $payload){ /* server-to-server Bear Line call to bearline-family.php (same private sync code as bl_post) */
  foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d0){ if (file_exists($d0.'/elc-sync-code.php')) include_once $d0.'/elc-sync-code.php'; }
  if (!defined('ELC_SYNC_CODE')) return ['ok'=>false, 'error'=>'not_connected'];
  $u = ($school === 'Sanford') ? 'https://bearphonicsacademy.com/elc-94f077be04/bearline-family.php' : (($school === 'DeLand 2') ? 'https://bearphonicsacademy.com/elc-1ce53ee46c/bearline-family.php' : '');
  if ($u === '') return ['ok'=>false, 'error'=>'bad_school'];
  $payload['code'] = ELC_SYNC_CODE;
  $ctx = stream_context_create(['http'=>['method'=>'POST', 'header'=>"Content-Type: application/json\r\n", 'content'=>json_encode($payload), 'timeout'=>15, 'ignore_errors'=>true]]);
  $j = json_decode((string)@file_get_contents($u, false, $ctx), true); return is_array($j) ? $j : ['ok'=>false, 'error'=>'unreachable'];
}
function re_rate($tag, $max){ $f = sys_get_temp_dir().'/re_rate_'.md5($tag.($_SERVER['REMOTE_ADDR'] ?? '')).'.json'; $a = jread($f, []); $cut = time() - 600; $a = array_values(array_filter($a, function($t) use ($cut){ return $t > $cut; })); return [$f, $a, count($a) >= $max]; }
function re_new_code(){ $a = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; $c = ''; for ($i = 0; $i < 6; $i++) $c .= $a[random_int(0, strlen($a) - 1)]; return $c; }
function re_code_hash($code){ return hash('sha256', strtoupper($code).'|'.re_secret()); }
function re_new_name($st){ $n = trim((string)($st['name'] ?? '')); return $n !== '' ? $n : 'Your child'; }
function re_new_all($school){ $o = []; foreach ((glob(re_dir($school, 'kids').'/n-*.json') ?: []) as $f){ $st = json_decode((string)file_get_contents($f), true); if (is_array($st) && !empty($st['new'])) $o[] = $st; } return $o; }
function re_new_docs($st){ $o = []; $sent = (array)($st['sent'] ?? []); foreach (['imm', 'phys', 'pid'] as $k){ if (!isset($sent[$k])) $o[$k] = 'missing'; } return $o; }
function re_status_label($s){ return ['new'=>'Not started', 'draft'=>'Started', 'parent'=>'Parent signed: waiting for the director', 'done'=>'Complete and filed'][$s] ?? $s; }
function re_todo($school, $st, $p, $name){
global $RE_DOCS;
$o = []; $s = $st['status'] ?? 'new'; $late = date('Y-m-d') > RE_DUE;
if (!empty($st['new'])){
  if ($s === 'new' || $s === 'draft') $o[] = ['kind'=>'packet', 'red'=>true, 'en'=>'Fill out and sign the Kid City USA enrollment packet', 'es'=>'Complete y firme el paquete de inscripción de Kid City USA'];
  elseif ($s === 'parent') $o[] = ['kind'=>'info', 'red'=>false, 'en'=>'Packet signed. Thank you! The director will sign their lines and call you about a start date.', 'es'=>'Paquete firmado. ¡Gracias! La directora firmará sus líneas y le llamará.'];
  else $o[] = ['kind'=>'info', 'red'=>false, 'en'=>'Enrollment packet complete. Welcome to Kid City USA!', 'es'=>'Paquete completo. ¡Bienvenidos a Kid City USA!'];
  $sent = (array)($st['sent'] ?? []); $prom = (array)($st['promised'] ?? []);
  foreach (['imm', 'phys', 'pid'] as $k) $o[] = ['kind'=>'doc', 'doc'=>$k, 'red'=>!isset($sent[$k]), 'sent'=>isset($sent[$k]), 'promised'=>!empty($prom[$k]), 'status'=>'missing', 'en'=>$RE_DOCS[$k][0], 'es'=>$RE_DOCS[$k][1]];
  return $o;
}
if ($s === 'new' || $s === 'draft') $o[] = ['kind'=>'packet', 'red'=>true, 'en'=>'Fill out and sign the '.RE_YEAR.' enrollment packet by '.RE_DUE_TXT.($late ? ' (past due)' : ''), 'es'=>'Complete y firme el paquete de inscripción '.RE_YEAR.' antes del viernes 18 de diciembre'];
elseif ($s === 'parent') $o[] = ['kind'=>'info', 'red'=>false, 'en'=>'Packet signed. Thank you! The director will sign their lines next.', 'es'=>'Paquete firmado. ¡Gracias! La directora firmará sus líneas.'];
else $o[] = ['kind'=>'info', 'red'=>false, 'en'=>'Packet complete and in your child’s file.', 'es'=>'Paquete completo y archivado.'];
$need = re_needs($school, $p); $sent = re_pending_uploads($school, $name); $prom = (array)($st['promised'] ?? []);
foreach ($need as $k => $why){ if ($k === 'elcpay' && empty($p['sr'])) continue; if ($k === 'elcpay' && $why === 'soon'){ $dd = re_dates($school, $p); $skip = true; foreach ($dd['dates'] as $x0){ if ($x0['key'] === 'elcpay' && $x0['days'] <= 14) $skip = false; } if ($skip) continue; }
  $o[] = ['kind'=>'doc', 'doc'=>$k, 'red'=>!isset($sent[$k]), 'sent'=>isset($sent[$k]), 'promised'=>!empty($prom[$k]), 'status'=>$why, 'en'=>$RE_DOCS[$k][0].($why === 'expired' ? ' (expired)' : ($why === 'soon' ? ' (expires soon)' : '')), 'es'=>$RE_DOCS[$k][1]]; }
if ($p){ foreach (rq_all($school) as $q){ if (($q['status'] ?? '') === 'open' && ($q['childId'] ?? '') === $p['id']) $o[] = ['kind'=>'req', 'req'=>$q['id'], 'doc'=>$q['doc'], 'red'=>true, 'en'=>'The director asked for: '.rq_label($q, $GLOBALS['UP_TYPES']).(!empty($q['note']) ? ' ('.$q['note'].')' : ''), 'es'=>'La directora pidió un documento']; } }
return $o;
}
function re_dates($school, $p){ /* Important dates for My Child (11/30/26): shot record, physical, ELC certificate. ELC: red notice 14 days before; after it expires, full tuition applies. */
if (!$p) return ['dates'=>[], 'note'=>null];
$v = person_view($school, 'student', $p['id'], $p); $o = []; $note = null; $td = strtotime(date('Y-m-d'));
$L = ['imm'=>['Shot record (DH 680) expires', 'El registro de vacunas vence'], 'phys'=>['Physical exam (DH 3040) expires', 'El examen físico vence'], 'elcpay'=>['ELC School Readiness certificate ends', 'El certificado de ELC termina'], 'flu'=>['Flu information due again', 'Información de la gripe vence'], 'fr'=>['Free & reduced meal form renews', 'Formulario de comidas gratis renueva']];
$ex = []; foreach ($v['docs'] as $d){ if (isset($L[$d['key']]) && !empty($d['exp'])) $ex[$d['key']] = $d['exp']; }
if (empty($p['sr'])) unset($ex['elcpay']);
if (!empty($p['sr']) && empty($ex['elcpay']) && function_exists('elcchk_for_child')){ $er = elcchk_for_child($school, $p['id']); if ($er && !empty($er['through']) && empty($er['ended'])) $ex['elcpay'] = $er['through']; }
foreach ($L as $k => $lb){ if (empty($ex[$k])) continue; $days = (int)floor((strtotime($ex[$k]) - $td) / 86400);
  $o[] = ['key'=>$k, 'date'=>$ex[$k], 'days'=>$days, 'en'=>$lb[0], 'es'=>$lb[1], 'red'=>($days <= 14), 'amber'=>($days > 14 && $days <= 45)];
  if ($k === 'elcpay'){ $ds = date('l, F j, Y', strtotime($ex[$k]));
    if ($days < 0) $note = ['red'=>true, 'en'=>'Your child’s ELC School Readiness certificate ended on '.$ds.'. Until we have a new certificate, full private tuition applies. Please renew with the Early Learning Coalition and upload the new certificate here.', 'es'=>'El certificado de ELC de su hijo terminó el '.date('n/j/Y', strtotime($ex[$k])).'. Hasta recibir un certificado nuevo, se cobra la matrícula privada completa. Renueve con ELC y suba el certificado nuevo aquí.'];
    elseif ($days <= 14) $note = ['red'=>true, 'en'=>'Your child’s ELC School Readiness certificate ends on '.$ds.' ('.$days.' day'.($days === 1 ? '' : 's').' from today). You have until then to renew with the Early Learning Coalition and bring us the new certificate. If it runs out, full private tuition applies until the new certificate is filed.', 'es'=>'El certificado de ELC de su hijo termina el '.date('n/j/Y', strtotime($ex[$k])).' (en '.$days.' días). Tiene hasta entonces para renovar con ELC y traernos el certificado nuevo. Si vence, se cobra la matrícula privada completa hasta recibir el nuevo.']; } }
usort($o, function($a, $b){ return strcmp($a['date'], $b['date']); });
return ['dates'=>$o, 'note'=>$note];
}
function re_attendance($school, $name){
$sc = str_replace("'", '', $school); $nm = str_replace("'", "\\'", $name);
$r = at_request('GET', ['Room Attendance'], http_build_query(['filterByFormula'=>"AND({School}='".$sc."',{Child}='".$nm."',IS_AFTER({Date},DATEADD(TODAY(),-22,'days')))", 'fields'=>['Date', 'Arrival', 'Departure'], 'sort'=>[['field'=>'Date', 'direction'=>'desc']], 'pageSize'=>30]));
$o = []; foreach (($r['records'] ?? []) as $x){ $f = $x['fields']; if (empty($f['Arrival']) && empty($f['Departure'])) continue; $o[] = ['date'=>$f['Date'] ?? '', 'in'=>(string)($f['Arrival'] ?? ''), 'out'=>(string)($f['Departure'] ?? '')]; }
return $o;
}
/* Tablet reminders: one Bear Line "child note" per family that still has something to do (parent sees it after typing their PIN, taps OK). */
function re_note_text($school, $st, $p, $name){
global $RE_DOCS;
$f = re_first($name); $s = $st['status'] ?? 'new';
if ($s === 'new' || $s === 'draft') return ['Kid City USA '.RE_YEAR.': please fill out and sign '.$f.'’s enrollment packet by Fri Dec 18. Open the Parent Portal, tap My Child, and type your Bear Line PIN. Thank you!', 'Kid City USA '.RE_YEAR.': por favor complete y firme el paquete de inscripción de '.$f.' antes del viernes 18 de diciembre. Abra el Portal de Padres, toque Mi Hijo y escriba su PIN de Bear Line. ¡Gracias!'];
$need = re_needs($school, $p); $sent = re_pending_uploads($school, $name); $en = []; $es = [];
foreach ($need as $k => $why){ if (isset($sent[$k]) || ($k === 'elcpay' && empty($p['sr']))) continue; $en[] = $RE_DOCS[$k][0]; $es[] = $RE_DOCS[$k][1]; }
if (!$en) return null;
return ['Thank you for '.$f.'’s packet! Still needed by Dec 18: '.implode(', ', $en).'. Upload in the Parent Portal > My Child, or bring it to the office.', '¡Gracias por el paquete de '.$f.'! Todavía falta antes del 18 de dic.: '.implode(', ', $es).'. Súbalo en el Portal de Padres > Mi Hijo o tráigalo a la oficina.'];
}
function re_push_notes($school, $force = false){
$d = re_dir($school); $stf = $d.'/notes.json'; $nt = jread($stf, ['at'=>'', 'kids'=>[]]);
if (!$force && $nt['at'] && strtotime($nt['at']) > time() - 20 * 3600) return ['skipped'=>true];
if (date('Y-m-d') > '2027-01-15') return ['skipped'=>true];
$list = bl_post($school, ['action'=>'hive_child_note', 'op'=>'list']); $live = [];
if (!empty($list['ok'])) foreach (($list['notes'] ?? []) as $n) $live[$n['id']] = $n;
$r = roster($school, 'student'); if ($r === null) return ['error'=>'roster'];
$added = 0; $done = 0; $errs = 0; $partial = false;
foreach ($r as $p){
  if (strpos($p['id'], 'recTEST') === 0) continue;
  $k = re_key($p['name']); $st = re_state($school, $k); $txt = re_note_text($school, $st, $p, $p['name']); $cur = $nt['kids'][$k] ?? null;
  if ($cur && isset($live[$cur['id']]) && empty($live[$cur['id']]['acked'])){
    if ($txt && $cur['en'] === $txt[0]) continue; // still showing the same reminder
    bl_post($school, ['action'=>'hive_child_note', 'op'=>'remove', 'id'=>$cur['id']]); unset($nt['kids'][$k]);
  }
  if (!$txt){ $done++; continue; }
  if ($cur && !empty($live[$cur['id']]['acked']) && strtotime($live[$cur['id']]['acked']) > time() - 2 * 86400 && $cur['en'] === $txt[0]) continue; // they saw it in the last 2 days
  if ($added >= 30){ $partial = true; break; }
  $j = bl_post($school, ['action'=>'hive_child_note', 'op'=>'add', 'type'=>'note', 'by'=>'Re-enrollment', 'child'=>$p['name'], 'en'=>$txt[0], 'es'=>$txt[1], 'until'=>'2027-01-15']);
  if (!empty($j['ok'])){ $nt['kids'][$k] = ['id'=>$j['id'], 'en'=>$txt[0], 'at'=>gmdate('c')]; $added++; } else $errs++;
}
if (!$partial) $nt['at'] = gmdate('c');
$nt['last'] = ['at'=>gmdate('c'), 'added'=>$added, 'errors'=>$errs, 'partial'=>$partial]; jwrite($stf, $nt);
return $nt['last'];
}
function re_row($school, $p){
$k = re_key($p['name']); $st = re_state($school, $k); $need = re_needs($school, $p); $sent = re_pending_uploads($school, $p['name']);
$miss = []; foreach ($need as $dk => $w){ if ($dk === 'elcpay' && empty($p['sr'])) continue; $miss[] = ['doc'=>$dk, 'status'=>$w, 'sent'=>isset($sent[$dk]), 'promised'=>!empty($st['promised'][$dk])]; }
return ['key'=>$k, 'id'=>$p['id'], 'name'=>$p['name'], 'room'=>$p['sub'], 'status'=>$st['status'] ?? 'new', 'label'=>re_status_label($st['status'] ?? 'new'), 'parentAt'=>$st['parentAt'] ?? '', 'signer'=>$st['signer'] ?? '', 'dirAt'=>$st['dirAt'] ?? '', 'miss'=>$miss, 'started'=>$st['startedAt'] ?? ''];
}
function re_file_packet($school, $st, $p, $pdfPath){
$pd = pdir($school, 'student', $p['id']); $fn = date('Ymd-His').'_KidCity-registration-packet-'.RE_YEAR.'.pdf';
if (!@copy($pdfPath, $pd.'/'.$fn)) return false;
$mf = $pd.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]); if (!is_array($meta['files'] ?? null)) $meta['files'] = []; $meta['docs'] = (array)($meta['docs'] ?? []);
$D = $st['data'] ?? []; $keys = ['reg', 'med', 'em', 'special', 'nut', 'foodp', 'fin', 'hb', 'flu', 'dd', 'fr', 'broch'];
if (($D['photo'] ?? '') === 'Yes') $keys[] = 'photo'; if (($D['carePlan'] ?? '') === 'yes') $keys[] = 'allg';
$sz = filesize($pd.'/'.$fn); foreach ($keys as $dk) $meta['files'][] = ['doc'=>$dk, 'name'=>$fn, 'at'=>gmdate('c'), 'size'=>$sz];
$exp = ['flu'=>'2027-09-30', 'dd'=>'2027-04-30', 'fr'=>date('Y-m-d', strtotime('+1 year'))];
foreach ($exp as $dk => $e){ $cur = (array)($meta['docs'][$dk] ?? []); $cur['exp'] = $e; $meta['docs'][$dk] = $cur; }
jwrite($mf, $meta); return $fn;
}

/* 12/10/26 Contacts & Pick-Ups (Mrs. Bear, both schools). Parents see the contacts on file for their own children (from the Bear Line roster, asked with their
   own family PIN each time) and can ask to add an authorized pick-up person. A new person is PENDING until the director approves in pickups.html.
   On approval the Bear Line adds a "pickup" (sign out only) PIN for that child; the office gives it to the person in person after checking their photo ID.
   Requests live in hive-vault/<school>/pickups/<id>.json (+ optional ID photo <id>-id.jpg). Never in GitHub or Airtable. No emails to parents. */
function pk_dir($school){ $d = school_dir($school); if (!$d) fail('The server could not save this. Please tell the office.', 500); $p = $d.'/pickups'; if (!is_dir($p)) @mkdir($p, 0750, true); return $p; }
function pk_all($school){ $o = []; foreach ((glob(pk_dir($school).'/pk*.json') ?: []) as $f){ $x = json_decode((string)file_get_contents($f), true); if (is_array($x) && !empty($x['id'])) $o[] = $x; } usort($o, function($a, $b){ return strcmp((string)($b['at'] ?? ''), (string)($a['at'] ?? '')); }); return $o; }
function pk_file($school, $id){ $id = preg_replace('/[^a-z0-9]/', '', (string)$id); if ($id === '' || strpos($id, 'pk') !== 0) return ''; return pk_dir($school).'/'.$id.'.json'; }
function pk_public($x){ return ['id'=>$x['id'], 'type'=>$x['type'] ?? 'pickup', 'name'=>$x['name'] ?? '', 'rel'=>$x['rel'] ?? '', 'phone'=>$x['phone'] ?? '', 'note'=>$x['note'] ?? '', 'status'=>$x['status'] ?? 'pending', 'at'=>$x['at'] ?? '', 'decidedAt'=>$x['decidedAt'] ?? '', 'why'=>$x['why'] ?? '', 'hasId'=>!empty($x['idFile'])]; }
function pk_clean($v, $n){ return mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string)$v))), 0, $n); }
if (defined('RE_LIB_ONLY')) return;
/* ---------------- Parent side (Parent Portal PIN + their own Bear Line PIN) ---------------- */
if (strpos($action, 'mc_') === 0){
/* 12/18/26 Mrs. Bear: staff signed in from Bear's Den (teacher/director/owner) may open My Child too; the family's own PIN is still asked every time. */
if (!$isParent && !$isDir && !$isTeacher) fail('Please open My Child from the Parent Portal.', 403);
if ($action === 'mc_login'){
  $bp = preg_replace('/\D/', '', (string)($input['blpin'] ?? '')); if (strlen($bp) !== 4) fail('Type the 4-digit PIN you use on the sign-in tablet.');
  list($rf, $ra, $over) = re_rate('mc', 10); if ($over) fail('Too many tries. Please wait 10 minutes, or ask the front office for your PIN.', 429);
  $j = re_bl($school, ['action'=>'fam_pin', 'pin'=>$bp]);
  if (empty($j['ok'])){ if (($j['error'] ?? '') === 'wrong_pin'){ $ra[] = time(); file_put_contents($rf, json_encode($ra)); fail('That PIN did not match. Use the same 4-digit PIN you type on the sign-in tablet at '.$school.'.', 401); } fail('The sign-in system did not answer. Please try again in a minute.', 502); }
  $kids = []; $test = []; foreach ((array)($j['kids'] ?? []) as $c){ $nm = trim((string)($c['name'] ?? '')); if ($nm === '') continue; if (stripos($nm, 'testy') === 0){ $test[] = ['key'=>re_key($nm), 'name'=>$nm]; continue; } $kids[] = ['key'=>re_key($nm), 'name'=>$nm]; }
  if (!$kids && $test) $kids = $test; /* 12/2/26: the owner's Testy T. PIN can open My Child for testing (no enrollment packet is shown for a test child) */
  if (!$kids) fail('No children are on that PIN yet. Please ask the front office.');
  echo json_encode(['token'=>re_tok_make(['s'=>$school, 'k'=>array_column($kids, 'key'), 'n'=>array_column($kids, 'name'), 'w'=>(string)($j['who'] ?? ''), 'exp'=>time() + 7200]), 'who'=>(string)($j['who'] ?? ''), 'kids'=>$kids, 'school'=>$school, 'due'=>RE_DUE]); exit;
}
if ($action === 'mc_new_start'){
  list($rf, $ra, $over) = re_rate('ne', 8); if ($over) fail('Too many new packets were started from this device. Please wait 10 minutes.', 429); $ra[] = time(); file_put_contents($rf, json_encode($ra));
  $key = 'n-'.substr(bin2hex(random_bytes(5)), 0, 8); $code = re_new_code();
  re_save_state($school, ['key'=>$key, 'status'=>'new', 'new'=>true, 'code'=>re_code_hash($code), 'name'=>'', 'createdAt'=>gmdate('c')]);
  echo json_encode(['token'=>re_tok_make(['s'=>$school, 'k'=>[$key], 'n'=>['New child'], 'w'=>'', 'new'=>1, 'exp'=>time() + 14400]), 'code'=>$code, 'key'=>$key]); exit;
}
if ($action === 'mc_new_resume'){
  $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($input['code'] ?? ''))); if (strlen($code) !== 6) fail('Type the 6-letter code you got when you started.');
  list($rf, $ra, $over) = re_rate('ner', 10); if ($over) fail('Too many tries. Please wait 10 minutes, or call the office.', 429);
  /* One code covers every child in the family (brothers and sisters added with mc_new_add share the code). */
  $h = re_code_hash($code); $hits = []; foreach (re_new_all($school) as $st0){ if (hash_equals((string)($st0['code'] ?? ''), $h)) $hits[] = $st0; }
  if (!$hits){ $ra[] = time(); file_put_contents($rf, json_encode($ra)); fail('That code did not match a packet at '.$school.'. Check the code, or start a new packet.', 401); }
  usort($hits, function($a, $b){ return strcmp((string)($a['createdAt'] ?? ''), (string)($b['createdAt'] ?? '')); });
  $ks = array_map(function($x){ return $x['key']; }, $hits);
  echo json_encode(['token'=>re_tok_make(['s'=>$school, 'k'=>$ks, 'n'=>array_fill(0, count($ks), 'New child'), 'w'=>'', 'new'=>1, 'exp'=>time() + 14400]), 'key'=>$ks[0]]); exit;
}
$tk = re_tok_read($input['token'] ?? ''); if (!$tk || $tk['s'] !== $school) fail('Your My Child sign-in timed out. Please type your PIN again.', 401);
$names = array_combine($tk['k'], $tk['n']); $NEW = !empty($tk['new']);
if (defined('RE_PUBLIC') && !$NEW) fail('Please open My Child from the Parent Portal.', 403);
if ($action === 'mc_new_add'){ /* new family: add a brother or sister under the same 6-letter code (12/1/26) */
  if (!$NEW) fail('Only new families can add a child here. Call the office.', 403);
  $ks = array_keys($names); if (count($ks) >= 8) fail('Please call the office to add more children.');
  $st0 = re_state($school, $ks[0]); $ch = (string)($st0['code'] ?? ''); if ($ch === '' || empty($st0['new'])) fail('That packet was not found.', 404);
  $key = 'n-'.substr(bin2hex(random_bytes(5)), 0, 8);
  re_save_state($school, ['key'=>$key, 'status'=>'new', 'new'=>true, 'code'=>$ch, 'name'=>'', 'createdAt'=>gmdate('c')]);
  $ks[] = $key;
  echo json_encode(['token'=>re_tok_make(['s'=>$school, 'k'=>$ks, 'n'=>array_fill(0, count($ks), 'New child'), 'w'=>'', 'new'=>1, 'exp'=>time() + 14400]), 'key'=>$key]); exit;
}
if ($action === 'mc_billing'){ /* 12/4/26: My Child > Billing. Balance + payments + charges from the Bear Line (numbers brought over from ProCare).
     Money stays on Hostinger: asked server-to-server with the family's own PIN each time, never saved here, never in Airtable or GitHub. */
  if ($NEW) fail('Billing starts after your child is enrolled.', 403);
  $bp = preg_replace('/\D/', '', (string)($input['blpin'] ?? '')); if (strlen($bp) !== 4) fail('Please sign out of My Child and type your PIN again to see billing.', 401);
  list($rf, $ra, $over) = re_rate('mcb', 20); if ($over) fail('Too many tries. Please wait 10 minutes.', 429);
  $j = re_bl($school, ['action'=>'fam_billing', 'pin'=>$bp]);
  if (empty($j['ok'])){ if (($j['error'] ?? '') === 'wrong_pin'){ $ra[] = time(); file_put_contents($rf, json_encode($ra)); fail('Please sign out of My Child and type your PIN again.', 401); } fail('Billing is not available right now. Please try again later or ask the front office.', 502); }
  /* The Bear Line answers only for the families on that PIN (it checks the PIN against its own roster). */
  $pend = []; $pj = bl_stripe($school, ['action'=>'pay_pending', 'pin'=>$bp]); if (!empty($pj['ok'])) $pend = array_values((array)($pj['pending'] ?? [])); /* 12/17/26 bank payments waiting on the bank */
  $ap = []; $aj = bl_stripe($school, ['action'=>'autopay_info', 'pin'=>$bp]); if (!empty($aj['ok'])) $ap = array_values((array)($aj['autopay'] ?? [])); /* 12/18/26 weekly bank autopay */
  echo json_encode(['families'=>array_values((array)($j['families'] ?? [])), 'pending'=>$pend, 'autopay'=>$ap, 'asOf'=>(string)($j['asOf'] ?? ''), 'lastWeeklyBill'=>(string)($j['lastWeeklyBill'] ?? '')]); exit;
}
if ($action === 'mc_autopay' || $action === 'mc_autopay_off'){ /* 12/18/26 weekly bank autopay: the parent saves a bank account on Stripe's page (no charge now).
     After each Bear Line weekly bill, the Bear Line charges the balance due (at most 2 weeks of tuition). Bank only, so no fee for the family. */
  if ($NEW) fail('Autopay starts after your child is enrolled.', 403);
  $bp = preg_replace('/\D/', '', (string)($input['blpin'] ?? '')); if (strlen($bp) !== 4) fail('Please sign out of My Child and type your PIN again.', 401);
  list($rf, $ra, $over) = re_rate('mca', 15); if ($over) fail('Too many tries. Please wait 10 minutes.', 429);
  $j = bl_stripe($school, ['action'=>$action === 'mc_autopay' ? 'autopay_start' : 'autopay_off', 'pin'=>$bp, 'fam'=>(int)($input['fam'] ?? 0), 'who'=>mb_substr((string)$tk['w'], 0, 60), 'ret'=>'https://thepreschoolprofessional.net/hive/my-child.html']);
  if (empty($j['ok'])){ $e = (string)($j['error'] ?? '');
    if ($e === 'wrong_pin'){ $ra[] = time(); file_put_contents($rf, json_encode($ra)); fail('Please sign out of My Child and type your PIN again.', 401); }
    if ($e === 'not_ready' || $e === 'bad_action' || $e === 'not_configured') fail('Autopay is not turned on yet. Please check back soon.', 503);
    fail('Autopay could not open right now. Please try again in a minute or ask the front office.', 502); }
  echo json_encode($action === 'mc_autopay' ? ['url'=>(string)$j['url']] : ['ok'=>true]); exit;
}
if ($action === 'mc_pay' || $action === 'mc_pay_status'){ /* 12/16/26: My Child > Billing > Pay now. The Bear Line makes a Stripe checkout page for the family on this PIN;
     the parent types card or bank details only on Stripe's page. The payment is added to the balance by Stripe's message to the Bear Line, never by this page. */
  if ($NEW) fail('Payments start after your child is enrolled.', 403);
  if ($action === 'mc_pay_status'){ $sid = preg_replace('/[^A-Za-z0-9_]/', '', (string)($input['session'] ?? '')); if ($sid === '') fail('Missing payment.');
    $j = bl_stripe($school, ['action'=>'pay_status', 'session'=>$sid]); echo json_encode(['status'=>(string)($j['status'] ?? 'unknown'), 'method'=>(string)($j['method'] ?? ''), 'tuition'=>(float)($j['tuition'] ?? 0), 'fee'=>(float)($j['fee'] ?? 0)]); exit; }
  $bp = preg_replace('/\D/', '', (string)($input['blpin'] ?? '')); if (strlen($bp) !== 4) fail('Please sign out of My Child and type your PIN again to pay.', 401);
  list($rf, $ra, $over) = re_rate('mcp', 15); if ($over) fail('Too many tries. Please wait 10 minutes.', 429);
  $amt = round((float)($input['amount'] ?? 0), 2); if ($amt < 1 || $amt > 5000) fail('Please type an amount between $1 and $5,000.');
  $ret = 'https://thepreschoolprofessional.net/hive/my-child.html';
  $j = bl_stripe($school, ['action'=>'pay_start', 'pin'=>$bp, 'fam'=>(int)($input['fam'] ?? 0), 'amount'=>$amt, 'method'=>(($input['method'] ?? '') === 'card') ? 'card' : 'ach', 'ret'=>$ret]);
  if (empty($j['ok'])){ $e = (string)($j['error'] ?? '');
    if ($e === 'wrong_pin'){ $ra[] = time(); file_put_contents($rf, json_encode($ra)); fail('Please sign out of My Child and type your PIN again.', 401); }
    if ($e === 'not_ready' || $e === 'bad_action' || $e === 'not_configured') fail('Online payments are not turned on yet. Please pay at the front office for now.', 503);
    fail('The payment page could not open right now. Please try again in a minute or ask the front office.', 502); }
  echo json_encode(['url'=>(string)$j['url']]); exit;
}
if ($action === 'mc_contacts' || $action === 'mc_pickup_add' || $action === 'mc_contact_fix'){ /* 12/10/26 Contacts & Pick-Ups (see pk_dir above) */
  if ($NEW) fail('Contacts open after your child is enrolled.', 403);
  $bp = preg_replace('/\D/', '', (string)($input['blpin'] ?? '')); if (strlen($bp) !== 4) fail('Please sign out of My Child and type your PIN again to see your contacts.', 401);
  list($rf, $ra, $over) = re_rate('mcc', 30); if ($over) fail('Too many tries. Please wait 10 minutes.', 429);
  $j = re_bl($school, ['action'=>'fam_contacts', 'pin'=>$bp]);
  if (empty($j['ok'])){ if (($j['error'] ?? '') === 'wrong_pin'){ $ra[] = time(); file_put_contents($rf, json_encode($ra)); fail('Please sign out of My Child and type your PIN again.', 401); } if (($j['error'] ?? '') === 'bad_action') fail('Contacts & Pick-Ups is being set up. Please check back later today.', 503); fail('Contacts are not available right now. Please try again later or ask the front office.', 502); }
  $bk = []; foreach ((array)($j['kids'] ?? []) as $c){ $k = re_key($c['name'] ?? ''); if ($k !== '' && isset($names[$k])) $bk[$k] = $c; }
  if ($action === 'mc_contacts'){
    $reqs = []; $cut = gmdate('c', time() - 45 * 86400);
    foreach (pk_all($school) as $x){ $k = (string)($x['kid'] ?? ''); if (!isset($bk[$k])) continue; if (($x['status'] ?? '') !== 'pending' && (string)($x['decidedAt'] ?? '') < $cut) continue; $reqs[$k][] = pk_public($x); }
    $out = []; foreach ($bk as $k => $c){ $out[] = ['key'=>$k, 'name'=>$names[$k], 'room'=>(string)($c['room'] ?? ''), 'people'=>$c['people'] ?? [], 'emergency'=>$c['emergency'] ?? [], 'pickup'=>$c['pickup'] ?? [], 'pins'=>$c['pins'] ?? [], 'requests'=>$reqs[$k] ?? []]; }
    echo json_encode(['kids'=>$out]); exit;
  }
  $key = (string)($input['kid'] ?? ''); if (!isset($bk[$key])) fail('That child is not on your PIN.', 403);
  $mine = 0; foreach (pk_all($school) as $x){ if (($x['kid'] ?? '') === $key && ($x['status'] ?? '') === 'pending') $mine++; }
  if ($mine >= 6) fail('You already have several requests waiting. Please wait for the director, or call the office.', 429);
  $id = 'pk'.substr(bin2hex(random_bytes(6)), 0, 10);
  $rec = ['id'=>$id, 'kid'=>$key, 'child'=>$names[$key], 'childId'=>(string)($bk[$key]['id'] ?? ''), 'room'=>(string)($bk[$key]['room'] ?? ''), 'parent'=>mb_substr((string)$tk['w'], 0, 80), 'at'=>gmdate('c'), 'status'=>'pending'];
  if ($action === 'mc_contact_fix'){
    $note = pk_clean($input['note'] ?? '', 400); if (mb_strlen($note) < 5) fail('Please tell us what needs to change.');
    $rec += ['type'=>'fix', 'note'=>$note];
    jwrite(pk_file($school, $id), $rec);
    hive_notify($school, 'Contact change asked: '.short_child($names[$key]), ['A parent asked to change the contact information for '.short_child($names[$key]).' from My Child.', 'Open Contacts & Pick-Ups in the director portal to see it.']);
    echo json_encode(['ok'=>true]); exit;
  }
  $nm = pk_clean(preg_replace('/[^\p{L}\' .-]/u', ' ', (string)($input['name'] ?? '')), 60); $rel = pk_clean($input['rel'] ?? '', 30); $ph = pk_clean(preg_replace('/[^0-9()+ .-]/', '', (string)($input['phone'] ?? '')), 30);
  if (mb_strlen($nm) < 3 || strpos($nm, ' ') === false) fail('Please type the person’s first and last name, as it is on their photo ID.');
  if ($rel === '') fail('Please tell us who this person is to your child (for example: grandmother, aunt, family friend).');
  if (strlen(preg_replace('/\D/', '', $ph)) < 10) fail('Please type the person’s phone number (10 digits).');
  if (empty($input['agree'])) fail('Please check the box that you give this person permission to pick up your child.');
  foreach ((array)($bk[$key]['pins'] ?? []) as $w){ if (strcasecmp(trim((string)($w['who'] ?? '')), $nm) === 0) fail($nm.' can already pick up '.re_first($names[$key]).'.'); }
  foreach (pk_all($school) as $x){ if (($x['kid'] ?? '') === $key && ($x['status'] ?? '') === 'pending' && strcasecmp((string)($x['name'] ?? ''), $nm) === 0) fail('You already asked to add '.$nm.'. The director will check it soon.'); }
  $rec += ['type'=>'pickup', 'name'=>$nm, 'rel'=>$rel, 'phone'=>$ph, 'agreeAt'=>gmdate('c')];
  if (!empty($input['idb64'])){ $raw = base64_decode((string)$input['idb64'], true);
    if ($raw !== false && strlen($raw) > 100){ if (strlen($raw) > 8 * 1024 * 1024) fail('That ID picture is too large. Please take it again.'); $ext = up_sniff($raw); if ($ext !== 'jpg' && $ext !== 'png') fail('The ID picture must be a photo (JPG or PNG).');
      $fn = $id.'-id.'.$ext; if (file_put_contents(pk_dir($school).'/'.$fn, $raw) === false) fail('Could not save the ID picture.', 500); $rec['idFile'] = $fn; } }
  jwrite(pk_file($school, $id), $rec);
  hive_notify($school, 'New pick-up person to approve: '.short_child($names[$key]), ['A parent asked to add a pick-up person for '.short_child($names[$key]).' from My Child.', 'Open Contacts & Pick-Ups in the director portal to approve or decline.']);
  echo json_encode(['ok'=>true, 'req'=>pk_public($rec)]); exit;
}
if ($action === 'mc_meds'){ /* 12/11/26 Mrs. Bear (both schools): My Child > Medicine. The parent sees the medicine orders for their own children and every dose
     the school gave (date, time, dose, who gave it, whether they signed for it), from the same Airtable Medication Orders / Medication Doses the classroom writes. Read only. */
  if ($NEW) fail('Medicine shows after your child is enrolled.', 403);
  require_once __DIR__.'/med-supply.inc.php';
  $fl = function($s){ $p = preg_split('/\s+/', trim(preg_replace('/[^\p{L}\'’\s.-]/u', '', (string)$s))); if (!$p || $p[0] === '') return ''; return mb_strtolower($p[0].(count($p) > 1 ? ' '.mb_substr(end($p), 0, 1) : '')); };
  $sv = function($v){ return is_array($v) ? (string)($v['name'] ?? '') : (string)$v; };
  $want = []; foreach ($names as $k => $nm) if (stripos($nm, 'testy') !== 0) $want[$fl($nm)] = $k;
  $out = []; foreach ($names as $k => $nm) $out[$k] = ['key'=>$k, 'name'=>$nm, 'orders'=>[], 'doses'=>[]];
  if ($want){
    $since = date('Y-m-d', strtotime('-60 days'));
    $mo = at_request('GET', ['Medication Orders'], ['maxRecords'=>300, 'filterByFormula'=>"AND({School}='".$school."',{Status}!='Stopped')"]);
    foreach (($mo['records'] ?? []) as $r){ $f = $r['fields'] ?? []; $kk = $want[$fl($f['Child'] ?? '')] ?? null; if ($kk === null) continue; $e = (string)($f['End Date'] ?? ''); if ($e !== '' && $e < $since) continue;
      $out[$kk]['orders'][] = ['med'=>(string)($f['Medication'] ?? ''), 'dose'=>(string)($f['Dose'] ?? ''), 'how'=>(string)($f['How Given'] ?? ''), 'times'=>(string)($f['Times'] ?? ''), 'reason'=>(string)($f['Reason'] ?? ''), 'start'=>(string)($f['Start Date'] ?? ''), 'end'=>$e, 'status'=>$sv($f['Status'] ?? ''), 'supply'=>($sv($f['Status'] ?? '') === 'Active' ? med_supply($f, $school) : null)]; }
    $md = at_request('GET', ['Medication Doses'], ['maxRecords'=>500, 'filterByFormula'=>"AND({School}='".$school."',IS_AFTER({Date},'".$since."'))", 'sort[0][field]'=>'Date', 'sort[0][direction]'=>'desc']);
    foreach (($md['records'] ?? []) as $r){ $f = $r['fields'] ?? []; $kk = $want[$fl($f['Child'] ?? '')] ?? null; if ($kk === null) continue;
      $out[$kk]['doses'][] = ['date'=>(string)($f['Date'] ?? ''), 'time'=>(string)($f['Time'] ?? ''), 'med'=>(string)($f['Medication'] ?? ''), 'dose'=>(string)($f['Dose Given'] ?? ''), 'by'=>(string)($f['Given By'] ?? ''), 'note'=>(string)($f['Note'] ?? ''), 'signed'=>$sv($f['Status'] ?? '') === 'Signed']; }
  }
  echo json_encode(['kids'=>array_values($out)]); exit;
}
if ($action === 'mc_pickup_cancel'){
  $f = pk_file($school, $input['id'] ?? ''); if ($f === '' || !is_file($f)) fail('That request was not found.', 404);
  $x = jread($f, []); if (!isset($names[(string)($x['kid'] ?? '')])) fail('That request is not yours.', 403); if (($x['status'] ?? '') !== 'pending') fail('The director already answered this request.');
  if (!empty($x['idFile'])) @unlink(pk_dir($school).'/'.basename($x['idFile'])); @unlink($f); echo json_encode(['ok'=>true]); exit;
}
if ($action === 'mc_incidents'){ /* 12/11/26 (Mrs. Bear, both schools): read-only copy of the child's signed accident/incident reports (the ones the parent
     already signed at the Bear Line). Words and who signed when only: no signature pictures, no printing (only directors print). */
  if ($NEW){ echo json_encode(['kids'=>[]]); exit; }
  $out = [];
  foreach ($names as $k => $nm){ if (stripos($nm, 'testy') === 0) continue; $p = re_find_child($school, $k); $list = [];
    foreach (inc_for_child($school, $p['name'] ?? $nm, false, false) as $x){ $sign = ($x['status'] === 'Needs Parent' && $x['parentAt'] === '');
      if (!$sign && (!in_array($x['status'], ['Complete', 'Needs Final'], true) || $x['parentAt'] === '')) continue;
      $list[] = ['id'=>$sign ? $x['id'] : '', 'sign'=>$sign, 'date'=>$x['date'], 'time'=>$x['time'], 'room'=>$x['room'], 'teacher'=>$x['teacher'], 'desc'=>$x['desc'], 'body'=>$x['body'], 'loc'=>$x['loc'], 'nature'=>$x['nature'], 'treat'=>$x['treat'], 'action'=>$x['action'],
        'contacted'=>$x['contacted'], 'staffAt'=>$x['staffAt'], 'dirName'=>$x['dirName'], 'dirAt'=>$x['dirAt'], 'parentName'=>$x['parentName'], 'parentAt'=>$x['parentAt'], 'finalName'=>$x['finalName'], 'finalAt'=>$x['finalAt']]; }
    $out[] = ['key'=>$k, 'name'=>$nm, 'list'=>$list]; }
  echo json_encode(['kids'=>$out]); exit;
}
if ($action === 'mc_inc_sign'){ /* 12/11/26 (Mrs. Bear, both schools): once the director approves an accident/incident report (Needs Parent), the parent can sign it
     here in My Child OR on the Bear Line tablet (elc-sync.php inc_parent_sign). Whichever comes first counts: both only sign a report that is still Needs Parent. */
  if ($NEW) fail('Not available.', 403);
  $id = (string)($input['id'] ?? ''); if (!preg_match('/^rec[A-Za-z0-9]{14}$/', $id)) fail('Bad request');
  $r = at_request('GET', ['Incident Reports', $id]); $f = $r['fields'] ?? [];
  if (($f['School'] ?? '') !== $school) fail('That report was not found.', 404);
  $mine = false; foreach ($names as $k => $nm){ $p = re_find_child($school, $k); if (inc_fl($p['name'] ?? $nm) !== '' && mb_strtolower(inc_fl($p['name'] ?? $nm)) === mb_strtolower(trim((string)($f['Child'] ?? '')))) $mine = true; }
  if (!$mine) fail('That report is not for your child.', 403);
  if (($f['Status'] ?? '') !== 'Needs Parent' || !empty($f['Parent Signed At'])) fail('This report was already signed. Thank you!', 409);
  $sig = (string)($input['sig'] ?? ''); $pn = trim(mb_substr(preg_replace('/\s+/', ' ', (string)($input['name'] ?? '')), 0, 60));
  if ($pn === '' || strpos($sig, 'data:image/png;base64,') !== 0 || strlen($sig) < 600 || strlen($sig) > 60000) fail('Type your name and sign in the box.');
  $set = ['Parent Name'=>$pn, 'Parent Signature'=>$sig, 'Parent Signed At'=>(new DateTime('now', new DateTimeZone('America/New_York')))->format('n/j/Y g:i A'), 'Status'=>'Needs Final'];
  $em = trim((string)($input['email'] ?? '')); if ($em !== '' && filter_var($em, FILTER_VALIDATE_EMAIL)){ $set['Email Copy Requested'] = true; $set['Email Address'] = $em; }
  $u = at_request('PATCH', ['Incident Reports', $id], null, ['fields'=>$set, 'typecast'=>true]); if (empty($u['id'])) fail('Did not save. Try again.', 502);
  require_once __DIR__.'/alerts.inc.php'; hive_alert($school, 'incident-parent-signed', (string)($f['Child'] ?? '').' · in My Child');
  echo json_encode(['ok'=>true]); exit;
}
$key = (string)($input['kid'] ?? ''); if ($action !== 'mc_home' && $action !== 'mc_gift_get' && !isset($names[$key])) fail('That child is not on your PIN.', 403);
if ($action === 'mc_home'){
  $out = []; require_once __DIR__.'/board.inc.php'; $bdU = up_all($school); $bdQ = rq_all($school); /* 12/5/26: Paperwork Board boxes for the parent's own children only */
  if ($NEW){ foreach ($names as $k => $nm){ $st = re_state($school, $k); if (empty($st['new'])) fail('That packet was not found.', 404); $out[] = ['key'=>$k, 'name'=>re_new_name($st), 'room'=>'New enrollment', 'status'=>$st['status'] ?? 'new', 'todo'=>re_todo($school, $st, null, ''), 'att'=>[], 'onRoster'=>false, 'new'=>true, 'board'=>bd_student_new($school, $st, $bdU)['cells']]; }
    echo json_encode(['kids'=>$out, 'who'=>'', 'due'=>'', 'new'=>true, 'labels'=>bd_labels('student'), 'upTypes'=>array_keys($UP_TYPES)]); exit; }
  foreach ($names as $k => $nm){ if (stripos($nm, 'testy') === 0){ $out[] = ['key'=>$k, 'name'=>$nm, 'room'=>'Test account', 'status'=>'done', 'todo'=>[['kind'=>'info', 'en'=>'Test account: no enrollment packet.', 'es'=>'Cuenta de prueba: sin paquete.']], 'att'=>[], 'onRoster'=>false]; continue; }
    $p = re_find_child($school, $k); $st = re_state($school, $k);
    $out[] = ['key'=>$k, 'name'=>$nm, 'room'=>$p['sub'] ?? '', 'status'=>$st['status'] ?? 'new', 'todo'=>re_todo($school, $st, $p, $nm), 'att'=>re_attendance($school, $p['name'] ?? $nm), 'onRoster'=>(bool)$p, 'imp'=>re_dates($school, $p), 'board'=>($p ? bd_student($school, $p, $bdU, $bdQ)['cells'] : bd_student_new($school, $st, $bdU)['cells']), 'sr'=>!empty($p['sr'])]; }
  echo json_encode(['kids'=>$out, 'who'=>$tk['w'], 'due'=>RE_DUE, 'labels'=>bd_labels('student'), 'upTypes'=>array_keys($UP_TYPES)]); exit;
}
/* 12/5/26 Holiday Gift Shop (Mrs. Bear, both schools): parents send up to $20 per child and list the people their child shops for, with ages.
   Saved in hive-vault/<school>/giftshop/<kid>.json (Hostinger only). No email goes out (Mrs. Bear: no emails unless she asks). */
if (strpos($action, 'mc_gift_') === 0){
  if ($NEW) fail('The gift shop is for enrolled families.', 403);
  if ($action === 'mc_gift_get'){ $o = []; foreach ($names as $k => $nm0){ $o[$k] = gift_read($school, $k); } echo json_encode(['gifts'=>(object)$o, 'info'=>gift_info($school)]); exit; }
  if (empty(gift_info($school)['open'])) fail('Gift shop sign-up is closed. Please see the front office.');
  $nm0 = $names[$key]; $f = gift_file($school, $key);
  if ($action === 'mc_gift_cancel'){ if (is_file($f)) @unlink($f); echo json_encode(['ok'=>true]); exit; }
  if ($action === 'mc_gift_save'){
    $t = function($v, $n){ return mb_substr(trim(strip_tags((string)$v)), 0, $n); };
    $ppl = []; foreach (array_slice((array)($input['people'] ?? []), 0, 10) as $x){ if (!is_array($x)) continue; $n = $t($x['name'] ?? '', 40); if ($n === '') continue;
      $ppl[] = ['name'=>$n, 'rel'=>$t($x['rel'] ?? '', 30), 'age'=>$t($x['age'] ?? '', 12), 'note'=>$t($x['note'] ?? '', 120)]; }
    $old = gift_read($school, $key); $p0 = re_find_child($school, $key);
    $bk = (array)($input['book'] ?? []); $book = null;
    if (!empty($bk['on'])){ $book = ['on'=>true, 'to'=>$t($bk['to'] ?? '', 60), 'street'=>$t($bk['street'] ?? '', 100), 'city'=>$t($bk['city'] ?? '', 50), 'state'=>$t($bk['state'] ?? 'FL', 2), 'zip'=>$t($bk['zip'] ?? '', 10)];
      if ($book['to'] === '' || $book['street'] === '' || $book['city'] === '' || !preg_match('/^\d{5}(-\d{4})?$/', $book['zip'])) fail('Please fill in the mailing address for the books (name, street, city, ZIP).'); }
    if (!$ppl && !$book) fail('Please add at least one person to shop for, or sign up for the book fair.');
    $amt = (int)round((float)($input['amount'] ?? 0)); if ($amt < GIFT_MIN || $amt > GIFT_MAX) fail('Please pick an amount from $'.GIFT_MIN.' to $'.GIFT_MAX.'.');
    $rec = ['kid'=>$key, 'child'=>$nm0, 'room'=>(string)($p0['sub'] ?? ''), 'parent'=>mb_substr((string)$tk['w'], 0, 80), 'people'=>$ppl, 'amount'=>$amt, 'pay'=>'cash',
      'book'=>$book, 'note'=>$t($input['note'] ?? '', 200),
       'at'=>$old['at'] ?? gmdate('c'), 'upd'=>gmdate('c'), 'paid'=>$old['paid'] ?? null];
    jwrite($f, $rec);
    if (empty($old['at'])){ require_once __DIR__.'/alerts.inc.php'; hive_alert($school, 'gift-shop', short_child($nm0).' · $'.$amt); }
    echo json_encode(['ok'=>true, 'gift'=>$rec]); exit;
  }
  fail('Unknown request.');
}
if ($NEW){ $st = re_state($school, $key); if (empty($st['new'])) fail('That packet was not found.', 404); $p = null; $nm = re_new_name($st); }
else { $nm = $names[$key]; $p = re_find_child($school, $key); $st = re_state($school, $key); }
if ($action === 'mc_get'){
  $D = $st['data'] ?? null;
  if (!$D){ $D = re_prefill($school, $key); }
  $D['school'] = $school; $D['cshort'] = $nm;
  if (!$NEW){ if (empty($D['cname'])) $D['cname'] = $nm; if (empty($D['dob']) && !empty($p['dob'])) $D['dob'] = date('m/d/Y', strtotime($p['dob'])); }
  if (empty($D['p1name']) && $tk['w'] !== '') $D['p1name'] = $tk['w'];
  $photo = is_file(re_dir($school, 'kids').'/'.$key.'-photo.jpg') ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents(re_dir($school, 'kids').'/'.$key.'-photo.jpg')) : null;
  echo json_encode(['data'=>$D, 'sigs'=>(object)($st['sigs'] ?? []), 'dates'=>(object)($st['dates'] ?? []), 'status'=>$st['status'] ?? 'new', 'step'=>(int)($st['step'] ?? 0), 'photo'=>$photo, 'promised'=>(object)($st['promised'] ?? []), 'sr'=>$NEW ? true : !empty($p['sr']), 'new'=>$NEW, 'locked'=>in_array($st['status'] ?? 'new', ['parent', 'done'], true)]); exit;
}
if ($action === 'mc_save' || $action === 'mc_submit'){
  if (in_array($st['status'] ?? 'new', ['parent', 'done'], true)) fail('This packet is already signed. Call the office if something needs to change.');
  if (strlen(json_encode($input)) > 24000000) fail('That is too big to save. Try a smaller photo.');
  $D = is_array($input['data'] ?? null) ? $input['data'] : []; $D = strip_private($D); unset($D['ssn4']);
  foreach ($D as $dk => $dv){ if (!is_scalar($dv)) unset($D[$dk]); else $D[$dk] = mb_substr(strip_tags((string)$dv), 0, 600); }
  $sg = []; foreach ((array)($input['sigs'] ?? []) as $sk => $sv){ if (preg_match('/^(p[0-9]{1,2}|u9)$/', $sk) && is_string($sv) && strpos($sv, 'data:image/png;base64,') === 0 && strlen($sv) < 300000) $sg[$sk] = $sv; }
  $dt = []; foreach ((array)($input['dates'] ?? []) as $sk => $sv){ if (isset($sg[$sk])) $dt[$sk] = mb_substr((string)$sv, 0, 12); }
  $pr = []; foreach ((array)($input['promised'] ?? []) as $pk => $pv){ if (isset($GLOBALS['RE_DOCS'][$pk]) && $pv) $pr[$pk] = true; }
  if (!empty($input['photo']) && is_string($input['photo']) && strpos($input['photo'], 'data:image/jpeg;base64,') === 0){ $raw = base64_decode(substr($input['photo'], 23), true); if ($raw && strlen($raw) < 2500000 && up_sniff($raw) === 'jpg') file_put_contents(re_dir($school, 'kids').'/'.$key.'-photo.jpg', $raw); }
  $st['data'] = $D; $st['sigs'] = $sg; $st['dates'] = $dt; $st['promised'] = $pr; $st['step'] = (int)($input['step'] ?? 0); $st['name'] = $NEW ? (trim((string)($D['cname'] ?? '')) !== '' ? short_child($D['cname']) : '') : $nm; if ($NEW) $nm = re_new_name($st);
  if (($st['status'] ?? 'new') === 'new'){ $st['status'] = 'draft'; $st['startedAt'] = gmdate('c'); }
  if ($action === 'mc_save'){ re_save_state($school, $st); echo json_encode(['ok'=>true]); exit; }
  $need = ['p1', 'p2', 'p5', 'p8', 'p9', 'p10', 'p11', 'p12', 'p14', 'p17', 'p18']; if (($D['carePlan'] ?? '') === 'yes') $need[] = 'p6'; if (($D['uniform'] ?? '') === 'yes') $need[] = 'u9';
  $miss = array_values(array_filter($need, function($s) use ($sg){ return !isset($sg[$s]); })); if ($miss) fail('Please sign every page first ('.count($miss).' left).');
  $raw = base64_decode((string)($input['pdf'] ?? ''), true); if (!$raw || substr($raw, 0, 4) !== '%PDF' || strlen($raw) > 15 * 1024 * 1024) fail('The signed packet did not build. Please tap Submit again.');
  file_put_contents(re_dir($school, 'kids').'/'.$key.'-parent.pdf', $raw);
  $st['status'] = 'parent'; $st['parentAt'] = gmdate('c'); $st['signer'] = mb_substr(trim(strip_tags((string)($D['p1name'] ?? $tk['w']))), 0, 80); $st['recId'] = $p['id'] ?? '';
  re_save_state($school, $st);
  if ($NEW) hive_notify($school, 'NEW enrollment packet to sign: '.$nm, ['A new family signed the Kid City USA enrollment packet for '.$nm.'.', 'Open Re-Enrollment in the director portal, tap New Enrollments, and sign your lines (Emergency Data and the Free & Reduced application). Then add the child to the Rooms board and the Bear Line.']);
  else hive_notify($school, 'Re-enrollment packet to sign: '.short_child($nm), ['A family signed the '.RE_YEAR.' Kid City USA enrollment packet for '.short_child($nm).'.', 'Open Re-Enrollment in the director portal to sign your lines (Emergency Data and the Free & Reduced application). It is filed in the Student File when you sign.']);
  echo json_encode(['ok'=>true, 'todo'=>re_todo($school, $st, $p, $nm)]); exit;
}
if ($action === 'mc_promise'){ $dk = (string)($input['doc'] ?? ''); if (!isset($RE_DOCS[$dk])) fail('Unknown document.'); $pr = (array)($st['promised'] ?? []); if (!empty($input['on'])) $pr[$dk] = true; else unset($pr[$dk]); $st['promised'] = $pr; re_save_state($school, $st); echo json_encode(['ok'=>true]); exit; }
if ($action === 'mc_upload'){
  $dk = (string)($input['doc'] ?? ''); if (!isset($UP_TYPES[$dk])) fail('Pick which document this is.');
  $raw = base64_decode((string)($input['b64'] ?? ''), true); if ($raw === false || strlen($raw) < 100) fail('Please choose a file or take a photo first.');
  if (strlen($raw) > 10 * 1024 * 1024) fail('That file is too large (10 MB max). Take the picture again or send a smaller PDF.');
  $ext = up_sniff($raw); if ($ext === '') fail('Please send a photo (JPG or PNG) or a PDF.');
  $d = up_dir($school); if (!$d) fail('The server could not save this. Please tell the office.', 500);
  $ip = md5(($_SERVER['REMOTE_ADDR'] ?? '').'hive'); $recent = 0; foreach (up_all($school) as $q){ if (($q['ip'] ?? '') === $ip && ($q['status'] ?? '') === 'new' && strtotime((string)$q['at']) > time() - 3600) $recent++; }
  if ($recent >= 15) fail('That is a lot of files at once. Please wait a little while and try again.', 429);
  $rq = null; $rqf = null; if (!empty($input['req'])){ list($rq, $rqf) = rq_find($school, $input['req']); if (!$rq || ($rq['status'] ?? '') !== 'open') $rq = null; }
  $id = 'up'.substr(md5(uniqid('', true)), 0, 10);
  if (file_put_contents($d.'/'.$id.'.'.$ext, $raw) === false) fail('Could not save the file', 500);
  $rec = ['id'=>$id, 'at'=>gmdate('c'), 'parent'=>mb_substr((string)$tk['w'], 0, 80), 'child'=>$nm, 'doc'=>$dk, 'other'=>'', 'file'=>$id.'.'.$ext, 'ext'=>$ext, 'size'=>strlen($raw), 'orig'=>clean_name($input['name'] ?? ''), 'status'=>'new', 'ip'=>$ip, 'via'=>$NEW ? 'New Enrollment' : 'My Child'];
  if ($p) $rec['childId'] = $p['id']; if ($rq){ $rec['reqId'] = $rq['id']; }
  jwrite($d.'/'.$id.'.json', $rec);
  if ($rq){ $rq['status'] = 'received'; $rq['upId'] = $id; $rq['rcvd'] = gmdate('c'); jwrite($rqf, $rq); }
  $pr = (array)($st['promised'] ?? []); unset($pr[$dk]); $st['promised'] = $pr; if ($NEW){ $sn = (array)($st['sent'] ?? []); $sn[$dk] = $id; $st['sent'] = $sn; } re_save_state($school, $st);
  hive_notify($school, 'Parent document waiting: '.short_child($nm), ['A parent sent '.$UP_TYPES[$dk].' for '.short_child($nm).' from My Child.', 'Open Parent Uploads in the director portal to check it and file it.']);
  echo json_encode(['ok'=>true]); exit;
}
fail('Unknown request.');
}

/* ---------------- Director / owner side ---------------- */
if (!$isDir) fail('Directors only.', 403);
/* 12/10/26 Contacts & Pick-Ups: director side (pickups.html). */
if ($action === 're_pk_list'){ $o = []; foreach (pk_all($school) as $x){ $o[] = pk_public($x) + ['kid'=>$x['kid'] ?? '', 'child'=>$x['child'] ?? '', 'room'=>$x['room'] ?? '', 'parent'=>$x['parent'] ?? '', 'by'=>$x['by'] ?? '', 'pin'=>$x['pin'] ?? '', 'pinNew'=>!empty($x['pinNew'])]; } echo json_encode(['school'=>$school, 'list'=>$o]); exit; }
if ($action === 're_pk_photo'){ $f = pk_file($school, $input['id'] ?? ''); if ($f === '' || !is_file($f)) fail('Not found.', 404); $x = jread($f, []); $p = pk_dir($school).'/'.basename((string)($x['idFile'] ?? ''));
  if (empty($x['idFile']) || !is_file($p)) fail('No ID picture was sent.', 404); $raw = file_get_contents($p); echo json_encode(['src'=>'data:image/'.(up_sniff($raw) === 'png' ? 'png' : 'jpeg').';base64,'.base64_encode($raw)]); exit; }
if ($action === 're_pk_approve' || $action === 're_pk_decline' || $action === 're_pk_done'){
  $f = pk_file($school, $input['id'] ?? ''); if ($f === '' || !is_file($f)) fail('That request was not found.', 404); $x = jread($f, []);
  $by = pk_clean($input['by'] ?? '', 40); if (mb_strlen($by) < 2) fail('Type your name at the top first.');
  if (($x['status'] ?? '') !== 'pending') fail('This request was already answered.');
  if ($action === 're_pk_approve'){
    if (($x['type'] ?? '') !== 'pickup') fail('Only pick-up requests can be approved.');
    if (empty($x['childId'])) fail('This child is not on the Bear Line roster. Add the person in the Bear Line instead.');
    $j = re_bl($school, ['action'=>'hive_add_pickup', 'child'=>$x['childId'], 'name'=>$x['name'], 'rel'=>$x['rel'] ?? '', 'phone'=>$x['phone'] ?? '']);
    if (empty($j['ok'])) fail('The Bear Line did not take it ('.($j['error'] ?? 'no answer').'). Nothing was changed. Try again in a minute.', 502);
    $x['status'] = 'approved'; $x['pin'] = (string)($j['pin'] ?? ''); $x['pinNew'] = !empty($j['new']);
  } elseif ($action === 're_pk_decline'){ $x['status'] = 'declined'; $x['why'] = pk_clean($input['why'] ?? '', 200); }
  else { $x['status'] = 'done'; }
  $x['decidedAt'] = gmdate('c'); $x['by'] = $by; jwrite($f, $x);
  echo json_encode(['ok'=>true, 'pin'=>$x['pin'] ?? '', 'pinNew'=>!empty($x['pinNew'])]); exit;
}
if ($action === 're_gift_list'){ /* Holiday Gift Shop sign-ups for this school */
  $L = []; foreach ((glob(gift_dir($school).'/*.json') ?: []) as $f){ $x = json_decode((string)file_get_contents($f), true); if (is_array($x) && !empty($x['kid'])) $L[] = $x; }
  usort($L, function($a, $b){ return strcmp(($a['room'] ?? '').'|'.($a['child'] ?? ''), ($b['room'] ?? '').'|'.($b['child'] ?? '')); });
  echo json_encode(['school'=>$school, 'list'=>$L, 'info'=>gift_info($school)]); exit;
}
if ($action === 're_gift_paid'){ /* director marks the envelope as received (or not) */
  $k = preg_replace('/[^a-z0-9-]/', '', (string)($input['kid'] ?? '')); $f = gift_file($school, $k); if ($k === '' || !is_file($f)) fail('That sign-up was not found.', 404);
  $x = jread($f, []); $by = mb_substr(trim(strip_tags((string)($input['by'] ?? ''))), 0, 40);
  if (!empty($input['on'])){ $amt = (int)round((float)($input['amt'] ?? $x['amount'] ?? 0)); $x['paid'] = ['amt'=>max(0, min(GIFT_MAX, $amt)), 'at'=>gmdate('c'), 'by'=>$by]; } else $x['paid'] = null;
  jwrite($f, $x); echo json_encode(['ok'=>true, 'gift'=>$x]); exit;
}
if ($action === 're_list'){
  $r = roster($school, 'student'); if ($r === null) fail('Could not read the roster right now. Try again in a minute.', 502);
  $rows = []; $c = ['total'=>0, 'new'=>0, 'draft'=>0, 'parent'=>0, 'done'=>0, 'docs'=>0];
  foreach ($r as $p){ if (strpos($p['id'], 'recTEST') === 0) continue; $row = re_row($school, $p); $rows[] = $row; $c['total']++; $c[$row['status']]++; if ($row['miss']) $c['docs']++; }
  $push = null; if (empty($input['nopush'])) { $push = re_push_notes($school); }
  $nt = jread(re_dir($school).'/notes.json', []); $pf = jread(re_dir($school).'/prefill.json', []);
  $nrows = []; $nc = ['total'=>0, 'draft'=>0, 'parent'=>0, 'done'=>0, 'file'=>0];
  foreach (re_new_all($school) as $st0){ $s0 = $st0['status'] ?? 'new'; if ($s0 === 'new' || ($s0 === 'draft' && trim((string)($st0['name'] ?? '')) === '')) continue;
    $miss = []; foreach (re_new_docs($st0) as $dk => $w) $miss[] = ['doc'=>$dk, 'status'=>'missing', 'sent'=>false, 'promised'=>!empty($st0['promised'][$dk])];
    $nrows[] = ['key'=>$st0['key'], 'id'=>'', 'name'=>re_new_name($st0), 'room'=>'New enrollment', 'status'=>$s0, 'label'=>re_status_label($s0), 'parentAt'=>$st0['parentAt'] ?? '', 'signer'=>$st0['signer'] ?? '', 'dirAt'=>$st0['dirAt'] ?? '', 'miss'=>$miss, 'started'=>$st0['startedAt'] ?? '', 'new'=>true, 'needsFile'=>!empty($st0['needsFile'])];
    $nc['total']++; $nc[$s0]++; if (!empty($st0['needsFile'])) $nc['file']++; }
  echo json_encode(['school'=>$school, 'due'=>RE_DUE, 'year'=>RE_YEAR, 'counts'=>$c, 'rows'=>$rows, 'newRows'=>$nrows, 'newCounts'=>$nc, 'notes'=>$nt['last'] ?? null, 'prefill'=>['asOf'=>$pf['asOf'] ?? '', 'n'=>count((array)($pf['kids'] ?? []))], 'owner'=>$isOwner]); exit;
}
if ($action === 're_counts'){
  $r = roster($school, 'student'); if ($r === null) fail('roster', 502); $c = ['total'=>0, 'new'=>0, 'draft'=>0, 'parent'=>0, 'done'=>0];
  foreach ($r as $p){ if (strpos($p['id'], 'recTEST') === 0) continue; $st = re_state($school, re_key($p['name'])); $c['total']++; $c[$st['status'] ?? 'new']++; }
  $nc = ['draft'=>0, 'parent'=>0, 'done'=>0]; foreach (re_new_all($school) as $st0){ $s0 = $st0['status'] ?? 'new'; if (isset($nc[$s0]) && trim((string)($st0['name'] ?? '')) !== '') $nc[$s0]++; }
  echo json_encode(['school'=>$school, 'counts'=>$c, 'newCounts'=>$nc]); exit;
}
if ($action === 're_remind'){ echo json_encode(['ok'=>true, 'result'=>re_push_notes($school, true)]); exit; }
if ($action === 're_prefill_set'){
  $j = json_decode((string)($input['json'] ?? ''), true); if (!is_array($j) || !is_array($j['kids'] ?? null)) fail('That is not a prefill file.');
  if (($j['school'] ?? '') !== $school) fail('That file is for '.($j['school'] ?? 'another school').', not '.$school.'.');
  jwrite(re_dir($school).'/prefill.json', ['asOf'=>(string)($j['asOf'] ?? ''), 'kids'=>$j['kids']]); echo json_encode(['ok'=>true, 'n'=>count($j['kids'])]); exit;
}
$key = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($input['key'] ?? ''))); if ($key === '') fail('Pick a child.');
$st = re_state($school, $key); $p = re_find_child($school, $key);
if ($action === 're_get'){
  $f = re_dir($school, 'kids').'/'.$key.'-photo.jpg';
  echo json_encode(['state'=>['status'=>$st['status'] ?? 'new', 'data'=>$st['data'] ?? [], 'sigs'=>(object)($st['sigs'] ?? []), 'dates'=>(object)($st['dates'] ?? []), 'signer'=>$st['signer'] ?? '', 'parentAt'=>$st['parentAt'] ?? '', 'dirAt'=>$st['dirAt'] ?? '', 'dirName'=>$st['dirName'] ?? '', 'filed'=>$st['filed'] ?? ''], 'photo'=>is_file($f) ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($f)) : null, 'child'=>$p ? ['name'=>$p['name'], 'room'=>$p['sub'], 'sr'=>!empty($p['sr'])] : null, 'new'=>!empty($st['new']), 'needsFile'=>!empty($st['needsFile']), 'code'=>'']); exit;
}
if ($action === 're_pdf'){ $f = re_dir($school, 'kids').'/'.$key.'-'.(($st['status'] ?? '') === 'done' ? 'final' : 'parent').'.pdf'; if (!is_file($f)) fail('No signed packet yet.', 404); echo json_encode(['b64'=>base64_encode(file_get_contents($f))]); exit; }
if ($action === 're_dsign'){
  if (($st['status'] ?? '') !== 'parent') fail('The parent has not signed this packet yet.');
  $NEWK = !empty($st['new']); if ($NEWK && !$p) $p = re_find_child($school, re_key($st['data']['cname'] ?? ''));
  if (!$p && !$NEWK) fail('This child is not on the Rooms board roster, so it cannot be filed. Check the name in Rooms.');
  $sg = (string)($input['sig'] ?? ''); if (strpos($sg, 'data:image/png;base64,') !== 0 || strlen($sg) > 300000) fail('Please sign in the box first.');
  $dn = mb_substr(trim(strip_tags((string)($input['name'] ?? ''))), 0, 60); if ($dn === '') fail('Type your name.');
  $raw = base64_decode((string)($input['pdf'] ?? ''), true); if (!$raw || substr($raw, 0, 4) !== '%PDF') fail('The final packet did not build. Tap Sign again.');
  $kd = re_dir($school, 'kids'); file_put_contents($kd.'/'.$key.'-final.pdf', $raw);
  /* 12/2/26 Mrs. Bear: the director signs Emergency Data only. The Free & Reduced "For contractor use only" part (eligibility, Determining Official signature and date) is for the food program, never the director. */
  $st['sigs']['d5'] = $sg; $st['dates']['d5'] = date('n/j/Y');
  if ($p){ $fn = re_file_packet($school, $st, $p, $kd.'/'.$key.'-final.pdf'); if (!$fn) fail('Could not file it in the Student File. Tell Mrs. Bear.', 500); $st['needsFile'] = false; $st['recId'] = $p['id']; }
  else { $fn = ''; $st['needsFile'] = true; }
  $st['status'] = 'done'; $st['dirAt'] = gmdate('c'); $st['dirName'] = $dn; $st['filed'] = $fn; re_save_state($school, $st);
  echo json_encode(['ok'=>true, 'filed'=>$fn, 'needsFile'=>!$p]); exit;
}
if ($action === 're_undo_dsign'){ /* 12/2/26: undo a director signature (e.g. signed the old way with the food-program line). Moves the filed copy to _replaced, never deletes. */
  if (($st['status'] ?? '') !== 'done') fail('Only a signed packet can be undone.');
  $kd = re_dir($school, 'kids'); $fn = (string)($st['filed'] ?? ''); $rid = (string)($st['recId'] ?? '');
  if ($fn !== '' && $rid !== '' && preg_match('/^[A-Za-z0-9_.-]+$/', $fn) && preg_match('/^rec[A-Za-z0-9]{14}$/', $rid)){
    $pd = pdir($school, 'student', $rid); if (is_file($pd.'/'.$fn)){ @mkdir($pd.'/_replaced', 0775, true); @rename($pd.'/'.$fn, $pd.'/_replaced/'.$fn); }
    $mf = $pd.'/meta.json'; $meta = jread($mf, ['docs'=>[], 'files'=>[]]); $meta['files'] = array_values(array_filter((array)($meta['files'] ?? []), function($x) use ($fn){ return ($x['name'] ?? '') !== $fn; })); jwrite($mf, $meta);
  }
  if (is_file($kd.'/'.$key.'-final.pdf')) @rename($kd.'/'.$key.'-final.pdf', $kd.'/'.$key.'-final-replaced-'.date('Ymd-His').'.pdf');
  unset($st['sigs']['d5'], $st['sigs']['d18'], $st['dates']['d5'], $st['dates']['d18']);
  foreach (['catElig', 'd_hhSize', 'd_hhInc', 'elig', 'd_freq', 'nonNeedy', 'd_otherReason'] as $fk) unset($st['data'][$fk]);
  $st['status'] = 'parent'; unset($st['dirAt'], $st['dirName'], $st['filed'], $st['needsFile']); re_save_state($school, $st);
  echo json_encode(['ok'=>true]); exit;
}
if ($action === 're_file_new'){ /* new enrollment: file the signed packet once the child is on the Rooms board */
  if (empty($st['new']) || ($st['status'] ?? '') !== 'done' || empty($st['needsFile'])) fail('This packet is already filed.');
  $p = re_find_child($school, re_key($st['data']['cname'] ?? '')); if (!$p) fail('Add '.re_new_name($st).' to the Rooms board first (same first name and last initial), then tap File it now.');
  $fn = re_file_packet($school, $st, $p, re_dir($school, 'kids').'/'.$key.'-final.pdf'); if (!$fn) fail('Could not file it in the Student File. Tell Mrs. Bear.', 500);
  $st['needsFile'] = false; $st['filed'] = $fn; $st['recId'] = $p['id']; re_save_state($school, $st);
  echo json_encode(['ok'=>true, 'filed'=>$fn]); exit;
}
if ($action === 're_reopen'){ /* director sends a packet back to the family (wrong info). Keeps their answers, clears signatures. */
  if (($st['status'] ?? '') !== 'parent') fail('Only a packet waiting for the director can be sent back.');
  $st['status'] = 'draft'; $st['sigs'] = []; $st['dates'] = []; $st['reopened'] = ['at'=>gmdate('c'), 'note'=>mb_substr(strip_tags((string)($input['note'] ?? '')), 0, 200)]; re_save_state($school, $st);
  echo json_encode(['ok'=>true]); exit;
}
fail('Unknown request.');
