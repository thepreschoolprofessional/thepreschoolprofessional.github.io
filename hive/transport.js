/* 🚌 Transportation Log — self-injecting add-on for Bear’s Den teacher & director portals (built 10/6/26).
Same pattern as buzz.js: loads after the page's inline script and reuses api()/esc()/show().
One shared tab on BOTH portals. Data lives in Airtable "Transportation Trips" + "Transportation Riders".
Flow per trip: Start (departure location + time) → riders IN → Arrive (arrival time) → riders OUT →
Driver signs (name + DATE only) → 2nd staff confirms the visual sweep + signs (name + DATE only) → Complete.
Rules from Mrs. Bear: signatures carry the date only (no timestamps); 12/1/26: finger-drawn signature pad required for driver + 2nd staff; 12/2/26: staff sign with their own Bear Line PIN and a saved signature (transport-sig-api.php); departure location is always Kid City.
Week-at-a-glance grid, any past day can be opened and back-filled.
v2 (10/7/26): AM run = Kid City → school; PM run = school → Kid City (departure/arrival swap). Signatures print with DATE only on the paper log.
v3 (10/7/26): time fields start BLANK with a ⏱ Now button — tap Now when it's happening live, or type the real time when catching up late. Nothing is auto-stamped.
v4 (10/7/26): director portal — school now comes from api whoami (the page's SCHOOL isn't on window), fixes the 'pick your school' dead-end.
v5 (10/7/26): 'Select all' buttons for riders IN (whole roster) and riders OUT (everyone who boarded), plus Clear.
v6 (10/7/26): director-only '📄 Inspection packet' card on the Facility Checklists tab — one tap files a Packet Requests row; Charles builds the week-to-date packet at the next pickup (9 AM · Wed 2:45 PM · other weekdays 3:45 PM) and posts the Drive link back here.
v7 (10/7/26): card wording updated to those pickup times. */
(function(){
var path = location.pathname.toLowerCase();
var isDir = path.indexOf('director.html') > -1;
var isTeach = path.indexOf('teacher.html') > -1;
if(!isDir && !isTeach) return;
var esc = window.esc || function(s){return (s==null?'':(''+s)).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});};

var css = ''
+ '.tr-top{display:flex;gap:8px;flex-wrap:wrap;align-items:center;justify-content:space-between;margin:4px 0 10px;}'
+ '.tr-wk{display:flex;align-items:center;gap:8px;font-weight:900;color:#7a6a5c;}'
+ '.tr-wk button{border:none;background:#fff;border-radius:10px;padding:6px 12px;font-weight:900;cursor:pointer;box-shadow:0 3px 10px rgba(74,58,48,.10);color:#7a6a5c;}'
+ '.tr-sel{padding:7px 10px;border-radius:10px;border:1px solid #f0e2d4;font-weight:700;color:#7a6a5c;background:#fff;}'
+ '.tr-wrap{background:#fff;border-radius:16px;padding:8px;box-shadow:0 6px 18px rgba(74,58,48,.10);overflow-x:auto;margin-bottom:12px;}'
+ '.tr-wrap table{border-collapse:collapse;width:100%;min-width:560px;}'
+ '.tr-wrap th,.tr-wrap td{padding:7px 4px;text-align:center;font-size:.78rem;}'
+ '.tr-wrap th.nm,.tr-wrap td.nm{text-align:left;font-weight:800;white-space:nowrap;padding-left:8px;min-width:150px;}'
+ '.tr-wrap thead th{color:#9b8576;font-size:.68rem;font-weight:800;border-bottom:2px solid #f0e2d4;line-height:1.15;}'
+ '.tr-wrap tbody tr{border-bottom:1px solid #f6ece0;}'
+ '.tr-cell{display:inline-block;min-width:52px;padding:6px 6px;border-radius:10px;font-weight:900;font-size:.72rem;cursor:pointer;color:#fff;}'
+ '.tr-none{background:#f2ece3;color:#b9ab9a;} .tr-started{background:#ffb13d;} .tr-arrived{background:#ff9b4a;} .tr-await{background:#9b6bff;} .tr-done{background:#46c97f;} .tr-today{outline:2px dashed #ffb13d;outline-offset:2px;}'
+ '.tr-legend{font-size:.72rem;color:#9b8576;margin:0 0 10px;} .tr-legend span{display:inline-block;width:12px;height:12px;border-radius:4px;vertical-align:middle;margin:0 4px 0 10px;}'
+ '.tr-card{background:#fff;border-radius:18px;padding:14px 16px;box-shadow:0 6px 18px rgba(74,58,48,.10);margin-bottom:12px;}'
+ '.tr-h{font-weight:900;font-size:1.05rem;margin-bottom:6px;color:#4a3a30;} .tr-sub{font-size:.8rem;color:#9b8576;margin-bottom:10px;}'
+ '.tr-row{display:flex;gap:8px;flex-wrap:wrap;margin:6px 0;} .tr-row>div{flex:1;min-width:140px;}'
+ '.tr-lbl{display:block;font-size:.7rem;font-weight:800;color:#9b8576;margin-bottom:3px;}'
+ '.tr-inp{width:100%;box-sizing:border-box;padding:9px 10px;border-radius:10px;border:1px solid #f0e2d4;font-weight:700;color:#4a3a30;background:#fff;font-size:.9rem;}'
+ '.tr-btn{border:none;border-radius:12px;padding:11px 16px;font-weight:900;cursor:pointer;color:#fff;background:linear-gradient(90deg,#ffb13d,#ff6b6b);box-shadow:0 4px 12px rgba(255,107,107,.25);font-size:.9rem;}'
+ '.tr-btn.sec{background:#fff;color:#7a6a5c;box-shadow:0 3px 10px rgba(74,58,48,.10);} .tr-btn.grn{background:linear-gradient(90deg,#46c97f,#2fc4b2);} .tr-btn.pur{background:linear-gradient(90deg,#c95ab0,#9b6bff);}'
+ '.tr-btn:disabled{opacity:.45;cursor:default;}'
+ '.tr-time{display:flex;gap:6px;} .tr-time input{flex:1;} .tr-now{border:none;border-radius:10px;padding:0 12px;font-weight:900;cursor:pointer;background:#ffb13d;color:#fff;white-space:nowrap;}'
+ '.tr-hint{font-size:.7rem;color:#9b8576;margin-top:3px;}'
+ '.tr-bulk{display:flex;gap:8px;flex-wrap:wrap;margin:2px 0 6px;} .tr-bulk .tr-btn{padding:8px 14px;font-size:.8rem;}'
+ '.pk-card{background:#fff;border-radius:18px;padding:14px 16px;box-shadow:0 6px 18px rgba(74,58,48,.10);margin:0 0 14px;border-left:8px solid #9b6bff;} .pk-h{font-weight:900;font-size:1rem;color:#4a3a30;margin-bottom:4px;} .pk-sub{font-size:.8rem;color:#9b8576;margin-bottom:10px;} .pk-row{display:flex;gap:8px;flex-wrap:wrap;align-items:center;} .pk-list{margin-top:10px;font-size:.8rem;} .pk-item{padding:6px 0;border-top:1px solid #f6ece0;} .pk-st{display:inline-block;padding:2px 8px;border-radius:8px;font-weight:900;font-size:.7rem;color:#fff;margin-right:6px;} .pk-Requested{background:#ffb13d;} .pk-Building{background:#ff9b4a;} .pk-Done{background:#46c97f;} .pk-Failed{background:#ff6b6b;}'
+ '.tr-step{display:flex;align-items:center;gap:8px;font-weight:900;color:#7a6a5c;margin:14px 0 6px;font-size:.85rem;} .tr-step b{display:inline-block;width:22px;height:22px;border-radius:50%;background:#ffb13d;color:#fff;text-align:center;line-height:22px;font-size:.72rem;} .tr-step.ok b{background:#46c97f;}'
+ '.tr-riders{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;margin:6px 0;}'
+ '.tr-rider{display:flex;align-items:center;justify-content:space-between;background:#fbf7f2;border-radius:12px;padding:8px 10px;font-weight:800;font-size:.85rem;color:#4a3a30;}'
+ '.tr-tog{border:none;border-radius:10px;padding:6px 10px;font-weight:900;cursor:pointer;font-size:.72rem;background:#e7ddd0;color:#9b8576;min-width:44px;} .tr-tog.on{background:#46c97f;color:#fff;}'
+ '.tr-sig{background:#fbf7f2;border-radius:12px;padding:10px 12px;margin-top:6px;} .tr-sigok{color:#2a9d5c;font-weight:900;} .tr-pad{display:block;width:100%;max-width:420px;height:130px;background:#fff;border:2px dashed #d9c6b2;border-radius:12px;touch-action:none;margin-top:6px;} .tr-sigimg{display:block;max-width:260px;height:70px;object-fit:contain;background:#fff;border-radius:8px;margin-top:4px;} .tr-padbar{display:flex;gap:8px;align-items:center;margin-top:4px;font-size:.75rem;color:#9b8576;font-weight:700;}'
+ '.tr-toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:#4a3a30;color:#fff;padding:10px 18px;border-radius:14px;font-weight:800;z-index:9999;box-shadow:0 8px 24px rgba(0,0,0,.25);}'
+ '.tr-back{cursor:pointer;font-weight:900;color:#9b6bff;margin-bottom:8px;display:inline-block;}'
+ '.tr-warn{background:#fff3e0;border-radius:12px;padding:8px 12px;font-size:.8rem;color:#8a5a1a;font-weight:700;margin:8px 0;}';
var st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);

var DAYS = ['Mon','Tue','Wed','Thu','Fri'];
var RUNS = ['AM','PM'];
var TRIPS = 'Transportation Trips', RIDERS = 'Transportation Riders';

function ymd(d){var m=d.getMonth()+1,dd=d.getDate();return d.getFullYear()+'-'+(m<10?'0'+m:m)+'-'+(dd<10?'0'+dd:dd);}
function today(){ return ymd(new Date()); }
function mondayOf(d){ var x=new Date(d.getTime()); var wd=(x.getDay()+6)%7; x.setDate(x.getDate()-wd); x.setHours(0,0,0,0); return x; }
function addDays(d,n){ var x=new Date(d.getTime()); x.setDate(x.getDate()+n); return x; }
function md(d){ return (d.getMonth()+1)+'/'+d.getDate(); }
function nowHM(){ var d=new Date(); var h=d.getHours(), m=d.getMinutes(); var ap=h>=12?'PM':'AM'; h=h%12; if(h===0)h=12; return h+':'+(m<10?'0'+m:m)+' '+ap; }
function sel(v){ return v && v.name ? v.name : (v||''); }
function toast(msg){ var t=document.createElement('div'); t.className='tr-toast'; t.textContent=msg; document.body.appendChild(t); setTimeout(function(){ t.remove(); }, 2600); }
function lines(s){ return (s||'').split('\n').map(function(x){return x.trim();}).filter(Boolean); }
function statusClass(f){ if(!f) return 'tr-none'; var s=sel(f.Status); if(s==='Complete') return 'tr-done'; if(s==='Awaiting 2nd Signature') return 'tr-await'; if(s==='Arrived') return 'tr-arrived'; return 'tr-started'; }
function statusShort(f){ if(!f) return '—'; var s=sel(f.Status); return s==='Complete'?'✓':(s==='Awaiting 2nd Signature'?'2nd?':(s==='Arrived'?'Arr':'Go')); }

// ---------- state ----------
var weekMon = mondayOf(new Date());
var school = null;           // 'Sanford' | 'DeLand 2'
var roleName = isDir ? 'director' : 'teacher';
var riders = [];             // {id, f}
var trips = [];              // {id, f} for the visible week
var dests = [];              // distinct destinations for this school
var open = null;             // {date, dest, run, rec}

function kidCity(){ return 'Kid City USA '+(school||''); }
function fromLoc(dest,run){ return run==='PM' ? dest : kidCity(); }
function toLoc(dest,run){ return run==='PM' ? kidCity() : dest; }
var dirSchool = null;
function mySchool(){
if(isDir){ var g=null; try{ g = (typeof SCHOOL!=='undefined' && SCHOOL) ? SCHOOL : (window.SCHOOL||null); }catch(e){} return g || dirSchool || null; }
if(window.HIVE_SCHOOL) return window.HIVE_SCHOOL; /* 2026-11-18: a school PIN locks the school */
return localStorage.getItem('hiveSchool') || null;
}
function lockTeachSchool(){ var s=document.getElementById('trSchool'); if(!s || !window.HIVE_SCHOOL) return; s.value=window.HIVE_SCHOOL; s.disabled=true; s.title='Set by your PIN'; }
async function ensureDirSchool(){
if(!isDir || mySchool()) return;
try{ var w=await api({action:'whoami'}); if(w && w.school) dirSchool=w.school; }catch(e){}
}
function myName(){ return localStorage.getItem('hiveName') || ''; }

// ---------- data ----------
async function loadRiders(){
var d=await api({action:'list', table:RIDERS, maxRecords:200, sortField:'Child'});
riders=((d&&d.records)||[]).map(function(r){return {id:r.id,f:r.fields};}).filter(function(r){ var s=sel(r.f.School); return r.f.Active!==false && (s===school||s==='Both'); });
var seen={}; dests=[]; riders.forEach(function(r){ var dn=sel(r.f.Destination); if(dn&&!seen[dn]){seen[dn]=1;dests.push(dn);} }); dests.sort();
}
async function loadTrips(){
var a=ymd(weekMon), b=ymd(addDays(weekMon,4));
var formula="AND(IS_AFTER({Date},DATEADD('"+a+"',-1,'days')),IS_BEFORE({Date},DATEADD('"+b+"',1,'days')),{School}='"+school+"')";
var d=await api({action:'list', table:TRIPS, maxRecords:200, filterByFormula:formula, sortField:'Date'});
trips=((d&&d.records)||[]).map(function(r){return {id:r.id,f:r.fields};});
}
function findTrip(date,dest,run){ for(var i=0;i<trips.length;i++){ var f=trips[i].f; if(sel(f.Date)===date && sel(f.Destination)===dest && sel(f.Run)===run) return trips[i]; } return null; }
function ridersFor(dest,run){ return riders.filter(function(r){ return sel(r.f.Destination)===dest && (run==='AM'?r.f.AM===true:r.f.PM===true); }).map(function(r){return sel(r.f.Child);}); }

// ---------- render: week grid ----------
function renderGrid(){
var area=document.getElementById('trArea'); if(!area) return;
if(!school){ area.innerHTML='<div class="tr-warn">'+(isDir?'Couldn\'t read your school from your PIN — refresh the page and try again.':'Pick your school above to see the bus log.')+'</div>'; return; }
var t=today();
var html='<div class="tr-top"><div class="tr-wk"><button id="trPrev">‹</button><span>Week of '+md(weekMon)+' – '+md(addDays(weekMon,4))+'</span><button id="trNext">›</button><button id="trNow" class="sec" style="font-size:.75rem">This week</button></div>'
+ '<button class="tr-btn" id="trNew" style="font-size:.8rem">+ Start a trip</button></div>';
html+='<div class="tr-legend">Tap any box to open that trip (past days too).<span class="tr-done"></span>Complete<span class="tr-await"></span>Needs 2nd signature<span class="tr-arrived"></span>Arrived<span class="tr-started"></span>On the road<span class="tr-none"></span>Not logged</div>';
if(!dests.length){ html+='<div class="tr-warn">No riders set up for '+esc(school)+' yet — ask Mrs. Bear to add the rider list.</div>'; }
else{
html+='<div class="tr-wrap"><table><thead><tr><th class="nm">School → Run</th>'+DAYS.map(function(dn,i){ var d=addDays(weekMon,i); return '<th>'+dn+'<br><span style="font-weight:600">'+md(d)+'</span></th>'; }).join('')+'</tr></thead><tbody>';
dests.forEach(function(dest){ RUNS.forEach(function(run){
html+='<tr><td class="nm">'+esc(dest.replace(' Elementary',''))+' <span style="color:#9b8576;font-weight:700">· '+run+'</span></td>';
DAYS.forEach(function(dn,i){ var date=ymd(addDays(weekMon,i)); var tr=findTrip(date,dest,run); var cls=statusClass(tr&&tr.f)+(date===t?' tr-today':'');
html+='<td><span class="tr-cell '+cls+'" data-date="'+date+'" data-dest="'+esc(dest)+'" data-run="'+run+'">'+statusShort(tr&&tr.f)+'</span></td>'; });
html+='</tr>'; }); });
html+='</tbody></table></div>';
}
area.innerHTML=html;
document.getElementById('trPrev').onclick=function(){ weekMon=addDays(weekMon,-7); refresh(); };
document.getElementById('trNext').onclick=function(){ weekMon=addDays(weekMon,7); refresh(); };
document.getElementById('trNow').onclick=function(){ weekMon=mondayOf(new Date()); refresh(); };
document.getElementById('trNew').onclick=function(){ var d=new Date(); var run=d.getHours()<12?'AM':'PM'; var dest=dests[0]; if(!dest){toast('No riders set up yet'); return;} openTrip(today(),dest,run); };
area.querySelectorAll('.tr-cell').forEach(function(el){ el.onclick=function(){ openTrip(el.getAttribute('data-date'),el.getAttribute('data-dest'),el.getAttribute('data-run')); }; });
}

// ---------- render: one trip ----------
function openTrip(date,dest,run){ open={date:date,dest:dest,run:run,rec:findTrip(date,dest,run)}; renderTrip(); }
function closeTrip(){ open=null; SIGNER={}; refresh(); }


function padHtml(id){ return '<div class="tr-lbl" style="margin-top:8px">Sign with your finger</div><canvas class="tr-pad" id="'+id+'" width="840" height="260"></canvas><div class="tr-padbar"><button class="tr-btn sec" type="button" data-clear="'+id+'" style="padding:5px 12px;font-size:.75rem">Clear</button><span>Required: draw your signature in the box.</span></div>'; }
function sigImg(d){ return d&&String(d).indexOf('data:image/png;base64,')===0 ? '<img class="tr-sigimg" alt="signature" src="'+d+'">' : ''; }
var PADS={};
function initPad(id){ var c=document.getElementById(id); if(!c) return; var ctx=c.getContext('2d'); ctx.lineWidth=5; ctx.lineCap='round'; ctx.lineJoin='round'; ctx.strokeStyle='#1a1a1a'; var st={drawn:false,down:false};
 PADS[id]=st;
 function pt(e){ var r=c.getBoundingClientRect(); return {x:(e.clientX-r.left)*c.width/r.width, y:(e.clientY-r.top)*c.height/r.height}; }
 c.addEventListener('pointerdown',function(e){ e.preventDefault(); st.down=true; try{c.setPointerCapture(e.pointerId);}catch(x){} var p=pt(e); ctx.beginPath(); ctx.moveTo(p.x,p.y); ctx.lineTo(p.x+0.1,p.y+0.1); ctx.stroke(); });
 c.addEventListener('pointermove',function(e){ if(!st.down) return; e.preventDefault(); var p=pt(e); ctx.lineTo(p.x,p.y); ctx.stroke(); st.drawn=true; });
 var up=function(){ st.down=false; }; c.addEventListener('pointerup',up); c.addEventListener('pointercancel',up); c.addEventListener('pointerleave',up);
 var b=document.querySelector('[data-clear="'+id+'"]'); if(b) b.onclick=function(){ ctx.clearRect(0,0,c.width,c.height); st.drawn=false; };
}
function padData(id){ var c=document.getElementById(id); var st=PADS[id]; if(!c||!st||!st.drawn) return '';
 var t=document.createElement('canvas'); t.width=420; t.height=130; var x=t.getContext('2d'); x.fillStyle='#fff'; x.fillRect(0,0,420,130); x.drawImage(c,0,0,420,130); return t.toDataURL('image/png'); }
// ---------- Saved staff signatures (12/2/26) ----------
// Like the parent sign-in on the Bear Line: staff type their OWN Bear Line staff PIN, their name fills in from Bear Line,
// and they tap "Use my saved signature". First time: draw once and it is saved for next time (transport-sig-api.php, kept in the private vault).
var SIGNER={};  // k ('drv'|'sec') -> {trip, bpin, name, saved, draw, manual}
var SG={drv:{who:'Driver',btn:'Sign as driver',cls:'',name:'Driver Name',date:'Driver Date',sig:'Driver Signature',pad:'trDrvPad'},
        sec:{who:'2nd staff',btn:'Sign as 2nd staff',cls:' pur',name:'Second Staff Name',date:'Second Staff Date',sig:'Second Staff Signature',pad:'trSecPad'}};
function signerState(k){ var st=SIGNER[k]; var id=open&&open.rec?open.rec.id:''; return (st&&st.trip===id)?st:null; }
async function sigApi(payload){
  var r=await fetch('transport-sig-api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(Object.assign({pin:(typeof PIN!=='undefined'?PIN:''),school:school},payload))});
  var j={}; try{ j=await r.json(); }catch(e){ j={error:'bearline_down'}; } return j;
}
function signerHtml(k,date){
  var g=SG[k], st=signerState(k), h='';
  var dateBox='<div><span class="tr-lbl">Date</span><input class="tr-inp" id="trDate_'+k+'" type="date" value="'+date+'"></div>';
  if(!st){
    return '<div class="tr-row"><div><span class="tr-lbl">'+g.who+': type your Bear Line staff PIN</span><input class="tr-inp" id="trPin_'+k+'" type="password" inputmode="numeric" pattern="[0-9]*" maxlength="4" autocomplete="off" placeholder="the 4 digits you clock in with"></div><div style="flex:0;align-self:flex-end"><button class="tr-btn'+g.cls+'" id="trPinGo_'+k+'">OK</button></div></div><div class="tr-hint" id="trPinMsg_'+k+'">Your name and saved signature fill in by themselves.</div>';
  }
  if(st.manual){
    return '<div class="tr-warn">Bear Line isn\'t answering right now, so sign by name this one time.</div><div class="tr-row"><div><span class="tr-lbl">'+g.who+' name</span><input class="tr-inp" id="trName_'+k+'" value=""></div>'+dateBox+'<div style="flex:0;align-self:flex-end"><button class="tr-btn'+g.cls+'" id="trSign_'+k+'">'+g.btn+'</button></div></div>'+padHtml(g.pad);
  }
  h+='<div class="tr-sigok">Hi, '+esc(st.name)+'! <a href="#" id="trNotMe_'+k+'" style="font-size:.75rem;color:#9b8576;font-weight:700;margin-left:6px">Not you?</a></div>';
  h+='<div class="tr-row">'+dateBox+'</div>';
  if(st.saved && !st.draw){
    h+='<div class="tr-lbl" style="margin-top:8px">Your saved signature</div>'+sigImg(st.saved);
    h+='<div class="tr-row" style="margin-top:8px"><div style="flex:0"><button class="tr-btn'+g.cls+'" id="trUseSaved_'+k+'">✓ Use my saved signature</button></div><div style="flex:0;align-self:center"><a href="#" id="trDrawNew_'+k+'" style="font-size:.8rem;color:#9b8576;font-weight:700">Draw a new one</a></div></div>';
  } else {
    h+=padHtml(g.pad)+'<div class="tr-hint">'+(st.saved?'Your new signature replaces the saved one.':'First time? Sign once. It is saved for next time.')+'</div>';
    h+='<button class="tr-btn'+g.cls+'" id="trSign_'+k+'" style="margin-top:6px">'+g.btn+'</button>';
  }
  return h;
}
function samePerson(a,b){ var t=function(n){ return String(n||'').toLowerCase().replace(/\b(ms|mrs|miss|mr|dr)\b\.?/g,' ').replace(/[^a-z ]/g,' ').trim().split(/\s+/).filter(Boolean); }; var x=t(a), y=t(b); return !!(x.length&&y.length&&x[0]===y[0]); }
function wireSigner(k){
  var g=SG[k], f=open.rec.f, el=function(id){ return document.getElementById(id); };
  var go=el('trPinGo_'+k), pinBox=el('trPin_'+k);
  if(go){
    var check=async function(){
      var bp=(pinBox.value||'').replace(/\D/g,''); var msg=el('trPinMsg_'+k);
      if(bp.length!==4){ toast('Type your 4-digit staff PIN'); return; }
      go.disabled=true; if(msg) msg.textContent='Checking with Bear Line…';
      var j=await sigApi({action:'sig_get', bpin:bp}); go.disabled=false;
      if(j&&j.ok){ SIGNER[k]={trip:open.rec.id, bpin:bp, name:j.name, saved:j.sig||'', draw:!j.sig}; renderTrip(); return; }
      if(j&&j.error==='bearline_down'){ SIGNER[k]={trip:open.rec.id, manual:true}; renderTrip(); return; }
      pinBox.value=''; if(msg) msg.textContent=(j&&j.error)||'That PIN didn\'t work. Try again.';
    };
    go.onclick=check; pinBox.onkeydown=function(e){ if(e.key==='Enter') check(); };
    return;
  }
  var nm=el('trNotMe_'+k); if(nm) nm.onclick=function(e){ e.preventDefault(); delete SIGNER[k]; renderTrip(); };
  var dn=el('trDrawNew_'+k); if(dn) dn.onclick=function(e){ e.preventDefault(); SIGNER[k].draw=true; renderTrip(); };
  var finish=function(name,sig){
    var d=val('trDate_'+k); if(!name||!d){ toast('Name and date, please'); return; }
    var other=k==='drv'?f['Second Staff Name']:f['Driver Name'];
    if(other && samePerson(name,other)){ toast('The driver and the 2nd staff must be two different people'); return; }
    var x={}; x[g.name]=name; x[g.date]=d; x[g.sig]=sig;
    if(k==='drv'){ x['Sweep Confirmed']=true; x['Status']=nextStatus(f,{drv:1}); } else x['Status']=nextStatus(f,{sec:1});
    delete SIGNER[k]; saveFields(x, 'Signed as '+g.who.toLowerCase());
  };
  var us=el('trUseSaved_'+k); if(us) us.onclick=function(){ var st=SIGNER[k]; finish(st.name, st.saved); };
  var sb=el('trSign_'+k); if(sb) sb.onclick=async function(){
    var st=SIGNER[k]; var sg=padData(g.pad); if(!sg){ toast('Please sign in the box with your finger'); return; }
    if(st.manual){ finish(val('trName_'+k), sg); return; }
    sb.disabled=true; var r=await sigApi({action:'sig_save', bpin:st.bpin, sig:sg}); sb.disabled=false;
    if(!(r&&r.ok)) toast('Signed, but your signature could not be saved for next time.');
    finish(st.name, sg);
  };
}
function renderTrip(){
var area=document.getElementById('trArea'); var o=open; var f=o.rec?o.rec.f:null; var t=today();
var isPast=o.date<t, isToday=o.date===t;
var dd=new Date(o.date+'T00:00:00'); var nice=DAYS[(dd.getDay()+6)%7]+' '+md(dd);
var status=f?sel(f.Status):'';
var roster=ridersFor(o.dest,o.run); var inL=f?lines(f['Riders In']):[]; var outL=f?lines(f['Riders Out']):[];
// riders already marked but not on the roster (one-offs) still show
inL.concat(outL).forEach(function(n){ if(roster.indexOf(n)<0) roster.push(n); });
var html='<span class="tr-back" id="trBack">‹ Back to the week</span>';
html+='<div class="tr-card"><div class="tr-h">🚌 '+esc(o.dest)+' · '+o.run+' run · '+nice+'</div><div class="tr-sub">'+esc(fromLoc(o.dest,o.run))+' → '+esc(toLoc(o.dest,o.run))+(isPast?' · <b style="color:#c97a1a">Back-filling a past day — enter the times as they happened.</b>':'')+'</div>';

// STEP 1 — Depart
var s1ok=!!f;
html+='<div class="tr-step'+(s1ok?' ok':'')+'"><b>1</b> Depart</div>';
if(!f){
html+='<div class="tr-row"><div><span class="tr-lbl">Departure location</span><input class="tr-inp" id="trDepLoc" value="'+esc(fromLoc(o.dest,o.run))+'"></div><div><span class="tr-lbl">Departure time</span><div class="tr-time"><input class="tr-inp" id="trDepTime" value="" placeholder="type time, e.g. 7:05 AM"><button type="button" class="tr-now" data-for="trDepTime">⏱ Now</button></div><div class="tr-hint">Tap Now if you\'re leaving right now. Catching up later? Type the real time.</div></div><div><span class="tr-lbl">Destination</span><select class="tr-inp" id="trDest">'+dests.map(function(x){return '<option'+(x===o.dest?' selected':'')+'>'+esc(x)+'</option>';}).join('')+'</select></div><div><span class="tr-lbl">Run</span><select class="tr-inp" id="trRun"><option'+(o.run==='AM'?' selected':'')+'>AM</option><option'+(o.run==='PM'?' selected':'')+'>PM</option></select></div></div>';
html+='<button class="tr-btn" id="trStart">Start trip →</button>';
} else {
html+='<div class="tr-row"><div><span class="tr-lbl">Departure location</span><input class="tr-inp" id="trDepLoc" value="'+esc(f['Departure Location']||'')+'"></div><div><span class="tr-lbl">Departure time</span><div class="tr-time"><input class="tr-inp" id="trDepTime" value="'+esc(f['Departure Time']||'')+'" placeholder="type time, e.g. 7:05 AM"><button type="button" class="tr-now" data-for="trDepTime">⏱ Now</button></div></div></div>';
}

if(f){
// STEP 2 — Riders IN
html+='<div class="tr-step'+(inL.length?' ok':'')+'"><b>2</b> Riders on the bus (tap IN as each child boards)</div><div class="tr-bulk"><button class="tr-btn grn" id="trAllIn">✓ Select all IN ('+roster.length+')</button><button class="tr-btn sec" id="trClearIn">Clear</button></div><div class="tr-riders">'+roster.map(function(n){ var on=inL.indexOf(n)>-1; return '<div class="tr-rider"><span>'+esc(n)+'</span><button class="tr-tog'+(on?' on':'')+'" data-k="in" data-n="'+esc(n)+'">'+(on?'IN ✓':'IN')+'</button></div>'; }).join('')+'</div>';
html+='<div class="tr-row"><div><input class="tr-inp" id="trExtra" placeholder="Add a rider not on the list (First L.)"></div><div style="flex:0"><button class="tr-btn sec" id="trAddExtra">Add</button></div></div>';
// STEP 3 — Arrive
var arrived=!!(f['Arrival Time']);
html+='<div class="tr-step'+(arrived?' ok':'')+'"><b>3</b> Arrive at '+esc(toLoc(o.dest,o.run))+'</div>';
html+='<div class="tr-row"><div><span class="tr-lbl">Arrival time</span><div class="tr-time"><input class="tr-inp" id="trArrTime" value="'+esc(f['Arrival Time']||'')+'" placeholder="type time, e.g. 7:35 AM"><button type="button" class="tr-now" data-for="trArrTime">⏱ Now</button></div><div class="tr-hint">Tap Now on arrival, or type the real arrival time if you\'re logging this later.</div></div><div style="flex:0;align-self:flex-end"><button class="tr-btn grn" id="trArrive">'+(arrived?'Update arrival':'Save arrival')+'</button></div></div>';
// STEP 4 — Riders OUT
html+='<div class="tr-step'+(outL.length&&outL.length>=inL.length?' ok':'')+'"><b>4</b> Riders off the bus (tap OUT as each child exits)</div><div class="tr-bulk"><button class="tr-btn grn" id="trAllOut"'+(inL.length?'':' disabled')+'>✓ Select all OUT ('+inL.length+')</button><button class="tr-btn sec" id="trClearOut">Clear</button></div><div class="tr-riders">'+roster.map(function(n){ var on=outL.indexOf(n)>-1; var was=inL.indexOf(n)>-1; return '<div class="tr-rider" style="'+(was?'':'opacity:.45')+'"><span>'+esc(n)+'</span><button class="tr-tog'+(on?' on':'')+'" data-k="out" data-n="'+esc(n)+'">'+(on?'OUT ✓':'OUT')+'</button></div>'; }).join('')+'</div>';
var missing=inL.filter(function(n){return outL.indexOf(n)<0;});
if(inL.length && missing.length) html+='<div class="tr-warn">Still on the bus: '+esc(missing.join(', '))+'</div>';
// STEP 5 — Driver signature
var dSigned=!!(f['Driver Name']&&f['Driver Date']);
html+='<div class="tr-step'+(dSigned?' ok':'')+'"><b>5</b> Driver — visual sweep done, sign</div><div class="tr-sig">';
if(dSigned){ html+='<div class="tr-sigok">✓ '+esc(f['Driver Name'])+' · '+esc(sel(f['Driver Date']))+'</div>'+sigImg(f['Driver Signature']); if(!f['Driver Signature'] && o.date===today()) html+=padHtml('trDrvPad')+'<button class="tr-btn" id="trDrvAddSig" style="margin-top:6px">Save driver finger signature</button>'; }
else html+=signerHtml('drv',o.date)+'<div class="tr-sub" style="margin:6px 0 0">By signing: all rows, seats and under seats were physically inspected and all children exited the vehicle.</div>';
html+='</div>';
// STEP 6 — 2nd staff signature
var sSigned=!!(f['Second Staff Name']&&f['Second Staff Date']);
html+='<div class="tr-step'+(sSigned?' ok':'')+'"><b>6</b> 2nd staff — visual sweep done, sign</div><div class="tr-sig">';
if(sSigned){ html+='<div class="tr-sigok">✓ '+esc(f['Second Staff Name'])+' · '+esc(sel(f['Second Staff Date']))+'</div>'+sigImg(f['Second Staff Signature']); if(!f['Second Staff Signature'] && o.date===today()) html+=padHtml('trSecPad')+'<button class="tr-btn pur" id="trSecAddSig" style="margin-top:6px">Save 2nd staff finger signature</button>'; }
else html+=signerHtml('sec',o.date)+'<div class="tr-sub" style="margin:6px 0 0">The 2nd staff member must do their own physical inspection and visual sweep before signing.</div>';
html+='</div>';
html+='<div class="tr-row" style="margin-top:12px"><div><span class="tr-lbl">Notes (optional)</span><input class="tr-inp" id="trNotes" value="'+esc(f.Notes||'')+'"></div><div style="flex:0;align-self:flex-end"><button class="tr-btn sec" id="trSave">Save</button></div></div>';
if(status==='Complete') html+='<div class="tr-sigok" style="margin-top:10px;font-size:1rem">✅ Trip complete — both signatures in.</div>';
}
html+='</div>';
area.innerHTML=html;
wireTrip();
}

function wireTrip(){
var o=open; var f=o.rec?o.rec.f:null;
document.getElementById('trBack').onclick=closeTrip;
document.querySelectorAll('.tr-now').forEach(function(b){ b.onclick=function(){ var t=document.getElementById(b.getAttribute('data-for')); if(t){ t.value=nowHM(); } }; });
if(!f){ document.getElementById('trStart').onclick=startTrip; var sync=function(){ document.getElementById('trDepLoc').value=fromLoc(val('trDest')||o.dest, val('trRun')||o.run); }; document.getElementById('trDest').onchange=sync; document.getElementById('trRun').onchange=sync; return; }
document.querySelectorAll('.tr-tog').forEach(function(b){ b.onclick=function(){ toggleRider(b.getAttribute('data-k'), b.getAttribute('data-n')); }; });
var ai=document.getElementById('trAllIn'); if(ai) ai.onclick=function(){ var rs=ridersFor(o.dest,o.run); lines(f['Riders Out']).forEach(function(n){ if(rs.indexOf(n)<0) rs.push(n); }); saveFields({'Riders In':rs.join('\n')}, 'All '+rs.length+' marked IN'); };
var ci=document.getElementById('trClearIn'); if(ci) ci.onclick=function(){ if(confirm('Clear all IN marks for this trip?')) saveFields({'Riders In':''}, 'IN marks cleared'); };
var ao=document.getElementById('trAllOut'); if(ao) ao.onclick=function(){ var ins=lines(f['Riders In']); saveFields({'Riders Out':ins.join('\n')}, 'All '+ins.length+' marked OUT'); };
var co=document.getElementById('trClearOut'); if(co) co.onclick=function(){ if(confirm('Clear all OUT marks for this trip?')) saveFields({'Riders Out':''}, 'OUT marks cleared'); };
document.getElementById('trAddExtra').onclick=function(){ var n=(document.getElementById('trExtra').value||'').trim(); if(!n) return; toggleRider('in',n); };
document.getElementById('trArrive').onclick=function(){ var v=(document.getElementById('trArrTime').value||'').trim(); if(!v){ toast('Tap ⏱ Now or type the arrival time'); return; } saveFields({'Arrival Time':v, 'Departure Location':val('trDepLoc'), 'Departure Time':val('trDepTime'), 'Status': nextStatus(f,{arr:v})}, 'Arrival marked'); };
initPad('trDrvPad'); initPad('trSecPad');
wireSigner('drv'); wireSigner('sec');
var da=document.getElementById('trDrvAddSig'); if(da) da.onclick=function(){ var sg=padData('trDrvPad'); if(!sg){toast('Please sign in the box with your finger'); return;} saveFields({'Driver Signature':sg}, 'Driver signature saved'); };
var sa=document.getElementById('trSecAddSig'); if(sa) sa.onclick=function(){ var sg=padData('trSecPad'); if(!sg){toast('Please sign in the box with your finger'); return;} saveFields({'Second Staff Signature':sg}, '2nd staff signature saved'); };
document.getElementById('trSave').onclick=function(){ saveFields({'Departure Location':val('trDepLoc'),'Departure Time':val('trDepTime'),'Arrival Time':val('trArrTime'),'Notes':val('trNotes')}, 'Saved'); };
}
function val(id){ var e=document.getElementById(id); return e?(e.value||'').trim():''; }
function nextStatus(f, add){
var arr=add.arr||f['Arrival Time']; var drv=add.drv||(f['Driver Name']&&f['Driver Date']); var sec=add.sec||(f['Second Staff Name']&&f['Second Staff Date']);
if(drv&&sec) return 'Complete'; if(drv||sec) return 'Awaiting 2nd Signature'; if(arr) return 'Arrived'; return 'Started';
}

async function startTrip(){
var o=open; var dest=val('trDest')||o.dest, run=val('trRun')||o.run, loc=val('trDepLoc'), tm=val('trDepTime');
if(!loc){ toast('Departure location, please'); return; }
if(!tm){ toast('Tap ⏱ Now or type the departure time'); return; }
if(findTrip(o.date,dest,run)){ open={date:o.date,dest:dest,run:run,rec:findTrip(o.date,dest,run)}; renderTrip(); return; }
var fields={'Trip':school+' · '+dest+' · '+o.date+' · '+run,'School':school,'Destination':dest,'Date':o.date,'Run':run,'Departure Location':loc,'Departure Time':tm,'Status':'Started','Started By Role':roleName+(myName()?' · '+myName():''),'Submitted At':new Date().toISOString()};
var res=await api({action:'create', table:TRIPS, fields:fields});
var rec=res&&res.records&&res.records[0];
if(!rec||!rec.id){ toast("Didn't save — "+((res&&res.error)||'try again')); return; }
trips.push({id:rec.id,f:rec.fields}); open={date:o.date,dest:dest,run:run,rec:trips[trips.length-1]}; toast('Trip started 🚌'); renderTrip();
}
async function toggleRider(kind,name){
var f=open.rec.f; var key=kind==='in'?'Riders In':'Riders Out'; var L=lines(f[key]); var i=L.indexOf(name);
if(i>-1) L.splice(i,1); else L.push(name);
await saveFields((function(){var x={}; x[key]=L.join('\n'); return x;})(), null);
}
async function saveFields(fields, msg){
var rec=open.rec; var res=await api({action:'update', table:TRIPS, recordId:rec.id, fields:fields});
if(!res||!res.id){ toast("Didn't save — "+((res&&res.error)||'try again')); return; }
Object.keys(fields).forEach(function(k){ rec.f[k]=fields[k]; });
if(msg) toast(msg); renderTrip();
}

// ---------- boot ----------
async function refresh(){
if(isTeach) lockTeachSchool();
await ensureDirSchool();
school=mySchool();
var area=document.getElementById('trArea'); if(!area) return;
if(!school){ renderGrid(); return; }
area.innerHTML='<div class="empty">Loading the bus log… 🚌</div>';
try{ await loadRiders(); await loadTrips(); }catch(e){ area.innerHTML='<div class="tr-warn">Couldn\'t load — check your connection and try again.</div>'; return; }
if(open){ open.rec=findTrip(open.date,open.dest,open.run); renderTrip(); } else renderGrid();
}
// ---------- Inspection packet (director only) ----------
var PKT='Packet Requests';
function packetCard(){
var host=document.getElementById('p-facility'); if(!host){ return setTimeout(packetCard,500); }
var card=document.createElement('div'); card.className='pk-card'; card.id='pkCard';
card.innerHTML='<div class="pk-h">📄 Inspection packet — need this week\'s charts right now?</div><div class="pk-sub">One tap and Charles builds this week\'s filled cleaning charts, inspections and bus logs (Monday through today) as a PDF, puts it in your Drive folder and posts the link here and on your to-do list. Pickups: 9:00 AM, and 2:45 PM on Wednesdays / 3:45 PM other days. Meanwhile, the inspector can view every form live on this tab and the 🚌 Transportation tab, and yesterday\'s forms are already PDFs in your Drive compliance folder.</div><div class="pk-row"><button class="tr-btn pur" id="pkGo">📄 Build this week\'s packet now</button><span id="pkMsg" class="pk-sub" style="margin:0"></span></div><div class="pk-list" id="pkList"></div>';
host.insertBefore(card, host.firstChild);
document.getElementById('pkGo').onclick=requestPacket;
loadPacketList();
}
async function requestPacket(){
var btn=document.getElementById('pkGo'); btn.disabled=true; var msg=document.getElementById('pkMsg'); msg.textContent='Sending…';
await ensureDirSchool(); var sc=mySchool()||'';
var mon=mondayOf(new Date()); var now=new Date();
var fields={'Request':sc+' · '+ymd(now)+' · '+nowHM(),'School':sc,'Requested By':myName()||'Director','Requested At':now.toISOString(),'Status':'Requested','Week Of':ymd(mon),'Notes':'Requested from the Director Dashboard'};
var res=await api({action:'create', table:PKT, fields:fields});
var ok=res&&res.records&&res.records[0]&&res.records[0].id;
msg.textContent= ok ? '✅ Request sent — the link will appear below (and on your to-do list) after the next pickup (9 AM · Wed 2:45 PM · other days 3:45 PM).' : ('Didn\'t send — '+((res&&res.error)||'try again'));
btn.disabled=false; loadPacketList();
}
async function loadPacketList(){
var el=document.getElementById('pkList'); if(!el) return;
var d=await api({action:'list', table:PKT, maxRecords:6, sortField:'Requested At', sortDir:'desc'});
var recs=((d&&d.records)||[]).map(function(r){return r.fields;});
if(!recs.length){ el.innerHTML=''; return; }
el.innerHTML=recs.map(function(f){ var st=sel(f.Status)||'Requested'; var when=(f['Requested At']||'').slice(0,16).replace('T',' '); var link=f['Drive Link']?' <a href="'+esc(f['Drive Link'])+'" target="_blank" style="font-weight:900;color:#9b6bff">Open packet ↗</a>':''; var note=(st==='Failed'&&f.Notes)?' <span style="color:#c0392b">'+esc(f.Notes)+'</span>':''; return '<div class="pk-item"><span class="pk-st pk-'+st+'">'+st+'</span>'+esc(when)+' · '+esc(f['Requested By']||'')+link+note+'</div>'; }).join('');
}

function boot(){
if(!document.querySelector('nav') || !document.querySelector('main')) { return setTimeout(boot, 300); }
var intro = isTeach
? '<div class="step">🚌 Transportation Log — start the trip (AM: Kid City → school · PM: school → Kid City), tap each child IN and OUT, mark arrival, then the driver and a 2nd staff member each sign (date only). Any day can be opened and filled in later.</div>'
: '<div class="banner">🚌 Transportation Log — every bus run to Hamilton and Midway, with riders IN/OUT and both sweep signatures. Green = complete. Tap a purple box to add the 2nd signature.</div>';
var schoolPick = isTeach ? '<div class="tr-top"><div><span class="tr-lbl">Your school</span><select class="tr-sel" id="trSchool"><option value="">— pick —</option><option>Sanford</option><option>DeLand 2</option></select></div><div><span class="tr-lbl">Your name</span><input class="tr-inp" id="trMyName" style="width:auto" placeholder="First Last"></div></div>' : '';
addPanel('transport', intro + schoolPick + '<div id="trArea" class="empty">Loading… 🚌</div>');
addTab('🚌 Transportation', 'linear-gradient(90deg,#2fc4b2,#46c97f)', 'transport', function(){ open=null; refresh(); });
if(isDir){ packetCard(); }
if(isTeach){
var s=document.getElementById('trSchool'); s.value=localStorage.getItem('hiveSchool')||''; s.onchange=function(){ localStorage.setItem('hiveSchool',s.value); open=null; refresh(); };
var n=document.getElementById('trMyName'); n.value=myName(); n.onchange=function(){ localStorage.setItem('hiveName',n.value.trim()); };
}
}
function addTab(label, gradient, panelId, onshow){
var nav = document.querySelector('nav'); var t = document.createElement('div');
t.className = 'tab'; t.style.background = gradient; t.textContent = label;
t.onclick = function(){ if(window.show) show(panelId, t); else { document.querySelectorAll('.panel').forEach(function(p){p.classList.remove('show');}); document.getElementById('p-'+panelId).classList.add('show'); document.querySelectorAll('.tab').forEach(function(x){x.classList.remove('active');}); t.classList.add('active'); } onshow(); };
nav.appendChild(t);
}
function addPanel(panelId, inner){ var main = document.querySelector('main'); var p = document.createElement('div'); p.className='panel'; p.id='p-'+panelId; p.innerHTML=inner; main.appendChild(p); return p; }
if(document.readyState==='loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
