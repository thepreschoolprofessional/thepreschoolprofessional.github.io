/* Staff page language button (Mrs. Bear 12/21/26): "Traducir al español" / "ترجمه به فارسی" at the top of the Teacher Portal
   and every staff page it opens. The choice is kept on the phone (localStorage hiveLang = es | fa) so every page opens in it.
   All English on the screen (tabs, cards, buttons, links, training lessons, quiz answers, pop-up messages, box hints) is sent to
   translate-api.php, which translates each piece once (Claude, Google if Claude is down) and keeps it for everyone.
   Farsi pages turn right-to-left. Tap English to go back. Add <script src="page-lang.js?v=1"></script> in <head> to use it on a page.
   Pages read original English with HiveLang.text(el) (hive-cards.js uses it to find cards by name). */
(function(){
if(window.HiveLang)return;
var API=(location.pathname.indexOf('/hive/')>-1?'':'/hive/')+'translate-api.php';
var L='';try{L=localStorage.getItem('hiveLang')||'';}catch(e){}
if(L!=='es'&&L!=='fa')L='';
var ORIG=new WeakMap(),ATT=new WeakMap(),MEM={},NO={},Q={},inflight=0,timer=null,started=false;
var SKIP='script,style,textarea,code,pre,noscript,[translate="no"],.notranslate,#hvLang,[contenteditable="true"]';
var ATTRS=['placeholder','title','aria-label','alt'];
var KEY='hiveTr1_'+L,TSET=null;
window.HiveLang={lang:L,text:function(el){if(!el)return '';if(!L)return el.textContent||'';var s='',w=document.createTreeWalker(el,NodeFilter.SHOW_TEXT,null),n;while((n=w.nextNode())){var r=ORIG.get(n);s+=(r&&r.set!==null&&n.nodeValue===r.set)?r.en:n.nodeValue;}return s;},
 set:function(v){try{if(v)localStorage.setItem('hiveLang',v);else localStorage.removeItem('hiveLang');}catch(e){}location.reload();}};

/* ---- the button at the top ---- */
var LABEL={es:'🌐 Traducir al español',fa:'🌐 ترجمه به فارسی',en:'🌐 English'};
function bar(){
 if(document.getElementById('hvLang')||!document.body)return;
 var b=document.createElement('div');b.id='hvLang';b.setAttribute('translate','no');b.setAttribute('dir','ltr');
 b.style.cssText='display:flex;flex-wrap:wrap;gap:8px;justify-content:center;align-items:center;padding:7px 10px;background:#4a3a30;font:700 15px/1.2 "Segoe UI",Tahoma,system-ui,sans-serif;position:relative;z-index:99999';
 var want=L?['en',L==='es'?'fa':'es']:['es','fa'];
 want.forEach(function(k){var x=document.createElement('button');x.type='button';x.textContent=LABEL[k];x.setAttribute('lang',k==='en'?'en':k);if(k==='fa')x.setAttribute('dir','rtl');
  x.style.cssText='border:0;border-radius:999px;padding:8px 16px;cursor:pointer;font:inherit;'+(k==='en'?'background:#fff;color:#4a3a30':'background:'+(k==='es'?'#ffb13d':'#46c97f')+';color:#2b1d14');
  x.onclick=function(){window.HiveLang.set(k==='en'?'':k);};b.appendChild(x);});
 var st=document.createElement('span');st.id='hvLangSt';st.style.cssText='color:#ffe7d4;font-weight:600;font-size:13px';b.appendChild(st);
 /* the bar sits above the page; the page (and its absolute Back links) moves down under it */
 document.documentElement.insertBefore(b,document.body);
 if(getComputedStyle(document.body).position==='static')document.body.style.position='relative';
}
function status(){var s=document.getElementById('hvLangSt');if(!s)return;var busy=inflight>0||Object.keys(Q).length>0;s.textContent=busy?(L==='fa'?'⏳ در حال ترجمه…':'⏳ Traduciendo…'):'';}

if(L){
 document.documentElement.setAttribute('lang',L);
 if(L==='fa')document.documentElement.setAttribute('dir','rtl');
 try{MEM=JSON.parse(localStorage.getItem(KEY)||'{}')||{};}catch(e){MEM={};}
}

/* children show as "First L.": those are never sent */
function want(t){return t.length<=1500&&/[A-Za-z]{2}/.test(t)&&!/^(https?:|www\.)\S+$/.test(t)&&!/^\S+@\S+\.\S+$/.test(t)&&!/^[A-Z][A-Za-z'’-]+( [A-Z][A-Za-z'’-]+)? [A-Z]\.?$/.test(t);}
function need(t){if(MEM[t]===undefined&&!NO[t]){Q[t]=1;kick();}}
function doText(n){
 var p=n.parentNode;if(!p||p.nodeType!==1||(p.closest&&p.closest(SKIP)))return;
 var v=n.nodeValue,r=ORIG.get(n);if(r&&r.set!==null&&v===r.set)return;
 var t=v.trim();if(!t||!want(t))return;
 if(MEM[t]===undefined){ORIG.set(n,{en:v,set:null});need(t);return;}
 var nv=v.match(/^\s*/)[0]+MEM[t]+v.match(/\s*$/)[0];ORIG.set(n,{en:v,set:nv});if(nv!==v)n.nodeValue=nv;
}
function doAttr(el,a){
 if(el.closest&&el.closest(SKIP))return;var v=el.getAttribute(a);if(v===null)return;
 var m=ATT.get(el)||{};var r=m[a];if(r&&v===r.set)return;var t=v.trim();if(!t||!want(t))return;
 if(MEM[t]===undefined){need(t);return;}
 m[a]={en:v,set:MEM[t]};ATT.set(el,m);if(MEM[t]!==v)el.setAttribute(a,MEM[t]);
}
function doEl(el){
 ATTRS.forEach(function(a){if(el.hasAttribute&&el.hasAttribute(a))doAttr(el,a);});
 if(el.nodeName==='INPUT'&&/^(button|submit|reset)$/i.test(el.type))doAttr(el,'value');
}
function scan(root){
 if(!L||!root)return;
 if(root.nodeType===3){doText(root);return;}
 if(root.nodeType!==1)return;if(root.closest&&root.closest(SKIP))return;
 var w=document.createTreeWalker(root,NodeFilter.SHOW_TEXT,null),n,l=[];while((n=w.nextNode()))l.push(n);l.forEach(doText);
 doEl(root);[].forEach.call(root.querySelectorAll('[placeholder],[title],[aria-label],img[alt],input[type=button],input[type=submit]'),doEl);
}
function title(){if(document.title===TSET)return;var t=document.title.trim();if(!t||!want(t))return;if(MEM[t]!==undefined){TSET=MEM[t];document.title=TSET;}else need(t);}
function full(){scan(document.body);title();status();}

/* ---- ask the server ---- */
function kick(){status();if(timer||!started)return;timer=setTimeout(send,120);}
function save(){try{localStorage.setItem(KEY,JSON.stringify(MEM));}catch(e){try{localStorage.removeItem('hiveTr1_'+(L==='es'?'fa':'es'));localStorage.setItem(KEY,JSON.stringify(MEM));}catch(x){}}}
function send(){
 timer=null;
 while(inflight<3){
  var ks=Object.keys(Q).slice(0,60);if(!ks.length)break;ks.forEach(function(k){delete Q[k];});inflight++;
  (function(ks){
   var pin='';try{pin=sessionStorage.getItem('hivePin')||'';}catch(e){}
   fetch(API,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({pin:pin,to:L,texts:ks})})
   .then(function(r){return r.json();})
   .then(function(j){var tr=(j&&j.tr)||{};ks.forEach(function(k){if(typeof tr[k]==='string')MEM[k]=tr[k];else NO[k]=1;});save();})
   .catch(function(){ks.forEach(function(k){NO[k]=1;});})
   .then(function(){inflight--;full();if(Object.keys(Q).length)kick();status();});
  })(ks);
 }
 status();
}

/* pop-up messages: translated when known, English kept under it */
['alert','confirm','prompt'].forEach(function(f){var o=window[f];if(!L||typeof o!=='function')return;
 window[f]=function(m){var a=[].slice.call(arguments);if(typeof m==='string'){var t=m.trim();if(t&&want(t)){if(MEM[t]!==undefined&&MEM[t]!==t)a[0]=MEM[t]+'\n\n('+m+')';else need(t);}}return o.apply(window,a);};});

function start(){
 bar();if(!L||started)return;started=true;full();if(Object.keys(Q).length)kick();
 new MutationObserver(function(ms){ms.forEach(function(m){
  if(m.type==='characterData')doText(m.target);
  else if(m.type==='attributes')doEl(m.target);
  else [].forEach.call(m.addedNodes,scan);
 });status();}).observe(document.body,{childList:true,subtree:true,characterData:true,attributes:true,attributeFilter:ATTRS.concat(['value'])});
 var tt=document.querySelector('title');if(tt)new MutationObserver(title).observe(tt,{childList:true,characterData:true,subtree:true});
}
/* the bar shows right away; translating starts after the page has built itself (pages find their tabs by English name while loading) */
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',bar);else bar();
if(document.readyState==='complete')setTimeout(start,0);else window.addEventListener('load',function(){setTimeout(start,0);});
})();
