<?php
/* THE HIVE — Staff sign-in with each person's OWN Bear Line clock-in PIN (12/4/26, Mrs. Bear, both schools).
   Teacher Portal, Rooms board and Classroom Pack: a staff member picks their school and types the same 4-digit PIN they
   clock in and out with. The PIN is checked server-to-server against that school's Bear Line (bearline-family.php
   staff_pin) and is never stored. There is NO shared teacher password any more:
   - The old "teacher-sanford" / "teacher-deland" Portal Access rows now hold a long random key that no person types.
     It is handed to the browser only after a good Bear Line PIN, and it changes by itself every day (sp_teacher_key),
     so a copied key stops working by the next morning.
   - Anyone on $SP_BLOCKED can never sign in, even with a correct Bear Line PIN.
   Included by staff-login.php, parent-login.php, owner-api.php, go-api.php and room-api.php. */

/* People who must NOT get into the Teacher Portal / Rooms board / Classroom Pack. Match is on the start of the name
   (lower case, nicknames in brackets ignored), per school. To give access back, remove the line and merge. */
$SP_BLOCKED = [
  'DeLand 2' => ['madhumita sahoo'],   // Miss Honey: access removed 12/4/26 (Mrs. Bear)
  'Sanford'  => ['madhumita sahoo'],   // same person is on Sanford's staff list too (both schools rule)
];

/* 12/15/26 Mrs. Bear: people whose clock-in PIN works ONLY for Bear Line sign-in/sign-out and the Parent Portal.
   They are treated as blocked everywhere else (Teacher Portal, Rooms board, Classroom Pack, My Packet, PAR and staff-meeting
   signing, and anything that needs the teacher key), and parent-login.php lets their staff PIN open the Parent Portal.
   Same name matching as $SP_BLOCKED, plus a leading Miss/Mrs/Ms/Mr is ignored. To give full staff access back, remove the line and merge. */
$SP_PARENT_ONLY = [
  'DeLand 2' => ['lori'],          // Miss Lori (Lori Folsom), contract reading & math tutor, Bear Line staff id "lori"
  'Sanford'  => ['lori folsom'],   // not on Sanford's staff; listed so the rule holds if she is ever added there (both schools rule)
];
function sp_parent_only($school, $name){
  global $SP_PARENT_ONLY; $n = preg_replace('/^(miss|mrs|ms|mr) /', '', sp_norm($name)); if ($n === '') return false;
  foreach (($SP_PARENT_ONLY[$school] ?? []) as $b){ $b = sp_norm($b); if ($b !== '' && ($n === $b || strpos($n, $b.' ') === 0)) return true; }
  return false;
}

function sp_token(){
  static $t = null; if ($t !== null) return $t; $t = '';
  if (defined('AIRTABLE_TOKEN') && AIRTABLE_TOKEN !== 'PASTE_YOUR_AIRTABLE_TOKEN_HERE') return $t = AIRTABLE_TOKEN;
  foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d){ if (file_exists($d.'/hive-token.php')){ include_once $d.'/hive-token.php'; } }
  if (defined('HIVE_TOKEN') && HIVE_TOKEN !== 'PASTE_YOUR_AIRTABLE_TOKEN_HERE') $t = HIVE_TOKEN;
  return $t;
}
function sp_norm($n){ $n = strtolower(preg_replace('/\([^)]*\)/', ' ', (string)$n)); $n = preg_replace('/[^a-z ]+/', ' ', $n); return trim(preg_replace('/\s+/', ' ', $n)); }
function sp_blocked($school, $name){
  global $SP_BLOCKED; $n = sp_norm($name); if ($n === '') return false;
  if (sp_parent_only($school, $name)) return true;
  foreach (($SP_BLOCKED[$school] ?? []) as $b){ $b = sp_norm($b); if ($b !== '' && ($n === $b || strpos($n, $b.' ') === 0)) return true; }
  return false;
}
function sp_role($school){ return $school === 'Sanford' ? 'teacher-sanford' : ($school === 'DeLand 2' ? 'teacher-deland' : ''); }

/* 10 wrong PINs per 10 minutes per device, like the Bear Line tablet. */
function sp_rate_file(){ return sys_get_temp_dir().'/hive_staffpin_rate_'.md5($_SERVER['REMOTE_ADDR'] ?? '').'.json'; }
function sp_rate_list(){ $a = json_decode((string)@file_get_contents(sp_rate_file()), true); $cut = time() - 600; return array_values(array_filter(is_array($a) ? $a : [], function($t) use ($cut){ return $t > $cut; })); }
function sp_rate_limited(){ return count(sp_rate_list()) >= 10; }
function sp_rate_hit(){ $a = sp_rate_list(); $a[] = time(); @file_put_contents(sp_rate_file(), json_encode($a)); }

/* Ask the school's Bear Line whose 4-digit clock-in PIN this is. Returns ['ok'=>true,'name'=>..,'role'=>..] or ['ok'=>false,'error'=>..]. */
function sp_bearline_pin($school, $pin){
  foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d0){ if (file_exists($d0.'/elc-sync-code.php')) include_once $d0.'/elc-sync-code.php'; }
  if (!defined('ELC_SYNC_CODE')) return ['ok'=>false, 'error'=>'not_connected'];
  $u = ($school === 'Sanford') ? 'https://bearphonicsacademy.com/elc-94f077be04/bearline-family.php' : (($school === 'DeLand 2') ? 'https://bearphonicsacademy.com/elc-1ce53ee46c/bearline-family.php' : '');
  if ($u === '') return ['ok'=>false, 'error'=>'bad_school'];
  $ctx = stream_context_create(['http'=>['method'=>'POST', 'header'=>"Content-Type: application/json\r\n", 'content'=>json_encode(['action'=>'staff_pin', 'pin'=>$pin, 'code'=>ELC_SYNC_CODE]), 'timeout'=>15, 'ignore_errors'=>true]]);
  $j = json_decode((string)@file_get_contents($u, false, $ctx), true);
  return is_array($j) ? $j : ['ok'=>false, 'error'=>'unreachable'];
}

/* 12/7/26 Mrs. Bear: her OWN 4-digit Bear Line clock-in PIN works as the owner code anywhere a director code is asked for
   (Classroom Pack director button, Front Office, Kitchen and Director packs, Print), at both schools. Only the staff names below count. */
$SP_OWNER_NAMES = ['mrs bear'];
function sp_owner_pin($pin){
  global $SP_OWNER_NAMES; $pin = preg_replace('/\D/', '', (string)$pin); if (strlen($pin) !== 4) return false;
  foreach (['DeLand 2', 'Sanford'] as $sch){
    $j = sp_bearline_pin($sch, $pin);
    if (!empty($j['ok']) && in_array(sp_norm($j['name'] ?? ''), array_map('sp_norm', $SP_OWNER_NAMES), true)) return true;
  }
  return false;
}

/* 12/21/26 Mrs. Bear: EVERY staff member opens the KITCHEN PACK with their own 4-digit clock-in PIN, both schools (12/17 it was only
   the names on a kitchen list, e.g. Miss Angelina). Staff get everything in the Kitchen Pack except Food Program Attendance, Official Forms
   and Site Reviews & Inspections, which stay director-only (pack-api.php $KSTAFF_NO). Not the Front Office or Director packs.
   Blocked and parent-only staff ($SP_BLOCKED, $SP_PARENT_ONLY) are still kept out. Returns the Bear Line staff name, or ''. */
function sp_kitchen_pin($school, $pin){
  $pin = preg_replace('/\D/', '', (string)$pin); if (strlen($pin) !== 4 || !in_array($school, ['DeLand 2', 'Sanford'], true)) return '';
  $j = sp_bearline_pin($school, $pin); if (empty($j['ok'])) return '';
  $n = sp_norm($j['name'] ?? ''); if ($n === '' || sp_blocked($school, (string)$j['name'])) return '';
  return (string)$j['name'];
}

/* Signed staff pass (Classroom Pack + "keep me signed in"): school + name + expiry, HMAC'd with a key made from the server token. */
function sp_secret(){ return hash('sha256', 'staff-pin-pass|'.sp_token()); }
function sp_pass_make($school, $name, $secs){ $p = rtrim(strtr(base64_encode(json_encode(['s'=>$school, 'n'=>$name, 'e'=>time() + $secs])), '+/', '-_'), '='); return $p.'.'.hash_hmac('sha256', $p, sp_secret()); }
function sp_pass_read($t, $school = null){
  if (!is_string($t) || strpos($t, '.') === false || strlen($t) > 600) return null;
  list($p, $h) = explode('.', $t, 2); if (!hash_equals(hash_hmac('sha256', $p, sp_secret()), $h)) return null;
  $d = json_decode((string)base64_decode(strtr($p, '-_', '+/')), true);
  if (!is_array($d) || (int)($d['e'] ?? 0) < time()) return null;
  if ($school !== null && ($d['s'] ?? '') !== $school) return null;
  if (sp_blocked($d['s'] ?? '', $d['n'] ?? '')) return null;
  return $d;
}

/* The school's teacher (or parent) key in Airtable Portal Access. A key that a person could have typed (the old shared password)
   or one made before today (Eastern) is replaced with a fresh random one, and the PIN caches are cleared so the old one stops at once. */
function sp_at($method, $path, $body = null){
  $o = ['http'=>['method'=>$method, 'header'=>"Authorization: Bearer ".sp_token()."\r\nContent-Type: application/json\r\n", 'ignore_errors'=>true, 'timeout'=>20]];
  if ($body !== null) $o['http']['content'] = json_encode($body);
  return json_decode((string)@file_get_contents('https://api.airtable.com/v0/app2HNkUSJqx9IkYZ/'.$path, false, stream_context_create($o)), true);
}
function sp_clear_pin_caches(){ foreach (glob(sys_get_temp_dir().'/hive_*pins_cache.json') ?: [] as $f) @unlink($f); }
function sp_teacher_key($school){ return sp_door_key(sp_role($school), 'TK'); }
/* 12/7/26 (Mrs. Bear, both schools): the Parent Portal works the same way. Each parent signs in with their OWN 4-digit
   Bear Line family PIN (parent-login.php) and the "parent-sanford" / "parent-deland" rows hold a daily random key. */
function sp_parent_role($school){ return $school === 'Sanford' ? 'parent-sanford' : ($school === 'DeLand 2' ? 'parent-deland' : ''); }
function sp_parent_key($school){ return sp_door_key(sp_parent_role($school), 'PK'); }
function sp_door_key($role, $pre){
  if ($role === '' || sp_token() === '') return '';
  $d = sp_at('GET', rawurlencode('Portal Access').'?maxRecords=50');
  $rec = null; foreach (($d['records'] ?? []) as $r){ if (strtolower(trim($r['fields']['Role'] ?? '')) === $role){ $rec = $r; break; } }
  if (!$rec) return '';
  $cur = strtoupper(trim($rec['fields']['PIN'] ?? ''));
  $today = (new DateTime('now', new DateTimeZone('America/New_York')))->format('Ymd');
  $re = '/^'.$pre.$today.'X[0-9A-F]{32}$/';
  if (preg_match($re, $cur)) return $cur;
  /* one rotation at a time per door */
  $lk = fopen(sys_get_temp_dir().'/hive_teacherkey_'.md5($role).'.lock', 'c'); if ($lk) flock($lk, LOCK_EX);
  $again = sp_at('GET', rawurlencode('Portal Access').'/'.$rec['id']); $cur2 = strtoupper(trim($again['fields']['PIN'] ?? ''));
  if (preg_match($re, $cur2)){ if ($lk){ flock($lk, LOCK_UN); fclose($lk); } return $cur2; }
  $new = $pre.$today.'X'.strtoupper(bin2hex(random_bytes(16)));
  $w = sp_at('PATCH', rawurlencode('Portal Access').'/'.$rec['id'], ['fields'=>['PIN'=>$new]]);
  sp_clear_pin_caches();
  if ($lk){ flock($lk, LOCK_UN); fclose($lk); }
  return (strtoupper(trim($w['fields']['PIN'] ?? '')) === $new) ? $new : '';
}
