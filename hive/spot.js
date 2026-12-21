/* 12/21/26 Mrs. Bear: anything that needs attention opens AT the spot that needs it, not just the page.
   BLSpot(kind) waits for that part of the screen to load, scrolls it into view and rings it in red.
   kinds: sign = incident reports waiting for the director's signature, parent = incident reports waiting on a parent,
          wait = medicine orders waiting for director approval, allergy = allergies waiting for approval. */
(function(){
  var R={sign:['h2',/Needs your signature/i,'.box'],parent:['h2',/Waiting for a parent/i,'.box'],
         wait:['span.st',/Waiting for director/i,'.it'],allergy:['button[data-d="Approved"]',null,'.it']};
  window.BLSpot=function(kind){
    var r=R[kind];if(!r)return;var n=0;
    (function look(){
      var hit=null;[].some.call(document.querySelectorAll(r[0]),function(e){if(!r[1]||r[1].test(e.textContent)){hit=e;return true}return false});
      if(!hit){if(++n<120)setTimeout(look,500);return}
      var box=(hit.closest&&hit.closest(r[2]))||hit;
      box.style.outline='4px solid #e53935';box.style.outlineOffset='3px';box.style.borderRadius=box.style.borderRadius||'12px';
      try{box.scrollIntoView({behavior:'smooth',block:'start'})}catch(e){box.scrollIntoView()}
      setTimeout(function(){box.style.outline='';},8000);
    })();
  };
})();
