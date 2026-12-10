/* Bear Line front-tablet visitor screen (Visitor button or PIN 0000): business visitors sign in/out; people picking up or dropping off a child for a parent sign once.
   12/10/26 (Mrs. Bear): Transportation Visitor = the Kid City USA Visitor's Registry, one question at a time: name, phone, company (Bright Start or Other),
   pick-up / drop-off, tag number, signature. Time In / Time Out are stamped by the server. Drivers who came before on this tablet can tap their name. */
(function(){
  var API="bearline-api.php", box, st={};
  function esc(s){return String(s==null?"":s).replace(/[&<>"]/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;"}[c]})}
  function call(action,extra){var o=Object.assign({action:action},window.__DOOR?window.__DOOR.fields():{},extra||{});
    return fetch(API,{method:"POST",headers:{"Content-Type":"application/json"},cache:"no-store",body:JSON.stringify(o)}).then(function(r){return r.json()}).catch(function(){return{ok:false,error:"net"}})}
  var CSS="position:fixed;inset:0;z-index:99998;background:#fdf6e3;overflow:auto;padding:18px;font:18px/1.4 'Nunito Sans',system-ui,sans-serif;color:#3a2600";
  var BTN="font:inherit;font-weight:700;padding:16px 22px;border-radius:14px;border:0;background:#e8a317;color:#2a1b00;width:100%;margin:8px 0;cursor:pointer";
  var BTN2="font:inherit;font-weight:700;padding:14px 22px;border-radius:14px;border:2px solid #e8a317;background:#fff;color:#3a2600;width:100%;margin:8px 0;cursor:pointer";
  var INP="font:inherit;width:100%;padding:13px;border-radius:12px;border:2px solid #d9c9a3;margin:4px 0 10px;box-sizing:border-box;background:#fff";
  function shell(h){ if(!box){box=document.createElement("div");box.style.cssText=CSS;document.body.appendChild(box)} box.innerHTML="<div style='max-width:560px;margin:0 auto'>"+h+"</div>"; box.scrollTop=0; }
  function close(){ if(box){box.remove();box=null} }
  function title(t,s){ return "<h2 style='font-family:Fredoka,system-ui,sans-serif;margin:6px 0 2px'>"+t+"</h2>"+(s?"<p style='margin:0 0 10px;color:#6b5420'>"+s+"</p>":""); }
  function menu(){
    shell(title("Visitor sign-in / Registro de visitantes","Tap the one that fits you. / Toque el que le corresponde.")
     +"<button style='"+BTN+";background:#1565c0;color:#fff' id='vt'>&#128656; Transportation Visitor (bus / van driver)<br><small>Visitante de transporte</small></button>"
     +"<button style='"+BTN+"' id='v1'>I'm a visitor (company, services, tutor, inspector)<br><small>Soy visitante</small></button>"
     +"<button style='"+BTN+"' id='v2'>I'm picking up or dropping off a child for a parent<br><small>Recojo o dejo a un niño por un padre</small></button>"
     +"<button style='"+BTN2+"' id='v3'>I'm a visitor signing OUT<br><small>Salida de visitante</small></button>"
     +"<button style='"+BTN2+"' id='vx'>Back to PIN screen / Volver</button>");
    box.querySelector("#vt").onclick=function(){trStart()};
    box.querySelector("#v1").onclick=function(){visitorForm()};
    box.querySelector("#v2").onclick=function(){childForm()};
    box.querySelector("#v3").onclick=function(){outList()};
    box.querySelector("#vx").onclick=close;
  }
  /* signature pad */
  function pad(id){
    var c=box.querySelector("#"+id), x=c.getContext("2d"), draw=false, inked=false, W=c.width, H=c.height;
    x.lineWidth=3;x.lineCap="round";x.strokeStyle="#111";
    function pos(e){var r=c.getBoundingClientRect();var t=e.touches?e.touches[0]:e;return[(t.clientX-r.left)*W/r.width,(t.clientY-r.top)*H/r.height]}
    function dn(e){e.preventDefault();draw=true;var p=pos(e);x.beginPath();x.moveTo(p[0],p[1])}
    function mv(e){if(!draw)return;e.preventDefault();var p=pos(e);x.lineTo(p[0],p[1]);x.stroke();inked=true}
    function up(){draw=false}
    ["mousedown","touchstart"].forEach(function(n){c.addEventListener(n,dn,{passive:false})});
    ["mousemove","touchmove"].forEach(function(n){c.addEventListener(n,mv,{passive:false})});
    ["mouseup","mouseleave","touchend"].forEach(function(n){c.addEventListener(n,up)});
    return {get:function(){return inked?c.toDataURL("image/png"):""},clear:function(){x.clearRect(0,0,W,H);inked=false}};
  }
  function sigHtml(id){ return "<label>Sign here with your finger / Firme aquí con el dedo</label><canvas id='"+id+"' width='520' height='170' style='width:100%;height:150px;background:#fff;border:2px solid #d9c9a3;border-radius:12px;touch-action:none;margin:4px 0'></canvas><button type='button' id='"+id+"c' style='font:inherit;border:0;background:none;color:#8a5a00;text-decoration:underline;padding:4px'>Clear / Borrar</button>"; }
  function done(msg){ shell("<div style='text-align:center;padding-top:60px'><div style='font-size:64px'>&#10003;</div>"+title(msg[0],msg[1])+"</div>"); setTimeout(close,4500); }
  function err(code){ var m={need_name:"Please type your name.",need_from:"Please type the company or where you are from.",need_child:"Please type the child's first name and last initial.",need_sig:"Please sign in the box.",tablet_only:"This only works on the school's front tablet.",net:"Can't reach the school server. Check the Wi-Fi.",not_in:"That visitor is not signed in today.",need_phone:"Please type your phone number.",need_purpose:"Please tap Pick-up or Drop-off."}; return m[code]||"That did not save. Please try again or ask the front desk."; }
  function visitorForm(){
    shell(title("Visitor sign-in","Company, services, tutor, inspector, delivery.")
     +"<label>Your full name / Su nombre</label><input id='n' style='"+INP+"' autocomplete='off'>"
     +"<label>Company or where you are from / Empresa o de dónde viene</label><input id='f' style='"+INP+"' autocomplete='off'>"
     +"<label>Who are you here to see? (optional) / ¿A quién visita?</label><input id='w' style='"+INP+"' autocomplete='off'>"
     +sigHtml("sg")+"<div id='e' style='color:#b3261e;min-height:24px;font-weight:700'></div>"
     +"<button style='"+BTN+"' id='go'>Sign in / Registrarse</button><button style='"+BTN2+"' id='bk'>Back / Atrás</button>");
    var P=pad("sg"); box.querySelector("#sgc").onclick=P.clear; box.querySelector("#bk").onclick=menu;
    box.querySelector("#go").onclick=function(){ var b=this, e=box.querySelector("#e"); var n=box.querySelector("#n").value.trim(), f=box.querySelector("#f").value.trim(), s=P.get();
      if(!n){e.textContent=err("need_name");return} if(!f){e.textContent=err("need_from");return} if(!s){e.textContent=err("need_sig");return}
      b.disabled=true;b.textContent="Saving...";
      call("visit_in",{kind:"business",name:n,from:f,visiting:box.querySelector("#w").value.trim(),sig:s}).then(function(r){ if(r&&r.ok) done(["You are signed in at "+esc(r.time),"Please sign out at this tablet when you leave. / Por favor registre su salida al irse."]); else {b.disabled=false;b.textContent="Sign in / Registrarse";e.textContent=err(r&&r.error)} }); };
  }
  function childForm(){
    shell(title("Pick-up / drop-off for a parent","Only for someone the parent has given permission. The front desk will check.")
     +"<div style='display:flex;gap:10px;margin:4px 0 10px'><label style='flex:1;background:#fff;border:2px solid #d9c9a3;border-radius:12px;padding:12px;text-align:center'><input type='radio' name='k' value='pickup' checked> Pick-up / Recoger</label><label style='flex:1;background:#fff;border:2px solid #d9c9a3;border-radius:12px;padding:12px;text-align:center'><input type='radio' name='k' value='dropoff'> Drop-off / Dejar</label></div>"
     +"<label>Your full name / Su nombre</label><input id='n' style='"+INP+"' autocomplete='off'>"
     +"<label>Who are you? (friend, grandparent, neighbor...) / ¿Quién es usted?</label><input id='f' style='"+INP+"' autocomplete='off'>"
     +"<label>Child's first name and last initial / Nombre del niño e inicial del apellido</label><input id='c' style='"+INP+"' autocomplete='off' placeholder='Example: Mia K'>"
     +sigHtml("sg")+"<div id='e' style='color:#b3261e;min-height:24px;font-weight:700'></div>"
     +"<button style='"+BTN+"' id='go'>Save / Guardar</button><button style='"+BTN2+"' id='bk'>Back / Atrás</button>");
    var P=pad("sg"); box.querySelector("#sgc").onclick=P.clear; box.querySelector("#bk").onclick=menu;
    box.querySelector("#go").onclick=function(){ var b=this, e=box.querySelector("#e"); var n=box.querySelector("#n").value.trim(), c=box.querySelector("#c").value.trim(), s=P.get(); var k=(box.querySelector("input[name=k]:checked")||{}).value||"pickup";
      if(!n){e.textContent=err("need_name");return} if(!c){e.textContent=err("need_child");return} if(!s){e.textContent=err("need_sig");return}
      b.disabled=true;b.textContent="Saving...";
      call("visit_in",{kind:k,name:n,from:box.querySelector("#f").value.trim(),child:c,sig:s}).then(function(r){ if(r&&r.ok) done(["Saved at "+esc(r.time),(k==="pickup"?"Pick-up":"Drop-off")+" recorded. A staff member will check it. / Registrado. El personal lo verificará."]); else {b.disabled=false;b.textContent="Save / Guardar";e.textContent=err(r&&r.error)} }); };
  }
  function outList(){
    shell(title("Visitor sign-out","Tap your name.")+"<p>Loading...</p>");
    call("visit_list").then(function(r){
      if(!r||!r.ok){shell(title("Visitor sign-out")+"<p>"+esc(err(r&&r.error))+"</p><button style='"+BTN2+"' id='bk'>Back</button>");box.querySelector("#bk").onclick=menu;return}
      var v=r.visitors||[];
      shell(title("Visitor sign-out","Tap your name, then sign.")+(v.length?v.map(function(x,i){return "<button style='"+BTN2+"' data-i='"+i+"'>"+esc(x.name)+" <small>("+esc(x.from)+", in "+esc(x.in)+")</small></button>"}).join(""):"<p>No visitors are signed in right now.</p>")+"<button style='"+BTN2+"' id='bk'>Back / Atrás</button>");
      box.querySelector("#bk").onclick=menu;
      box.querySelectorAll("button[data-i]").forEach(function(bt){bt.onclick=function(){ outSign(v[+bt.getAttribute("data-i")]) }});
    });
  }
  function outSign(x){
    shell(title("Sign out: "+esc(x.name))+sigHtml("sg")+"<div id='e' style='color:#b3261e;min-height:24px;font-weight:700'></div><button style='"+BTN+"' id='go'>Sign out / Salir</button><button style='"+BTN2+"' id='bk'>Back</button>");
    var P=pad("sg"); box.querySelector("#sgc").onclick=P.clear; box.querySelector("#bk").onclick=outList;
    box.querySelector("#go").onclick=function(){ var b=this,e=box.querySelector("#e"),s=P.get(); if(!s){e.textContent=err("need_sig");return} b.disabled=true;b.textContent="Saving...";
      call("visit_out",{id:x.id,sig:s}).then(function(r){ if(r&&r.ok) done(["Signed out at "+esc(r.time),"Thank you! / ¡Gracias!"]); else {b.disabled=false;b.textContent="Sign out / Salir";e.textContent=err(r&&r.error)} }); };
  }
    /* ---------- Transportation Visitor (12/10/26) ---------- */
  var TRCO=["Bright Start"], TRK="bl_tr_drivers";
  function trSaved(){ try{return JSON.parse(localStorage.getItem(TRK)||"[]")||[]}catch(e){return[]} }
  function trRemember(d){ try{var a=trSaved().filter(function(x){return x.n.toLowerCase()!==d.n.toLowerCase()}); a.unshift({n:d.n,p:d.p,c:d.c,a:d.a||""}); localStorage.setItem(TRK,JSON.stringify(a.slice(0,12)))}catch(e){} }
  function step(n,of){ return "<p style='margin:0 0 4px;color:#8a5a00;font-weight:700'>Question "+n+" of "+of+" / Pregunta "+n+" de "+of+"</p>"; }
  function errBox(){ return "<div id='e' style='color:#b3261e;min-height:24px;font-weight:700'></div>"; }
  function trStart(){
    shell(title("&#128656; Transportation Visitor","Are you signing IN or signing OUT? / ¿Entrada o salida?")
     +"<button style='"+BTN+"' id='ti'>Sign IN / Entrada<br><small>I just got here / Acabo de llegar</small></button>"
     +"<button style='"+BTN+"' id='to'>Sign OUT / Salida<br><small>I'm leaving now / Me voy ahora</small></button>"
     +"<button style='"+BTN2+"' id='bk'>Back / Atrás</button>");
    box.querySelector("#ti").onclick=function(){ st={tr:{}}; var sv=trSaved(); sv.length?trWho(sv):trName(); };
    box.querySelector("#to").onclick=trOutList;
    box.querySelector("#bk").onclick=menu;
  }
  function trWho(sv){
    shell(title("Been here before? / ¿Ya vino antes?","Tap your name, or tap I'm new. / Toque su nombre.")
     +sv.map(function(d,i){return "<button style='"+BTN2+"' data-i='"+i+"'>"+esc(d.n)+" <small>("+esc(d.c)+")</small></button>"}).join("")
     +"<button style='"+BTN+"' id='nw'>I'm new / Soy nuevo</button><button style='"+BTN2+"' id='bk'>Back / Atrás</button>");
    box.querySelectorAll("button[data-i]").forEach(function(b){b.onclick=function(){ var d=sv[+b.getAttribute("data-i")]; st.tr={n:d.n,p:d.p,c:d.c,a:d.a||"",known:1}; trPurpose(); }});
    box.querySelector("#nw").onclick=trName; box.querySelector("#bk").onclick=trStart;
  }
  function trText(n,q,sub,key,type,next,back,optional,check){
    shell(step(n,6)+title(q,sub)+"<input id='q' style='"+INP+";font-size:22px' autocomplete='off' "+(type?"inputmode='"+type+"' type='"+(type==="tel"?"tel":"text")+"'":"")+" value='"+esc(st.tr[key]||"")+"'>"+errBox()
     +"<button style='"+BTN+"' id='nx'>Next / Siguiente</button>"+(optional?"<button style='"+BTN2+"' id='sk'>I don't have one / No tengo</button>":"")+"<button style='"+BTN2+"' id='bk'>Back / Atrás</button>");
    var q=box.querySelector("#q"); setTimeout(function(){try{q.focus()}catch(e){}},50);
    box.querySelector("#bk").onclick=back;
    if(optional) box.querySelector("#sk").onclick=function(){ st.tr[key]=""; next(); };
    box.querySelector("#nx").onclick=function(){ var v=q.value.replace(/\|/g," ").trim(); var er=check&&check(v); if(er){box.querySelector("#e").textContent=er;return} if(!v&&!optional){box.querySelector("#e").textContent="Please answer to go on. / Por favor conteste.";return} st.tr[key]=v; next(); };
    q.onkeydown=function(e){ if(e.key==="Enter") box.querySelector("#nx").click(); };
  }
  function trName(){ trText(1,"What is your full name?","¿Cuál es su nombre completo?","n","",trPhone,function(){var sv=trSaved(); sv.length?trWho(sv):trStart()}); }
  function trPhone(){ trText(2,"What is your phone number?","¿Cuál es su número de teléfono?","p","tel",trCompany,trName,false,function(v){ return v.replace(/\D/g,"").length<7?"Please type your whole phone number. / Escriba su número completo.":""; }); }
  function trCompany(){
    var c=st.tr.c||"", other=c&&TRCO.indexOf(c)<0;
    shell(step(3,6)+title("What company are you with?","¿De qué compañía es?")
     +"<select id='co' style='"+INP+";font-size:22px'><option value=''>Tap to pick / Toque para elegir</option>"+TRCO.map(function(x){return "<option"+(x===c?" selected":"")+">"+esc(x)+"</option>"}).join("")+"<option value='__o'"+(other?" selected":"")+">Other (type it) / Otra (escríbala)</option></select>"
     +"<div id='ob' style='display:"+(other?"block":"none")+"'><label>Company name / Nombre de la compañía</label><input id='ot' style='"+INP+"' autocomplete='off' value='"+(other?esc(c):"")+"'>"
     +"<label>Company address (optional) / Dirección (opcional)</label><input id='oa' style='"+INP+"' autocomplete='off' value='"+esc(st.tr.a||"")+"'></div>"+errBox()
     +"<button style='"+BTN+"' id='nx'>Next / Siguiente</button><button style='"+BTN2+"' id='bk'>Back / Atrás</button>");
    var co=box.querySelector("#co"), ob=box.querySelector("#ob");
    co.onchange=function(){ ob.style.display=co.value==="__o"?"block":"none"; if(co.value==="__o") box.querySelector("#ot").focus(); };
    box.querySelector("#bk").onclick=trPhone;
    box.querySelector("#nx").onclick=function(){ var e=box.querySelector("#e");
      if(!co.value){e.textContent="Please pick your company. / Elija su compañía.";return}
      if(co.value==="__o"){ var t=box.querySelector("#ot").value.replace(/\|/g," ").trim(); if(!t){e.textContent="Please type the company name. / Escriba el nombre.";return} st.tr.c=t; st.tr.a=box.querySelector("#oa").value.replace(/\|/g," ").trim().slice(0,100); }
      else { st.tr.c=co.value; st.tr.a=""; }
      trPurpose(); };
  }
  function trPurpose(){
    shell(step(4,6)+title("Why are you here today?","¿Por qué vino hoy?")+(st.tr.known?"<p style='margin:0 0 8px'>Hi "+esc(st.tr.n)+"! / ¡Hola!</p>":"")
     +"<button style='"+BTN+";padding:26px' id='pu'>&#128656; Pick-up<br><small>I'm picking up children / Recojo niños</small></button>"
     +"<button style='"+BTN+";padding:26px' id='dr'>&#127979; Drop-off<br><small>I'm dropping off children / Dejo niños</small></button>"
     +"<button style='"+BTN2+"' id='bk'>Back / Atrás</button>");
    box.querySelector("#pu").onclick=function(){st.tr.u="pickup";trTag()};
    box.querySelector("#dr").onclick=function(){st.tr.u="dropoff";trTag()};
    box.querySelector("#bk").onclick=st.tr.known?function(){trWho(trSaved())}:trCompany;
  }
  function trTag(){ trText(5,"What is your visitor tag number?","¿Cuál es el número de su gafete de visitante? (If the front desk gave you one)","t","numeric",trSign,trPurpose,true); }
  function trSign(){
    var u=st.tr.u==="pickup"?"Pick-up":"Drop-off";
    shell(step(6,6)+title("Check and sign / Revise y firme")
     +"<div style='background:#fff;border:2px solid #d9c9a3;border-radius:12px;padding:10px 14px;margin:4px 0 10px;line-height:1.7'>"
     +"<b>Name:</b> "+esc(st.tr.n)+"<br><b>Phone:</b> "+esc(st.tr.p)+"<br><b>Company:</b> "+esc(st.tr.c)+(st.tr.a?" · "+esc(st.tr.a):"")+"<br><b>Purpose:</b> "+u+"<br><b>Tag number:</b> "+(st.tr.t?esc(st.tr.t):"none")+"<br><b>Time in:</b> stamped when you tap Sign in</div>"
     +sigHtml("sg")+errBox()
     +"<button style='"+BTN+"' id='go'>Sign in / Registrarse</button><button style='"+BTN2+"' id='bk'>Back / Atrás</button>");
    var P=pad("sg"); box.querySelector("#sgc").onclick=P.clear; box.querySelector("#bk").onclick=trTag;
    box.querySelector("#go").onclick=function(){ var b=this,e=box.querySelector("#e"),s=P.get(); if(!s){e.textContent=err("need_sig");return}
      b.disabled=true;b.textContent="Saving...";
      call("visit_in",{kind:"transport",name:st.tr.n,from:st.tr.c,visiting:[st.tr.u,st.tr.p,st.tr.t||"",st.tr.a||""].join("|"),sig:s}).then(function(r){
        if(r&&r.ok){ trRemember(st.tr); done(["Signed in at "+esc(r.time),u+" recorded. Please sign OUT at this tablet when you leave. / Por favor registre su salida al irse."]); }
        else {b.disabled=false;b.textContent="Sign in / Registrarse";e.textContent=err(r&&r.error)} }); };
  }
  function trOutList(){
    shell(title("Transportation sign-out","Tap your name. / Toque su nombre.")+"<p>Loading...</p>");
    call("visit_list").then(function(r){
      if(!r||!r.ok){shell(title("Transportation sign-out")+"<p>"+esc(err(r&&r.error))+"</p><button style='"+BTN2+"' id='bk'>Back</button>");box.querySelector("#bk").onclick=trStart;return}
      var all=r.visitors||[], hasT=all.some(function(x){return "type" in x}), v=hasT?all.filter(function(x){return x.type==="Transportation"}):all;
      shell(title("Transportation sign-out","Tap your name, then sign. / Toque su nombre y firme.")+(v.length?v.map(function(x,i){return "<button style='"+BTN2+"' data-i='"+i+"'>"+esc(x.name)+" <small>("+esc(x.from)+(x.purpose?", "+esc(x.purpose):"")+", in "+esc(x.in)+")</small></button>"}).join(""):"<p>No transportation visitors are signed in right now. / No hay visitantes de transporte registrados.</p>")+"<button style='"+BTN2+"' id='bk'>Back / Atrás</button>");
      box.querySelector("#bk").onclick=trStart;
      box.querySelectorAll("button[data-i]").forEach(function(bt){bt.onclick=function(){ trOutSign(v[+bt.getAttribute("data-i")]) }});
    });
  }
  function trOutSign(x){
    shell(title("Sign out: "+esc(x.name),"Time out is stamped when you tap Sign out. / La hora de salida se registra sola.")+sigHtml("sg")+errBox()+"<button style='"+BTN+"' id='go'>Sign out / Salir</button><button style='"+BTN2+"' id='bk'>Back</button>");
    var P=pad("sg"); box.querySelector("#sgc").onclick=P.clear; box.querySelector("#bk").onclick=trOutList;
    box.querySelector("#go").onclick=function(){ var b=this,e=box.querySelector("#e"),s=P.get(); if(!s){e.textContent=err("need_sig");return} b.disabled=true;b.textContent="Saving...";
      call("visit_out",{id:x.id,sig:s}).then(function(r){ if(r&&r.ok) done(["Signed out at "+esc(r.time),"Thank you! Drive safe. / ¡Gracias! Maneje con cuidado."]); else {b.disabled=false;b.textContent="Sign out / Salir";e.textContent=err(r&&r.error)} }); };
  }
  window.__visitor={open:menu,transport:function(){menu();trStart()}};
})();
