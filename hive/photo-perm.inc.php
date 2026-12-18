<?php
/* Library only (no output). 12/17/26 Mrs. Bear, both schools. $sd = hive-vault/<school> folder. */
if (!defined('PHOTO_PERM_LIB')) define('PHOTO_PERM_LIB', 1);
/* Photo permission from the parents' signed packets (12/17/26 Mrs. Bear, both schools). The newest signed answer wins:
   the 2026-27 re-enrollment packet (data.photo Yes/No, once the parent signed) over the online registration packet (data.photo yes/class/no).
   Returns ['id'=>[recId=>'yes'|'no'], 'name'=>[first-l=>'yes'|'no']]. */
function photo_name_key($n){ $n = strtolower(trim(preg_replace('/\(.*?\)/', ' ', (string)$n))); $n = trim(preg_replace('/[^a-z ]+/', ' ', $n)); $p = array_values(array_filter(preg_split('/\s+/', $n), 'strlen')); if (!$p) return ''; return $p[0].(count($p) > 1 ? '-'.substr(end($p), 0, 1) : ''); }
function photo_perm_map_dir($sd){
  $o = ['id'=>[], 'name'=>[]]; if (!$sd || !is_dir($sd)) return $o;
  $put = function($id, $nm, $v, $at) use (&$o){ $v = strtolower(trim((string)$v)); if ($v === '') return; $v = ($v === 'no') ? 'no' : 'yes';
    if ($id !== '' && (!isset($o['id'][$id]) || $o['id'][$id][1] < $at)) $o['id'][$id] = [$v, $at];
    $k = photo_name_key($nm); if ($k !== '' && (!isset($o['name'][$k]) || $o['name'][$k][1] < $at)) $o['name'][$k] = [$v, $at]; };
  foreach (glob($sd.'/enroll/en*.json') ?: [] as $f){ $x = json_decode((string)file_get_contents($f), true); if (!is_array($x) || ($x['status'] ?? '') === 'rejected') continue;
    $put('', ($x['child']['first'] ?? '').' '.($x['child']['last'] ?? ''), $x['data']['photo'] ?? '', '1-'.($x['at'] ?? '')); }
  foreach (glob($sd.'/reenroll/kids/*.json') ?: [] as $f){ $x = json_decode((string)file_get_contents($f), true); if (!is_array($x) || !in_array($x['status'] ?? '', ['parent', 'done'], true)) continue;
    $key = basename($f, '.json'); $nm = strpos($key, 'n-') === 0 ? ($x['data']['cname'] ?? '') : str_replace('-', ' ', $key);
    $put((string)($x['recId'] ?? ''), $nm, $x['data']['photo'] ?? '', '2-'.($x['parentAt'] ?? '')); }
  foreach (['id', 'name'] as $t) foreach ($o[$t] as $k => $v) $o[$t][$k] = $v[0];
  return $o;
}
function photo_perm_lookup($m, $id, $name){ if ($id !== '' && isset($m['id'][$id])) return $m['id'][$id]; return $m['name'][photo_name_key($name)] ?? ''; }
