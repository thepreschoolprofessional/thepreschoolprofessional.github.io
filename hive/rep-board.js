/* Reporting & Vault in the Paperwork Board look (Mrs. Bear 12/5/26).
   One card per report (ELC / School Readiness / VPK, Food Program, DCF, Staff meetings), one box per thing that is needed.
   Green = done, red = not there, yellow = started / waiting, orange = needs the director (sign, submit, check), dashed = not needed this month.
   When every box on a card is green (or marked not needed), the card says Ready to report.
   Also: Cleaning Charts (one card per chart and room, one box per school day) and the Audit Vault (one card per year, one box per month).
   Uses the same reporting-api.php actions as before (list, check, upload, getfile, monthstatus, weeks) plus cleanmonth. Nothing new is stored
   except a checklist key "na_<item>" when a director marks an item not needed. */
(function(){
var css='.rb-leg{display:flex;flex-wrap:wrap;gap:12px;font-size:.8rem;margin:8px 0}.rb-leg span{display:inline-flex;align-items:center;gap:5px}.rb-leg i{width:15px;height:15px;border-radius:5px;border:1.5px solid;display:inline-block}'
+'.rb-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(330px,1fr));gap:12px}'
+'.rb-card{background:#fff;border:2px solid var(--line,#e6dcc3);border-radius:16px;padding:12px}.rb-card h3{margin:0 0 4px;font-size:1.05rem;display:flex;justify-content:space-between;gap:6px;align-items:center}'
+'.rb-ready{font-size:.78rem;border-radius:999px;padding:3px 10px;font-weight:800;white-space:nowrap}.rb-ready.y{background:#e8f5e9;color:#1b5e20}.rb-ready.n{background:#ffebee;color:#b71c1c}'
+'.rb-cal{display:grid;grid-template-columns:repeat(auto-fill,minmax(68px,1fr));gap:5px;margin-top:8px}.rb-cal.wk{grid-template-columns:repeat(5,1fr)}.rb-cal.mo{grid-template-columns:repeat(6,1fr)}'
+'.rb-dy{margin:0;font-weight:400;min-width:0;overflow-wrap:break-word;hyphens:auto;min-height:58px;border-radius:10px;border:1px solid #e6dcc3;padding:5px 3px;font-size:.66rem;line-height:1.15;text-align:center;background:#fff;cursor:pointer;font-family:inherit;color:#222}'
+'.rb-dy b{display:block;font-size:.74rem;margin-bottom:2px}.rb-dy .tg{font-weight:800}'
+'.rb-dy.ok{background:#e8f5e9;border-color:#a5d6a7}.rb-dy.ok .tg{color:#2e7d32}.rb-dy.red{background:#ffebee;border:2px solid #c62828}.rb-dy.red .tg{color:#c62828}'
+'.rb-dy.yel{background:#fffde7;border:2px solid #f9a825}.rb-dy.yel .tg{color:#8d6e00}.rb-dy.or{background:#fff3e0;border:2px solid #ef6c00}.rb-dy.or .tg{color:#e65100}'
+'.rb-dy.na{background:transparent;border:1px dashed #cfc6b8;color:#9e9589}.rb-dy.off{background:transparent;border:1px dashed #e3dccf;color:#c8bfb4;cursor:default}.rb-dy.add{background:#fafafa;border:2px dashed #9e9e9e;color:#555}'
+'.rb-dy:not(.off):hover{outline:2px solid #4e342e}'
+'.rb-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:8px 0}.rb-bar select,.rb-bar label{font-size:.95rem}'
+'.rb-ov{position:fixed;inset:0;background:rgba(30,20,10,.45);display:flex;align-items:flex-start;justify-content:center;z-index:70;overflow:auto;padding:22px 10px}'
+'.rb-sh{background:#fff;border-radius:16px;max-width:500px;width:100%;padding:16px;box-shadow:0 10px 40px rgba(0,0,0,.25)}.rb-sh h3{margin:0 0 4px}.rb-sh .bt{display:flex;flex-direction:column;gap:8px;margin-top:14px}'
+'.rb-sh button,.rb-sh a.b,.rb-sh label.b{display:block;text-align:center;border:0;border-radius:12px;padding:12px;font-size:1rem;font-weight:800;cursor:pointer;text-decoration:none;color:#fff;background:#37474f}'
+'.rb-sh .g{background:#2e7d32}.rb-sh .bl{background:#1565c0}.rb-sh .gr{background:#eceff1;color:#222}.rb-sh .pu{background:#6a1b9a}';
var st=document.createElement('style');st.textContent=css;document.head.appendChild(st);
var E=function(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});};
var LEG='<div class="rb-leg"><span><i style="background:#e8f5e9;border-color:#a5d6a7"></i>Done</span><span><i style="background:#ffebee;border-color:#c62828"></i>Not there yet</span><span><i style="background:#fffde7;border-color:#f9a825"></i>Started / waiting</span><span><i style="background:#fff3e0;border-color:#ef6c00"></i>Needs the director</span><span><i style="border-style:dashed;border-color:#9e9589"></i>Not needed this month</span></div>';
var CUR={};

/* ---------- Monthly Reporting ---------- */
var RX={sheets:/sign|attend/i, app:/free|reduced|f ?& ?r|applic/i, rec:/receipt|walmart|sam'?s|publix|aldi|costco|milk|invoice/i, roster:/roster|sign.?in|sign.?out/i, sr:/\bsr\b|school readiness/i, vpk:/vpk/i, meet:/meeting|agenda/i};
function files(m,c,rx){return (mdata(m).files||[]).filter(function(f){return f.cat===c&&!sup(m,f)&&(!rx||rx.test(f.name));});}
function wkInMonth(m){return (typeof WK!=='undefined'?WK:[]).filter(function(w){return w.monday.slice(0,7)===m||w.friday.slice(0,7)===m;});}
function boxes(m,s){
 var ck=mdata(m).checklist||{},f=s.forms||{},sk=s.skip||[],KIDF=['INFANTFEED','MEDICAL','DIETARY'];
 var pst=function(k){return f[k]?'done':(k==='REVIEW'&&s.submitted)?'done':(sk.indexOf(k)>-1||(s.submitted&&!f[k])||(KIDF.indexOf(k)>-1&&!f[k]))?'na':'open';};
 var C={elc:[],food:[],dcf:[],other:[]};
 var add=function(c,b){C[c].push(b);};
 var fileBox=function(c,key,label,rx,hint,link){var fl=files(m,c,rx);add(c,{key:key,label:label,cat:c,hint:hint,link:link,auto:fl.length?['ok',fl.length+' filed']:null,files:fl,prefix:label+' - '});};
 /* ELC / School Readiness / VPK */
 add('elc',{key:'elc_att',label:'ELC attendance',hint:'ELC attendance submitted in the ELC portal. Run "do ELC" or have Charles do it.',cat:'elc'});
 var e=s.elc;add('elc',{key:'elc_tablet',label:'Tablet sign-ins',cat:'elc',hint:'Every child has a sign-in and sign-out time on the Bear Line tablet. Fix them in Month-End Reconciliation.',auto:s.error?null:(!e?['red','No data']:(e.incomplete?['yel',e.incomplete+' missing a time']:['ok','All complete']))});
 fileBox('elc','elc_sheets','Sign-in sheets',RX.sheets,'Month-end sign-in/out sheets filed (built on the 1st, rebuilt on the 2nd).');
 add('elc',{key:'elc_tuition',label:'ELC deposits',hint:'ELC deposits and Tuition Express reconciled (tuition audit).',cat:'elc'});
 fileBox('elc','elc_sr','School Readiness report',RX.sr,'School Readiness monthly report done.');
 fileBox('elc','elc_vpk','VPK report',RX.vpk,'VPK monthly report / attendance done.');
 /* Food Program */
 fileBox('food','food_signed','Applications',RX.app,'Signed Free & Reduced applications and parent forms filed. Parents can sign on screen from the full list below.');
 var rc=files(m,'food',RX.rec);
 rc.forEach(function(x,i){add('food',{key:'',label:'Receipt '+(i+1),cat:'food',file:x,auto:['ok',x.name.replace(/\.[^.]+$/,'').slice(0,22)],hint:x.name});});
 add('food',{key:'food_receipts',label:rc.length?'All receipts in':'Receipts',cat:'food',prefix:'Receipt - ',hint:'Upload every food, supply and milk receipt for the month. Mark this done once they are all in.',auto:rc.length?['yel',rc.length+' filed · tap when all in']:null});
 add('food',{key:'',label:'➕ Add a receipt',cat:'food',prefix:'Receipt - ',addbox:1,hint:'Take a photo of a receipt or upload a PDF.'});
 add('food',{key:'food_meals',label:'Daily meals',cat:'food',hint:'All daily meals recorded and saved in KidKare (save only, never submit).',link:'dcf.html?tab=food&from=rep',auto:s.meals?(s.meals.days?['yel',s.meals.days+' days saved']:['red','None saved']):null});
 var w=s.wksign;if(w&&w.need>0)add('food',{key:'food_wk',label:'Weekly meal counts',cat:'food',hint:'Every Weekly Attendance & Meal Count report signed and dated by a director or staff.'+(w.open.length?' Not signed yet: '+w.open.map(function(o){return o.room+' (week of '+o.week+')';}).join(', '):''),link:w.open.length?'dcf.html?tab=att&date='+w.open[0].week+'&from=rep':'dcf.html?tab=att&from=rep',auto:w.open.length?['or',w.open.length+' to sign']:['ok','All signed']});
 var pdone=0;PF.forEach(function(p){var t=pst(p[0]);if(t!=='open')pdone++;add('food',{key:'pf_'+p[0].toLowerCase(),label:p[1],cat:'food',link:'dcf.html?tab=pack&form='+p[0]+'&from=rep',hint:'Month-End Packet form. Tap Open to fill it in.',auto:t==='done'?['ok','Saved']:t==='na'?['na','Not needed']:['red','Not done']});});
 add('food',{key:'food_spend',label:'50% spend-down',cat:'food',hint:'50% spend-down checked.'});
 add('food',{key:'food_packet',label:'Packet submitted',cat:'food',link:'dcf.html?tab=pack&from=rep',hint:'Month-End Packet complete and submitted.',auto:s.submitted?['ok','Submitted']:(PF.length&&pdone===PF.length?['or','Ready · submit it']:null)});
 add('food',{key:'food_claim',label:'Claim to sponsor',cat:'food',hint:'Claim submitted to the sponsor (director, in KidKare).'});
 /* DCF / Licensing */
 fileBox('dcf','dcf_roster','Room rosters',RX.roster,'Room Sign-In/Out rosters for the month filed.');
 add('dcf',{key:'dcf_trans',label:'Transportation logs',cat:'dcf',hint:'Transportation logs filed.',link:'dcf.html?tab=trans&from=rep'});
 var drillMiss=(typeof WKM!=='undefined'?WKM:[]).some(function(x){return x.month===m;});
 add('dcf',{key:'dcf_drill',label:'Fire drill',cat:'dcf',hint:'Fire / emergency drill logged for the month.',link:'dcf.html?tab=drill&date='+m+'-15',auto:drillMiss?['red','Not logged']:null});
 wkInMonth(m).forEach(function(x){var i=(typeof WK!=='undefined'?WK:[]).indexOf(x);var a=new Date(x.monday+'T12:00');add('dcf',{key:'',label:'Week of '+(a.getMonth()+1)+'/'+a.getDate(),cat:'dcf',wk:i,hint:'Weekly facility checklists (cleaning, bathrooms, inspections). '+x.rows.length+' collected'+((x.missing||[]).length?', '+x.missing.length+' not filled in':'')+'.',auto:x.signed?['ok','Signed']:((x.missing||[]).length?['red',x.missing.length+' missing']:(x.rows.length?['or','Sign it']:['red','Nothing yet']))});});
 add('dcf',{key:'dcf_facility',label:'Facility report',cat:'dcf',hint:'Facility checklists / monthly compliance report filed.'});
 add('dcf',{key:'dcf_incident',label:'Incident reports',cat:'dcf',hint:'Incident / accident reports filed (mark Not needed if there were none).'});
 add('dcf',{key:'dcf_drills',label:'Certs & license dates',cat:'dcf',hint:'Drills, staff certifications and license dates checked.'});
 add('dcf',{key:'dcf_binder',label:'DCF binder',cat:'dcf',hint:'DCF binder complete for the month.',link:'dcf.html'});
 /* Staff meetings & other */
 fileBox('other','other_meet','Staff meeting',RX.meet,'Staff meeting agenda and sign-in sheet filed.');
 files(m,'other').filter(function(x){return !RX.meet.test(x.name);}).forEach(function(x){add('other',{key:'',label:'File',cat:'other',file:x,auto:['ok',x.name.slice(0,22)],hint:x.name});});
 add('other',{key:'',label:'➕ Add a file',cat:'other',addbox:1,hint:'Upload anything else for this month.'});
 /* status for each box */
 Object.keys(C).forEach(function(c){C[c].forEach(function(b){var na=b.key&&ck['na_'+b.key],dn=b.key&&ck[b.key];
  if(b.addbox){b.s='add';b.t='Tap to add';}
  else if(na){b.s='na';b.t='Not needed';b.who=na;}
  else if(dn){b.s='ok';b.t='Done ✓';b.who=dn;}
  else if(b.auto){b.s=b.auto[0]==='na'?'na':b.auto[0];b.t=b.auto[1];}
  else{b.s='red';b.t='Not done';}});});
 return C;}
function card(c,list,ci){var need=list.filter(function(b){return b.s!=='add'&&b.s!=='ok'&&b.s!=='na';}).length;
 return '<div class="rb-card" style="border-top:6px solid '+CATS[c].c+'"><h3><span>'+E(CATS[c].t)+'</span><span class="rb-ready '+(need?'n':'y')+'">'+(need?need+' to go':'✅ Ready to report')+'</span></h3>'
 +'<div class="rb-cal">'+list.map(function(b,i){return '<button type="button" class="rb-dy '+b.s+'" onclick="RB.tap(\''+c+'\','+i+')"><b>'+E(b.label)+'</b><span class="tg">'+E(b.t)+'</span></button>';}).join('')+'</div></div>';}
async function month(m){var el=document.getElementById('rbBoard');if(!el)return;
 var s=STAT[m];if(!s){el.innerHTML='<div class="none">Checking what is done for '+E(lbl(m))+'…</div>';try{s=await api('monthstatus',{month:m});}catch(e){s={error:e.message};}STAT[m]=s;}
 if(MON!==m)return;CUR.m=m;CUR.C=boxes(m,s);
 var all=[].concat(CUR.C.elc,CUR.C.food,CUR.C.dcf,CUR.C.other).filter(function(b){return b.s!=='add';});var n={ok:0,red:0,yel:0,or:0,na:0};all.forEach(function(b){n[b.s]=(n[b.s]||0)+1;});
 el.innerHTML=(s.error?'<div class="msg err" style="display:block">Some automatic checks could not load ('+E(s.error)+'). Tap boxes to mark them by hand.</div>':'')
 +'<div style="display:flex;gap:8px;flex-wrap:wrap;margin:6px 0"><span class="pill" style="background:#e8f5e9;color:#1b5e20;font-size:.9rem;padding:6px 12px"><b>'+(n.ok+n.na)+'</b> done</span><span class="pill" style="background:#ffebee;color:#b71c1c;font-size:.9rem;padding:6px 12px"><b>'+n.red+'</b> not there</span><span class="pill" style="background:#fffde7;color:#8d6e00;font-size:.9rem;padding:6px 12px"><b>'+n.yel+'</b> waiting</span><span class="pill" style="background:#fff3e0;color:#e65100;font-size:.9rem;padding:6px 12px"><b>'+n.or+'</b> need you</span></div>'
 +LEG+'<div class="rb-grid">'+['elc','food','dcf','other'].map(function(c,i){return card(c,CUR.C[c],i);}).join('')+'</div>';}
function sheet(title,body,btns){close();var o=document.createElement('div');o.className='rb-ov';o.id='rbov';o.onclick=function(ev){if(ev.target===o)close();};
 o.innerHTML='<div class="rb-sh"><h3>'+title+'</h3>'+body+'<div class="bt">'+btns+'<button class="gr" onclick="RB.close()">Close</button></div></div>';document.body.appendChild(o);}
function close(){var o=document.getElementById('rbov');if(o)o.remove();}
function tap(c,i){var b=CUR.C[c][i],m=CUR.m,bt='';
 var body='<div class="sub" style="margin:0">'+E(CATS[c].t)+' · '+E(lbl(m))+'</div><p>'+E(b.hint||'')+'</p>'+(b.who&&b.who.by?'<p class="sub">Marked by '+E(b.who.by)+(b.who.at?' · '+new Date(b.who.at).toLocaleDateString():'')+'</p>':'');
 if(b.files&&b.files.length)body+='<div>'+b.files.map(function(x){return '<div class="f"><span>📄 '+E(x.name)+'</span><button onclick="dl(\''+m+'\',\''+x.cat+'\',decodeURIComponent(\''+encodeURIComponent(x.name)+'\'))">Open</button></div>';}).join('')+'</div>';
 if(b.file)bt+='<button class="bl" onclick="dl(\''+m+'\',\''+b.file.cat+'\',decodeURIComponent(\''+encodeURIComponent(b.file.name)+'\'))">📄 Open it</button>';
 if(b.wk!=null&&b.wk>-1)bt+='<button class="or" style="background:#e65100" onclick="RB.close();wkGrid('+b.wk+')">✍ See the week, fill in, sign</button>';
 if(b.link)bt+='<a class="b bl" href="'+E(b.link)+'">Open it →</a>';
 if(!b.file&&b.wk==null)bt+='<label class="b pu">📷 Take a photo or upload<input type="file" multiple hidden accept=".pdf,.jpg,.jpeg,.png,.docx,.xlsx,image/*" onchange="RB.up(\''+b.cat+'\',\''+E((b.prefix||(b.label+' - ')).replace(/'/g,''))+'\',this)"></label>';
 if(b.key&&!b.addbox){var ck=mdata(m).checklist||{};
  bt+=ck[b.key]?'<button class="gr" onclick="RB.mark(\''+b.key+'\',0)">↩ Undo done</button>':'<button class="g" onclick="RB.mark(\''+b.key+'\',1)">✓ Mark done</button>';
  bt+=ck['na_'+b.key]?'<button class="gr" onclick="RB.mark(\'na_'+b.key+'\',0)">↩ It is needed after all</button>':'<button class="gr" onclick="RB.mark(\'na_'+b.key+'\',1)">➖ Not needed this month</button>';}
 sheet(E(b.label),body,bt);}
async function mark(key,on){close();await tick(key,!!on);}
async function upl(cat,prefix,inp){var fs=[].slice.call(inp.files);close();if(!fs.length)return;var n=0;
 for(var k=0;k<fs.length;k++){var f=fs[k];if(f.size>12*1024*1024){say(f.name+' is over 12 MB, skipped.',true);continue;}
  say('Uploading '+f.name+' ('+(k+1)+' of '+fs.length+')…');
  try{var b64=await new Promise(function(ok,no){var r=new FileReader();r.onload=function(){ok(String(r.result).split(',')[1]);};r.onerror=no;r.readAsDataURL(f);});
   var nm=f.name;if(/^image\.|^IMG_|^\d+\.|^photo/i.test(nm)||!/[a-z]{3}/i.test(nm.replace(/\.[^.]+$/,'')))nm=prefix+new Date().toISOString().slice(0,10)+(fs.length>1?' '+(k+1):'')+nm.slice(nm.lastIndexOf('.'));else nm=prefix+nm;
   await api('upload',{month:MON,cat:cat,name:nm,b64:b64});n++;}catch(e){say(f.name+': '+e.message,true);await load();return;}}
 say('Filed ✔ '+n+' file'+(n===1?'':'s'));await load();}

/* ---------- Cleaning Charts ---------- */
var CL={m:'',d:null,f:'',r:'',att:false};
var CS={ok:['ok','Done ✓'],bad:['or','Issue flagged'],miss:['red','Not done'],today:['yel','Today'],future:['off',''],closed:['off','Closed']};
async function clean(){var el=document.getElementById('rbClean');if(!el)return;
 if(!CL.m){var d=new Date();CL.m=d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0');}
 var opts=monthsList().slice(0,14).map(function(m){return '<option value="'+m+'"'+(m===CL.m?' selected':'')+'>'+lbl(m)+'</option>';}).join('');
 var head='<div class="rb-bar"><b>Month:</b><select onchange="RB.cm(this.value)">'+opts+'</select>';
 if(!CL.d||CL.d.month!==CL.m){el.innerHTML=head+'</div><div class="none">Loading the cleaning charts…</div>';try{CL.d=await api('cleanmonth',{month:CL.m});}catch(e){el.innerHTML=head+'</div><div class="msg err" style="display:block">'+E(e.message)+'</div>';return;}}
 var d=CL.d,types=[],rooms=[];d.cards.forEach(function(c){if(types.indexOf(c.type)<0)types.push(c.type);if(rooms.indexOf(c.label)<0)rooms.push(c.label);});
 head+='<select onchange="RB.cf(\'f\',this.value)"><option value="">All charts</option>'+types.map(function(t){return '<option'+(CL.f===t?' selected':'')+'>'+E(t)+'</option>';}).join('')+'</select>'
  +'<select onchange="RB.cf(\'r\',this.value)"><option value="">All rooms and areas</option>'+rooms.map(function(t){return '<option'+(CL.r===t?' selected':'')+'>'+E(t)+'</option>';}).join('')+'</select>'
  +'<label><input type="checkbox" '+(CL.att?'checked':'')+' onchange="RB.cf(\'att\',this.checked)"> Needs attention only</label></div>';
 var tot={ok:0,or:0,red:0};var cards=d.cards.map(function(c,ci){c.ci=ci;c.cnt={ok:0,or:0,red:0};c.cells.forEach(function(x){var s=CS[x.s][0];if(c.cnt[s]!=null)c.cnt[s]++;});return c;})
  .filter(function(c){return (!CL.f||c.type===CL.f)&&(!CL.r||c.label===CL.r)&&(!CL.att||c.cnt.red||c.cnt.or);});
 cards.forEach(function(c){tot.ok+=c.cnt.ok;tot.or+=c.cnt.or;tot.red+=c.cnt.red;});
 var wd=['Mon','Tue','Wed','Thu','Fri'];
 el.innerHTML=head+'<div style="display:flex;gap:8px;flex-wrap:wrap;margin:6px 0"><span class="pill" style="background:#e8f5e9;color:#1b5e20;font-size:.9rem;padding:6px 12px"><b>'+tot.ok+'</b> days done</span><span class="pill" style="background:#ffebee;color:#b71c1c;font-size:.9rem;padding:6px 12px"><b>'+tot.red+'</b> not done</span><span class="pill" style="background:#fff3e0;color:#e65100;font-size:.9rem;padding:6px 12px"><b>'+tot.or+'</b> issues to check</span></div>'
 +'<div class="rb-leg"><span><i style="background:#e8f5e9;border-color:#a5d6a7"></i>Done</span><span><i style="background:#ffebee;border-color:#c62828"></i>Not done (tap to fill it in)</span><span><i style="background:#fff3e0;border-color:#ef6c00"></i>Issue flagged (check it)</span><span><i style="background:#fffde7;border-color:#f9a825"></i>Today</span></div>'
 +(cards.length?'<div class="rb-grid">'+cards.map(function(c){var first=new Date(c.cells[0].d+'T12:00').getDay()-1,pad='';for(var k=0;k<first;k++)pad+='<div></div>';
  return '<div class="rb-card"><h3><span>'+E(c.type)+'<div class="sub" style="margin:0;font-weight:400">'+E(c.label)+'</div></span><span class="rb-ready '+(c.cnt.red||c.cnt.or?'n':'y')+'">'+(c.cnt.red?c.cnt.red+' not done':c.cnt.or?c.cnt.or+' to check':'✅ All done')+'</span></h3>'
  +'<div class="rb-cal wk">'+wd.map(function(x){return '<div style="text-align:center;font-size:.7rem;color:#777;font-weight:700">'+x+'</div>';}).join('')+pad
  +c.cells.map(function(x,k){var v=CS[x.s];return '<button type="button" class="rb-dy '+v[0]+'"'+(v[0]==='off'?'':' onclick="RB.ct('+c.ci+','+k+')"')+'><b>'+(+x.d.slice(8))+'</b><span class="tg">'+v[1]+'</span>'+(x.by?'<span style="display:block;font-size:.6rem;color:#666">'+E(x.by.split(',')[0].split(' ')[0])+'</span>':'')+'</button>';}).join('')+'</div></div>';}).join('')+'</div>':'<div class="none">Nothing matches.</div>');}
function ct(ci,k){var c=CL.d.cards[ci],x=c.cells[k],v=CS[x.s],dd=new Date(x.d+'T12:00');
 var url='dcf.html?date='+x.d+'&cell='+encodeURIComponent(c.form+'|'+x.d+'|'+c.room)+'&from=rep';
 sheet(E(c.type),'<div class="sub" style="margin:0">'+E(c.label)+' · '+dd.toLocaleDateString('en-US',{weekday:'long',month:'long',day:'numeric'})+'</div><p><b>'+E(v[1]||'')+'</b>'+(x.by?' · by '+E(x.by):'')+'</p>'
  +(x.s==='miss'?'<p>This chart was not filled in. If it was done, fill it in now (only mark what was really done that day).</p>':x.s==='bad'?'<p>Someone marked an item as needing attention. Open it to see what and fix it.</p>':''),
  '<a class="b '+(x.s==='miss'?'pu':'bl')+'" href="'+url+'">'+(x.s==='miss'?'✏️ Fill in this day':x.s==='ok'?'👀 See it / change it':'👀 Open it')+'</a>');}

/* ---------- Audit Vault ---------- */
function vault(){var el=document.getElementById('rbVault');if(!el)return;var ms=monthsList(),now=new Date(),cur=now.getFullYear()+'-'+String(now.getMonth()+1).padStart(2,'0');var yrs={};
 ms.forEach(function(m){(yrs[m.slice(0,4)]=yrs[m.slice(0,4)]||[]).push(m);});
 el.innerHTML='<div class="rb-leg"><span><i style="background:#e8f5e9;border-color:#a5d6a7"></i>ELC, Food Program and DCF all filed (⭐ = combined)</span><span><i style="background:#fffde7;border-color:#f9a825"></i>Some sections filed</span><span><i style="background:#ffebee;border-color:#c62828"></i>Nothing filed</span></div><div class="rb-grid">'
 +Object.keys(yrs).sort().reverse().map(function(y){var list=yrs[y].slice().sort(),cells=[],g=0;for(var k=1;k<=12;k++){var m=y+'-'+String(k).padStart(2,'0');if(list.indexOf(m)<0){cells.push('<div class="rb-dy off"><b>'+MN[k-1].slice(0,3)+'</b></div>');continue;}
   var d=mdata(m),sec=['elc','food','dcf'].filter(function(c){return d.files.some(function(f){return f.cat===c;});}).length,done=['elc','food','dcf'].filter(function(c){return d.files.some(function(f){return f.cat===c&&isDone(f);});}).length;
   var s=m===cur?'yel':sec===3?'ok':sec?'yel':'red';if(s==='ok')g++;
   cells.push('<button type="button" class="rb-dy '+s+'" onclick="RB.vm(\''+m+'\')"><b>'+MN[k-1].slice(0,3)+'</b><span class="tg">'+(m===cur?'This month':sec===3?(done===3?'⭐ Complete':'All filed'):sec?sec+' of 3':'Nothing')+'</span><span style="display:block;font-size:.6rem;color:#666">'+d.files.length+' files</span></button>');}
  return '<div class="rb-card"><h3><span>'+y+'</span><span class="rb-ready '+(g===list.length?'y':'n')+'">'+g+' of '+list.length+' months filed</span></h3><div class="rb-cal mo">'+cells.join('')+'</div></div>';}).join('')+'</div>';}
function vm(m){var d=mdata(m),keep=MN[+m.slice(5)-1]+' '+(+m.slice(0,4)+5);
 sheet(E(lbl(m)),'<div class="sub" style="margin:0">Keep until '+E(keep)+'</div>'+Object.keys(CATS).map(function(c){var fl=d.files.filter(function(f){return f.cat===c&&!sup(m,f);});return '<div style="margin:8px 0"><b style="color:'+CATS[c].c+'">'+E(CATS[c].t)+'</b> · '+(fl.length?fl.length+' file'+(fl.length===1?'':'s')+(fl.some(isDone)?' ⭐':''):'<span style="color:#c62828">nothing</span>')+'</div>';}).join(''),
  '<button class="bl" onclick="RB.close();openMonth(\''+m+'\')">📋 Open this month (boxes, add files)</button><button onclick="RB.close();RB.list(\''+m+'\')">📄 See every file</button>');}
function list(m){var y=m.slice(0,4);var yd=document.querySelector('#vault details.ydet[data-y="'+y+'"]');if(!yd)return;yd.open=true;var ms=[].slice.call(yd.querySelectorAll('details.mo'));ms.forEach(function(x){if(x.querySelector('summary').textContent.indexOf(lbl(m))===0){x.open=true;x.scrollIntoView({behavior:'smooth',block:'start'});}});}

window.RB={sheet:sheet,E:E,LEG:LEG,month:month,tap:tap,mark:mark,up:upl,close:close,clean:clean,cm:function(m){CL.m=m;clean();},cf:function(k,v){CL[k]=v;clean();},ct:ct,vault:vault,vm:vm,list:list};
})();
