/* Kitchen sanitizer log and monthly menu chart (11/17/26). Shared by pack.html. */
(function(){
var CSS='.ku .box{background:#fff;border-radius:14px;padding:14px;margin:10px 0;box-shadow:0 1px 4px rgba(0,0,0,.12)}.ku label{display:block;font-weight:700;margin:10px 0 4px}.ku select,.ku input[type=text],.ku input[type=number],.ku input[type=time],.ku textarea{width:100%;font-size:18px;padding:10px;border:2px solid #bbb;border-radius:10px;box-sizing:border-box;font-family:inherit}.ku .pick{display:flex;gap:8px;flex-wrap:wrap}.ku .pick button{flex:1;min-width:130px;font-size:16px;font-weight:800;padding:12px 8px;border:2px solid #bbb;border-radius:12px;background:#f4f4f4}.ku .pick button.on{background:#2e7d4f;color:#fff;border-color:#2e7d4f}.ku .btn{border:0;border-radius:12px;padding:15px 18px;font-size:18px;font-weight:800;background:#355c9a;color:#fff;width:100%;margin-top:10px}.ku .btn.g{background:#2e7d4f}.ku .btn.s{background:#777;margin-top:6px;font-size:15px;padding:11px}.ku .err{color:#b00;font-weight:700;min-height:22px}.ku .ok{color:#1b7a3d;font-weight:800}.ku .sub{color:#555;font-size:14px}.ku .bad{background:#fde8e6;border:2px solid #d33;border-radius:10px;padding:8px;margin:8px 0;font-weight:700;color:#a11}.ku table{width:100%;border-collapse:collapse;font-size:14px}.ku td,.ku th{border:1px solid #ccc;padding:5px;text-align:left;vertical-align:top}.ku tr.o td{background:#fde8e6}.ku .day{border:2px solid #ddd;border-radius:12px;padding:10px;margin:8px 0}.ku .day.t{border-color:#355c9a}.ku .day h4{margin:0 0 6px}.ku .row2{display:flex;gap:8px;align-items:center}.ku .row2 input[type=checkbox]{width:26px;height:26px}';
function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
function css(){if(!document.getElementById('ku-css')){var s=document.createElement('style');s.id='ku-css';s.textContent=CSS;document.head.appendChild(s)}}
function now12(){var d=new Date(),h=d.getHours(),m=d.getMinutes();return(h%12||12)+':'+(m<10?'0':'')+m+' '+(h<12?'AM':'PM')}
function nice(d){var p=d.split('-');return +p[1]+'/'+(+p[2])+'/'+p[0]}
var RANGES={'Quat (quaternary ammonium)':[200,400],'Chlorine (bleach)':[50,100]};
window.KitchenUI={
 mountYear:function(el,o){var INFO=(window.MENU_DATA||{})[o.school]||null,PDF='files/food-program/menus/';
  function e(x){return String(x==null?'':x).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
  function mn(m){var p=m.split('-');return['January','February','March','April','May','June','July','August','September','October','November','December'][+p[1]-1]+' '+p[0]}
  if(!INFO||!INFO.pdfs){el.innerHTML='<div class="sec"><h2>📅 Yearly Menus</h2><div class="sub">No menus are loaded for this school yet.</div></div>';return}
  var now=new Date(),cm=now.getFullYear()+'-'+('0'+(now.getMonth()+1)).slice(-2),b='display:block;text-decoration:none;color:#3b2a1a;background:#fff;border:1.5px solid #e6dcc6;border-radius:12px;padding:14px 10px;text-align:center;font-weight:800;font-size:17px';
  var h='<div class="sec"><h2>📅 Yearly Menus: '+e(INFO.name||o.school)+'</h2><div class="sub">This school\'s own planned menu for every month, with the infant menu and an empty substitution box under every day. Tap a month to open or print it.</div>';
  if(INFO.pdfAll)h+='<a target="_blank" rel="noopener" href="'+PDF+INFO.pdfAll+'.pdf" style="'+b+';background:#2e7d32;color:#fff;border-color:#2e7d32;margin:10px 0">📚 The whole year (every month in one file)</a>';
  if(INFO.pdfKidKare)h+='<a target="_blank" rel="noopener" href="'+PDF+INFO.pdfKidKare+'.pdf" style="'+b+';background:#1565c0;color:#fff;border-color:#1565c0;margin:0 0 10px">🖨️ KidKare menu printout (Dec 2026 to Dec 2027, straight from KidKare)</a>';
  h+='<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;margin-top:8px">'+INFO.pdfs.map(function(x){var on=x[0]===cm;return'<a target="_blank" rel="noopener" href="'+PDF+x[1]+'.pdf" style="'+b+(on?';border-color:#e65100;background:#fff3e0':'')+'">'+e(mn(x[0]))+(on?'<small style="display:block;font-weight:600;color:#e65100;font-size:12px">This month</small>':'')+'</a>'}).join('')+'</div>';
  h+='<div class="sub" style="margin-top:10px">To change a meal or type a substitution, use the 🍽️ Monthly Menu Chart tile.</div></div>';el.innerHTML=h},
mountSan:function(el,o){css();
 var st={type:'Quat (quaternary ammonium)',list:null,msg:'',err:'',inr:true};
 function ld(){o.post({act:'san_list'}).then(function(r){st.list=r.list||[];draw()}).catch(function(){st.list=[];draw()})}
 function draw(){
  var rg=RANGES[st.type],h='<div class="ku"><div class="box"><h3 style="margin:0 0 4px">Sanitizer test strip log</h3><div class="sub">Test the sanitizer water with a strip, then write the number here.</div>';
  h+='<label>Your name</label><input type="text" id="ksn" value="'+esc(st.name||'')+'">';
  h+='<label>Where did you test?</label><select id="ksa">'+['Kitchen sanitizer bucket','Three-compartment sink','Classroom spray bottle','Table-wipe bucket','Bathroom','Other'].map(function(a){return'<option'+(st.area===a?' selected':'')+'>'+a+'</option>'}).join('')+'</select>';
  h+='<label>Sanitizer</label><div class="pick">'+['Quat (quaternary ammonium)','Chlorine (bleach)','Other'].map(function(t){return'<button class="'+(st.type===t?'on':'')+'" data-t="'+esc(t)+'">'+esc(t)+'</button>'}).join('')+'</div>';
  if(rg)h+='<div class="sub" style="margin-top:6px">Safe range: '+rg[0]+' to '+rg[1]+' ppm</div>';
  else h+='<label>Safe range on the label</label><input type="text" id="ksr" placeholder="example: 100 to 200 ppm" value="'+esc(st.range||'')+'"><div class="row2" style="margin-top:8px"><input type="checkbox" id="ksi"'+(st.inr?' checked':'')+'><b>Reading is in the safe range</b></div>';
  h+='<label>Test strip reading (ppm)</label><input type="number" id="ksp" inputmode="numeric" value="'+esc(st.ppm||'')+'">';
  h+='<div id="ksw"></div><label>If it was off: what did you do?</label><input type="text" id="ksx" placeholder="remixed, tested again, now 250" value="'+esc(st.act||'')+'">';
  h+='<div class="err">'+esc(st.err)+'</div><div class="ok">'+esc(st.msg)+'</div><button class="btn g" id="kss">Save reading</button></div>';
  h+='<div class="box"><h3 style="margin:0 0 6px">Last 31 days</h3>';
  if(st.list===null)h+='<div class="sub">Loading...</div>';else if(!st.list.length)h+='<div class="sub">No readings yet.</div>';
  else{h+='<table><tr><th>Date</th><th>Time</th><th>Where</th><th>ppm</th><th>By</th></tr>'+st.list.map(function(x){return'<tr class="'+(x.ok?'':'o')+'"><td>'+nice(x.date)+'</td><td>'+esc(x.time)+'</td><td>'+esc(x.area)+'<br><span class="sub">'+esc(x.type)+'</span></td><td>'+esc(x.ppm)+(x.ok?'':'<br>OUT'+(x.action?': '+esc(x.action):''))+'</td><td>'+esc(x.by)+'</td></tr>'}).join('')+'</table>';h+='<button class="btn s" id="ksp2">Print this log</button>'}
  h+='</div></div>';el.innerHTML=h;
  var $=function(i){return el.querySelector('#'+i)};
  [].forEach.call(el.querySelectorAll('.pick button'),function(b){b.onclick=function(){keep();st.type=b.getAttribute('data-t');draw()}});
  function keep(){st.name=$('ksn').value;st.area=$('ksa').value;st.ppm=$('ksp').value;st.act=$('ksx').value;if($('ksr')){st.range=$('ksr').value;st.inr=$('ksi').checked}}
  var pp=$('ksp');pp.oninput=function(){var v=+pp.value,w=$('ksw');if(rg&&pp.value!==''&&(v<rg[0]||v>rg[1]))w.innerHTML='<div class="bad">Outside the safe range ('+rg[0]+' to '+rg[1]+'). Remix, test again and write what you did below.</div>';else w.innerHTML=''};pp.oninput();
  $('kss').onclick=function(){keep();st.err='';st.msg='';
   if(!st.name.trim()||st.ppm===''){st.err='Type your name and the strip reading.';draw();return}
   $('kss').disabled=true;$('kss').textContent='Saving...';
   o.post({act:'san_add',name:st.name,area:st.area,type:st.type,ppm:+st.ppm,time:now12(),action:st.act,range:st.range||'',inrange:st.inr?1:0}).then(function(r){
    if(r&&r.ok){st.msg=r.inrange?'Saved. In the safe range.':'Saved. Reading was outside the safe range.';st.ppm='';st.act='';ld()}else{st.err=(r&&r.error)||'Did not save.';}draw()}).catch(function(){st.err='No connection. Try again.';draw()})};
  var pr=$('ksp2');if(pr)pr.onclick=function(){PL.gate(ksPrint)};function ksPrint(){var w=window.open('','_blank');if(!w)return;w.document.write('<html><head><title>Sanitizer Log</title><style>body{font-family:Arial;padding:20px}table{border-collapse:collapse;width:100%}td,th{border:1px solid #333;padding:5px;font-size:12px}</style></head><body><h2>Sanitizer Test Strip Log</h2><table><tr><th>Date</th><th>Time</th><th>Where</th><th>Sanitizer</th><th>Range</th><th>ppm</th><th>In range</th><th>Action</th><th>By</th></tr>'+st.list.map(function(x){return'<tr><td>'+nice(x.date)+'</td><td>'+esc(x.time)+'</td><td>'+esc(x.area)+'</td><td>'+esc(x.type)+'</td><td>'+esc(x.range)+'</td><td>'+esc(x.ppm)+'</td><td>'+(x.ok?'Yes':'NO')+'</td><td>'+esc(x.action)+'</td><td>'+esc(x.by)+'</td></tr>'}).join('')+'</table></body></html>');w.document.close();w.focus();w.print()};
 }
 draw();ld();
},
mountMenu:function(el,o){css();
 var INFO=(window.MENU_DATA||{})[o.school]||null,PDF='files/food-program/menus/';
 var d0=new Date(),st={month:d0.getFullYear()+'-'+('0'+(d0.getMonth()+1)).slice(-2),days:{},name:'',msg:'',err:''};
 function wk(m){var p=m.split('-'),y=+p[0],mo=+p[1]-1,out=[],n=new Date(y,mo+1,0).getDate();for(var i=1;i<=n;i++){var g=new Date(y,mo,i).getDay();if(g>0&&g<6)out.push(m+'-'+('0'+i).slice(-2))}return out}
 function plan(dt){return(INFO&&INFO.days&&INFO.days[dt])||{}}
 function shift(k){var p=st.month.split('-'),d=new Date(+p[0],+p[1]-1+k,1);st.month=d.getFullYear()+'-'+('0'+(d.getMonth()+1)).slice(-2);ld()}
 /* saved entries win; empty days are filled from the planned menu */
 function ld(){st.days=null;st.msg='';st.err='';draw();o.post({act:'menu_get',month:st.month}).then(function(r){var sv=(r&&r.days)||{},o2={};wk(st.month).forEach(function(dt){var x=sv[dt],pl=plan(dt);if(x&&(x.b||x.l||x.s||x.chg||x.served))o2[dt]=x;else if(pl.b||pl.l||pl.s)o2[dt]={b:pl.b||'',l:pl.l||'',s:pl.s||'',served:false,chg:'',planned:1}});st.days=o2;draw()}).catch(function(){st.days={};st.err='Could not load.';draw()})}
 function grab(){if(!st.days)return;[].forEach.call(el.querySelectorAll('.day'),function(c){var dt=c.getAttribute('data-d');st.days[dt]={b:c.querySelector('.b').value,l:c.querySelector('.l').value,s:c.querySelector('.s').value,served:c.querySelector('.sv').checked,chg:c.querySelector('.c').value}});var n=el.querySelector('#kmn');if(n)st.name=n.value}
 function kkHtml(){var n=INFO&&INFO.kk&&INFO.kk[st.month],sl=INFO&&INFO.kkSlug;
  if(!n||!sl)return '<div class="bad" style="background:#fff3e0;border-color:#e65100;color:#8a4b00">The KidKare menu for '+mname(st.month)+' is not loaded here yet. Check KidKare for this month.</div>';
  var pdf=PDF+sl+'-kidkare-'+st.month+'.pdf',h='<div style="margin:10px 0 6px;padding:10px;border:3px solid #1565c0;border-radius:14px;background:#e3f0fd"><div style="font-weight:800;font-size:18px;color:#0d47a1">🥕 KidKare menu: '+mname(st.month)+'</div><div class="sub" style="margin:2px 0 8px">This is the official menu from KidKare. Tap a page to make it bigger.</div>';
  for(var i=1;i<=n;i++){var im=PDF+'kidkare/'+sl+'-'+st.month+'-'+i+'.jpg';h+='<a href="'+im+'" target="_blank" rel="noopener"><img src="'+im+'" alt="KidKare menu page '+i+'" loading="lazy" style="width:100%;display:block;margin:0 0 8px;border:1px solid #bbb;border-radius:8px;background:#fff"></a>'}
  return h+'<a class="btn" style="display:block;text-align:center;text-decoration:none;margin-top:4px" target="_blank" rel="noopener" href="'+pdf+'">🖨️ Open or print the KidKare menu</a></div>'}
 function mname(m){var p=m.split('-');return['January','February','March','April','May','June','July','August','September','October','November','December'][+p[1]-1]+' '+p[0]}
 function printDays(){var o2={};wk(st.month).forEach(function(dt){var x=st.days[dt]||{},pl=plan(dt);o2[dt]={b:x.b,l:x.l,s:x.s,chg:x.chg,wk:pl.wk,closed:pl.closed,note:pl.note}});return o2}
 function draw(){
  var today=d0.getFullYear()+'-'+('0'+(d0.getMonth()+1)).slice(-2)+'-'+('0'+d0.getDate()).slice(-2);
  var h='<div class="ku"><div class="box"><div class="row2"><button class="btn s" id="kmp" style="margin:0">&larr;</button><h3 style="margin:0;flex:1;text-align:center">'+mname(st.month)+' Menu</h3><button class="btn s" id="kmn2" style="margin:0">&rarr;</button></div>';
  /* 12/17/26 Mrs. Bear: the month view shows the real KidKare menu first (the official KidKare Monthly Menu Plan pages). */
  h+=kkHtml();
  if(st.days===null)h+='<div class="sub">Loading...</div>';else{
   h+='<h3 style="margin:14px 0 4px">Substitutions</h3><div class="sub">The menu is filled in for you. If you serve something different, write it in the <b>Substitution</b> box for that day and tap Save, so the food program can see what was served. The printed menu shows every substitution under its day.</div><label>Your name</label><input type="text" id="kmn" value="'+esc(st.name)+'">';
   wk(st.month).forEach(function(dt){var x=st.days[dt]||{},pl=plan(dt),p=dt.split('-'),g=new Date(+p[0],+p[1]-1,+p[2]).getDay(),w=['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][g],inf=INFO&&INFO.infant&&INFO.infant[String(g)];
    h+='<div class="day'+(dt===today?' t':'')+'" data-d="'+dt+'"><h4>'+w+' '+(+p[1])+'/'+(+p[2])+(dt===today?' (today)':'')+(pl.wk?' <span class="sub">Week '+esc(pl.wk)+'</span>':'')+(pl.closed?' <span style="color:#c62828">CLOSED'+(pl.closed===true?'':': '+esc(pl.closed))+'</span>':'')+'</h4>'+
     '<input type="text" class="b" placeholder="Breakfast" value="'+esc(x.b)+'" style="margin-bottom:6px"><input type="text" class="l" placeholder="Lunch" value="'+esc(x.l)+'" style="margin-bottom:6px"><input type="text" class="s" placeholder="Snack" value="'+esc(x.s)+'" style="margin-bottom:6px">'+
     (inf?'<div class="sub" style="margin:2px 0 6px">Infants 6&ndash;11 mo: B '+esc(inf[0])+' &middot; L '+esc(inf[1])+' &middot; S '+esc(inf[2])+'</div>':'')+
     '<div class="row2"><input type="checkbox" class="sv"'+(x.served?' checked':'')+'><b>Served as planned</b></div><label style="margin-top:6px">Substitution (what was served instead, and why)</label><textarea class="c" rows="2" placeholder="Example: Lunch: no tuna delivered, served canned chicken instead">'+esc(x.chg)+'</textarea></div>'});
   h+='<div class="err">'+esc(st.err)+'</div><div class="ok">'+esc(st.msg)+'</div><button class="btn g" id="kms">Save this month</button><button class="btn s" id="kmpr">Print this month (official menu with substitutions)</button>'}
  h+='</div>';
  if(INFO&&INFO.pdfs){h+='<div class="box"><h3 style="margin:0 0 6px">Printable menus, whole year</h3><div class="sub">The planned menu for each month, with an empty substitution box under every day to write in by hand.</div><div style="margin-top:8px">'+INFO.pdfs.map(function(x){return'<a class="btn s" style="display:inline-block;width:auto;margin:4px 6px 4px 0;padding:8px 12px;text-decoration:none" target="_blank" rel="noopener" href="'+PDF+x[1]+'.pdf">'+esc(mname(x[0]))+'</a>'}).join('')+(INFO.pdfAll?'<a class="btn s" style="display:inline-block;width:auto;margin:4px 6px 4px 0;padding:8px 12px;text-decoration:none" target="_blank" rel="noopener" href="'+PDF+INFO.pdfAll+'.pdf">All of 2027</a>':'')+'</div></div>'}
  h+='</div>';el.innerHTML=h;
  el.querySelector('#kmp').onclick=function(){grab();shift(-1)};el.querySelector('#kmn2').onclick=function(){grab();shift(1)};
  var sv=el.querySelector('#kms');if(sv){sv.onclick=function(){grab();st.err='';st.msg='';if(!st.name.trim()){st.err='Type your name first.';draw();return}
   var arr=Object.keys(st.days).map(function(k){var x=st.days[k];return{date:k,b:x.b,l:x.l,s:x.s,served:x.served?1:0,chg:x.chg}});
   sv.disabled=true;sv.textContent='Saving...';
   o.post({act:'menu_save',month:st.month,name:st.name,days:arr}).then(function(r){if(r&&r.ok)st.msg='Saved '+r.n+' days.';else st.err=(r&&r.error)||'Did not save.';draw()}).catch(function(){st.err='No connection. Try again.';draw()})};
   el.querySelector('#kmpr').onclick=function(){grab();if(window.MenuPrint)MenuPrint.open({school:o.school,month:st.month,days:printDays(),info:INFO||{name:o.school}})}}
 }
 ld();
}};
})();
