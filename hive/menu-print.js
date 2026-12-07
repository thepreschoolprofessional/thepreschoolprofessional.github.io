/* Official-style monthly menu (one landscape page, sized to fill it) with a substitution box under each day
   and the infant menu row. Used by the Kitchen Pack menu chart and the printable menu PDFs (12/4/26). */
(function(){
function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
var MN=['January','February','March','April','May','June','July','August','September','October','November','December'];
function pad(n){return('0'+n).slice(-2)}
/* o: {school, month:'YYYY-MM', days:{date:{b,l,s,chg,closed,wk}}, info: MENU_DATA[school] or null, title} */
function doc(o){
 var p=o.month.split('-'),y=+p[0],m=+p[1]-1,info=o.info||{},n=new Date(y,m+1,0).getDate();
 var weeks=[],cur=null;
 for(var d=1;d<=n;d++){var g=new Date(y,m,d).getDay();if(g===0||g===6)continue;
  if(!cur||g===1){cur=[null,null,null,null,null];weeks.push(cur)}cur[g-1]=o.month+'-'+pad(d)}
 var hasInf=info.infant&&Object.keys(info.infant).length;
 var h='<!DOCTYPE html><html><head><meta charset="utf-8"><title>'+esc((info.name||o.school||'')+' Menu - '+MN[m]+' '+y)+'</title><style>'+
 '@page{size:letter landscape;margin:.3in}*{box-sizing:border-box}html,body{margin:0;padding:0}'+
 'body{font-family:Arial,Helvetica,sans-serif;color:#111;font-size:var(--fs,12px)}'+
 '#pg{width:10.4in;height:7.85in;display:flex;flex-direction:column;overflow:hidden}'+
 '.hd{display:flex;justify-content:space-between;align-items:flex-end;border-bottom:3px solid #111;padding-bottom:3px;margin-bottom:4px}'+
 '.hd h1{margin:0;font-size:1.9em}.hd .r{text-align:right;font-size:.85em;line-height:1.25}'+
 '.sub{font-size:.8em;margin:0 0 4px}'+
 'table{border-collapse:collapse;width:100%;table-layout:fixed;flex:1}'+
 'th{background:#111;color:#fff;font-size:1.05em;padding:3px;border:1px solid #111}'+
 'td{border:1.5px solid #111;vertical-align:top;padding:3px 4px;line-height:1.2}'+
 '.dn{font-weight:900;font-size:1.15em}.wk{font-weight:400;color:#555;font-size:.8em}'+
 '.ml{margin-top:2px}.ml b{display:inline-block;min-width:1.1em}'+
 '.sb{border:1.5px dashed #555;border-radius:3px;margin-top:3px;padding:1px 3px;min-height:4.2em;font-size:.9em}'+
 '.sb i{font-style:normal;font-weight:700;color:#444;font-size:.85em}'+
 '.cl{text-align:center;font-weight:900;font-size:1.3em;padding-top:12px}.cl small{display:block;font-weight:400;font-size:.7em}'+
 '.inf td{background:#f2f2f2;font-size:.92em}.inf .lab{font-weight:900}'+
 '.ft{font-size:.75em;margin-top:3px;display:flex;justify-content:space-between}'+
 '@media screen{body{background:#ddd}#pg{background:#fff;margin:10px auto;padding:.3in;width:11in;height:8.5in;box-shadow:0 2px 10px rgba(0,0,0,.3)}}'+
 '</style></head><body><div id="pg"><div class="hd"><h1>'+esc(MN[m]+' '+y)+' Menu</h1><div class="r"><b>'+esc(info.name||o.school||'')+'</b>'+(info.sponsor?'<br>CACFP Sponsor: '+esc(info.sponsor):'')+'</div></div>'+
 '<div class="sub">'+esc(info.milk||'Milk served with breakfast and lunch.')+' B = Breakfast &middot; L = Lunch &middot; S = Snack. Write any substitution in the box under that day.</div>'+
 '<table><tr><th>Monday</th><th>Tuesday</th><th>Wednesday</th><th>Thursday</th><th>Friday</th></tr>';
 weeks.forEach(function(w){h+='<tr>';w.forEach(function(dt){
  if(!dt){h+='<td style="background:#f7f7f7"></td>';return}
  var x=o.days[dt]||{},dd=+dt.slice(8);
  h+='<td><div class="dn">'+dd+(x.wk?' <span class="wk">Week '+esc(x.wk)+'</span>':'')+'</div>'+(x.note?'<div style="font-style:italic;font-size:.85em">'+esc(x.note)+'</div>':'');
  if(x.closed&&!(x.b||x.l||x.s))h+='<div class="cl">CLOSED<small>'+esc(x.closed===true?'':x.closed)+'</small></div>';
  else{if(x.closed)h+='<div style="font-weight:900">CLOSED '+esc(x.closed===true?'':x.closed)+'</div>';
   h+='<div class="ml"><b>B</b> '+esc(x.b||'')+'</div><div class="ml"><b>L</b> '+esc(x.l||'')+'</div><div class="ml"><b>S</b> '+esc(x.s||'')+'</div>'+
   '<div class="sb"><i>Substitution:</i> '+esc(x.chg||'')+'</div>'}
  h+='</td>'});h+='</tr>'});
 if(hasInf){h+='<tr class="inf">';for(var k=1;k<=5;k++){var f=info.infant[String(k)]||['','',''];
  h+='<td><div class="lab">Infants 6&ndash;11 mo</div><div class="ml"><b>B</b> '+esc(f[0])+'</div><div class="ml"><b>L</b> '+esc(f[1])+'</div><div class="ml"><b>S</b> '+esc(f[2])+'</div></td>'}h+='</tr>'}
 h+='</table><div class="ft"><span>'+esc(hasInf?(info.infantNote||''):'')+'</span><span>Menu subject to change. This institution is an equal opportunity provider.</span></div></div>'+
 /* grow the text until the page is full, then step back one size */
 '<script>(function(){var b=document.body,pg=document.getElementById("pg"),t=pg.querySelector("table"),fs=9;function fits(){return pg.scrollHeight<=pg.clientHeight+1&&t.getBoundingClientRect().bottom<=pg.getBoundingClientRect().bottom}b.style.setProperty("--fs",fs+"px");while(fs<22){b.style.setProperty("--fs",(fs+.5)+"px");if(!fits()){b.style.setProperty("--fs",fs+"px");break}fs+=.5}window.__menuFs=fs;'+(o.autoprint?'setTimeout(function(){window.print()},300);':'')+'})();<\/script></body></html>';
 return h;
}
window.MenuPrint={doc:doc,open:function(o){PL.gate(function(){var w=window.open('','_blank');if(!w)return;o.autoprint=true;w.document.write(doc(o));w.document.close();w.focus()})}};
})();
