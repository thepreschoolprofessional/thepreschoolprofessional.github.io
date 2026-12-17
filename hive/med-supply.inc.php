<?php
/* 12/17/26 Mrs. Bear (both schools): keep a running count of how much medicine is left at school.
   Medication Orders: Supply Count = what was left at the end of the Supply As Of day; Supply Unit = "tablets" etc.
   Every dose logged for the order on a LATER day is subtracted (the number at the start of "Dose Given", or 1).
   5 or fewer left = low (shown in red on the Rooms board, My Child and the Medication Log). Needs at_request(). */
if (!function_exists('med_supply')){
  define('MED_SUPPLY_LOW', 5);
  function med_dose_qty($s){ return preg_match('/^\s*(\d+(?:\.\d+)?)/', (string)$s, $m) ? (float)$m[1] : 1.0; }
  function med_supply($f, $school){
    if (!isset($f['Supply Count']) || $f['Supply Count'] === '' || !is_numeric($f['Supply Count'])) return null;
    $cnt = (float)$f['Supply Count']; $asof = (string)($f['Supply As Of'] ?? ''); $oid = preg_replace('/[^A-Za-z0-9-]/', '', (string)($f['Order ID'] ?? ''));
    $used = 0.0;
    if ($oid !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $asof)){
      $q = ['maxRecords' => 500, 'filterByFormula' => "AND({School}='".$school."',{Order}='".$oid."',IS_AFTER({Date},'".$asof."'))"];
      $r = at_request('GET', ['Medication Doses'], $q);
      foreach (($r['records'] ?? []) as $d) $used += med_dose_qty($d['fields']['Dose Given'] ?? '');
    }
    $left = max(0, $cnt - $used); $left = (floor($left) == $left) ? (int)$left : round($left, 2);
    $unit = trim((string)($f['Supply Unit'] ?? '')) ?: 'doses';
    return ['left' => $left, 'unit' => $unit, 'low' => $left <= MED_SUPPLY_LOW, 'count' => $cnt, 'asof' => $asof];
  }
}
