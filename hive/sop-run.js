/* Opening / Closing checklists that do the work (12/8/26, Mrs. Bear, both schools).
   Every step can point at the tool that does it (playground inspection, temps, security, bathrooms, classroom cleaning charts,
   End of Day Sweep, Attendance Board). Forms open right here, save to the same Facility Submissions the packs and official
   forms read, then come back to the checklist. Each step gets a check-off with who and when (files-api sop_chk_*). */
(function(){
var BLDG='Whole Building / Common Areas';
var OUTDOOR=['Surfacing is free from broken glass, nails, trash, and animal excrement, and check for compressed/packed areas, prior to allowing children to enter the play area.','There are no visible cracks, bending or warping, rusting or breakage of any equipment.','Toys are clean and in good repair.','There are no worn swing hangers or chains.','There are no missing, damaged, or loose swing seats.','There are no broken supports or anchors.','There are no cement support footings that are exposed, cracked, or loose in the ground.','There are no accessible sharp edges or points.','There are no protruding bolt ends that have lost caps or covers.','There are no loose bolts, nuts, and so forth that require tightening.','There are no nails that have become loose.','There are no splintered, cracked or otherwise deteriorating wood.','There is no chipped or peeling paint.','Trees/shade covering maintained and in good repair.','Play areas free of foreign objects that may injure children.','Unsafe equipment.','Ground cover adequate in play areas.','Ground free from debris/litter/rusted equipment.','Area free of any insect nest or infestation.','Equipment age appropriate and accessible.'];
var SAN=['Diapering/restroom sanitation','Nap-mat/cot sanitized','Outdoor trash/dumpster removed','Sensory/water table sanitized'],SANX=['First-aid kit + go-bag checked','Pest/sanitation walkthrough','Vehicle safety check (if transporting)'];
var CLS=['Wipe door knobs','Clean cubbies','Sanitize cots / cribs / tables / high chairs','Sanitize bottles / cups','Sanitize toys','Clean sinks','Clean refrigerator','Clean bathroom / changing table / diaper can','Mop','Take garbage out / sanitize trash can'];
var DEEP={1:['Language Center','Writing Center'],2:['Math Center','Music Center'],3:['Dramatic Play','Art Center'],4:['Cars/Blocks Center','Lego Table'],5:['Discovery Center','Wash trash cans']};
var F={
 play:{type:'🛝 Outdoor / Playground Inspection',room:'Playground',label:'Playground Inspection',items:function(){return OUTDOOR;}},
 tmp:{type:'🌡️ Temp & Safety Logs',room:'Kitchen',label:'Fridge, freezer and water temps',temps:1,items:function(){return ['Refrigerator temp','Freezer temp','Water temperature at sinks'];}},
 san:{type:'🧼 Sanitation & Safety',room:BLDG,label:'Sanitation & Safety walk-through',items:function(dw){return dw===1?SAN.concat(SANX):SAN;}},
 sec:{type:'🔒 Security & Attendance',room:BLDG,label:'Security & Sign-in check',items:function(){return ['Doors locked & secured','Sign-in/out verified'];}},
 bath:{type:'🚽 Bathroom Cleaning',room:BLDG,label:'Staff / common bathrooms',slots:1,items:function(){return ['8:00 AM cleaning','10:00 AM cleaning','12:00 PM cleaning','2:00 PM cleaning','4:00 PM cleaning','6:00 PM cleaning'];}},
 eod:{type:'🌙 End of Day Building Sweep',room:BLDG,label:'End of Day Sweep',two:1,items:function(){return ['End-of-day visual sweep of entire building & all playgrounds completed by 2 closing staff.'];}},
 cls:{type:'🧹 Classroom Cleaning',room:'',label:'Classroom cleaning charts',items:function(dw){return CLS.concat((DEEP[dw]||[]).map(function(x){return 'Deep clean: '+x;}));}}
};
/* classrooms: w = the room name we save; a = every name the Classroom Pack counts for that room; st = SOP rooms whose teachers to tell */
var CROOMS={
 'DeLand 2':[{l:'Honey Bees (Toddlers, Front)',w:'Honey Bees - Tod. Front',a:['Ones','Twos','Honey Bees - Tod. Front'],st:['Honey Bees - Tod. Front']},{l:"Honey Comb Three's",w:"Three's - Honey Combs",a:['Threes',"Three's - Honey Combs",'Honey Combs'],st:["Three's - Honey Combs"]},{l:"Honey Comb Four's",w:"Four's - Honey Combs",a:['Fours / VPK','School Age',"Four's - Honey Combs"],st:["Four's - Honey Combs"]},{l:'Infant / Toddler Room',w:'Infant/Toddler',a:['Infant Room','Infant/Toddler'],st:['Infant/Toddler']}],
 'Sanford':[{l:'Honeybees (Toddler / Infant)',w:'Honeybees - Tod./Inf.',a:['Honeybees - Tod./Inf.','Ones'],st:['Honeybees - Tod./Inf.']},{l:'VPK / Pre-School (Pollen-Jocks)',w:'VPK/Pre-School (Pollen-Jocks)',a:['VPK/Pre-School (Pollen-Jocks)','Fours / VPK'],st:['VPK/Pre-School (Pollen-Jocks)']},{l:'Schoolagers (Worker Bees)',w:'Schoolagers (Worker Bees)',a:['Schoolagers (Worker Bees)','School Age'],st:['Schoolagers (Worker Bees)']}]
};
var DO=[['','No link (just check it off)'],['board','Attendance Board'],['tmp','Temps (fridge, freezer, water)'],['play','Playground Inspection'],['san','Sanitation & Safety'],['sec','Security & Sign-in'],['bath','Staff / common bathrooms'],['cls','Classroom cleaning charts'],['eod','End of Day Sweep']];
function infer(t){t=String(t||'');var R=[[/end of day sweep/i,'eod'],[/playground inspection/i,'play'],[/temperature/i,'tmp'],[/security/i,'sec'],[/cleaning chart|end-of-day inspection/i,'cls'],[/bathroom wiped|bathrooms? (clean|check)/i,'bath'],[/walk the building/i,'san'],[/attendance board/i,'board']];for(var i=0;i<R.length;i++)if(R[i][0].test(t))return R[i][1];return '';}
function doOf(r){return (r.do!==undefined&&r.do!==null)?r.do:infer(r.what);}
var R={subs:null,chk:null,busy:false,err:'',form:null,list:''};
window.RUN=R;window.RUNDO=DO;window.runDoOf=doOf;
function ymd(d){d=d||new Date();return d.toLocaleDateString('en-CA',{timeZone:'America/New_York'});}
function nowMin(){var p=new Date().toLocaleTimeString('en-GB',{timeZone:'America/New_York',hour12:false}).split(':');return (+p[0])*60+(+p[1]);}
function hhmmET(iso){if(!iso)return '';var d=new Date(iso);return d.toLocaleTimeString('en-US',{timeZone:'America/New_York',hour:'numeric',minute:'2-digit'});}
function hourET(iso){if(!iso)return -1;return +new Date(iso).toLocaleTimeString('en-GB',{timeZone:'America/New_York',hour12:false}).split(':')[0];}
function me(){var n='';try{n=sessionStorage.getItem('hiveStaffName')||localStorage.getItem('bearRoomBy')||'';}catch(e){}return n;}
function keepMe(n){try{localStorage.setItem('bearRoomBy',n);}catch(e){}}
function at(payload){return fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(Object.assign({pin:PIN},payload))}).then(function(r){return r.json();});}
function load(){if(R.busy)return;R.busy=true;R.err='';var t=ymd();
 Promise.all([
  at({action:'list',table:'Facility Submissions',maxRecords:300,filterByFormula:"AND(IS_SAME({Date},'"+t+"','day'),{School}='"+SCHOOL+"')"}).then(function(j){if(j.error)throw new Error(j.error);return (j.records||[]).map(function(x){var f=x.fields;return {t:f['Form Type']||'',r:f['Room / Classroom']||'',by:f['Staff Name']||'',at:f['Submitted At']||'',flag:String(f['Overall Status']||'').indexOf('⚠')>=0,items:f.Items||''};});}),
  api('sop_chk_get',{date:t}).then(function(j){return j.checks||{};})
 ]).then(function(a){R.subs=a[0];R.chk=a[1];R.busy=false;draw();}).catch(function(e){R.busy=false;R.err=e.message||'Could not load today\'s checks.';R.subs=R.subs||[];R.chk=R.chk||{};draw();});}
window.runReload=function(){R.subs=null;R.chk=null;load();draw();};
/* is the linked form done today? closing counts security/bathroom only from 3 PM; opening counts them only before noon */
function formDone(k,list,subs){subs=subs||R.subs;var f=F[k];if(!f||!subs)return null;var m=subs.filter(function(s){if(s.t!==f.type)return false;if(f.room&&s.r!==f.room)return false;var h=hourET(s.at);if((k==='sec'||k==='bath')&&list==='closing'&&h>=0&&h<15)return false;if((k==='sec'||k==='bath')&&list==='opening'&&h>=12)return false;return true;});return m.length?m[m.length-1]:null;}
function roomDone(cr,subs){return (subs||R.subs||[]).filter(function(s){return s.t===F.cls.type&&cr.a.indexOf(s.r)>=0;}).pop()||null;}
function teachersFor(cr){var st=SOP.effective(D,ymd());return st.filter(function(s){return !s.off&&cr.st.indexOf(s.room)>=0;}).map(function(s){return s.name;});}
function stepTime(s){return /^\d{1,2}:\d{2}$/.test(s||'')?SOP.toMin(s):null;}
window.runView=function(k){
 if(R.form)return formView();
 if(R.subs===null){load();return '<div class="card">Loading today\'s checklist… 🐝</div>';}
 var L=D[k]||[],ck=(R.chk&&R.chk[k])||{},nm=nowMin(),done=0,miss=[];var TOT=L.filter(function(r){return !/^note$/i.test(String(r.who||'').trim());}).length;
 var rows=L.map(function(r,i){var key=r.id||(k[0]+i),dk=doOf(r),fd=dk&&dk!=='board'&&dk!=='cls'?formDone(dk,k):null,c=ck[key];
  var cls=null;if(dk==='cls'){cls=(CROOMS[SCHOOL]||[]).map(function(cr){return {cr:cr,d:roomDone(cr)};});}
  var auto=fd||(cls&&cls.every(function(x){return x.d;}));var isDone=!!(c||auto),note=/^note$/i.test(String(r.who||'').trim());if(note){}else if(isDone)done++;else miss.push(String(r.what||'').slice(0,70));
  var t=stepTime(r.s),late=!isDone&&t!==null&&nm>t+30;
  var h='<div class="card" style="margin:8px 0;'+(isDone?'background:#eef8ef;border-color:#b9dfbf':late?'border-color:#e6a1a1':'')+'"><div style="display:flex;gap:10px;align-items:flex-start">'
   +'<label style="flex:none;cursor:pointer"><input type="checkbox" style="width:26px;height:26px" '+(c?'checked ':'')+'onchange="runCheck(\''+k+'\',\''+key+'\',this.checked)"></label><div style="flex:1">'
   +'<div><b>'+esc(ptime(r.s))+'</b> &middot; '+esc(r.who)+(late?' <span class="flag">Late</span>':'')+'</div><div style="margin:3px 0">'+esc(r.what)+'</div>';
  if(dk==='board')h+='<a class="btn sm" href="rooms.html?back='+(k==='closing'?'close':'open')+'">✅ Open the Attendance Board</a>';
  else if(dk==='cls'){h+='<div style="margin-top:4px">'+cls.map(function(x,j){var tw=teachersFor(x.cr);return '<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:5px 0;border-top:1px solid #efe0cc">'+(x.d?'✅':'⏳')+' <b>'+esc(x.cr.l)+'</b> '+(x.d?'<span class="sub">done by '+esc(x.d.by)+' at '+esc(hhmmET(x.d.at))+(x.d.flag?' (needs attention noted)':'')+'</span>':'<span class="flag">Not done yet</span>'+(tw.length?' <span class="sub">Tell '+esc(tw.join(' or '))+'</span>':'')+' <button class="btn sm" onclick="runOpen(\'cls\',\''+k+'\',\''+key+'\','+j+')">Do it now →</button>')+'</div>';}).join('')+'</div>';}
  else if(dk&&F[dk]){h+=fd?'<div class="ok" style="font-weight:700">✅ '+esc(F[dk].label)+' done by '+esc(fd.by)+' at '+esc(hhmmET(fd.at))+(fd.flag?' <span class="flag">needs attention noted</span>':'')+'</div>':'<button class="btn sm" onclick="runOpen(\''+dk+'\',\''+k+'\',\''+key+'\')">'+esc(F[dk].label)+' →</button>';}
  if(c)h+='<div class="sub">Checked by '+esc(c.by)+' at '+esc(hhmmET(c.at))+'</div>';
  return h+'</div></div></div>';});
 var hd='<div class="card"><h2 style="margin-top:0">'+(k==='opening'?'🌅 ':'🌙 ')+PROCNAME[k]+' &middot; '+esc(SCHOOL)+'</h2><div style="font-weight:800;font-size:1.05rem">'+done+' of '+TOT+' done today'+(done<TOT?' &middot; <span style="color:#c62828">'+(TOT-done)+' still to do</span>':' &middot; <span style="color:#2e7d32">all done ✅</span>')+'</div><div style="background:#f3e6d6;border-radius:8px;height:10px;margin:6px 0"><div style="background:#2e7d32;height:10px;border-radius:8px;width:'+(TOT?Math.round(done*100/TOT):0)+'%"></div></div><div class="sub">Tap the box when a step is done. Steps with a button open the form right here; when you save it, the step turns green and you come back to this list. Everything saves to the same charts as the packs and the official forms.</div>'+(R.err?'<div class="bad" style="font-weight:700">'+esc(R.err)+'</div>':'')+'<p class="noprint" style="margin:8px 0 0"><button class="btn sm sec" onclick="runReload()">↻ Refresh</button>'+(ROLE==='director'?' <button class="btn sm sec" onclick="printProc(\''+k+'\')">🖨 Print blank checklist</button>':'')+'</p></div>';

 if(!R.err)sumSave(k,done,TOT,miss);
 return hd+rows.join('');};
/* 12/15/26 (Mrs. Bear): send today's count (and what is still missing) to the server, so the Director Portal and the
   phone alerts can say "5 of 11 done". Only sends when the count changes. */
var lastSum={};
function sumSave(k,done,total,miss){var sig=done+'/'+total+'/'+miss.join('|');if(lastSum[k]===sig)return;lastSum[k]=sig;
 api('sop_sum_set',{list:k,done:done,total:total,missing:miss.slice(0,20)}).catch(function(){lastSum[k]='';});}
window.runCheck=function(list,key,on){var by=me();if(on&&!by){by=(prompt('Your name?')||'').trim();if(by)keepMe(by);}
 api('sop_chk_set',{list:list,key:key,on:on?1:0,by:by}).then(function(j){R.chk=j.checks||{};draw();}).catch(function(e){say(e.message,1);draw();});};
window.runOpen=function(fk,list,key,ri){R.form={k:fk,list:list,key:key,ri:ri};try{history.pushState({runForm:1},'',location.pathname+location.search+(list==='closing'?'#close':'#open'));}catch(e){}draw();window.scrollTo(0,0);};
/* the phone's back button closes the form and shows the checklist again, instead of leaving for the portal */
window.addEventListener('popstate',function(){if(R.form){R.form=null;draw();window.scrollTo(0,0);}});
window.runBack=function(){if(R.form&&history.state&&history.state.runForm){history.back();return;}R.form=null;draw();window.scrollTo(0,0);};
function formView(){var fm=R.form,f=F[fm.k],dw=new Date(ymd()+'T12:00:00').getDay(),its=f.items(dw),cr=fm.k==='cls'?(CROOMS[SCHOOL]||[])[fm.ri]:null;
 var h='<div class="noprint" style="position:sticky;top:0;z-index:20;background:#fff7ef;padding:6px 0"><button class="btn" onclick="runBack()">‹ Back to the '+(fm.list==='closing'?'Closing':'Opening')+' checklist</button></div><div class="card"><h2 style="margin-top:0">'+esc(f.type)+(cr?' &middot; '+esc(cr.l):'')+'</h2><div class="sub">Saves to today\'s '+esc(f.label)+' for '+esc(SCHOOL)+', the same chart the packs and official forms use.</div>'
  +'<p><label><b>Your name</b><br><input id="rfn" style="width:100%;max-width:340px" value="'+esc(me())+'"></label></p>'+(f.two?'<p><label><b>Second closing staff member</b><br><input id="rfn2" style="width:100%;max-width:340px" placeholder="Both closers walk it together"></label></p>':'');
 its.forEach(function(it,i){h+='<div class="rfrow" data-i="'+i+'" data-ok="1" style="border-top:1px solid #efe0cc;padding:8px 0"><div style="font-weight:700">'+esc(it)+'</div>';
  if(f.temps){var rg=TRANGE[i];h+=(rg?'<div class="sub">Acceptable: <b>'+esc(rg.txt)+'</b></div>':'')+'<button type="button" class="btn sm g rfok" onclick="runPick(this,1)">✅ In range'+(rg?' ('+esc(rg.txt)+')':'')+'</button> <button type="button" class="btn sm sec rfbad" onclick="runPick(this,0)">⚠️ Out of range</button><br><input class="rfv" inputmode="decimal" placeholder="Reading °F (optional)" style="width:170px;margin-top:4px" oninput="runTemp(this)"> <input class="rfnote" placeholder="Note (needed if out of range)" style="width:60%;margin-top:4px">';}
  else if(f.slots)h+='<label><input type="checkbox" class="rfs" style="width:22px;height:22px;vertical-align:middle"> Done</label>';
  else h+='<button type="button" class="btn sm g rfok" onclick="runPick(this,1)">✅ OK</button> <button type="button" class="btn sm sec rfbad" onclick="runPick(this,0)">⚠️ Needs attention</button><input class="rfnote" placeholder="Note (optional)" style="width:100%;margin-top:4px">';
  h+='</div>';});
 h+='<p><button class="btn g" id="rfsave" onclick="runSave()">Save ✅</button> <button class="btn sec" onclick="runBack()">Cancel</button></p><div id="rfmsg" class="msg"></div></div>';return h;}
var TRANGE=[{lo:33,hi:41,txt:'33–41°F'},{lo:null,hi:0,txt:'0°F or below'},{lo:100,hi:110,txt:'100–110°F'}];
function tOut(rg,v){if(!rg||v===''||isNaN(+v))return false;v=+v;return (rg.lo!==null&&v<rg.lo)||(rg.hi!==null&&v>rg.hi);}
window.runTemp=function(e){var r=e.closest('.rfrow'),v=(e.value||'').trim();if(v==='')return;runPick(r.querySelector(tOut(TRANGE[+r.getAttribute('data-i')],v)?'.rfbad':'.rfok'),!tOut(TRANGE[+r.getAttribute('data-i')],v));};
window.runPick=function(b,ok){var r=b.closest('.rfrow');r.setAttribute('data-ok',ok?'1':'0');r.querySelector('.rfok').className='btn sm '+(ok?'g':'sec')+' rfok';r.querySelector('.rfbad').className='btn sm '+(ok?'sec':'r')+' rfbad';};
window.runSave=function(){var fm=R.form,f=F[fm.k],dw=new Date(ymd()+'T12:00:00').getDay(),its=f.items(dw),cr=fm.k==='cls'?(CROOMS[SCHOOL]||[])[fm.ri]:null,m=$('rfmsg');
 var who=($('rfn').value||'').trim();if(!who){m.textContent='Type your name first.';m.className='msg bad';return;}keepMe(who);
 if(f.two){var w2=($('rfn2').value||'').trim();if(!w2){m.textContent='This sweep needs two closing staff. Type both names.';m.className='msg bad';return;}who+=' & '+w2;}
 var lines=[],flags=[],tbad='';[].forEach.call(document.querySelectorAll('.rfrow'),function(r){var i=+r.getAttribute('data-i'),it=its[i],note=((r.querySelector('.rfnote')||{}).value||'').trim();
  if(f.temps){var v=(r.querySelector('.rfv').value||'').trim(),rg=TRANGE[i],rt=rg?' (acceptable '+rg.txt+')':'',ok=r.getAttribute('data-ok')!=='0'&&!tOut(rg,v);if(!ok&&!note&&!tbad)tbad=it;var val=v?v+'°F'+rt:(ok?'in range':'out of range')+rt;lines.push((ok?'✅ ':'⚠️ ')+it+': '+val+(note?' — '+note:''));if(!ok)flags.push(it+' '+val+(note?' ('+note+')':''));return;}
  if(f.slots){if(r.querySelector('.rfs').checked)lines.push('✅ '+it);return;}
  var ok2=r.getAttribute('data-ok')!=='0';lines.push((ok2?'✅ ':'⚠️ ')+it+(note?' — '+note:''));if(!ok2)flags.push(it+(note?' ('+note+')':''));});
 if(tbad){m.textContent=tbad+' is out of range. Add a note saying the reading and what you did about it.';m.className='msg bad';return;}
 if(!lines.length){m.textContent=f.temps?'Type at least one temperature.':'Check at least one cleaning time.';m.className='msg bad';return;}
 var room=cr?cr.w:f.room,dt=ymd(),now=new Date(),tm=now.toLocaleTimeString('en-US',{timeZone:'America/New_York',hour:'numeric',minute:'2-digit'});
 var fields={'School':SCHOOL,'Room / Classroom':room,'Form Type':f.type,'Staff Name':who,'Date':dt,'Submitted At':now.toISOString(),'Items':lines.join('\n'),'Overall Status':flags.length?'⚠️ Issues Flagged':'✅ All OK','Status':'🟡 Pending','Submission':SCHOOL+' · '+room+' · '+f.type.replace(/^\S+ /,'')+' · '+dt.slice(5,7)+'/'+dt.slice(8,10)+' '+tm};
 if(flags.length)fields['Details']='Needs attention:\n- '+flags.join('\n- ');
 var b=$('rfsave');b.disabled=true;b.textContent='Saving…';
 at({action:'create',table:'Facility Submissions',fields:fields}).then(function(res){var ok=res&&(res.id||(res.records&&res.records[0]&&res.records[0].id));if(!ok)throw new Error((res&&res.error)||'Did not save. Try again.');
  R.subs=(R.subs||[]).concat([{t:f.type,r:room,by:who,at:now.toISOString(),flag:!!flags.length}]);if(history.state&&history.state.runForm){try{history.replaceState(null,'',location.pathname+location.search+(fm.list==='closing'?'#close':'#open'));}catch(e){}}R.form=null;
  var allRooms=fm.k!=='cls'||(CROOMS[SCHOOL]||[]).every(function(c){return roomDone(c);});
  return (allRooms?api('sop_chk_set',{list:fm.list,key:fm.key,on:1,by:who.split(' & ')[0]}).then(function(j){R.chk=j.checks||R.chk;}):Promise.resolve()).then(function(){say('Saved. '+(flags.length?'The director will see what needs attention.':'All OK.'));draw();window.scrollTo(0,0);});
 }).catch(function(e){b.disabled=false;b.textContent='Save ✅';m.textContent=e.message;m.className='msg bad';});};
/* ---------- Checklist History (12/16/26, Mrs. Bear: "show the previous 2 months of opening and closing checklist so I can keep track") ----------
   Directors + owner. Each school day of the last 2 months: how many steps were done (checked off, or done by the linked form that day),
   who checked them, and which steps were missed. Uses today's step list for every day. Check-offs are kept 70 days (files-api sop_chk_*). */
var H={days:null,subs:null,err:'',busy:false};
function addD(s,n){var p=s.split('-');return new Date(Date.UTC(+p[0],+p[1]-1,+p[2]+n,12)).toISOString().slice(0,10);}
function hLoad(){if(H.busy)return;H.busy=true;H.err='';var to=ymd(),from=addD(to,-61),types=Object.keys(F).map(function(k){return "{Form Type}='"+F[k].type+"'";}).join(','),q=[];
 for(var st=from;st<=to;st=addD(st,10)){var en=addD(st,9);if(en>to)en=to;
  q.push(at({action:'list',table:'Facility Submissions',maxRecords:500,filterByFormula:"AND(IS_AFTER({Date},'"+addD(st,-1)+"'),IS_BEFORE({Date},'"+addD(en,1)+"'),{School}='"+SCHOOL+"',OR("+types+"))"}).then(function(j){if(j.error)throw new Error(j.error);return (j.records||[]).map(function(x){var f=x.fields;return {d:String(f['Date']||'').slice(0,10),t:f['Form Type']||'',r:f['Room / Classroom']||'',by:f['Staff Name']||'',at:f['Submitted At']||'',flag:String(f['Overall Status']||'').indexOf('⚠')>=0};});}));}
 Promise.all([api('sop_chk_all',{}).then(function(j){return j.days||{};}),Promise.all(q)]).then(function(a){H.days=a[0];var bd={};a[1].forEach(function(L){L.forEach(function(s){(bd[s.d]=bd[s.d]||[]).push(s);});});H.subs=bd;H.busy=false;draw();})
 .catch(function(e){H.busy=false;H.err=e.message||'Could not load the history.';H.days=H.days||{};H.subs=H.subs||{};draw();});}
window.runHistReload=function(){H.days=null;H.subs=null;hLoad();draw();};
/* one day, one list: same rules as the live checklist */
function hDay(day,k){var L=D[k]||[],ck=((H.days[day]||{})[k])||{},subs=H.subs[day]||[],done=0,tot=0,miss=[],who={};
 L.forEach(function(r,i){if(/^note$/i.test(String(r.who||'').trim()))return;tot++;var key=r.id||(k[0]+i),dk=doOf(r),c=ck[key],fd=dk&&dk!=='board'&&dk!=='cls'?formDone(dk,k,subs):null;
  var cl=dk==='cls'?(CROOMS[SCHOOL]||[]).every(function(cr){return roomDone(cr,subs);}):false;
  if(c){who[c.by]=1;}else if(fd&&fd.by){who[String(fd.by).split(' & ')[0]]=1;}
  if(c||fd||cl)done++;else miss.push(String(r.what||''));});
 return {done:done,tot:tot,miss:miss,who:Object.keys(who),any:Object.keys(ck).length>0};}
function hCell(x){var col=x.done>=x.tot?'#2e7d32':x.done?'#b26a00':'#c62828';
 return '<b style="color:'+col+'">'+x.done+' of '+x.tot+'</b>'+(x.done>=x.tot?' ✅':' <span class="sub">('+(x.tot-x.done)+' missed)</span>')+(x.who.length?'<div class="sub">'+esc(x.who.join(', '))+'</div>':'<div class="sub">nobody checked it</div>');}
function hNice(d){return new Date(d+'T12:00:00').toLocaleDateString('en-US',{weekday:'short',month:'short',day:'numeric'});}
/* 12/21/26 (Mrs. Bear): the 2 months show as a CALENDAR, one box per school day (not a list). Tap a box to open that day's
   Opening and Closing steps and check off what was done. Directors can fill in a missed day (saved as "filled in late"). */
function hSteps(day,k){var L=D[k]||[],ck=((H.days[day]||{})[k])||{},subs=H.subs[day]||[];
 return L.map(function(r,i){if(/^note$/i.test(String(r.who||'').trim()))return null;var key=r.id||(k[0]+i),dk=doOf(r),c=ck[key],fd=dk&&dk!=='board'&&dk!=='cls'?formDone(dk,k,subs):null;
  var cl=dk==='cls'?(CROOMS[SCHOOL]||[]).every(function(cr){return roomDone(cr,subs);}):false;
  return {key:key,what:String(r.what||''),who:r.who||'',s:r.s||'',c:c,auto:fd?('Done by form: '+(fd.by||'')):(cl?'All classroom charts saved':'')};}).filter(Boolean);}
function hBox(d,to){var dw=SOP.dow(d),day=+d.slice(8,10);if(dw===0||dw===6)return null;
 if(d>to)return '<div class="hcal-b fut"><div class="hcal-n">'+day+'</div></div>';
 var cl=SOP.closure(d,SCHOOL);if(cl&&cl.type==='all')return '<div class="hcal-b cls"><div class="hcal-n">'+day+'</div><small>Closed</small></div>';
 var o=hDay(d,'opening'),c=hDay(d,'closing'),full=o.done>=o.tot&&c.done>=c.tot,none=!o.done&&!c.done,col=full?'ok':none?'no':'part';
 var pc=function(x){return '<span style="color:'+(x.done>=x.tot?'#2e7d32':x.done?'#b26a00':'#c62828')+'">'+x.done+'/'+x.tot+'</span>';};
 return '<div class="hcal-b '+col+(d===to?' tod':'')+(H.sel===d?' sel':'')+'" onclick="runHistPick(\''+d+'\')"><div class="hcal-n">'+day+'</div><div>🌅 '+pc(o)+'</div><div>🌙 '+pc(c)+'</div></div>';}
function hMonth(y,m,to,from){var first=new Date(Date.UTC(y,m,1,12)),last=new Date(Date.UTC(y,m+1,0,12)).getUTCDate(),cells=[],lead=(first.getUTCDay()+6)%7;
 if(lead<5)for(var i=0;i<lead;i++)cells.push('<div class="hcal-e"></div>');
 for(var dd=1;dd<=last;dd++){var d=y+'-'+('0'+(m+1)).slice(-2)+'-'+('0'+dd).slice(-2);if(d<from){var dw=SOP.dow(d);if(dw>0&&dw<6)cells.push('<div class="hcal-b old"><div class="hcal-n">'+dd+'</div></div>');continue;}var b=hBox(d,to);if(b)cells.push(b);}
 return '<div class="card"><h2 style="margin-top:0">'+first.toLocaleDateString('en-US',{month:'long',year:'numeric',timeZone:'UTC'})+'</h2><div class="hcal">'+['Mon','Tue','Wed','Thu','Fri'].map(function(w){return '<div class="hcal-h">'+w+'</div>';}).join('')+cells.join('')+'</div></div>';}
function hPanel(d){var to=ymd(),canEdit=d===to||ROLE==='director';
 var part=function(k){var st=hSteps(d,k),dn=st.filter(function(x){return x.c||x.auto;}).length;
  return '<h3 style="margin:10px 0 4px">'+(k==='opening'?'🌅 Opening':'🌙 Closing')+' <span class="sub">'+dn+' of '+st.length+' done</span></h3>'+st.map(function(x){var ok=!!(x.c||x.auto);
   return '<label style="display:flex;gap:10px;align-items:flex-start;padding:7px 4px;border-top:1px solid #efe0cc;cursor:'+(canEdit&&!x.auto?'pointer':'default')+';background:'+(ok?'#eef8ef':'#fff6f6')+'">'
    +'<input type="checkbox" style="width:24px;height:24px;flex:none" '+(ok?'checked ':'')+(x.auto||!canEdit?'disabled ':'')+'onchange="runHistCheck(\''+d+'\',\''+k+'\',\''+x.key+'\',this.checked)">'
    +'<span><b>'+esc(ptime(x.s))+'</b> · '+esc(x.who)+'<br>'+esc(x.what)+(x.c?'<br><span class="sub">✓ '+esc(x.c.by)+(x.c.late?' (filled in late)':'')+'</span>':'')+(x.auto?'<br><span class="sub">✓ '+esc(x.auto)+'</span>':'')+'</span></label>';}).join('');};
 return '<div class="card" id="hpanel" style="border:3px solid #1565c0"><div style="display:flex;justify-content:space-between;align-items:center;gap:8px"><h2 style="margin:0">'+esc(new Date(d+'T12:00:00').toLocaleDateString('en-US',{weekday:'long',month:'long',day:'numeric'}))+'</h2><button class="btn sm noprint" onclick="runHistPick(\'\')">Close</button></div>'
  +(canEdit?(d!==to?'<div class="sub">Check off what was really done that day. It is saved as "filled in late" with your name.</div>':''):'<div class="sub">Only a director can fill in an earlier day.</div>')+part('opening')+part('closing')+'</div>';}
window.runHistPick=function(d){H.sel=d||'';draw();if(d)setTimeout(function(){var e=document.getElementById('hpanel');if(e)e.scrollIntoView({behavior:'smooth',block:'start'});},50);};
window.runHistCheck=function(d,list,key,on){var by=me();if(on&&!by){by=(prompt('Your name?')||'').trim();if(by)keepMe(by);}
 api('sop_chk_set',{date:d,list:list,key:key,on:on?1:0,by:by}).then(function(j){H.days[d]=j.checks||{};if(d===ymd())R.chk=j.checks||{};draw();}).catch(function(e){say(e.message,1);draw();});};
window.runHistory=function(){
 if(H.days===null||H.subs===null){hLoad();return '<div class="card">Loading 2 months of checklists… 🐝</div>';}
 var to=ymd(),from=addD(to,-61),start=Object.keys(H.days).filter(function(d){var o=H.days[d]||{};return Object.keys(o.opening||{}).length||Object.keys(o.closing||{}).length;}).sort()[0]||to,sum={opening:{full:0,n:0,mc:{}},closing:{full:0,n:0,mc:{}}};
 for(var d=to;d>=from;d=addD(d,-1)){var dw=SOP.dow(d);if(dw===0||dw===6||d===to||d<start)continue;var cl=SOP.closure(d,SCHOOL);if(cl&&cl.type==='all')continue;
  [['opening',hDay(d,'opening')],['closing',hDay(d,'closing')]].forEach(function(p){var s=sum[p[0]];s.n++;if(p[1].done>=p[1].tot)s.full++;p[1].miss.forEach(function(m){s.mc[m]=(s.mc[m]||0)+1;});});}
 function top(k){var mc=sum[k].mc,L=Object.keys(mc).sort(function(a,b){return mc[b]-mc[a];}).slice(0,5);return L.length?'<ul style="margin:4px 0 0 18px;padding:0">'+L.map(function(m){return '<li>'+esc(m)+' <span class="sub">(missed '+mc[m]+' day'+(mc[m]===1?'':'s')+')</span></li>';}).join('')+'</ul>':'<div class="sub">Nothing missed.</div>';}
 var css='<style>.hcal{display:grid;grid-template-columns:repeat(5,1fr);gap:6px}.hcal-h{font-weight:800;text-align:center;font-size:.85rem;color:#666}.hcal-e{min-height:10px}'
  +'.hcal-b{border:2px solid #ddd;border-radius:10px;padding:5px 6px;min-height:68px;font-size:.8rem;font-weight:700;cursor:pointer;background:#fff}.hcal-n{font-size:1rem;font-weight:900}'
  +'.hcal-b.ok{background:#e7f6e9;border-color:#7cc488}.hcal-b.part{background:#fff4dd;border-color:#f0b400}.hcal-b.no{background:#fde8e8;border-color:#e6a1a1}'
  +'.hcal-b.cls,.hcal-b.fut,.hcal-b.old{cursor:default;opacity:.5;background:#f4f4f4}.hcal-b.tod{box-shadow:0 0 0 3px #1565c0 inset}.hcal-b.sel{outline:4px solid #1565c0}'
  +'@media print{.hcal-b{min-height:54px}}</style>';
 var y=+to.slice(0,4),m=+to.slice(5,7)-1,py=m?y:y-1,pm=m?m-1:11;
 var h=css+'<div class="card"><h2 style="margin-top:0">📊 Opening &amp; Closing History &middot; '+esc(SCHOOL)+'</h2><div class="sub">The last 2 months as a calendar. Each box shows 🌅 Opening and 🌙 Closing steps done. <b style="color:#2e7d32">Green</b> = everything done, <b style="color:#b26a00">yellow</b> = some missed, <b style="color:#c62828">red</b> = nothing checked. <b>Tap a box</b> to see that day and check off steps.</div>'+(H.err?'<div class="bad" style="font-weight:700">'+esc(H.err)+'</div>':'')
  +'<p class="noprint" style="margin:8px 0 0"><button class="btn sm" onclick="runHistReload()">↻ Refresh</button> <button class="btn sm" onclick="print()">🖨 Print</button></p></div>';
 if(H.sel)h+=hPanel(H.sel);
 return h+hMonth(py,pm,to,from)+hMonth(y,m,to,from)+'<div class="card"><h2 style="margin-top:0">Since '+esc(hNice(start))+' (first check-off)</h2>'+'<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;margin-top:8px"><div><b>🌅 Opening:</b> every step done on '+sum.opening.full+' of '+sum.opening.n+' days'+top('opening')+'</div><div><b>🌙 Closing:</b> every step done on '+sum.closing.full+' of '+sum.closing.n+' days'+top('closing')+'</div></div>'
  +'</div>';};
})();
