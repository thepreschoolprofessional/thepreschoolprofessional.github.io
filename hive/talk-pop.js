/* Bear Line Director Talk pop-up (Mrs. Bear 12/11/26): a round button at the bottom left of the Director Portal.
   Tap it and Director Talk opens in a small window over the page (talk.html?embed=1, same sign-in), so a director can ask
   a question without leaving the card they are on. Tap again or the X to hide it; the conversation stays while the page is open. */
(function(){
  if(window.__talkPop) return; window.__talkPop=1;
  /* Owner Portal sets window.TALK_POP={page:'owner-talk.html',name:'Bear Line Owner Talk',pinKey:'hiveOwnerPin',short:'Owner Talk'} first */
  var O=window.TALK_POP||{}, PAGE=O.page||'talk.html', NAME=O.name||'Bear Line Director Talk', SHORT=O.short||'Director Talk', PK=O.pinKey||'hivePin';
  if(!sessionStorage.getItem(PK)&&!O.wait) return;
  var css='#tpBtn{position:fixed;left:16px;bottom:16px;z-index:99990;display:flex;align-items:center;gap:8px;border:0;border-radius:999px;padding:8px 16px 8px 8px;background:#7b1fa2;color:#fff;font:800 15px "Segoe UI",system-ui,sans-serif;cursor:pointer;box-shadow:0 6px 18px rgba(0,0,0,.3)}'+
   '#tpBtn img{width:36px;height:36px;border-radius:50%;background:#fff;padding:2px}'+
   '#tpBtn.open{background:#4a3a30}'+
   '#tpBox{position:fixed;left:16px;bottom:76px;z-index:99991;width:400px;max-width:calc(100vw - 32px);height:600px;max-height:calc(100vh - 100px);background:#fff;border-radius:18px;box-shadow:0 12px 40px rgba(0,0,0,.35);overflow:hidden;display:none;flex-direction:column}'+
   '#tpBox.show{display:flex}'+
   '#tpHead{display:flex;align-items:center;gap:8px;padding:10px 12px;background:#7b1fa2;color:#fff;font:800 15px "Segoe UI",system-ui,sans-serif}'+
   '#tpHead span{flex:1}#tpHead a,#tpHead button{color:#fff;background:rgba(255,255,255,.2);border:0;border-radius:10px;padding:5px 10px;font:700 13px inherit;cursor:pointer;text-decoration:none}'+
   '#tpBox iframe{flex:1;border:0;width:100%}'+
   '@media(max-width:520px){#tpBox{left:8px;right:8px;width:auto;max-width:none;bottom:70px;height:calc(100vh - 90px)}#tpBtn span{display:none}#tpBtn{padding:8px}}'+
   '@media print{#tpBtn,#tpBox{display:none!important}}';
  var st=document.createElement('style'); st.textContent=css; document.head.appendChild(st);
  var btn=document.createElement('button'); btn.type='button'; btn.id='tpBtn'; btn.title='Ask '+NAME;
  btn.innerHTML='<img src="chat-logo.png" alt=""><span>Ask '+SHORT+'</span>';
  var box=document.createElement('div'); box.id='tpBox';
  box.innerHTML='<div id="tpHead"><span>🗣 '+NAME+'</span><a href="'+PAGE+'" target="_blank" title="Open full page">Full page</a><button type="button" title="Close">✕</button></div>';
  var loaded=false;
  function toggle(on){
    if(on===undefined) on=!box.classList.contains('show');
    if(on&&!loaded){var f=document.createElement('iframe');f.src=PAGE+'?embed=1';f.title=NAME;f.setAttribute('allow','microphone');box.appendChild(f);loaded=true;}
    box.classList.toggle('show',on); btn.classList.toggle('open',on);
    btn.querySelector('span').textContent=on?'Hide '+SHORT:'Ask '+SHORT;
  }
  btn.onclick=function(){toggle();};
  box.querySelector('#tpHead button').onclick=function(){toggle(false);};
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&box.classList.contains('show'))toggle(false);});
  function mount(){document.body.appendChild(box);document.body.appendChild(btn);}
  if(document.body) mount(); else document.addEventListener('DOMContentLoaded',mount);
  window.TalkPop={open:function(){toggle(true);},close:function(){toggle(false);}};
})();
