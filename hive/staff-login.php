<?php
/* THE HIVE — Staff sign-in with their own 4-digit Bear Line clock-in PIN (12/4/26, both schools). See staff-pin.inc.php.
   POST {school, pin [, day:1]}  -> {ok, key, role:'teacher', school, name, pass}   (key = today's teacher key for the portal pages,
                                                                                     pass = signed staff pass, 7 days, for "keep me signed in" + Classroom Pack)
   POST {school, pass}           -> same answer, from a saved staff pass (no PIN typed). Refused for blocked staff. */
header('Content-Type: application/json; charset=utf-8'); header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
function fail($m, $c = 400){ http_response_code($c); echo json_encode(['error'=>$m]); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fail('Bad request', 405);
require __DIR__.'/staff-pin.inc.php';
if (sp_token() === '') fail('The portal is not connected yet. Tell Mrs. Bear.', 503);
$in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) fail('Bad request');
$school = (string)($in['school'] ?? '');
if (!in_array($school, ['Sanford', 'DeLand 2'], true)) fail('Pick your school first.');

if (!empty($in['pass'])){
  $d = sp_pass_read((string)$in['pass'], $school);
  if (!$d) fail('Please type your 4-digit PIN again.', 401);
  $name = (string)$d['n'];
} else {
  if (sp_rate_limited()) fail('Too many wrong tries. Please wait 10 minutes or ask your director.', 429);
  $pin = preg_replace('/\D/', '', (string)($in['pin'] ?? ''));
  if (strlen($pin) !== 4) fail('Type the 4-digit PIN you use to clock in and out.');
  $j = sp_bearline_pin($school, $pin);
  if (empty($j['ok'])){
    if (($j['error'] ?? '') === 'wrong_pin'){ sp_rate_hit(); usleep(400000); fail('That PIN did not match. Use the same 4-digit PIN you clock in with at '.$school.'.', 401); }
    fail('The Bear Line did not answer. Please try again in a minute.', 502);
  }
  $name = trim((string)($j['name'] ?? ''));
  if ($name === '') fail('That PIN did not match. Use the same 4-digit PIN you clock in with at '.$school.'.', 401);
}
if (sp_parent_only($school, $name)){ usleep(400000); fail('Your PIN is for Bear Line sign-in and sign-out and the Parent Portal only. Please see Mrs. Bear.', 403); }
if (sp_blocked($school, $name)){ usleep(400000); fail('This PIN does not open the Teacher Portal. Please see Mrs. Bear.', 403); }
$key = sp_teacher_key($school);
if ($key === '') fail('The Teacher Portal sign-in is not set up for this school yet. Tell Mrs. Bear.', 503);
/* day:1 (Classroom Pack) = the pass ends at midnight Eastern; otherwise 7 days ("keep me signed in"). */
$secs = 7 * 86400;
if (!empty($in['day'])){ $now = new DateTime('now', new DateTimeZone('America/New_York')); $mid = (clone $now)->setTime(23, 59, 59); $secs = max(60, $mid->getTimestamp() - $now->getTimestamp()); }
echo json_encode(['ok'=>true, 'key'=>$key, 'role'=>'teacher', 'school'=>$school, 'name'=>$name, 'pass'=>sp_pass_make($school, $name, $secs)]);
