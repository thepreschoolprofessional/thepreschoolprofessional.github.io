<?php
/* VPK monthly forms (Mrs. Bear, 12/3/26) - BOTH schools.
   The State of Florida "Child Attendance and Parental Choice Certificate": LONG FORM (OEL-VPK 03L, new page every month,
   days attended checked) and SHORT FORM (OEL-VPK 03S, one page for the year, one signed line per month).
   - Which children: every child with a VPK long form, short form or certificate in Director Uploads (no list to keep).
   - Child details printed on the forms (full name, birth date, VPK class, school name): vault/<school>/vpk/registry.json,
     edited on the director's VPK Forms page.
   - Parents sign at the Bear Line (month-end screen, 4-digit PIN, saved or new signature). Bear Line fills in the days
     attended from its own attendance (sign-ins + Rooms board) and sends the signed record here (elc-sync.php).
   - One record per child per month: vault/<school>/vpk/<YYYY-MM>/<childId>.json  (status: signed -> filed, or reopened).
   - The director checks it on vpk-forms.html and files it: the long form + the updated short form go into the child's
     Student File and Monthly Reporting -> ELC for that month. The updated short form becomes the one next month's line goes on.
   Nothing here is ever sent to ELC. Directors / Mrs. Bear submit. */
if (!function_exists('vault_root')){
  function vault_root(){ $c = [dirname(__DIR__, 2).'/hive-vault', dirname(__DIR__).'/hive-vault']; foreach ($c as $d){ if (!is_dir($d)) @mkdir($d, 0750, true); if (is_dir($d) && is_writable($d)) return $d; } return null; }
}
if (!function_exists('school_dir')){
  function school_dir($school){ $r = vault_root(); if (!$r) return null; $d = $r.'/'.preg_replace('/[^a-z0-9]+/', '-', strtolower($school)); if (!is_dir($d)) @mkdir($d, 0750, true); return (is_dir($d) && is_writable($d)) ? $d : null; }
}
if (!function_exists('jread')){ function jread($f, $def){ return is_file($f) ? (json_decode(file_get_contents($f), true) ?: $def) : $def; } }
if (!function_exists('jwrite')){ function jwrite($f, $v){ file_put_contents($f, json_encode($v), LOCK_EX); } }

const VPK_START = '2026-12';   // first month signed in the system (November 2026 was signed on paper)
function vpk_dir($school, $sub = ''){ $d = school_dir($school); if (!$d) return null; $p = $d.'/vpk'.($sub !== '' ? '/'.$sub : ''); if (!is_dir($p)) @mkdir($p, 0750, true); return is_dir($p) ? $p : null; }
function vpk_provider_default($school){ return $school === 'Sanford' ? 'Sanford Kid City USA' : 'Kid City USA DeLand 2'; }
function vpk_words($n){ $n = preg_replace('/[^\p{L}\s\'-]/u', ' ', (string)$n); return array_values(array_filter(preg_split('/\s+/', trim($n)), 'strlen')); }
function vpk_lc($s){ return mb_strtolower(preg_replace('/[^\p{L}]/u', '', (string)$s)); }
/* keys a child can be matched by: first name + first letter of ANY later word ("Daniel O'Brien Tineo" -> daniel o, daniel t) */
function vpk_keys($names){
  $k = [];
  foreach ((array)$names as $n){ $w = vpk_words($n); if (count($w) < 2) continue; $f = vpk_lc($w[0]); if ($f === '') continue;
    for ($i = 1; $i < count($w); $i++){ if (preg_match('/^(jr|sr|ii|iii|iv)\.?$/i', $w[$i])) continue; $x = vpk_lc($w[$i]); if ($x !== '') $k[$f.' '.mb_substr($x, 0, 1)] = 1; } }
  return array_keys($k);
}
function vpk_uploads($school){   // Director Uploads records for VPK documents, newest first
  $d = school_dir($school); $o = [];
  foreach (glob(($d ?: '/nonexistent').'/director-uploads/du*.json') ?: [] as $f){
    $x = json_decode(file_get_contents($f), true);
    if (is_array($x) && ($x['kind'] ?? '') === 'child' && in_array($x['doc'] ?? '', ['vpklong', 'vpkshort', 'vpkcoe'], true)) $o[] = $x;
  }
  usort($o, function($a, $b){ return strcmp((string)$b['at'], (string)$a['at']); });
  return $o;
}
function vpk_registry($school){ $d = vpk_dir($school); return $d ? jread($d.'/registry.json', ['kids'=>[]]) : ['kids'=>[]]; }
function vpk_kids($school){
  $reg = vpk_registry($school); $kids = [];
  foreach (vpk_uploads($school) as $u){
    $pid = (string)$u['personId']; if ($pid === '') continue;
    if (!isset($kids[$pid])) $kids[$pid] = ['pid'=>$pid, 'name'=>$u['person'], 'docs'=>[], 'short'=>null];
    $kids[$pid]['docs'][$u['doc']] = ($kids[$pid]['docs'][$u['doc']] ?? 0) + 1;
    if ($u['doc'] === 'vpkshort' && !$kids[$pid]['short']) $kids[$pid]['short'] = ['src'=>'upload', 'file'=>'director-uploads/'.basename((string)$u['file']), 'ext'=>$u['ext'], 'at'=>$u['at']];
  }
  foreach ((array)($reg['kids'] ?? []) as $pid => $r){   // children added by hand on the VPK Forms page (no upload yet)
    if (!isset($kids[$pid]) && !empty($r['manual'])) $kids[$pid] = ['pid'=>$pid, 'name'=>$r['name'] ?? '', 'docs'=>[], 'short'=>null];
  }
  $vd = vpk_dir($school);
  foreach ($kids as $pid => &$k){
    $r = (array)($reg['kids'][$pid] ?? []);
    $k['full'] = (string)($r['full'] ?? $k['name']); $k['fullLong'] = (string)($r['fullLong'] ?? $k['full']);
    $k['dob'] = (string)($r['dob'] ?? ''); $k['cls'] = (string)($r['cls'] ?? ''); $k['provider'] = (string)($r['provider'] ?? vpk_provider_default($school));
    $k['aka'] = (string)($r['aka'] ?? ''); $k['off'] = !empty($r['off']);
    foreach (['pdf', 'jpg', 'png'] as $e){ $p = $vd.'/short/'.preg_replace('/[^A-Za-z0-9]/', '', $pid).'.'.$e; if (is_file($p)){ $k['short'] = ['src'=>'filed', 'file'=>'vpk/short/'.basename($p), 'ext'=>$e, 'at'=>gmdate('c', filemtime($p))]; break; } }
    $k['keys'] = vpk_keys([$k['name'], $k['full'], $k['fullLong'], $k['aka']]);
  }
  unset($k);
  return array_values(array_filter($kids, function($k){ return empty($k['off']); }));
}
function vpk_rec_file($school, $month, $pid){ $d = vpk_dir($school, $month); return $d ? $d.'/'.preg_replace('/[^A-Za-z0-9]/', '', $pid).'.json' : null; }
function vpk_rec($school, $month, $pid){ $f = vpk_rec_file($school, $month, $pid); return $f ? jread($f, null) : null; }
function vpk_pub_rec($r){ if (!$r) return null; return ['status'=>$r['status'] ?? '', 'parent'=>$r['parent'] ?? '', 'signed'=>$r['signed'] ?? '', 'at'=>$r['at'] ?? '', 'days'=>count((array)($r['days'] ?? [])), 'filedBy'=>$r['filed']['by'] ?? '', 'filedAt'=>$r['filed']['at'] ?? '']; }
/* match a Bear Line child (full roster name) to a VPK child. First name must match AND the Bear Line last name must be one of the
   VPK child's later names (exact). Only when Bear Line has just an initial ("Daniel O.") does the initial match. "Also known as" wins. */
function vpk_match($kids, $name){
  if (strpos((string)$name, ',') !== false){ $pp = array_map('trim', explode(',', (string)$name, 2)); $name = $pp[1].' '.$pp[0]; }
  $w = vpk_words($name); if (count($w) < 2) return null;
  $first = vpk_lc($w[0]); $last = vpk_lc(end($w)); $hit = [];
  foreach ($kids as $k){
    if ($k['aka'] !== '' && vpk_lc($k['aka']) === vpk_lc($name)) return $k;
    foreach ([$k['name'], $k['full'], $k['fullLong']] as $n){
      $x = vpk_words($n); if (count($x) < 2 || vpk_lc($x[0]) !== $first) continue;
      foreach (array_slice($x, 1) as $y){ $y = vpk_lc($y); if ($y === '' ) continue; if ((mb_strlen($last) === 1 && mb_substr($y, 0, 1) === $last) || $y === $last){ $hit[$k['pid']] = $k; break 2; } }
    }
  }
  return count($hit) === 1 ? array_values($hit)[0] : null;
}
function vpk_month_ok($m){ return is_string($m) && preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $m) && $m >= VPK_START; }
function vpk_month_name($m){ return date('F Y', strtotime($m.'-15')); }
function vpk_short_name($n){ $w = vpk_words($n); if (!$w) return ''; return count($w) > 1 ? $w[0].' '.mb_strtoupper(mb_substr(end($w), 0, 1)).'.' : $w[0]; }
