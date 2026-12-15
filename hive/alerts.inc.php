<?php
/* ============================================================
THE HIVE — Bear Line alerts engine (built 12/11/26 for Mrs. Bear).
Every important event in the Hive calls hive_alert(school, key, detail).
 1) It is saved for the Director Portal / Owner Portal pop-ups (alerts-api.php + alerts.js: chime + spoken clip + Open button).
 2) If the Pushover keys are set up (hive-pushover.php OUTSIDE public_html, see alerts-api.php for the format),
    it is pushed to phones. The spoken clip is the alert sound, so the voice plays right on the lock screen.
Same for both schools. Never throws, never slows a page down for more than a few seconds, never stops the real save.
Names stay short (first name + last initial), the same as the email notes.
============================================================ */
if (!function_exists('hive_alert')){

/* key => [title, spoken line, group, page to open, important?] — the spoken clips live in alerts-voice/<deland2|sanford>-<key>.mp3 */
function hive_alert_catalog(){
  return [
    'parent-message'         => ['New parent message', 'New parent message.', 'Families', 'inbox.html', false],
    'parent-upload'          => ['New parent upload', 'New parent upload.', 'Families', 'uploads.html', false],
    'medication-form'        => ['New medication form', 'New medication form.', 'Families', 'uploads.html', true],
    'pickup-approval'        => ['Pick-up person needs approval', 'New pick-up person needs approval.', 'Families', 'pickups.html', true],
    'contact-change'         => ['Contact change asked', 'A parent asked to change contact information.', 'Families', 'pickups.html', false],
    'new-enrollment'         => ['New enrollment packet', 'New enrollment packet to sign.', 'Families', 'enroll.html', false],
    'reenrollment'           => ['Re-enrollment packet to sign', 'Re-enrollment packet to sign.', 'Families', 'reenroll.html', false],
    'vpk-break'              => ['VPK winter break sign-up', 'New V P K winter break sign-up.', 'Families', 'vpk-break.html', false],
    'event-signup'           => ['Event sign-up', 'New event sign-up.', 'Families', 'parent-manage.html', false],
    'elc-child'              => ['ELC child added', 'New E L C child added.', 'Families', 'student-files.html', false],
    'parent-orientation'     => ['Parent orientation signed', 'A parent signed parent orientation.', 'Families', 'enroll.html', false],
    'gift-shop'              => ['Gift Shop sign-up', 'New gift shop sign-up.', 'Families', 'gift-shop.html', false],
    'visitor'                => ['Visitor at the front tablet', 'Visitor signed in at the front.', 'Safety', 'visitor-log.html', false],
    'incident-report'        => ['New incident report', 'New incident report to sign.', 'Safety', 'pack.html?w=inc', true],
    'incident-parent-signed' => ['Parent signed an incident report', 'A parent signed an incident report. Ready for your final signature.', 'Safety', 'pack.html?w=inc', false],
    'time-off'               => ['Time-off request', 'New staff time-off request.', 'Staff', 'sop.html#off', false],
    'staff-upload'           => ['New staff upload', 'New staff upload.', 'Staff', 'staffpkt.html', false],
    'staff-packet'           => ['Staff packet to sign', 'Staff packet to sign.', 'Staff', 'staffpkt.html', false],
    'new-hire'               => ['New hire signed up', 'New hire signed up.', 'Staff', 'newhires.html', false],
    'new-hire-training'      => ['New hire finished training', 'New hire finished training.', 'Staff', 'newhires.html', false],
    'staff-flyer'            => ['Staff flyer to approve', 'Staff flyer to approve.', 'Staff', 'parent-manage.html', false],
    'bear-message'           => ['New Bear Message', 'New Bear Message for you.', 'Staff', 'bm.html', false],
    'par-signed'             => ['Staff signed a PAR', 'A staff member signed their P A R.', 'Staff', 'dcf.html', false],
    'notice-signed'          => ['Written notice signed', 'A written notice was signed.', 'Staff', 'writeup.html', false],
    'director-training'      => ['Director training check', 'A director finished a training check.', 'Staff', 'training.html', false],
    'teacher-message'        => ['New teacher message', 'New teacher message.', 'Staff', 'director.html', false],
    'timesheet-signed'       => ['Time sheet signed', 'Time sheet signed.', 'Staff', 'payroll.html', false],
    'opening-check'          => ['Check the opening checklist', 'Time to check the opening checklist.', 'Daily reminders', 'sop.html#open', false],
    'closing-start'          => ['Start the closing checklist', 'Time to start the closing checklist.', 'Daily reminders', 'sop.html#close', false],
    'closing-missing'        => ['Closing checklist not finished', 'The closing checklist is not finished.', 'Daily reminders', 'sop.html#close', false],
    'test'                   => ['Test alert', 'This is a test alert.', 'Test', 'director.html', false],
  ];
}
function hive_alert_slug($school){ return $school === 'Sanford' ? 'sanford' : ($school === 'DeLand 2' ? 'deland2' : ''); }
function hive_alert_school($s){
  $s = trim((string)(is_array($s) ? ($s['name'] ?? '') : $s)); $l = strtolower($s);
  if ($l === 'sanford') return 'Sanford';
  if ($l === 'deland 2' || $l === 'deland' || $l === 'deland2') return 'DeLand 2';
  return '';
}
/* the link for one alert; packs need the school in the address */
function hive_alert_link($school, $key){
  $c = hive_alert_catalog(); $p = $c[$key][3] ?? 'director.html';
  if (strpos($p, 'pack.html') === 0) $p = 'pack.html?s='.($school === 'Sanford' ? 'sanford' : 'deland').'&p=director&w=inc';
  return $p;
}
function hive_alert_dir(){
  foreach ([dirname(__DIR__, 2).'/hive-vault', dirname(__DIR__).'/hive-vault'] as $c){
    if (!is_dir($c)) @mkdir($c, 0750, true);
    if (is_dir($c) && is_writable($c)){ $d = $c.'/_alerts'; if (!is_dir($d)) @mkdir($d, 0750, true); return is_dir($d) ? $d : null; }
  }
  return null;
}
function hive_alert_settings(){
  $d = hive_alert_dir(); $def = ['off'=>['deland2'=>[], 'sanford'=>[]], 'quiet'=>['on'=>true, 'from'=>'20:00', 'to'=>'06:00']];
  if (!$d || !is_file($d.'/settings.json')) return $def;
  $s = json_decode((string)file_get_contents($d.'/settings.json'), true);
  if (!is_array($s)) return $def;
  return array_replace_recursive($def, $s);
}
function hive_alert_quiet_now($st){
  if (empty($st['quiet']['on'])) return false;
  $tz = new DateTimeZone('America/New_York'); $hm = (new DateTime('now', $tz))->format('H:i');
  $f = (string)($st['quiet']['from'] ?? '20:00'); $t = (string)($st['quiet']['to'] ?? '06:00');
  return $f <= $t ? ($hm >= $f && $hm < $t) : ($hm >= $f || $hm < $t);
}
/* main entry point */
/* $to: '' = owner + that school's director, 'owner' = only Mrs. Bear, 'director' = only that school's director */
function hive_alert($school, $key, $detail = '', $to = ''){
  try {
    $school = hive_alert_school($school); $slug = hive_alert_slug($school);
    $cat = hive_alert_catalog(); if ($slug === '' || !isset($cat[$key])) return false;
    $st = hive_alert_settings();
    if (in_array($key, (array)($st['off'][$slug] ?? []), true)) return false;
    $d = hive_alert_dir(); if (!$d) return false;
    $detail = mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string)$detail))), 0, 160);
    $f = $d.'/'.$slug.'.json';
    $fp = @fopen($f, 'c+'); if (!$fp) return false;
    flock($fp, LOCK_EX); $raw = stream_get_contents($fp); $list = json_decode($raw ?: '[]', true); if (!is_array($list)) $list = [];
    $now = time();
    foreach (array_slice($list, -10) as $x){ if (($x['key'] ?? '') === $key && ($x['detail'] ?? '') === $detail && $now - (int)($x['at'] ?? 0) < 90){ flock($fp, LOCK_UN); fclose($fp); return true; } }
    $id = 'a'.$now.substr(bin2hex(random_bytes(3)), 0, 5);
    $row = ['id'=>$id, 'at'=>$now, 'school'=>$school, 'key'=>$key, 'title'=>$cat[$key][0], 'detail'=>$detail, 'url'=>hive_alert_link($school, $key), 'important'=>(bool)$cat[$key][4], 'to'=>in_array($to, ['owner', 'director'], true) ? $to : ''];
    $list[] = $row; if (count($list) > 200) $list = array_slice($list, -200);
    ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode($list)); fflush($fp); flock($fp, LOCK_UN); fclose($fp);
    hive_alert_push($row, $st);
    return true;
  } catch (Throwable $e) { return false; }
}
/* Pushover (phones). Keys live OUTSIDE public_html in hive-pushover.php:
   <?php define('PUSHOVER_TOKEN','app token'); define('PUSHOVER_OWNER','owner user key'); define('PUSHOVER_DELAND','director user key(s), comma separated'); define('PUSHOVER_SANFORD','...');
   Sounds: each phone's Pushover account has the clips uploaded as custom sounds named like d2parentmessage / sfparentmessage (see hive_alert_sound). */
function hive_alert_sound($school, $key){ $short = ['incident-parent-signed'=>'incsigned', 'parent-orientation'=>'orientation', 'director-training'=>'dirtraining']; /* Pushover sound names are 20 characters at most */
  if ($key === 'closing-missing') return 'pushover'; /* no spoken clip recorded for this one yet: plain Pushover sound */
  return ($school === 'Sanford' ? 'sf' : 'd2').($short[$key] ?? preg_replace('/[^a-z0-9]/', '', $key)); }
/* phone keys: hive-pushover.php constants, or the owner's Phone setup box on alerts.html (saved in the private vault, never in the public site) */
function hive_alert_phones(){
  if (!defined('PUSHOVER_TOKEN')){ foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d0){ if (file_exists($d0.'/hive-pushover.php')){ include_once $d0.'/hive-pushover.php'; break; } } }
  if (defined('PUSHOVER_TOKEN') && PUSHOVER_TOKEN !== '') return ['token'=>PUSHOVER_TOKEN, 'owner'=>defined('PUSHOVER_OWNER') ? PUSHOVER_OWNER : '', 'deland'=>defined('PUSHOVER_DELAND') ? PUSHOVER_DELAND : '', 'sanford'=>defined('PUSHOVER_SANFORD') ? PUSHOVER_SANFORD : ''];
  $d = hive_alert_dir(); $p = ($d && is_file($d.'/phones.json')) ? json_decode((string)file_get_contents($d.'/phones.json'), true) : null;
  return (is_array($p) && !empty($p['token'])) ? array_merge(['owner'=>'', 'deland'=>'', 'sanford'=>''], $p) : null;
}
function hive_alert_push($row, $st){
  $ph = hive_alert_phones(); if (!$ph) return;
  $quiet = hive_alert_quiet_now($st);
  $base = 'https://thepreschoolprofessional.net/hive/';
  $send = [];
  /* the owner gets both schools; the link goes through the Owner Portal so she is let straight into that school's page */
  $to = (string)($row['to'] ?? '');
  if ($ph['owner'] !== '' && $to !== 'director') $send[] = [$ph['owner'], $base.'owner.html?alert='.rawurlencode($row['id']).'&s='.($row['school'] === 'Sanford' ? 'sanford' : 'deland').'&to='.rawurlencode($row['url'])];
  $dk = $row['school'] === 'Sanford' ? 'sanford' : 'deland';
  if ($ph[$dk] !== '' && $to !== 'owner') $send[] = [$ph[$dk], $base.$row['url']];
  foreach ($send as $s){
    $msg = $row['detail'] !== '' ? $row['detail'] : 'Tap Open to see it.';
    $p = ['token'=>$ph['token'], 'user'=>$s[0], 'title'=>$row['school'].' · '.$row['title'], 'message'=>$msg,
          'url'=>$s[1], 'url_title'=>'Open it in the Bear’s Den', 'sound'=>hive_alert_sound($row['school'], $row['key']),
          'priority'=>$row['important'] ? 1 : ($quiet ? -1 : 0)];
    $ctx = stream_context_create(['http'=>['method'=>'POST', 'header'=>"Content-Type: application/x-www-form-urlencoded\r\n", 'content'=>http_build_query($p), 'timeout'=>4, 'ignore_errors'=>true]]);
    @file_get_contents('https://api.pushover.net/1/messages.json', false, $ctx);
  }
}
/* Daily reminders (Mrs. Bear 12/11): weekdays 9:15 AM "check the opening checklist", 3:30 PM "start the closing checklist", both schools.
   12/15: the closing ones say how many steps are done ("5 of 11 done, 6 still missing"); 5:40 PM "Closing checklist not finished" goes out only if steps are missing.
   hive_alert_due() is safe to call any time, from anywhere: each reminder goes out once per school per day, only inside its hour.
   It runs from alerts-cron.php (Hostinger cron every 5 minutes) and from every portal pop-up check (alerts-api list). */
function hive_alert_schedule(){
  return [ ['opening-check', '09:15', 'Tap to open today\'s Opening checklist.'], ['closing-start', '15:30', 'Tap to open today\'s Closing checklist.'],
           ['closing-missing', '17:40', ''] ];
}
/* 12/15/26 (Mrs. Bear): today's checklist count, saved by the checklist page (files-api sop_sum_set). null = nobody opened it today. */
function hive_sop_sum($school, $list){
  $d = hive_alert_dir(); if (!$d) return null;
  $f = dirname($d).'/'.preg_replace('/[^a-z0-9]+/', '-', strtolower($school)).'/sop_sum.json';
  $all = is_file($f) ? json_decode((string)file_get_contents($f), true) : null; if (!is_array($all)) return null;
  $day = (new DateTime('now', new DateTimeZone('America/New_York')))->format('Y-m-d');
  return $all[$day][$list] ?? null;
}
/* the words for a reminder: "5 of 11 done, 6 still missing: ..." */
function hive_sop_line($school, $key, $def){
  if ($key !== 'closing-start' && $key !== 'closing-missing') return $def;
  $s = hive_sop_sum($school, 'closing');
  if (!$s || empty($s['total'])) return $key === 'closing-missing' ? 'The Closing checklist was not opened today. Tap to open it.' : $def;
  $dn = (int)$s['done']; $tt = (int)$s['total']; $ms = $tt - $dn;
  if ($ms <= 0) return $key === 'closing-missing' ? '' : 'All '.$tt.' closing steps are already done.';
  $first = array_slice((array)($s['missing'] ?? []), 0, 2);
  return $dn.' of '.$tt.' done, '.$ms.' still missing'.($first && $key === 'closing-missing' ? ': '.implode('; ', $first).($ms > 2 ? '…' : '') : '.').($key === 'closing-start' ? ' Tap to open it.' : '');
}
function hive_alert_due(){
  try {
    $tz = new DateTimeZone('America/New_York'); $now = new DateTime('now', $tz);
    if ((int)$now->format('N') > 5) return [];
    $d = hive_alert_dir(); if (!$d) return [];
    $hm = $now->format('H:i'); $day = $now->format('Y-m-d'); $sent = [];
    $fp = @fopen($d.'/schedule-sent.json', 'c+'); if (!$fp) return [];
    flock($fp, LOCK_EX); $log = json_decode(stream_get_contents($fp) ?: '{}', true); if (!is_array($log)) $log = [];
    foreach (hive_alert_schedule() as $r){
      $end = (new DateTime($day.' '.$r[1], $tz))->modify('+60 minutes')->format('H:i');
      if ($hm < $r[1] || $hm >= $end) continue;
      foreach (['DeLand 2', 'Sanford'] as $sc){
        $k = $r[0].'|'.$sc; if (($log[$day][$k] ?? 0)) continue;
        $log[$day][$k] = time(); $sent[] = $k;
      }
    }
    if ($sent){ $log = array_slice($log, -10, null, true); ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode($log)); fflush($fp); }
    flock($fp, LOCK_UN); fclose($fp);
    foreach ($sent as $k){ [$key, $sc] = explode('|', $k); foreach (hive_alert_schedule() as $r){ if ($r[0] !== $key) continue; $line = hive_sop_line($sc, $key, $r[2]); if ($key === 'closing-missing' && $line === '') continue; hive_alert($sc, $key, $line); } }
    return $sent;
  } catch (Throwable $e) { return []; }
}
/* the email notes (hive_notify in files-api.php) also become alerts: pick the alert from the note's subject */
function hive_alert_from_notify($school, $subject, $lines){
  $s = (string)$subject; $all = strtolower($s.' '.implode(' ', (array)$lines));
  $map = [
    ['/^Parent document waiting/i', strpos($all, 'medication') !== false ? 'medication-form' : 'parent-upload'],
    ['/^New pick-up person/i', 'pickup-approval'], ['/^Contact change/i', 'contact-change'],
    ['/^NEW enrollment packet|^New enrollment packet/i', 'new-enrollment'], ['/^Re-enrollment packet/i', 'reenrollment'],
    ['/^VPK winter break/i', 'vpk-break'], ['/^Parent Portal event/i', 'event-signup'], ['/^ELC child added/i', 'elc-child'],
    ['/^Time off request/i', 'time-off'], ['/^Staff document waiting/i', 'staff-upload'],
    ['/^NEW HIRE employee packet|^Staff packet to sign|^New hire signed their employee packet/i', 'staff-packet'],
    ['/^Parent orientation signed/i', 'parent-orientation'], ['/^New hire signed up/i', 'new-hire'], ['/^New hire finished/i', 'new-hire-training'],
    ['/^Staff flyer/i', 'staff-flyer'], ['/^Test notification/i', 'test'],
  ];
  foreach ($map as $m){
    if (preg_match($m[0], $s)){ $det = (strpos($s, ':') !== false) ? trim(substr($s, strpos($s, ':') + 1)) : ''; if ($m[1] === 'event-signup' || $m[1] === 'test') $det = ''; return hive_alert($school, $m[1], $det); }
  }
  return false;
}
}
