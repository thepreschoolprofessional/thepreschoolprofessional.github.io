<?php
// ELC sign-in -> Airtable connector. Receives entries from the Bear Phonics Academy tablet pages.
// Uses the existing Bear’s Den Airtable token (kept outside public_html). Writes ONLY to the ELC Sign-Ins table.
header('Content-Type: application/json'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
function out($a,$c=200){ http_response_code($c); echo json_encode($a); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(['ok'=>false,'error'=>'post_only'],405);
$dirs=[dirname(__DIR__,2), dirname(__DIR__), __DIR__];
$tok=''; $code='';
foreach ($dirs as $d){
  if (!$tok && file_exists($d.'/hive-token.php')){ include $d.'/hive-token.php'; if (defined('HIVE_TOKEN')) $tok=HIVE_TOKEN; }
  if (!$code && file_exists($d.'/elc-sync-code.php')){ include $d.'/elc-sync-code.php'; if (defined('ELC_SYNC_CODE')) $code=ELC_SYNC_CODE; }
}
if (!$tok || !$code) out(['ok'=>false,'error'=>'not_configured'],503);
if (!hash_equals($code, (string)($_POST['code'] ?? ''))) out(['ok'=>false,'error'=>'denied'],403);
const BASE='app2HNkUSJqx9IkYZ'; const TBL='tblrJqXAnNeFZLfDj';
function at($method,$path,$body=null){
  global $tok;
  $o=['http'=>['method'=>$method,'header'=>"Authorization: Bearer $tok\r\nContent-Type: application/json\r\n",'ignore_errors'=>true,'timeout'=>12]];
  if ($body!==null) $o['http']['content']=json_encode($body);
  $r=@file_get_contents('https://api.airtable.com/v0/'.BASE.'/'.$path,false,stream_context_create($o));
  $j=json_decode($r?:'',true);
  return is_array($j)?$j:['error'=>'bad_response'];
}
$op=$_POST['op'] ?? '';
$id=$_POST['id'] ?? '';
/* ---------- Director / owner PIN check + ELC roster changes (added 11/10/26) ---------- */
const TBL_LOG='tblMEC46j5q0kW0hL'; const TBL_KIDS='tblpEsTQ8EKbe63FA';
function who_by_pin($pin,$school){
  $r=at('GET','Portal%20Access?maxRecords=50&fields%5B%5D=Role&fields%5B%5D=PIN');
  if (!isset($r['records'])) return null;
  $pin=strtoupper(trim((string)$pin)); if ($pin==='') return false;
  foreach ($r['records'] as $rec){
    $role=strtolower(trim($rec['fields']['Role'] ?? '')); $p=strtoupper(trim($rec['fields']['PIN'] ?? ''));
    if ($p!=='' && hash_equals($p,$pin)){ if ($role==='owner') return 'Owner'; if ($role==='director-'.$school) return 'Director'; }
  }
  return false;
}
/* ---------- VPK monthly forms for parents at the Bear Line (Mrs. Bear, 12/3/26) - both schools. See vpk.inc.php. ---------- */
if ($op==='vpk_parent_list' || $op==='vpk_parent_sign'){
  require_once __DIR__.'/vpk.inc.php';
  $school=trim($_POST['school'] ?? ''); if(!in_array($school,['Sanford','DeLand 2'],true)) out(['ok'=>false,'error'=>'bad_school'],400);
  $month=(string)($_POST['month'] ?? ''); if(!preg_match('/^20\d\d-(0[1-9]|1[0-2])$/',$month)) out(['ok'=>false,'error'=>'bad_month'],400);
  $kids=vpk_kids($school);
  if ($op==='vpk_parent_list'){   // kids[] = Bear Line full roster names of this PIN's children
    $o=[];
    foreach ((array)($_POST['kids'] ?? []) as $nm){ $k=vpk_match($kids,(string)$nm); if(!$k) continue;
      $o[]=['name'=>(string)$nm,'pid'=>$k['pid'],'full'=>$k['full'],'fullLong'=>$k['fullLong'],'dob'=>$k['dob'],'cls'=>$k['cls'],'provider'=>$k['provider'],'short'=>!empty($k['short']),'rec'=>vpk_month_ok($month)?vpk_pub_rec(vpk_rec($school,$month,$k['pid'])):null,'open'=>vpk_month_ok($month)]; }
    out(['ok'=>true,'list'=>$o,'start'=>VPK_START]);
  }
  if (!vpk_month_ok($month)) out(['ok'=>false,'error'=>'not_open'],400);
  $nm=(string)($_POST['kid'] ?? ''); $k=vpk_match($kids,$nm); if(!$k || $k['pid']!==(string)($_POST['pid'] ?? '')) out(['ok'=>false,'error'=>'not_vpk'],404);
  $f=vpk_rec_file($school,$month,$k['pid']); if(!$f) out(['ok'=>false,'error'=>'save_failed'],500);
  $old=jread($f,null); if($old && ($old['status'] ?? '')==='filed') out(['ok'=>false,'error'=>'already_filed'],409);
  $sig=(string)($_POST['sig'] ?? ''); $parent=trim(mb_substr((string)($_POST['parent'] ?? ''),0,80));
  if(mb_strlen($parent)<2) out(['ok'=>false,'error'=>'need_person'],400);
  if(strpos($sig,'data:image/png;base64,')!==0 || strlen($sig)<400 || strlen($sig)>150000) out(['ok'=>false,'error'=>'need_signature'],400);
  $days=json_decode((string)($_POST['days'] ?? '[]'),true); if(!is_array($days)) $days=[];
  $days=array_values(array_unique(array_filter($days,function($d) use($month){ return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/',$d) && substr($d,0,7)===$month; }))); sort($days);
  $now=new DateTime('now',new DateTimeZone('America/New_York'));
  $r=['pid'=>$k['pid'],'child'=>$k['name'],'month'=>$month,'days'=>$days,'parent'=>$parent,'sig'=>$sig,'signed'=>$now->format('Y-m-d'),'at'=>$now->format('c'),'src'=>'Bear Line PIN','by'=>mb_substr((string)($_POST['who'] ?? $parent),0,80),'status'=>'signed',
      'history'=>array_merge((array)($old['history'] ?? []),[['at'=>$now->format('c'),'by'=>$parent,'what'=>($old?'Signed again':'Signed').' at the Bear Line ('.count($days).' days attended)']])];
  jwrite($f,$r);
  out(['ok'=>true,'rec'=>vpk_pub_rec($r)]);
}
/* ---------- Incident reports for parents at the Bear Line (added 11/17/26) ---------- */
const TBL_INC='tblx3OUvClLgiipzg';
function inc_key($s){ $p=preg_split('/\s+/',trim((string)$s)); if(!$p||$p[0]==='') return ''; return mb_strtolower(preg_replace('/[^\p{L}]/u','',$p[0])).(count($p)>1?' '.mb_strtolower(mb_substr(end($p),0,1)):''); }
function inc_kidset(){ $o=[]; foreach ((array)($_POST['kids'] ?? []) as $k){ $x=inc_key($k); if($x!=='') $o[$x]=1; } return $o; }
function inc_pub($r){ $f=$r['fields']??[]; return ['id'=>$r['id'],'rid'=>$f['Report ID']??'','child'=>$f['Child']??'','room'=>$f['Room']??'','teacher'=>$f['Teacher']??'','age'=>$f['Age / Gender']??'','date'=>$f['Incident Date']??'','time'=>$f['Incident Time']??'','desc'=>$f['Description']??'','body'=>$f['Body Parts']??'','loc'=>$f['Location']??'','nature'=>$f['Nature of Injury']??'','treat'=>$f['Medical Treatment']??'','action'=>$f['Action Taken']??'','contacted'=>$f['Parent Contacted']??'','ctime'=>$f['Contact Time']??'','chow'=>$f['Contact How']??'','staffAt'=>$f['Staff Signed At']??'','dirName'=>$f['Director Name']??'','dirAt'=>$f['Director Signed At']??'','staffSig'=>$f['Staff Signature']??'','dirSig'=>$f['Director Signature']??'','parentAt'=>$f['Parent Signed At']??'']; }
if ($op==='inc_parent_list' || $op==='inc_parent_sign'){
  $school=trim($_POST['school'] ?? ''); if(!in_array($school,['Sanford','DeLand 2'],true)) out(['ok'=>false,'error'=>'bad_school'],400);
  $ks=inc_kidset(); if(!$ks) out(['ok'=>true,'list'=>[]]);
  if ($op==='inc_parent_list'){
    $r=at('GET',TBL_INC.'?maxRecords=50&filterByFormula='.rawurlencode("AND({School}='".$school."',{Status}='Needs Parent')"));
    $o=[]; foreach (($r['records'] ?? []) as $x){ if(isset($ks[inc_key($x['fields']['Child'] ?? '')]) && empty($x['fields']['Parent Signed At'])) $o[]=inc_pub($x); }
    out(['ok'=>true,'list'=>$o]);
  }
  $id=(string)($_POST['id'] ?? ''); if(!preg_match('/^rec[A-Za-z0-9]{14}$/',$id)) out(['ok'=>false,'error'=>'bad_id'],400);
  $x=at('GET',TBL_INC.'/'.$id); $f=$x['fields'] ?? [];
  if(($f['School'] ?? '')!==$school || !isset($ks[inc_key($f['Child'] ?? '')]) || ($f['Status'] ?? '')!=='Needs Parent' || !empty($f['Parent Signed At'])) out(['ok'=>false,'error'=>'not_available'],409);
  $sig=(string)($_POST['sig'] ?? ''); $nm=trim(mb_substr((string)($_POST['name'] ?? ''),0,60));
  if($nm==='' || strpos($sig,'data:image/png;base64,')!==0 || strlen($sig)<600 || strlen($sig)>60000) out(['ok'=>false,'error'=>'need_signature'],400);
  $em=trim((string)($_POST['email'] ?? '')); $set=['Parent Name'=>$nm,'Parent Signature'=>$sig,'Parent Signed At'=>(new DateTime('now',new DateTimeZone('America/New_York')))->format('n/j/Y g:i A'),'Status'=>'Needs Final'];
  if($em!=='' && filter_var($em,FILTER_VALIDATE_EMAIL)){ $set['Email Copy Requested']=true; $set['Email Address']=$em; }
  $u=at('PATCH',TBL_INC.'/'.$id,['fields'=>$set,'typecast'=>true]); if(empty($u['id'])) out(['ok'=>false,'error'=>'save_failed'],502);
  require_once __DIR__.'/alerts.inc.php'; hive_alert($school,'incident-parent-signed',(string)($f['Child'] ?? '')); /* 12/11/26 alerts */
  out(['ok'=>true]);
}
if ($op==='inc_parent_email'){
  $school=trim($_POST['school'] ?? ''); $ks=inc_kidset(); $id=(string)($_POST['id'] ?? ''); $em=trim((string)($_POST['email'] ?? ''));
  if(!in_array($school,['Sanford','DeLand 2'],true) || !preg_match('/^rec[A-Za-z0-9]{14}$/',$id) || !filter_var($em,FILTER_VALIDATE_EMAIL)) out(['ok'=>false,'error'=>'bad_request'],400);
  $x=at('GET',TBL_INC.'/'.$id); $f=$x['fields'] ?? [];
  if(($f['School'] ?? '')!==$school || !isset($ks[inc_key($f['Child'] ?? '')]) || empty($f['Parent Signed At'])) out(['ok'=>false,'error'=>'not_available'],409);
  $u=at('PATCH',TBL_INC.'/'.$id,['fields'=>['Email Copy Requested'=>true,'Email Address'=>$em],'typecast'=>true]); if(empty($u['id'])) out(['ok'=>false,'error'=>'save_failed'],502);
  out(['ok'=>true]);
}
/* ---------- Medication doses for parents at the Bear Line (added 11/17/26) ---------- */
const TBL_MD='tbl6opqlCs031gZC5';
if ($op==='med_parent_list' || $op==='med_parent_sign'){
  $school=trim($_POST['school'] ?? ''); if(!in_array($school,['Sanford','DeLand 2'],true)) out(['ok'=>false,'error'=>'bad_school'],400);
  $ks=inc_kidset(); if(!$ks) out(['ok'=>true,'list'=>[]]);
  $r=at('GET',TBL_MD.'?maxRecords=60&filterByFormula='.rawurlencode("AND({School}='".$school."',{Status}='Needs Parent')"));
  $mine=[]; foreach (($r['records'] ?? []) as $x){ $f=$x['fields'] ?? []; if(isset($ks[inc_key($f['Child'] ?? '')])) $mine[$x['id']]=['id'=>$x['id'],'child'=>$f['Child']??'','med'=>$f['Medication']??'','dose'=>$f['Dose Given']??'','date'=>$f['Date']??'','time'=>$f['Time']??'','by'=>$f['Given By']??'','note'=>$f['Note']??'']; }
  if ($op==='med_parent_list') out(['ok'=>true,'list'=>array_values($mine)]);
  $ids=array_values(array_unique(array_filter((array)($_POST['ids'] ?? []),function($i){return preg_match('/^rec[A-Za-z0-9]{14}$/',(string)$i);})));
  $sig=(string)($_POST['sig'] ?? ''); $nm=trim(mb_substr((string)($_POST['name'] ?? ''),0,60));
  if(!$ids || $nm==='' || strpos($sig,'data:image/png;base64,')!==0 || strlen($sig)<600 || strlen($sig)>60000) out(['ok'=>false,'error'=>'need_signature'],400);
  $when=(new DateTime('now',new DateTimeZone('America/New_York')))->format('n/j/Y g:i A'); $recs=[];
  foreach ($ids as $i){ if(!isset($mine[$i])) out(['ok'=>false,'error'=>'not_available'],409); $recs[]=['id'=>$i,'fields'=>['Status'=>'Signed','Parent Name'=>$nm,'Parent Signature'=>$sig,'Parent Signed At'=>$when]]; }
  foreach (array_chunk($recs,10) as $ch){ $u=at('PATCH',TBL_MD,['records'=>$ch,'typecast'=>true]); if(empty($u['records'])) out(['ok'=>false,'error'=>'save_failed'],502); }
  out(['ok'=>true]);
}
const TBL_DS='tblfV76JGfQekgOsL';
if ($op==='ds_parent_list' || $op==='ds_parent_note'){
  $school=trim($_POST['school'] ?? ''); if(!in_array($school,['Sanford','DeLand 2'],true)) out(['ok'=>false,'error'=>'bad_school'],400);
  $ks=inc_kidset(); if(!$ks) out(['ok'=>true,'list'=>[]]);
  $today=(new DateTime('now',new DateTimeZone('America/New_York')))->format('Y-m-d');
  $r=at('GET',TBL_DS.'?maxRecords=60&filterByFormula='.rawurlencode("AND({School}='".$school."',{Date}='".$today."')"));
  $mine=[]; foreach (($r['records'] ?? []) as $x){ $f=$x['fields'] ?? []; if(!isset($ks[inc_key($f['Child'] ?? '')])) continue; $e=json_decode($f['Entries'] ?? '[]',true); if(!is_array($e)) $e=[]; $mine[$x['id']]=['id'=>$x['id'],'child'=>$f['Child']??'','entries'=>$e,'bear'=>$f['Bear Notes']??'','parent'=>$f['Parent Note']??'']; }
  if ($op==='ds_parent_list') out(['ok'=>true,'list'=>array_values(array_filter($mine,function($m){return $m['entries']||$m['bear']!=='';}))]);
  $id=(string)($_POST['id'] ?? ''); $note=trim(mb_substr((string)($_POST['note'] ?? ''),0,500));
  if(!isset($mine[$id]) || $note==='') out(['ok'=>false,'error'=>'not_available'],409);
  $u=at('PATCH',TBL_DS.'/'.$id,['fields'=>['Parent Note'=>$note]]); if(empty($u['id'])) out(['ok'=>false,'error'=>'save_failed'],502);
  out(['ok'=>true]);
}
if ($op==='setprog'){
  $school=$_POST['school'] ?? ''; if (!in_array($school,['sanford','deland'],true)) out(['ok'=>false,'error'=>'bad_school'],400);
  $child=trim($_POST['child'] ?? ''); $pg=($_POST['prog'] ?? '')==='ELC'?'ELC':'PP';
  if (!preg_match('/^[A-Za-z\'\- ]{1,20} [A-Z]\.$/',$child)) out(['ok'=>false,'error'=>'bad_data'],400);
  $sname=$school==='sanford'?'Sanford':'DeLand 2';
  $q='filterByFormula='.rawurlencode("AND({School}='".$sname."',LOWER({Child})='".str_replace("'","\\'",mb_strtolower($child))."')").'&maxRecords=5';
  $f=at('GET',TBL_KIDS.'?'.$q); $board='board_lookup_failed';
  if (isset($f['records'])){
    $rec=$f['records'][0] ?? null;
    if (!$rec) $board='not_on_board';
    else {
      $fl=['SR (ELC)'=>$pg==='ELC']; if ($pg==='PP') $fl['At Risk (ELC)']=false;
      $r=at('PATCH',TBL_KIDS.'/'.$rec['id'],['fields'=>$fl]);
      $board=isset($r['error'])?'board_update_failed':($pg==='ELC'?'board_marked_elc':'board_marked_private');
    }
  }
  out(['ok'=>true,'board'=>$board]);
}
if ($op==='pincheck' || $op==='roster'){
  $school=$_POST['school'] ?? ''; if (!in_array($school,['sanford','deland'],true)) out(['ok'=>false,'error'=>'bad_school'],400);
  $who=who_by_pin($_POST['pin'] ?? '',$school);
  if ($who===null) out(['ok'=>false,'error'=>'cannot_verify'],502);
  if ($who===false) out(['ok'=>false,'error'=>'bad_pin'],403);
  if ($op==='pincheck') out(['ok'=>true,'who'=>$who]);
  $act=$_POST['action'] ?? ''; $first=trim($_POST['first'] ?? ''); $ini=strtoupper(trim($_POST['ini'] ?? '')); $room=trim($_POST['room'] ?? '');
  if (!in_array($act,['add','remove'],true) || $first==='' || mb_strlen($first)>20 || !preg_match('/^[A-Z]$/',$ini) || !in_array($room,['','INF','TOD','2YR','PR3','PR4','PR5','SCH'],true)) out(['ok'=>false,'error'=>'bad_data'],400);
  $sname=$school==='sanford'?'Sanford':'DeLand 2';
  $child=$first.' '.$ini.'.';
  $esc=function($t){ return str_replace("'","\\'",$t); };
  $q='filterByFormula='.rawurlencode("AND({School}='".$sname."',LOWER({Child})='".$esc(mb_strtolower($child))."')").'&maxRecords=5';
  $f=at('GET',TBL_KIDS.'?'.$q);
  $board='not_checked';
  if (isset($f['records'])){
    $rec=$f['records'][0] ?? null;
    if ($act==='add'){
      if ($rec){
        $st=$rec['fields']['Status']['name'] ?? ($rec['fields']['Status'] ?? '');
        $r=at('PATCH',TBL_KIDS.'/'.$rec['id'],['fields'=>['SR (ELC)'=>true]]);
        $board=isset($r['error'])?'board_update_failed':($st==='Withdrawn'?'on_board_but_withdrawn':'board_marked_elc');
      } else {
        $map=[
          'sanford'=>['INF'=>'Honeybees - Tod./Inf.','TOD'=>'Honeybees - Tod./Inf.','2YR'=>'Honeybees - Tod./Inf.','PR3'=>'VPK/Pre-School (Pollen-Jocks)','PR4'=>'VPK/Pre-School (Pollen-Jocks)','PR5'=>'VPK/Pre-School (Pollen-Jocks)','SCH'=>'Schoolagers (Worker Bees)','' =>'Schoolagers (Worker Bees)'],
          'deland'=>['INF'=>'Infant/Toddler','TOD'=>'Honey Bees - Tod. Front','2YR'=>"Three's - Honey Combs",'PR3'=>"Three's - Honey Combs",'PR4'=>"Four's - Honey Combs",'PR5'=>"Four's - Honey Combs",'SCH'=>"Four's - Honey Combs",''=>"Four's - Honey Combs"]];
        $r=at('POST',TBL_KIDS,['fields'=>['Child'=>$child,'School'=>$sname,'Room'=>$map[$school][$room],'Status'=>'Active','SR (ELC)'=>true,'Order'=>99,'Verify'=>'Added from the ELC tablet by '.$who.' '.date('n/j/y').' - confirm room, birth date and KidKare/ProCare on the Rooms board']]);
        $board=isset($r['error'])?'board_create_failed':'board_created_verify';
      }
    } else {
      if ($rec){
        $r=at('PATCH',TBL_KIDS.'/'.$rec['id'],['fields'=>['SR (ELC)'=>false,'At Risk (ELC)'=>false]]);
        $board=isset($r['error'])?'board_update_failed':'board_unmarked_elc';
      } else $board='not_on_board';
    }
  } else $board='board_lookup_failed';
  $now=new DateTime('now',new DateTimeZone('America/New_York'));
  at('POST',TBL_LOG,['fields'=>['Entry'=>($act==='add'?'Added ':'Removed ').$child.' - '.$sname.' - '.$now->format('Y-m-d'),'School'=>$sname,'Action'=>$act==='add'?'Added':'Removed','Child'=>$child,'Room Code'=>$room,'Done By'=>$who,'When'=>$now->format('c'),'Rooms Board'=>$board]]);
  $catch=null;
  if ($act==='add'){
    $ctx=stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/json\r\n",'content'=>json_encode(['action'=>'elc_catchup','code'=>$code,'school'=>$school,'first'=>$first,'ini'=>$ini]),'timeout'=>25,'ignore_errors'=>true]]);
    $cr=@file_get_contents('https://thepreschoolprofessional.net/hive/files-api.php',false,$ctx);
    $cj=json_decode($cr?:'',true); if (is_array($cj) && isset($cj['found'])) $catch=$cj;
  }
  out(['ok'=>true,'who'=>$who,'board'=>$board,'catchup'=>$catch]);
}
/* ---------- One month of Rooms-board times for one school (End of Month Reconciliation, added 11/30/26) ----------
   Read only. Bear Line's bearline-eom.php asks for it (same private code) so parents see the classroom record. */
if ($op==='board_month'){
  $school=trim($_POST['school'] ?? ''); if(!in_array($school,['Sanford','DeLand 2'],true)) out(['ok'=>false,'error'=>'bad_school'],400);
  $m=(string)($_POST['month'] ?? ''); if(!preg_match('/^\d{4}-\d{2}$/',$m)) out(['ok'=>false,'error'=>'bad_month'],400);
  $sq=str_replace("'","\\'",$school); $rows=[]; $off='';
  for($i=0;$i<40;$i++){
    $q='pageSize=100&fields%5B%5D=Child&fields%5B%5D=Date&fields%5B%5D=Arrival&fields%5B%5D=Departure&fields%5B%5D=B&fields%5B%5D=L&fields%5B%5D=P&fields%5B%5D=Home%20Room&filterByFormula='.rawurlencode("AND({School}='$sq',DATETIME_FORMAT({Date},'YYYY-MM')='$m')").($off!==''?'&offset='.rawurlencode($off):'');
    $r=at('GET',rawurlencode('Room Attendance').'?'.$q); if(isset($r['error'])) out(['ok'=>false,'error'=>'airtable'],502);
    foreach(($r['records']??[]) as $x){ $f=$x['fields']; $rows[]=['c'=>(string)($f['Child']??''),'d'=>(string)($f['Date']??''),'a'=>(string)($f['Arrival']??''),'p'=>(string)($f['Departure']??''),'b'=>!empty($f['B'])?1:0,'l'=>!empty($f['L'])?1:0,'s'=>!empty($f['P'])?1:0,'r'=>(string)($f['Home Room']??'')]; }
    $off=(string)($r['offset']??''); if($off==='') break;
  }
  out(['ok'=>true,'school'=>$school,'month'=>$m,'rows'=>$rows]);
}
/* ---------- Old ELC tablet entries for one school + month (read only), so Bear Line can load the signatures,
   notes and excuse forms parents already gave and nobody signs the same day twice (12/2/26) ---------- */
if ($op==='old_month'){   // one small page per call (each entry can carry 3 signature pictures); pass back 'next' as offset
  $school=trim($_POST['school'] ?? ''); if(!in_array($school,['Sanford','DeLand 2'],true)) out(['ok'=>false,'error'=>'bad_school'],400);
  $m=(string)($_POST['month'] ?? ''); if(!preg_match('/^\d{4}-\d{2}$/',$m)) out(['ok'=>false,'error'=>'bad_month'],400);
  $off=preg_replace('/[^A-Za-z0-9\/]/','',(string)($_POST['offset'] ?? '')); @set_time_limit(60);
  $sq=str_replace("'","\\'",$school); $rows=[];
  $q='pageSize=15&filterByFormula='.rawurlencode("AND({School}='$sq',{Month}='$m')").($off!==''?'&offset='.rawurlencode($off):'');
  $o=['http'=>['method'=>'GET','header'=>"Authorization: Bearer $tok\r\n",'ignore_errors'=>true,'timeout'=>45]];
  $r=json_decode((string)@file_get_contents('https://api.airtable.com/v0/'.BASE.'/'.TBL.'?'.$q,false,stream_context_create($o)),true);
  if(!is_array($r) || isset($r['error'])) out(['ok'=>false,'error'=>'airtable'],502);
  foreach(($r['records']??[]) as $x){ $f=$x['fields'];
    $rows[]=['child'=>(string)($f['Child']??''),'date'=>(string)($f['Date']??''),'in'=>(string)($f['Sign In Time']??''),'out'=>(string)($f['Sign Out Time']??''),
      'note'=>(string)($f['Note']??''),'inS'=>(string)($f['Sign In Signature']??''),'outS'=>(string)($f['Sign Out Signature']??''),'noteS'=>(string)($f['Note Signature']??''),'excuse'=>(string)($f['Excuse Form']??'')]; }
  out(['ok'=>true,'school'=>$school,'month'=>$m,'rows'=>$rows,'next'=>(string)($r['offset']??'')]);
}
/* ---------- Director clock-out check: every attendance ratio box and sweep initial filled in (added 11/25/26) ----------
   att_check  -> per room, the boxes still empty on today's official Attendance Roster (Room Day Mgmt + transition sweep initials)
   att_initial -> the director's initials go into every empty box (Mgmt is director-only, same as the Rooms board) */
if ($op==='att_check' || $op==='att_initial'){
  $school=trim($_POST['school'] ?? ''); if(!in_array($school,['Sanford','DeLand 2'],true)) out(['ok'=>false,'error'=>'bad_school'],400);
  $d=(string)($_POST['date'] ?? ''); $now=(string)($_POST['now'] ?? '');
  if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$d) || !preg_match('/^\d{2}:\d{2}$/',$now)) out(['ok'=>false,'error'=>'bad_date'],400);
  $sq=str_replace("'","\\'",$school);
  $ls=function($table,$formula,$pages) { $o=[]; $off=''; for($i=0;$i<$pages;$i++){ $q='pageSize=100&filterByFormula='.rawurlencode($formula).($off!==''?'&offset='.rawurlencode($off):''); $r=at('GET',rawurlencode($table).'?'.$q); if(isset($r['error'])) return null; foreach(($r['records']??[]) as $x) $o[]=$x; $off=(string)($r['offset']??''); if($off==='') break; } return $o; };
  $pj=function($s,$def){ $v=json_decode((string)$s,true); return is_array($v)?$v:$def; };
  $R=$ls('Rooms',"AND({School}='$sq',{Active})",1); $K=$ls('Room Children',"AND({School}='$sq',{Status}='Active')",4);
  $A=$ls('Room Attendance',"AND({School}='$sq',IS_SAME({Date},'$d','day'))",4); $D=$ls('Room Day',"AND({School}='$sq',IS_SAME({Date},'$d','day'))",1);
  if($R===null||$K===null||$A===null||$D===null) out(['ok'=>false,'error'=>'airtable'],502);
  $home=[]; foreach($K as $x){ $n=mb_strtolower(trim((string)($x['fields']['Child']??''))); if($n!=='') $home[$n]=(string)($x['fields']['Room']??''); }
  $att=[]; foreach($A as $x){ $f=$x['fields']; $n=mb_strtolower(trim((string)($f['Child']??''))); if($n===''||isset($att[$n])) continue;
    $rm=(string)($f['Current Room']??''); if($rm==='') $rm=(string)($home[$n]??''); $att[$n]=['room'=>$rm,'a'=>substr((string)($f['Arrival']??''),0,5),'d'=>substr((string)($f['Departure']??''),0,5)]; }
  $days=[]; foreach($D as $x){ $rm=(string)($x['fields']['Room']??''); if($rm!=='' && !isset($days[$rm])) $days[$rm]=$x; }
  $rooms=[]; foreach($R as $x){ $rm=(string)($x['fields']['Room']??''); if($rm!=='') $rooms[$rm]=1; } foreach($days as $rm=>$x) $rooms[$rm]=1;
  $SL=['06:30','07:30','08:30','09:30','10:30','11:30','12:30','13:30','14:30','15:30','16:30','17:30','18:30'];
  $LB=['6:30a','7:30a','8:30a','9:30a','10:30a','11:30a','12:30p','1:30p','2:30p','3:30p','4:30p','5:30p','6:30p'];
  $scan=function($rm) use ($SL,$LB,$att,$days,$now,$pj){
    $f=$days[$rm]['fields']??[]; $staff=$pj($f['Staff']??'',[]); $mg=$pj($f['Mgmt']??'',[]); $tr=$pj($f['Transitions']??'',[]); $miss=[];
    foreach($SL as $i=>$s){ if($s>$now) break; $k=0; foreach($att as $a){ if($a['room']===$rm && $a['a']!=='' && $a['a']<=$s && ($a['d']==='' || $s<$a['d'])) $k++; }
      $st=0; foreach($staff as $bl){ foreach((array)$bl as $b){ if(is_array($b) && !empty($b['in']) && $b['in']<=$s && (empty($b['out']) || $s<$b['out'])) $st++; } }
      if(($k>0||$st>0) && trim((string)($mg[$s]??''))==='') $miss[]=['t'=>'ratio','s'=>$s,'label'=>$LB[$i].' ratio check ('.$k.' children : '.$st.' staff)']; }
    foreach($tr as $j=>$t){ if(!is_array($t)) continue; $dest=trim((string)($t['dest']??'')); $nm='Transition #'.($j+1).($dest!==''?' ('.$dest.')':'');
      if(trim((string)($t['outBy']??''))==='') $miss[]=['t'=>'tout','i'=>$j,'label'=>$nm.': OUT sweep count initial'];
      if(!empty($t['in']) && trim((string)($t['inBy']??''))==='') $miss[]=['t'=>'tin','i'=>$j,'label'=>$nm.': IN sweep count initial']; }
    return $miss; };
  if ($op==='att_check'){ $o=[]; foreach(array_keys($rooms) as $rm){ $m=$scan($rm); $o[]=['room'=>$rm,'missing'=>array_map(function($x){return $x['label'];},$m)]; } out(['ok'=>true,'rooms'=>$o]); }
  $ini=strtoupper(preg_replace('/[^A-Za-z]/','',(string)($_POST['init'] ?? ''))); if(strlen($ini)<2||strlen($ini)>4) out(['ok'=>false,'error'=>'initials'],400);
  $done=0;
  foreach(array_keys($rooms) as $rm){ $m=$scan($rm); if(!$m) continue;
    $f=$days[$rm]['fields']??[]; $mg=$pj($f['Mgmt']??'',[]); $tr=$pj($f['Transitions']??'',[]);
    foreach($m as $x){ if($x['t']==='ratio') $mg[$x['s']]=$ini; elseif($x['t']==='tout') $tr[$x['i']]['outBy']=$ini; else $tr[$x['i']]['inBy']=$ini; $done++; }
    $fl=['Mgmt'=>json_encode((object)$mg),'Transitions'=>json_encode(array_values($tr))];
    if(isset($days[$rm]['id'])) $r=at('PATCH',rawurlencode('Room Day').'/'.$days[$rm]['id'],['fields'=>$fl]);
    else { $fl+=['Key'=>$school.'|'.$rm.'|'.$d,'Room'=>$rm,'Date'=>$d,'School'=>$school,'Staff'=>'{}','Counts'=>'[]']; $r=at('POST',rawurlencode('Room Day'),['fields'=>$fl,'typecast'=>true]); }
    if(isset($r['error'])) out(['ok'=>false,'error'=>'write_failed','room'=>$rm],502); }
  out(['ok'=>true,'done'=>$done]);
}
if (!preg_match('/^(sanford|deland)__(\d{4}-\d{2})__([A-Za-z0-9_\-]{1,60})__(\d{2})$/',$id,$m)) out(['ok'=>false,'error'=>'bad_id'],400);
$q='filterByFormula='.rawurlencode("{Entry ID}='".$id."'").'&maxRecords=1&fields%5B%5D=Entry%20ID';
$f=at('GET',TBL.'?'.$q);
if (isset($f['error'])) out(['ok'=>false,'error'=>'lookup_failed'],502);
$rec=$f['records'][0]['id'] ?? null;
if ($op==='delete'){
  if ($rec){ $r=at('DELETE',TBL.'/'.$rec); if (isset($r['error'])) out(['ok'=>false,'error'=>'delete_failed'],502); }
  out(['ok'=>true]);
}
if ($op!=='upsert') out(['ok'=>false,'error'=>'bad_op'],400);
$d=json_decode($_POST['data'] ?? '',true); if (!is_array($d)) out(['ok'=>false,'error'=>'bad_data'],400);
$s=function($k) use ($d){ return isset($d[$k]) ? mb_substr((string)$d[$k],0,20000) : ''; };
$fields=[
 'Entry ID'=>$id,
 'School'=>($m[1]==='sanford'?'Sanford':'DeLand 2'),
 'Month'=>$m[2],
 'Child'=>$s('child'),
 'Sign In Time'=>$s('inT'),
 'Sign Out Time'=>$s('outT'),
 'Note'=>$s('note'),
 'Note Signature'=>$s('noteS'),
 'Sign In Signature'=>$s('inS'),
 'Sign Out Signature'=>$s('outS'),
 'Excuse Form'=>$s('exJ'),
 'Updated'=>$s('updated'),
];
$date=$m[2].'-'.$m[4]; if (preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) $fields['Date']=$date;
$r = $rec ? at('PATCH',TBL.'/'.$rec,['fields'=>$fields]) : at('POST',TBL,['fields'=>$fields]);
if (isset($r['error'])) out(['ok'=>false,'error'=>'write_failed','detail'=>is_array($r['error'])?($r['error']['type']??''):$r['error']],502);
out(['ok'=>true]);
