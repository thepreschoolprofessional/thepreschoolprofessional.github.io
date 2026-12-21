/* Bear’s Den card home screen. Turns a portal's tab strip into big colored cards.
   Each page sets window.HIVE_CARDS = {prompt:'...', order:[{k:'text in the tab', s:'small caption', c:'#color'}]}
   then loads this file. Tabs not listed still get a card (at the end), so nothing is ever lost. */
(function(){
  var cfg=window.HIVE_CARDS; if(!cfg) return;
  var nav=document.querySelector('nav'); var main=document.querySelector('main');
  if(!nav||!main) return;
  var st=document.createElement('style');
  st.textContent=
   'nav,.biglink{display:none!important}'+
   'body.home main{display:none}'+
   'body:not(.home) #cardHome{display:none}'+
   '#cardHome{max-width:960px;margin:8px auto 24px;padding:0 14px}'+
   '#cardHome h2{text-align:center;font-size:1.05rem;color:#9b8576;margin:6px 0 14px;font-weight:800}'+
   '#cardGrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:12px}'+
   '#cardGrid button{border:0;border-radius:18px;padding:20px 10px 16px;color:#fff;cursor:pointer;font-family:inherit;box-shadow:0 6px 16px rgba(74,58,48,.2);line-height:1.2;min-height:118px;transition:transform .12s}'+
   '#cardGrid button:active{transform:scale(.97)}'+
   '#cardGrid button{position:relative}#cardGrid button.alert{box-shadow:0 0 0 4px #e53935,0 6px 16px rgba(74,58,48,.25)}#cardGrid .bdg{position:absolute;top:-9px;right:-6px;background:#e53935;color:#fff;border-radius:14px;padding:3px 10px;font-size:.78rem;font-weight:900;box-shadow:0 2px 6px rgba(0,0,0,.3);animation:bp 1.6s infinite}@keyframes bp{50%{transform:scale(1.1)}}'+
   '#cardGrid .ic{display:block;font-size:2rem;margin-bottom:6px}#cardGrid .ic svg.lic{width:34px;height:34px;display:block;margin:2px auto 4px}'+
   '#cardGrid .tt{display:block;font-weight:900;font-size:1.02rem}'+
   '#cardGrid small{display:block;font-weight:500;opacity:.92;font-size:.78rem;margin-top:4px}'+
   '#cardGrid .lst{display:block;text-align:left;margin:8px 0 0;padding:8px 6px 0 6px;border-top:1px solid rgba(255,255,255,.4);font-size:.74rem;font-weight:500;line-height:1.35}#cardGrid .lst i{display:block;font-style:normal;padding-left:11px;text-indent:-11px}'+
   '#cardGrid .trn{display:block;margin-top:8px}#cardGrid .pill{display:block;margin:4px 0 0;background:rgba(255,255,255,.92);color:#4a3a30;border-radius:999px;padding:5px 8px;font-size:.72rem;font-weight:800;cursor:pointer}'+
   '#cardBack{display:none;position:sticky;top:0;z-index:60;background:rgba(255,247,239,.96);padding:8px 14px;border-bottom:1px solid #eadfce}'+
   'body:not(.home) #cardBack{display:block}'+
   '#cardBack button{border:0;border-radius:14px;padding:10px 18px;font-weight:900;font-size:.95rem;color:#fff;background:#4a3a30;cursor:pointer;font-family:inherit}';
  if(cfg.palette)st.textContent+='#cardGrid button{border-radius:14px;box-shadow:0 3px 10px rgba(58,38,0,.16)}#cardGrid .tt{font-weight:800}#cardGrid .ic img{background:#fff;border-radius:10px;padding:3px}';
  document.head.appendChild(st);
  document.body.classList.add('home');

  var tabs=[].slice.call(nav.querySelectorAll('.tab'));
  function label(t){return ((window.HiveLang&&window.HiveLang.lang)?window.HiveLang.text(t):(t.textContent||'')).replace(/\s+/g,' ').trim();}
  function bg(t){
    var cs=getComputedStyle(t);
    if(cs.backgroundImage&&cs.backgroundImage!=='none') return cs.backgroundImage;
    return cs.backgroundColor;
  }
  var used=[], cards=[];
  (cfg.order||[]).forEach(function(o){
    var t=tabs.filter(function(x){return used.indexOf(x)<0&&label(x).indexOf(o.k)>-1})[0];
    if(!t) return; used.push(t); cards.push({t:t,s:o.s||'',l:o.l||[],tr:o.t||[],c:o.c||bg(t),base:label(t)});
  });
  tabs.forEach(function(t){ if(used.indexOf(t)<0) cards.push({t:t,s:'',c:bg(t),base:label(t)}); });

  var home=document.createElement('div'); home.id='cardHome';
  home.innerHTML='<h2>'+(cfg.prompt||'What do you want to work on?')+'</h2><div id="cardGrid"></div>';
  var grid=home.querySelector('#cardGrid');
  function mk(cd){
    var m=label(cd.t).match(/^(\S+)\s+(.*)$/); var ic=m?m[1]:'', tt=m?m[2]:label(cd.t);
    var b=document.createElement('button'); b.type='button';
    b.style.background=cd.c;
    var oi=(cfg.order||[]).filter(function(x){return cd.base.indexOf(x.k)>-1})[0]; if(oi&&oi.i) ic='<svg class="lic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">'+oi.i+'</svg>';
    var di=cd.t.getAttribute&&cd.t.getAttribute('data-icon'); if(di) ic='<img src="'+di+'" alt="" style="height:46px;width:auto;display:block;margin:0 auto">';
    b.innerHTML='<span class="ic">'+ic+'</span><span class="tt"></span>'+(cd.s?'<small></small>':'');
    b.querySelector('.tt').textContent=tt; if(cd.s) b.querySelector('small').textContent=cd.s;
    if(cd.l&&cd.l.length){var ul=document.createElement('span');ul.className='lst';cd.l.forEach(function(x){var it=document.createElement('i');it.textContent='\u2022 '+x;ul.appendChild(it);});b.appendChild(ul);}
    if(cd.tr&&cd.tr.length){var tw=document.createElement('span');tw.className='trn';cd.tr.forEach(function(x){var p=document.createElement('span');p.className='pill';p.setAttribute('role','link');p.textContent=(/^https?:/.test(x[1])?'\uD83D\uDD0E ':'\uD83C\uDF93 ')+x[0];p.onclick=function(e){e.stopPropagation();if(/^https?:/.test(x[1]))window.open(x[1],'_blank','noopener');else location.href=x[1];};tw.appendChild(p);});b.appendChild(tw);}
    b.onclick=function(){cd.t.click();};
    cd.b=b; place(cd,b);
    function mirror(){var sp=cd.t.querySelector('span[style*="e53935"]'); if(sp) setBadge(cd,sp.textContent.replace(/[^\w\s]/g,'').trim());}
    try{new MutationObserver(mirror).observe(cd.t,{childList:true,subtree:true,characterData:true});}catch(e){}
    mirror();
  }
  /* Optional sections (Director Portal): cfg.sections=[{t:'title',c:'#color',k:['card title',...]}]. Cards go under the first section that names
     their title, in the listed order; any card not named (or added later by another script) lands in a last "More" section, so nothing is lost. */
  var secs=null;
  function norm(x){return (x||'').toLowerCase().replace(/[^a-z0-9]/g,'');}
  if(cfg.sections&&cfg.sections.length){
    var stc=document.createElement('style');
    stc.textContent='#cardGrid.secmode{display:block}#cardGrid .sgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:12px}'+
     '#cardGrid .shd{display:flex;align-items:center;gap:10px;margin:26px 0 12px;padding:10px 16px;border-radius:14px;color:#fff;font-weight:900;font-size:1.12rem;box-shadow:0 3px 10px rgba(74,58,48,.15);scroll-margin-top:64px}'+
     '#cardGrid .shd small{margin:0 0 0 auto;font-weight:700;opacity:.9;font-size:.8rem}#cardGrid .sec:first-child .shd{margin-top:4px}'+
     '#cardGrid.secmode .sec{display:none}#cardGrid.secmode .sec.on{display:block}#cardGrid .sec.on .shd{margin-top:6px}'+
     '#secJump{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:10px;margin:0 0 10px}'+
     '#secJump a{position:relative;display:flex;align-items:center;justify-content:center;text-align:center;min-height:62px;padding:12px 14px;border-radius:16px;color:#fff;font-weight:900;font-size:1rem;line-height:1.2;text-decoration:none;box-shadow:0 3px 10px rgba(74,58,48,.18);transition:opacity .12s,transform .12s}'+
     '#secJump.picked a{opacity:.5}#secJump.picked a.on{opacity:1;transform:scale(1.03);box-shadow:0 0 0 3px #fff,0 0 0 6px currentColor,0 6px 16px rgba(74,58,48,.25)}'+
     '#secJump a.alert{box-shadow:0 0 0 3px #e53935,0 3px 10px rgba(74,58,48,.18)}#secJump a.alert:after{content:attr(data-n);position:absolute;top:-9px;right:-6px;background:#e53935;color:#fff;border-radius:50%;min-width:24px;height:24px;font-size:.85rem;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 6px rgba(0,0,0,.3)}'+
     '#secHint{text-align:center;color:#9b8576;font-weight:800;margin:18px 0 6px;font-size:1rem}#cardGrid.picked #secHint{display:none}'+
     '@media(max-width:520px){#secJump{grid-template-columns:1fr 1fr}#secJump a{font-size:.9rem;min-height:56px;padding:10px}}';
    document.head.appendChild(stc);
    secs=cfg.sections.concat([{t:'\u2795 More',c:'#8d7b6c',k:[],more:1}]).map(function(o,i){return {t:o.t,c:o.c||'#8d7b6c',k:(o.k||[]).map(norm),more:o.more,i:i};});
  }
  function place(cd,b){
    if(!secs){grid.appendChild(b);return;}
    var n=norm(ttl(cd)),sx=null,ord=999;
    secs.some(function(S){var j=S.k.indexOf(n);if(j>-1){sx=S;ord=j;return true;}return false;});
    if(!sx)secs.some(function(S){var j=-1;S.k.some(function(k,q){if(k&&n.indexOf(k)===0){j=q;return true;}return false;});if(j>-1){sx=S;ord=j;return true;}return false;});
    if(!sx)sx=secs[secs.length-1];
    if(!sx.el){
      sx.el=document.createElement('div');sx.el.className='sec';sx.el.id='sec'+sx.i;
      sx.el.innerHTML='<div class="shd"><span></span><small></small></div><div class="sgrid"></div>';
      sx.el.querySelector('.shd').style.background=sx.c;sx.el.querySelector('.shd span').textContent=sx.t;
      sx.grid=sx.el.querySelector('.sgrid');sx.n=0;
      var after=null;secs.forEach(function(S){if(S.el&&S!==sx&&S.i<sx.i)after=S.el;});
      if(after)grid.insertBefore(sx.el,after.nextSibling);else grid.insertBefore(sx.el,grid.firstChild);
      jump();
    }
    b._ord=ord;var nx=[].slice.call(sx.grid.children).filter(function(x){return x._ord>ord;})[0];
    if(nx)sx.grid.insertBefore(b,nx);else sx.grid.appendChild(b);
    sx.n++;sx.el.querySelector('.shd small').textContent=sx.n+' card'+(sx.n===1?'':'s');
  }
  /* Section buttons stay at the top; tapping one shows only that section's cards (tap it again to close it). Mrs. Bear 12/11/26. */
  var SKEY='hiveSec_'+location.pathname, cur=null; try{cur=sessionStorage.getItem(SKEY);}catch(e){}
  function pick(id){
    cur=id; try{if(id)sessionStorage.setItem(SKEY,id);else sessionStorage.removeItem(SKEY);}catch(e){}
    apply();
  }
  function apply(){
    var id=(cur&&home.querySelector('#'+cur))?cur:null;
    secs.forEach(function(S){if(S.el)S.el.classList.toggle('on','sec'+S.i===id);});
    var j=home.querySelector('#secJump'); if(j){j.classList.toggle('picked',!!id);[].forEach.call(j.children,function(a){a.classList.toggle('on',a.getAttribute('data-s')===id);});}
    grid.classList.toggle('picked',!!id);
  }
  function dots(){var j=home.querySelector('#secJump');if(!j)return;secs.forEach(function(S){var a=j.querySelector('[data-s="sec'+S.i+'"]');if(a&&S.el){var n=S.el.querySelectorAll('.bdg').length;a.classList.toggle('alert',n>0);a.setAttribute('data-n',n||'');}});}
  function jump(){
    var j=home.querySelector('#secJump');if(!j)return;j.innerHTML='';
    secs.forEach(function(S){if(!S.el)return;var a=document.createElement('a');a.href='#sec'+S.i;a.setAttribute('data-s','sec'+S.i);a.style.background=S.c;a.style.color='#fff';a.textContent=S.t;
      a.onclick=function(e){e.preventDefault();pick(cur==='sec'+S.i?null:'sec'+S.i);};j.appendChild(a);});
    apply(); dots();
  }
  if(secs){grid.classList.add('secmode');var jb=document.createElement('div');jb.id='secJump';home.insertBefore(jb,grid);
    var hint=document.createElement('div');hint.id='secHint';hint.textContent='Tap a section above to see its cards.';grid.appendChild(hint);}
  function ttl(cd){var m=label(cd.t).match(/^(\S+)\s+(.*)$/);return (m?m[2]:label(cd.t)).toLowerCase().replace(/[^a-z0-9 ]/g,'');}
  cards.sort(function(x,y){return ttl(x)<ttl(y)?-1:ttl(x)>ttl(y)?1:0;});
  if(cfg.palette)cards.forEach(function(c,i){c.c=cfg.palette[i%cfg.palette.length];});
  cards.forEach(mk);
  function setBadge(cd,txt,fn){
    var old=cd.b.querySelector('.bdg'); if(old) old.remove(); cd.b.classList.remove('alert');
    if(!txt){ if(secs)dots(); return; }
    var e=document.createElement('span'); e.className='bdg'; e.textContent=txt;
    if(fn){e.title='Tap to see what needs doing';e.style.cursor='pointer';e.onclick=function(ev){ev.stopPropagation();ev.preventDefault();fn();};}
    cd.b.appendChild(e); cd.b.classList.add('alert'); if(secs)dots();
  }
  /* badge(key,txt,fn): red mark on the card whose title contains key; fn (optional) runs when the red mark itself is tapped.
     has(key): is there a card with that title (exact, without the emoji)? */
  window.HiveCards={badge:function(key,txt,fn){cards.forEach(function(cd){ if(cd.base.indexOf(key)>-1) setBadge(cd,txt,fn); });},
    has:function(key){var k=norm(key);return !!k&&cards.some(function(cd){return norm(cd.base).indexOf(k)===0&&cd.base.indexOf(key)>-1;});}};
  /* tabs injected by other scripts after this one ran (e.g. transport.js) still get a card */
  function late(t){
    if(!t||!t.classList||!t.classList.contains('tab')) return;
    if(cards.some(function(c){return c.t===t;})) return;
    var l=label(t), o=(cfg.order||[]).filter(function(x){return l.indexOf(x.k)>-1})[0]||{};
    var cd={t:t,s:o.s||'',c:o.c||bg(t),base:l}; if(cfg.palette)cd.c=cfg.palette[cards.length%cfg.palette.length]; cards.push(cd); mk(cd);
  }
  try{new MutationObserver(function(ms){ms.forEach(function(m){[].forEach.call(m.addedNodes,late);});}).observe(nav,{childList:true});}catch(e){}
  nav.parentNode.insertBefore(home,nav);

  var back=document.createElement('div'); back.id='cardBack';
  back.innerHTML='<button type="button">← All cards</button>';
  back.firstChild.onclick=function(){document.body.classList.add('home');window.scrollTo(0,0);};
  main.parentNode.insertBefore(back,main);

  /* Bear Line app (hive/app.html, Mrs. Bear 12/21/26): the portal can open one card by name (?card=Title or HiveCards.open)
     and, inside the app's frame, the Director Portal hides its own card screen because the app's top tabs replace it. */
  function plain(cd){var m=label(cd.t).match(/^(\S+)\s+(.*)$/);return m?m[2]:label(cd.t);}
  function find(key){var k=norm(key);if(!k)return null;
    return cards.filter(function(c){return norm(plain(c))===k;})[0]||cards.filter(function(c){return norm(plain(c)).indexOf(k)===0;})[0]||null;}
  window.HiveCards.open=function(key){var cd=find(key);if(!cd)return false;cd.t.click();document.body.classList.remove('home');window.scrollTo(0,0);return true;};
  window.HiveCards.list=function(){return cards.map(function(c){var m=label(c.t).match(/^(\S+)\s+(.*)$/),b=c.b&&c.b.querySelector('.bdg');
    return {title:plain(c),icon:m?m[1]:'',caption:c.s||'',color:c.c||'',badge:b?b.textContent:''};});};
  var inApp=false;try{inApp=window.top!==window&&/\/app\.html$/.test(window.top.location.pathname);}catch(e){}
  if(inApp){document.documentElement.classList.add('inapp');
    var sa=document.createElement('style');sa.textContent='html.inapp header,html.inapp a.back,html.inapp #tpBtn,html.inapp #tpBox{display:none!important}'+
      (cfg.appHome===false?'html.inapp #cardHome,html.inapp #cardBack,html.inapp #secJump{display:none!important}html.inapp body.home main{display:block}':'');
    document.head.appendChild(sa);}
  var Q=null;try{Q=new URLSearchParams(location.search).get('card');}catch(e){}
  if(Q){var qn=0;(function tryQ(){if(!window.HiveCards.open(Q)&&++qn<15)setTimeout(tryQ,200);})();}
  else if(inApp&&cfg.appHome===false){try{window.top.HiveApp&&window.top.HiveApp.frameHome(location.pathname);}catch(e){}}

  var orig=window.show;
  if(typeof orig==='function'){
    window.show=function(){var r=orig.apply(this,arguments);document.body.classList.remove('home');window.scrollTo(0,0);return r;};
  }
})();
