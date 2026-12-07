<?php
/* THE HIVE: print lock (12/7/26 Mrs. Bear, both schools). Only a director can print anything in the Hive or the Bear Line.
   print-lock.js asks for a director 4-digit PIN before any Print. This checks it against Portal Access
   (roles owner, director-deland, director-sanford; same PINs the director packs use). Answers only ok / not ok. */
$__t = '';
foreach ([dirname(__DIR__, 2).'/hive-token.php', dirname(__DIR__).'/hive-token.php', __DIR__.'/hive-token.php'] as $__f){
  if (file_exists($__f)){ include $__f; if (defined('HIVE_TOKEN')){ $__t = HIVE_TOKEN; break; } }
}
$origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
if (preg_match('#^https://(www\.)?(thepreschoolprofessional\.net|bearphonicsacademy\.com)$#', $origin)){
  header('Access-Control-Allow-Origin: '.$origin); header('Vary: Origin');
  header('Access-Control-Allow-Methods: POST, OPTIONS'); header('Access-Control-Allow-Headers: Content-Type');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS'){ http_response_code(204); exit; }
header('Content-Type: application/json; charset=utf-8'); header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
function fail($m, $c = 400){ http_response_code($c); echo json_encode(['error'=>$m]); exit; }
if ($__t === '') fail('Not connected yet.', 503);
$in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) fail('Bad request');
$pin = strtoupper(trim((string)($in['pin'] ?? '')));
if ($pin === '' || strlen($pin) > 40) fail('Type the director PIN.');
$lk = sys_get_temp_dir().'/printpin_'.md5($_SERVER['REMOTE_ADDR'] ?? 'x'); $n = (int)@file_get_contents($lk);
if (@filemtime($lk) < time() - 900) $n = 0;
if ($n >= 8) fail('Too many tries. Wait 15 minutes.', 429);
$url = 'https://api.airtable.com/v0/app2HNkUSJqx9IkYZ/'.rawurlencode('Portal Access').'?maxRecords=50';
$ctx = stream_context_create(['http'=>['method'=>'GET', 'header'=>"Authorization: Bearer $__t\r\n", 'ignore_errors'=>true, 'timeout'=>20]]);
$pr = json_decode(@file_get_contents($url, false, $ctx) ?: '', true);
if (!is_array($pr) || !isset($pr['records'])) fail('Can\'t check the PIN right now. Try again.', 503);
$ok = false;
foreach ($pr['records'] as $x){
  $role = strtolower(trim($x['fields']['Role'] ?? '')); $pp = strtoupper(trim($x['fields']['PIN'] ?? ''));
  if ($pp !== '' && hash_equals($pp, $pin) && in_array($role, ['owner', 'director-deland', 'director-sanford'], true)){ $ok = true; break; }
}
if (!$ok && preg_match('/^\d{4}$/', $pin)){ require_once __DIR__.'/staff-pin.inc.php'; $ok = sp_owner_pin($pin); }
if (!$ok){ @file_put_contents($lk, (string)($n + 1)); fail('That is not a director PIN. Only a director can print.', 403); }
@unlink($lk);
echo json_encode(['ok'=>true]);
