/* Paperwork Board boxes for parents (My Child) and staff (My Packet). Mrs. Bear 12/5/26.
   Same look as the director's Paperwork Board and Month-End Reconciliation: one box per paper.
   Green = on file, red = needed (tap to send it), yellow = pending (sent and being checked, promised, started, expires soon).
   The server sends the director's codes (ok/red/yel/or/na); this file turns them into what a parent or staff member should see. */
(function(){
var css='.pg-leg{display:flex;flex-wrap:wrap;gap:10px;font-size:.78rem;margin:6px 0 8px}.pg-leg span{display:inline-flex;align-items:center;gap:4px}.pg-leg i{width:14px;height:14px;border-radius:4px;border:1.5px solid;display:inline-block}'
 +'.pg{display:grid;grid-template-columns:repeat(3,1fr);gap:6px;margin:8px 0}@media(min-width:560px){.pg{grid-template-columns:repeat(5,1fr)}}'
 +'.pgb{min-height:64px;border-radius:11px;border:1px solid #ead9c2;padding:6px 3px;font-size:.72rem;line-height:1.2;text-align:center;background:#fff;cursor:pointer;position:relative;font-family:inherit;color:#2b1d12}'
 +'.pgb b{display:block;font-size:.8rem;margin-bottom:2px}.pgb .es{display:block;font-size:.68rem;opacity:.75;font-weight:400}.pgb .tg{font-weight:800}'
 +'.pgb.ok{background:#e8f5e9;border-color:#a5d6a7}.pgb.ok .tg{color:#2e7d32}.pgb.red{background:#ffebee;border:2px solid #c62828}.pgb.red .tg{color:#c62828}'
 +'.pgb.yel{background:#fffde7;border:2px solid #f9a825}.pgb.yel .tg{color:#8d6e00}.pgb.na{background:transparent;border:1px dashed #d8cfc4;color:#c8bfb4;cursor:default}'
 +'.pgb.first{grid-column:span 2}.pgb.first.red{background:#c62828;color:#fff}.pgb.first.red .tg{color:#fff}'
 +'.pg-ov{position:fixed;inset:0;background:rgba(30,20,10,.45);display:flex;align-items:flex-start;justify-content:center;z-index:50;overflow:auto;padding:24px 10px}.pg-sh{background:#fff;border-radius:18px;max-width:480px;width:100%;padding:18px;box-shadow:0 10px 40px rgba(0,0,0,.25)}'
 +'.pg-sh h3{margin:0 0 6px}.pg-sh .pgbtns{display:flex;flex-direction:column;gap:8px;margin-top:14px}.pg-sh button{border:0;border-radius:12px;padding:13px;font-size:1rem;font-weight:800;cursor:pointer}.pg-sh button .es{color:inherit;opacity:.85}';
var st=document.createElement('style');st.textContent=css;document.head.appendChild(st);
function e(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
/* what the parent / staff member sees for one box: [class, English, Spanish, action] action: packet | send | none */
function view(x,canSend,first){
 if(x.s==='na')return ['na','',''];
 if(first){if(x.s==='ok')return ['ok','Signed ✓','Firmado ✓','packet'];if(x.s==='or')return ['yel','Signed ✓ waiting for the office','Firmado ✓ esperando a la oficina','packet'];if(x.s==='yel')return ['yel','Started · tap to finish','Empezado · toque para terminar','packet'];return ['red','Tap here to start','Toque aquí para empezar','packet'];}
 if(x.s==='ok')return ['ok','On file ✓','Listo ✓','none'];
 if(x.s==='or'){if(x.up)return ['yel','Sent ✓ being checked','Enviado ✓ en revisión','none'];if(x.pk)return ['yel','Signed ✓ waiting for the office','Firmado ✓','none'];return ['ok','On file ✓','Listo ✓','none'];}
 if(x.rq)return ['red','📣 The office asked · tap to send','📣 La oficina lo pidió','send'];
 if(x.pk)return [x.s==='yel'?'yel':'red','In the packet · tap','En el paquete','packet'];
 if(x.s==='yel'){if(/^Expires/.test(x.t))return ['yel',x.t+' · tap to send a new one','Vence pronto',canSend?'send':'none'];return ['yel','You will bring it · tap to send','Lo traerá',canSend?'send':'none'];}
 if(/^Expired/.test(x.t))return ['red',x.t+(canSend?' · tap to send a new one':' · see the office'),'Vencido',canSend?'send':'none'];
 if(/^(Due|Past due)/.test(x.t))return ['red',x.t+(canSend?' · tap to send':''),'',canSend?'send':'none'];
 return ['red',canSend?'Needed · tap to send':'Needed · see the office',canSend?'Falta · toque para enviar':'Falta · hable con la oficina',canSend?'send':'none'];
}
window.PG={
 /* cells: board cells; labels: {key:{s,es,full}}; send: list of doc keys this person may upload; tap: name of the page's tap function, called as tap(group, index) */
 html:function(cells,labels,send,tap,group){
  var c={ok:0,red:0,yel:0},h='<div class="pg-leg"><span><i style="background:#e8f5e9;border-color:#a5d6a7"></i>On file · Listo</span><span><i style="background:#ffebee;border-color:#c62828"></i>Needed · Falta</span><span><i style="background:#fffde7;border-color:#f9a825"></i>Pending · Pendiente</span></div><div class="pg">';
  (cells||[]).forEach(function(x,i){var lb=labels[x.k]||{s:x.k},v=view(x,send.indexOf(x.k)>=0||!!x.rq,i===0);if(v[0]==='na')return;if(c[v[0]]!==undefined)c[v[0]]++;
   h+='<button type="button" class="pgb '+v[0]+(i===0?' first':'')+'"'+(v[3]&&v[3]!=='none'?' onclick="'+tap+'('+group+','+i+')"':' onclick="'+tap+'('+group+','+i+',1)"')+'><b>'+e(lb.s)+(lb.es?'<span class="es">'+e(lb.es)+'</span>':'')+'</b><span class="tg">'+e(v[1])+'</span>'+(v[2]?'<span class="es">'+e(v[2])+'</span>':'')+'</button>';});
  return '<div class="note" style="margin-top:6px"><b>'+c.ok+'</b> on file · <b style="color:#c62828">'+c.red+'</b> needed · <b style="color:#8d6e00">'+c.yel+'</b> pending</div>'+h+'</div>';},
 act:function(x,send,first){return view(x,send.indexOf(x.k)>=0||!!x.rq,first)[3];},
 sheet:function(title,body,btns){PG.close();var o=document.createElement('div');o.className='pg-ov';o.id='pgov';o.onclick=function(ev){if(ev.target===o)PG.close();};
  o.innerHTML='<div class="pg-sh"><h3>'+title+'</h3>'+body+'<div class="pgbtns">'+btns+'<button style="background:#eee" onclick="PG.close()">Close · Cerrar</button></div></div>';document.body.appendChild(o);},
 close:function(){var o=document.getElementById('pgov');if(o)o.remove();},
 esc:e
};
})();
