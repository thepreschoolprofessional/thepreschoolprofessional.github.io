<?php
/* 12/17/26 Mrs. Bear: each QR pack saved as a phone app opens that pack (it used to open the Classroom Pack, because
   pack.html shared room-manifest.json). pack.html points its manifest here with its own ?s= and ?p=. */
header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: no-cache');
$s = preg_replace('/[^a-z0-9]/', '', strtolower((string)($_GET['s'] ?? '')));
$p = preg_replace('/[^a-z]/', '', strtolower((string)($_GET['p'] ?? '')));
$packs = ['kitchen'=>'Kitchen Pack', 'office'=>'Front Office Pack', 'director'=>'Director Pack', 'visitor'=>'Visitor Pack'];
if (!isset($packs[$p])) $p = 'kitchen';
$sch = ($s === 'sanford') ? ' Sanford' : (($s === 'deland' || $s === 'deland2') ? ' DeLand 2' : '');
$start = 'pack.html?'.http_build_query(array_filter(['s'=>$s, 'p'=>$p]));
echo json_encode([
  'id' => $start,
  'name' => 'Bear Line '.$packs[$p].$sch,
  'short_name' => $packs[$p],
  'start_url' => $start,
  'scope' => './',
  'display' => 'standalone',
  'orientation' => 'any',
  'background_color' => '#fbf8f1',
  'theme_color' => '#fbf8f1',
  'icons' => [['src'=>'room-192.png', 'sizes'=>'192x192', 'type'=>'image/png'], ['src'=>'room-512.png', 'sizes'=>'512x512', 'type'=>'image/png']],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
