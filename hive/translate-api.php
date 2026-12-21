<?php
/* ============================================================
THE HIVE — page translation for staff (Mrs. Bear 12/21/26).
The Teacher Portal and the pages it opens have a button at the top: "Traducir al español" / "ترجمه به فارسی".
page-lang.js sends the English text it sees on the screen here and gets Spanish or Farsi back.
Every translation is saved once in hive-vault/_i18n/<es|fa>.json (outside public_html, never GitHub), so each sentence
is translated only the first time anyone sees it. Saved translations are given to anyone; NEW text is
translated for a signed-in Hive PIN (a little each hour before sign-in, for the sign-in page) (Claude first, Google Translate if Claude is not working).
Request: {pin, to:'es'|'fa', texts:[...]}  Answer: {ok, tr:{text:translation}, more:n}
============================================================ */
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
date_default_timezone_set('America/New_York');
@set_time_limit(180);
function fail($msg, $code = 400){ http_response_code($code); echo json_encode(['error'=>$msg]); exit; }
$__t = '';
foreach ([dirname(__DIR__, 2).'/hive-token.php', dirname(__DIR__).'/hive-token.php', __DIR__.'/hive-token.php'] as $__f){
  if (file_exists($__f)){ include_once $__f; if (defined('HIVE_TOKEN') && HIVE_TOKEN !== 'PASTE_YOUR_AIRTABLE_TOKEN_HERE'){ $__t = HIVE_TOKEN; break; } }
}
define('PIN_CACHE', sys_get_temp_dir().'/hive_pins_cache.json');
function get_pins(){
  global $__t;
  if (file_exists(PIN_CACHE) && time() - filemtime(PIN_CACHE) < 300){ $c = json_decode((string)file_get_contents(PIN_CACHE), true); if (is_array($c) && $c) return $c; }
  if ($__t === '') return [];
  $ctx = stream_context_create(['http'=>['method'=>'GET', 'header'=>"Authorization: Bearer ".$__t."\r\n", 'ignore_errors'=>true, 'timeout'=>20]]);
  $res = json_decode((string)@file_get_contents('https://api.airtable.com/v0/app2HNkUSJqx9IkYZ/'.rawurlencode('Portal Access').'?maxRecords=10', false, $ctx), true);
  $pins = [];
  foreach (($res['records'] ?? []) as $r){ $role = strtolower(trim($r['fields']['Role'] ?? '')); $pin = strtoupper(trim($r['fields']['PIN'] ?? '')); if ($role && $pin) $pins[$pin] = $role; }
  if ($pins) file_put_contents(PIN_CACHE, json_encode($pins));
  return $pins;
}
function tr_dir(){
  foreach ([dirname(__DIR__, 2).'/hive-vault', dirname(__DIR__).'/hive-vault'] as $c){
    if (!is_dir($c)) @mkdir($c, 0750, true);
    if (is_dir($c) && is_writable($c)){ $d = $c.'/_i18n'; if (!is_dir($d)) @mkdir($d, 0750, true); return is_writable($d) ? $d : null; }
  }
  return null;
}
function tr_key($s){ return md5($s); }
function claude_key(){
  foreach ([dirname(__DIR__, 2), dirname(__DIR__), __DIR__] as $d0){ if (file_exists($d0.'/hive-claude-key.php')) include_once $d0.'/hive-claude-key.php'; }
  return (defined('CLAUDE_KEY') && strpos(CLAUDE_KEY, 'sk-ant-') === 0) ? CLAUDE_KEY : '';
}
function tr_claude($list, $to){
  $key = claude_key(); if ($key === '' || !$list) return null;
  $in = []; foreach (array_values($list) as $i => $s) $in['t'.$i] = $s;
  $props = []; foreach ($in as $k => $v) $props[$k] = ['type' => 'string'];
  $lang = $to === 'es' ? 'Spanish (simple, clear, everyday Latin American Spanish)' : 'Farsi / Persian in Persian script (simple, clear, everyday wording that Dari speakers from Afghanistan also understand)';
  $sys = 'You translate the on-screen text of a preschool staff website (the Teacher Portal of Kid City USA / Bear Phonics Academy child care centers in Florida) for teachers who read '.$lang.'. '
    .'Each value is one piece of text from the screen: a tab, button, heading, link, form label, training lesson sentence, quiz answer, or part of a sentence that continues in the next piece. Translate every value into '.$lang.'. '
    .'Keep the meaning exact and the words simple. Keep every emoji, number, time, date, price, symbol and punctuation mark. Keep a piece that starts or ends in the middle of a sentence as a matching piece. '
    .'Keep names of people, children, classrooms and schools as written (for example Mrs. Bear, Mrs. Sheena, Sanford, DeLand 2, Honey Bees, Honey Combs). Keep product and agency names as written: Bear Line, Bear Phonics, Bear Phonics Academy, Kid City USA, The Hive, Bear’s Den, ProCare, KidKare, DCF, VPK, ELC, CLASS, CPR, ADP, PIN, QR. '
    .'If a value is only a name, a code, an email or web address, or is not English, return it unchanged. Return every key.';
  $req = ['max_tokens' => 16000, 'system' => $sys,
    'output_config' => ['format' => ['type' => 'json_schema', 'schema' => ['type' => 'object', 'additionalProperties' => false, 'properties' => $props, 'required' => array_keys($props)]]],
    'messages' => [['role' => 'user', 'content' => json_encode($in, JSON_UNESCAPED_UNICODE)]]];
  foreach (['claude-sonnet-5-5', 'claude-haiku-5-5'] as $model){
    $req['model'] = $model;
    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 90,
      CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-api-key: '.$key, 'anthropic-version: 2026-10-21'], CURLOPT_POSTFIELDS => json_encode($req)]);
    $raw = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    if ($code !== 200) continue;
    $res = json_decode($raw ?: '{}', true); $txt = '';
    foreach (($res['content'] ?? []) as $b) if (($b['type'] ?? '') === 'text') $txt .= $b['text'];
    $o = json_decode($txt, true); if (!is_array($o)) continue;
    $out = []; foreach (array_values($list) as $i => $s){ $v = $o['t'.$i] ?? null; if (is_string($v) && trim($v) !== '') $out[$s] = $v; }
    return $out;
  }
  return null;
}
function tr_google($list, $to){
  $out = [];
  foreach ($list as $s){
    $ch = curl_init('https://translate.googleapis.com/translate_a/single?client=gtx&sl=en&tl='.$to.'&dt=t&q='.rawurlencode($s));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    $raw = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $j = json_decode($raw ?: '', true); if ($code !== 200 || !is_array($j) || !is_array($j[0] ?? null)) break;
    $t = ''; foreach ($j[0] as $seg) if (is_array($seg) && is_string($seg[0] ?? null)) $t .= $seg[0];
    if (trim($t) !== '') $out[$s] = $t;
  }
  return $out;
}

$in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) fail('Bad request');
$to = (string)($in['to'] ?? ''); if (!in_array($to, ['es', 'fa'], true)) fail('Pick Spanish or Farsi.');
$texts = [];
foreach ((array)($in['texts'] ?? []) as $s){
  if (!is_string($s)) continue; $s = trim($s);
  if ($s === '' || mb_strlen($s) > 1500 || !preg_match('/[A-Za-z]{2}/', $s)) continue;
  $texts[$s] = 1; if (count($texts) >= 200) break;
}
$texts = array_keys($texts);
$dir = tr_dir(); $f = $dir ? $dir.'/'.$to.'.json' : '';
$db = ($f && is_file($f)) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
$out = []; $miss = [];
foreach ($texts as $s){ $k = tr_key($s); if (isset($db[$k])) $out[$s] = $db[$k]; else $miss[] = $s; }

$more = 0;
if ($miss){
  $pin = strtoupper(trim((string)($in['pin'] ?? ''))); $pins = $pin !== '' ? get_pins() : [];
  $okPin = $pin !== '' && (isset($pins[$pin]) || strpos($pin, 'DRP1.') === 0);
  /* about 6,000 new pieces an hour from one Wi-Fi is plenty for a whole school; stops a runaway page.
     Before signing in (the sign-in page) only 150 new pieces an hour are translated. */
  $lk = sys_get_temp_dir().'/hive_tr_'.($okPin ? '' : 'pub_').md5($_SERVER['REMOTE_ADDR'] ?? 'x'); $n = (int)@file_get_contents($lk);
  if (@filemtime($lk) < time() - 3600) $n = 0;
  $cap = $okPin ? 6000 : 150;
  if ($miss && $n + count($miss) > $cap){ $more = count($miss); $miss = []; }
  if ($miss){
    @file_put_contents($lk, (string)($n + count($miss)));
    $new = [];
    foreach (array_chunk($miss, 60) as $chunk){
      $got = tr_claude($chunk, $to);
      if ($got === null) $got = tr_google($chunk, $to);
      foreach ($got as $s => $t) $new[$s] = $t;
    }
    if ($new && $f){
      $h = fopen($f, 'c+');
      if ($h && flock($h, LOCK_EX)){
        $cur = json_decode((string)stream_get_contents($h), true) ?: [];
        foreach ($new as $s => $t) $cur[tr_key($s)] = $t;
        ftruncate($h, 0); rewind($h); fwrite($h, json_encode($cur, JSON_UNESCAPED_UNICODE)); fflush($h); flock($h, LOCK_UN);
      }
      if ($h) fclose($h);
    }
    foreach ($new as $s => $t) $out[$s] = $t;
    $more = count($miss) - count($new);
  }
}
echo json_encode(['ok' => true, 'tr' => (object)$out, 'more' => $more], JSON_UNESCAPED_UNICODE);
