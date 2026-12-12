<?php
/* THE HIVE — Director Meeting Report API, built 12/12/26 (Mrs. Bear, both schools). READ-ONLY.
The monthly staff meeting packet is for the STAFF and has nothing about the director in it (the director gives it).
The director's own review (her numbers, what went well, what I need) is a separate PDF that ONLY that school's
director (director-sanford / director-deland) and the owner can open. Teachers can never reach it.
Reports are uploaded by the monthly staff-report task through the owner-only Owner Reports page
(kinds dirmeet-sanford / dirmeet-deland). Files live OUTSIDE public_html in hive-owner-reports/dirmeet-<school>/. */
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
$MAP = ['director-sanford'=>'Sanford', 'director-deland'=>'DeLand 2'];   /* directors only: NO teacher roles */
if ($role === 'owner'){ $school = (($in['school'] ?? '') === 'DeLand 2') ? 'DeLand 2' : 'Sanford'; }
elseif (isset($MAP[$role])){ $school = $MAP[$role]; }
else { usleep(300000); fail('This page is for directors only. Please open it from your Director Portal.', 401); }

$slug = ($school === 'DeLand 2') ? 'dirmeet-deland' : 'dirmeet-sanford';
$d = null;
foreach ([dirname(__DIR__, 2).'/hive-owner-reports/'.$slug, dirname(__DIR__).'/hive-owner-reports/'.$slug] as $c){ if (is_dir($c)){ $d = $c; break; } }
$action = $in['action'] ?? 'list';

if ($action === 'list'){
  $files = [];
  foreach (($d ? (glob($d.'/*.pdf') ?: []) : []) as $f){ if (is_file($f)) $files[] = ['name'=>basename($f), 'size'=>filesize($f), 'at'=>date('c', filemtime($f))]; }
  usort($files, function($a, $b){ return strcmp($b['at'], $a['at']) ?: strcmp($b['name'], $a['name']); });
  ok(['school'=>$school, 'files'=>array_slice($files, 0, 24)]);
}
if ($action === 'get'){
  $n = preg_replace('/[^A-Za-z0-9 ._()&,\'-]/', '', $in['name'] ?? ''); $n = trim(preg_replace('/\.{2,}/', '.', $n));
  $f = $d ? $d.'/'.$n : '';
  if (!$n || !$d || !is_file($f) || strtolower(pathinfo($f, PATHINFO_EXTENSION)) !== 'pdf') fail('File not found.', 404);
  header('Content-Type: application/pdf'); header('Content-Length: '.filesize($f)); readfile($f); exit;
}
fail('Unknown action.');
