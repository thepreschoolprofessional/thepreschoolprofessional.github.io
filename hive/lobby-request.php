<?php
/* THE HIVE: requests from the lobby TV page (lobby.html), 12/22/26, Mrs. Bear, both schools.
   The page itself is open to anyone with the link. Sending a request needs a director PIN, because announcements go on the
   lobby TV after the nightly check. A director can ask only for their own school; "Both schools" works with either school's PIN.
   Saves one row in Airtable "Lobby TV Requests". */
header('Content-Type: application/json; charset=utf-8'); header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
date_default_timezone_set('America/New_York');
const LR_BASE = 'https://api.airtable.com/v0/app2HNkUSJqx9IkYZ/';
function fail($m, $c = 400){ http_response_code($c); echo json_encode(['error'=>$m]); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fail('Bad request', 405);
require __DIR__.'/staff-pin.inc.php';
if (sp_token() === '') fail('Not connected yet.', 503);
$in = json_decode((string)file_get_contents('php://input', false, null, 0, 20000), true); if (!is_array($in)) fail('Bad request');

function lr_at($method, $path, $body = null){
  $h = 'Authorization: Bearer '.sp_token()."\r\nContent-Type: application/json\r\n";
  $o = ['method'=>$method, 'header'=>$h, 'ignore_errors'=>true, 'timeout'=>20]; if ($body !== null) $o['content'] = json_encode($body);
  $j = json_decode((string)@file_get_contents(LR_BASE.$path, false, stream_context_create(['http'=>$o])), true);
  return is_array($j) ? $j : [];
}
function lr_text($v, $n){ return is_string($v) ? mb_substr(trim((string)preg_replace('/[^\P{C}\n]/u', '', $v)), 0, $n) : ''; }
function lr_date($v){ if (!is_string($v) || $v === '') return ''; if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) fail('Check the dates.'); return $v; }

$what = lr_text($in['what'] ?? '', 600); $who = str_replace("\n", ' ', lr_text($in['who'] ?? '', 60));
$school = $in['school'] ?? ''; $kind = $in['kind'] ?? '';
if ($what === '') fail('Type what it should say.'); if ($who === '') fail('Type your name.');
if (!in_array($school, ['DeLand', 'Sanford', 'Both schools'], true)) fail('Pick a school.');
if (!in_array($kind, ['Announcement', 'Idea for a new video', 'Fix or take something off'], true)) fail('Pick what kind it is.');
$from = lr_date($in['from'] ?? ''); $until = lr_date($in['until'] ?? '');
if ($from !== '' && $until !== '' && $until < $from) fail('The last day is before the first day.');

/* Director PIN (Portal Access) or Mrs. Bear's own PIN. 8 wrong tries per 15 minutes. */
$lk = sys_get_temp_dir().'/lobbypin_'.md5($_SERVER['REMOTE_ADDR'] ?? 'x');
$n = (is_file($lk) && filemtime($lk) > time() - 900) ? (int)file_get_contents($lk) : 0;
if ($n >= 8) fail('Too many tries. Wait 15 minutes.', 429);
$pin = strtoupper(lr_text($in['pin'] ?? '', 40)); if ($pin === '') fail('Type the director PIN.', 401);
$j = lr_at('GET', 'Portal%20Access?pageSize=100'); if (!isset($j['records'])) fail('Can\'t check the PIN right now. Try again.', 503);
$roles = ['owner']; if ($school !== 'Sanford') $roles[] = 'director-deland'; if ($school !== 'DeLand') $roles[] = 'director-sanford';
$ok = false;
foreach ($j['records'] as $r){
  $p = strtoupper(trim((string)($r['fields']['PIN'] ?? ''))); $role = strtolower(trim((string)($r['fields']['Role'] ?? '')));
  if ($p !== '' && in_array($role, $roles, true) && hash_equals($p, $pin)) $ok = true;
}
if (!$ok && preg_match('/^\d{4}$/', $pin) && sp_owner_pin($pin)) $ok = true;
if (!$ok){ @file_put_contents($lk, (string)($n + 1), LOCK_EX); fail('That is not the director PIN for this school.', 403); }
@unlink($lk);

$f = ['fld6iN3r4y9AZHhVb'=>$what, 'fldoYcNqIJ4ZHWAzQ'=>$school, 'fld9yK4zOxZl11Ee5'=>$kind, 'fldXoxO625UtyAiRX'=>$who];
if ($from !== '') $f['fldUT2UHh9qdMYjuQ'] = $from; if ($until !== '') $f['fld4xfaOFidQpkL5E'] = $until;
$j = lr_at('POST', 'tblzrP7zZreptI3ZG', ['fields'=>$f]);
if (empty($j['id'])) fail('It did not save. Please try again.', 502);
echo json_encode(['ok'=>true]);
