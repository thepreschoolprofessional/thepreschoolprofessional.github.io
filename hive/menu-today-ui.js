/* "What's on the menu today" (12/18/26, Mrs. Bear). One day at a time: breakfast, lunch and snack in color,
   with arrows for the day before / next day, a calendar to pick any day, and a Today button.
   Used by the Kitchen Pack, Director Pack (pack.html) and the Classroom Pack (room.html), both schools.
   Items come from the menu saved in the Monthly Menu Chart (so edits and substitutions show), else hive/menu-data.js. */
(function(){
var CSS='.mt{font-family:inherit}.mt .top{background:#fff;border-radius:16px;padding:12px;box-shadow:0 1px 4px rgba(0,0,0,.12);margin:10px 0}'+
'.mt .nav{display:flex;gap:8px;align-items:center}.mt .nav button{border:0;border-radius:12px;background:#355c9a;color:#fff;font-size:22px;font-weight:800;padding:10px 16px;cursor:pointer}'+
'.mt .nav .dt{flex:1;text-align:center}.mt .nav .dt b{display:block;font-size:22px;line-height:1.2}.mt .nav .dt span{font-size:14px;color:#555}'+
'.mt .row{display:flex;gap:8px;margin-top:10px;align-items:center}.mt .row input[type=date]{flex:1;font-size:18px;padding:9px;border:2px solid #bbb;border-radius:10px;font-family:inherit;min-width:0}'+
'.mt .row button{border:0;border-radius:10px;background:#2e7d4f;color:#fff;font-size:16px;font-weight:800;padding:12px 14px;cursor:pointer;white-space:nowrap}'+
'.mt .meal{border-radius:16px;padding:14px 16px;margin:10px 0;border-left:12px solid;box-shadow:0 1px 4px rgba(0,0,0,.10)}'+
'.mt .meal h3{margin:0 0 6px;font-size:21px;display:flex;align-items:center;gap:8px}.mt .meal h3 small{margin-left:auto;font-size:13px;font-weight:700;opacity:.8}'+
'.mt .meal ul{margin:0;padding:0;list-style:none}.mt .meal li{font-size:20px;font-weight:700;padding:5px 0;border-bottom:1px dashed rgba(0,0,0,.15)}.mt .meal li:last-child{border-bottom:0}'+
'.mt .meal .inf{margin-top:8px;font-size:14px;color:#444;background:rgba(255,255,255,.65);border-radius:8px;padding:6px 8px}'+
'.mt .b{background:#fff4d6;border-color:#f2a900}.mt .b h3{color:#8a5a00}'+
'.mt .l{background:#e3f5e6;border-color:#2e9b4f}.mt .l h3{color:#1b6b34}'+
'.mt .s{background:#ece6fb;border-color:#7b52d3}.mt .s h3{color:#4b2a9a}'+
'.mt .sub2{background:#fde8e6;border:2px solid #d33;border-radius:12px;padding:10px;margin:10px 0;font-weight:700;color:#8a1a14}'+
'.mt .closed{background:#fde8e6;border:3px solid #c62828;border-radius:16px;padding:22px 14px;text-align:center;font-size:22px;font-weight:800;color:#c62828;margin:10px 0}'+
'.mt .wknd{background:#eef2f7;border:2px dashed #8a9bb5;border-radius:16px;padding:22px 14px;text-align:center;font-size:20px;font-weight:800;color:#465a78;margin:10px 0}'+
'.mt .note{font-size:13px;color:#666;margin:6px 2px}.mt .key{display:flex;gap:10px;flex-wrap:wrap;font-size:13px;color:#444;margin-top:8px;justify-content:center}.mt .key i{display:inline-block;width:12px;height:12px;border-radius:3px;margin-right:4px;vertical-align:-1px}';
function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
function css(){if(!document.getElementById('mt-css')){var s=document.createElement('style');s.id='mt-css';s.textContent=CSS;document.head.appendChild(s)}}
function iso(d){return d.getFullYear()+'-'+('0'+(d.getMonth()+1)).slice(-2)+'-'+('0'+d.getDate()).slice(-2)}
function parse(s){var p=s.split('-');return new Date(+p[0],+p[1]-1,+p[2])}
var DAYS=['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'],MONS=['January','February','March','April','May','June','July','August','September','October','November','December'];
function items(t){return String(t||'').split(/\s*,\s*/).filter(function(x){return x})}
window.MenuTodayUI={mount:function(el,o){css();
 var INFO=(window.MENU_DATA||{})[o.school]||null,today=iso(new Date()),st={d:today,saved:{},loaded:{}};
 /* weekends: jump straight to the next/previous school day with the arrows */
 function step(k){var d=parse(st.d);do{d.setDate(d.getDate()+k)}while(d.getDay()===0||d.getDay()===6);go(iso(d))}
 function go(d){st.d=d;draw();var m=d.slice(0,7);if(o.post&&!st.loaded[m]){st.loaded[m]=1;o.post({act:'menu_get',month:m}).then(function(r){var x=(r&&r.days)||{};Object.keys(x).forEach(function(k){st.saved[k]=x[k]});if(st.d.slice(0,7)===m)draw()}).catch(function(){})}}
 function meal(cls,icon,title,time,txt,inf){var li=items(txt);
  return'<div class="meal '+cls+'"><h3>'+icon+' '+title+(time?'<small>'+time+'</small>':'')+'</h3>'+(li.length?'<ul>'+li.map(function(x){return'<li>'+esc(x)+'</li>'}).join('')+'</ul>':'<div class="note">Not on the menu yet.</div>')+(inf?'<div class="inf">👶 Infants 6&ndash;11 months: '+esc(inf)+'</div>':'')+'</div>'}
 function draw(){
  var dt=parse(st.d),g=dt.getDay(),pl=(INFO&&INFO.days&&INFO.days[st.d])||{},sv=st.saved[st.d]||{},usev=!!(sv.b||sv.l||sv.s);
  var b=usev?sv.b:pl.b,l=usev?sv.l:pl.l,s=usev?sv.s:pl.s,inf=INFO&&INFO.infant&&INFO.infant[String(g)];
  var lbl=st.d===today?'Today':(function(){var t=parse(today),diff=Math.round((dt-t)/864e5);return diff===1?'Tomorrow':diff===-1?'Yesterday':''})();
  var h='<div class="mt"><div class="top"><div class="nav"><button id="mtp" aria-label="Day before">&#8249;</button><div class="dt"><b>'+DAYS[g]+', '+MONS[dt.getMonth()]+' '+dt.getDate()+'</b><span>'+(lbl?'<b style="display:inline;font-size:14px;color:#e65100">'+lbl+'</b> &middot; ':'')+esc((INFO&&INFO.name)||o.school)+(pl.wk?' &middot; Week '+esc(pl.wk):'')+'</span></div><button id="mtn" aria-label="Next day">&#8250;</button></div>'+
   '<div class="row"><input type="date" id="mtd" value="'+st.d+'" aria-label="Pick a day"><button id="mtt">Today</button></div>'+
   '<div class="key"><span><i style="background:#f2a900"></i>Breakfast</span><span><i style="background:#2e9b4f"></i>Lunch</span><span><i style="background:#7b52d3"></i>Snack</span></div></div>';
  if(!INFO)h+='<div class="wknd">No menu is loaded for this school yet.</div>';
  else if(g===0||g===6)h+='<div class="wknd">🏡 No school on '+DAYS[g]+'s.<br><span style="font-size:15px;font-weight:600">Tap the arrows to see a school day.</span></div>';
  else if(pl.closed)h+='<div class="closed">🚫 School is CLOSED'+(pl.closed===true?'':'<br><span style="font-size:17px">'+esc(pl.closed)+'</span>')+'</div>';
  else if(!b&&!l&&!s)h+='<div class="wknd">No menu for this day yet.</div>';
  else{
   h+=meal('b','🥣','Breakfast','',b,inf&&inf[0])+meal('l','🍽️','Lunch','',l,inf&&inf[1])+meal('s','🍎','Snack','',s,inf&&inf[2]);
   if(sv.chg)h+='<div class="sub2">🔄 Substitution: '+esc(sv.chg)+(sv.by?' <span style="font-weight:600">('+esc(sv.by)+')</span>':'')+'</div>';
   if(INFO&&!INFO.kkSlug)h+='<div class="note">The KidKare menu printout for this school is not loaded here yet, so this shows the planned menu. Check KidKare if anything looks different.</div>';
  }
  h+='</div>';el.innerHTML=h;
  el.querySelector('#mtp').onclick=function(){step(-1)};el.querySelector('#mtn').onclick=function(){step(1)};
  el.querySelector('#mtt').onclick=function(){go(today)};
  el.querySelector('#mtd').onchange=function(){if(this.value)go(this.value)};
 }
 go(today);
}};
})();
