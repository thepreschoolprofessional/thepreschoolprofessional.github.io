<?php
/* THE HIVE — Staff Meeting Slides API, built 12/12/26. READ-ONLY. Same PIN rules as staff-agenda-api.php.
Returns the school's monthly staff meeting slide deck (hive/smdeck/<school>.php, rebuilt each month). Speaker notes are left out.
(Original agenda API notes follow.)
Teachers and directors see ONLY their own school's staff meeting agendas (teacher-sanford / teacher-deland /
director-sanford / director-deland). The owner PIN can read both. Agendas are uploaded by the monthly
staff-report tasks through the owner-only Owner Reports page (kinds agenda-sanford / agenda-deland).
Files live OUTSIDE public_html in hive-owner-reports/agenda-<school>/. No other folder can be read here. */
$__t = 'PASTE_YOUR_AIRTABLE_TOKEN_HERE';
foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $__d){
  if ($__t === 'PASTE_YOUR_AIRTABLE_TOKEN_HERE' && file_exists($__d.'/hive-token.php')){ include $__d.'/hive-token.php'; if (defined('HIVE_TOKEN')) $__t = HIVE_TOKEN; }
}
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
function fail($m, $c = 400){ http_response_code($c); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['error'=>$m]); exit; }
function ok($v){ header('Content-Type: application/json; charset=utf-8'); echo json_encode($v); exit; }
if ($__t === 'PASTE_YOUR_AIRTABLE_TOKEN_HERE') fail('The Airtable token has not been added yet.', 503);

$in = json_decode(file_get_contents('php://input'), true) ?: [];
$pin = strtoupper(trim($in['pin'] ?? ''));
if (!$pin){ usleep(300000); fail('Please open this from your Bear’s Den portal.', 401); }

$o = ['http'=>['method'=>'GET','header'=>"Authorization: Bearer $__t\r\n",'ignore_errors'=>true,'timeout'=>20]];
$res = json_decode(@file_get_contents('https://api.airtable.com/v0/app2HNkUSJqx9IkYZ/'.rawurlencode('Portal Access').'?maxRecords=20', false, stream_context_create($o)), true);
$role = '';
foreach (($res['records'] ?? []) as $r){ if (strtoupper(trim($r['fields']['PIN'] ?? '')) === $pin){ $role = strtolower(trim($r['fields']['Role'] ?? '')); break; } }
$MAP = ['teacher-sanford'=>'Sanford', 'director-sanford'=>'Sanford', 'teacher-deland'=>'DeLand 2', 'director-deland'=>'DeLand 2'];
if ($role === 'owner'){ $school = (($in['school'] ?? '') === 'DeLand 2') ? 'DeLand 2' : 'Sanford'; }
elseif (isset($MAP[$role])){ $school = $MAP[$role]; }
else { usleep(300000); fail('This page is for Sanford and DeLand 2 staff. Please open it from your Teacher or Director Portal.', 401); }

define('SMDECK', 1);
/* One deck per meeting month: smdeck/<sanford|deland>-<YYYY-MM>.php. Staff watch it (a virtual staff meeting) and sign at
   the end through staff-meeting-api.php (v_status / v_sign). */
$pre = ($school === 'DeLand 2') ? 'deland' : 'sanford';
$months = [];
foreach (glob(__DIR__.'/smdeck/'.$pre.'-*.php') ?: [] as $f){ if (filesize($f) > 2000 && preg_match('/-(\d{4}-\d{2})\.php$/', $f, $mm)) $months[] = $mm[1]; }
rsort($months);
/* A month opens on the 1st of that month (Mrs. Bear 12/21). Directors and the owner can preview it early. */
date_default_timezone_set('America/New_York');
$isDir = ($role === 'owner' || strpos($role, 'director') === 0);
$cur = date('Y-m');
$topics = []; foreach ($months as $mo){ $dk = include __DIR__.'/smdeck/'.$pre.'-'.$mo.'.php'; $topics[$mo] = is_array($dk) ? ($dk['topicId'] ?? '') : ''; }
if (!empty($in['list'])) ok(['school'=>$school, 'months'=>$months, 'topics'=>$topics, 'current'=>$cur, 'preview'=>$isDir]);
if (!$months) fail('No staff meeting slides are posted yet.', 404);
$want = (string)($in['month'] ?? '');
$open = array_values(array_filter($months, function($m) use ($cur){ return $m <= $cur; }));
if (in_array($want, $months, true)){ if ($want > $cur && !$isDir) fail('This staff meeting opens on '.date('F j', strtotime($want.'-01')).'.', 403); $month = $want; }
else { if (!$open && !$isDir) fail('No staff meeting is open yet.', 404); $month = $open ? $open[0] : $months[count($months) - 1]; }
$deck = include __DIR__.'/smdeck/'.$pre.'-'.$month.'.php';
if (!is_array($deck)) fail('The slides could not be read.', 500);
$deck['school'] = $school; $deck['month'] = $month; $deck['months'] = $months;
ok($deck);
