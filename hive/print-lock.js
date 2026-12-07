/* THE HIVE + BEAR LINE print lock (12/7/26 Mrs. Bear, both schools): only a director can print.
   - Every Print button asks for a director 4-digit PIN first (checked by print-pin.php against Portal Access).
   - Once a director types it, printing stays open on that page for 5 minutes, then locks again.
   - Ctrl+P / the browser's own Print menu prints a blank "directors only" page unless a director unlocked it.
   - PL.gate(fn) runs fn only after the director PIN (used for print popups, print iframes and "open to print" links).
   - Links with data-plock open only after the director PIN. */
(function(){
  if (window.PL) return;
  var me = document.currentScript, base = me && me.src ? me.src.replace(/[^\/]*$/, '') : '';
  var API = base + 'print-pin.php', OPEN_MS = 5 * 60 * 1000, until = 0, timer = null;
  var nativePrint = window.print ? window.print.bind(window) : function(){};
  var root = document.documentElement;
  var css = '@media print{html:not(.pl-ok)>body{display:none!important}'
    + 'html:not(.pl-ok):before{content:"Printing is for directors only. Ask a director to press Print and type the director PIN.";display:block!important;font:700 22px Arial,sans-serif;text-align:center;margin:80px 30px;color:#000}}'
    + '.pl-bg{position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:2147483646;display:flex;align-items:center;justify-content:center;padding:16px}'
    + '.pl-box{background:#fffaf0;border:2px solid #e8b04a;border-radius:18px;max-width:360px;width:100%;padding:22px 20px;text-align:center;font:16px/1.4 Arial,sans-serif;color:#3b2a14;box-shadow:0 10px 40px rgba(0,0,0,.3)}'
    + '.pl-box h2{margin:0 0 6px;font-size:22px}.pl-box p{margin:0 0 12px;font-size:15px}'
    + '.pl-box input{display:block;width:100%;box-sizing:border-box;font-size:24px;letter-spacing:6px;text-align:center;padding:12px;border:1px solid #d9c9a6;border-radius:12px;margin:0 0 10px}'
    + '.pl-box button{font:700 17px Arial,sans-serif;border:0;border-radius:12px;padding:12px 22px;margin:4px;cursor:pointer}'
    + '.pl-go{background:#2f8a4f;color:#fff}.pl-no{background:#eee;color:#333}.pl-err{color:#b71c1c;font-weight:700;min-height:20px;margin:0 0 8px;font-size:14px}';
  function addCss(){ if (document.getElementById('pl-css')) return; var s = document.createElement('style'); s.id = 'pl-css'; s.textContent = css; (document.head || root).appendChild(s); }
  addCss();
  function open(){ return Date.now() < until; }
  function lock(){ until = 0; root.classList.remove('pl-ok'); }
  function unlock(){ until = Date.now() + OPEN_MS; root.classList.add('pl-ok'); clearTimeout(timer); timer = setTimeout(lock, OPEN_MS + 500); }
  function ask(fn){
    if (open()){ root.classList.add('pl-ok'); fn(); return; }
    if (!document.body){ return; }
    var old = document.querySelector('.pl-bg'); if (old) old.remove();
    var bg = document.createElement('div'); bg.className = 'pl-bg';
    bg.innerHTML = '<div class="pl-box" role="dialog" aria-modal="true"><h2>🔒 Director PIN to print</h2><p>Only a director can print forms. Type the director 4-digit PIN.</p>'
      + '<input type="password" inputmode="numeric" autocomplete="off" maxlength="40" placeholder="Director PIN"><div class="pl-err"></div>'
      + '<button class="pl-go" type="button">Print</button><button class="pl-no" type="button">Cancel</button></div>';
    document.body.appendChild(bg);
    var inp = bg.querySelector('input'), err = bg.querySelector('.pl-err'), go = bg.querySelector('.pl-go');
    var close = function(){ bg.remove(); };
    var check = function(){
      var v = inp.value.trim(); if (!v){ inp.focus(); return; }
      go.disabled = true; go.textContent = 'Checking...'; err.textContent = '';
      fetch(API, {method:'POST', headers:{'Content-Type':'application/json'}, cache:'no-store', body:JSON.stringify({pin:v})})
        .then(function(r){ return r.json(); })
        .then(function(x){
          if (x && x.ok){ close(); unlock(); fn(); return; }
          err.textContent = (x && x.error) || 'That PIN did not work.'; go.disabled = false; go.textContent = 'Print'; inp.value = ''; inp.focus();
        })
        .catch(function(){ err.textContent = 'Can\'t reach the server. Check the internet.'; go.disabled = false; go.textContent = 'Print'; });
    };
    go.onclick = check; bg.querySelector('.pl-no').onclick = close;
    inp.onkeydown = function(e){ if (e.key === 'Enter') check(); if (e.key === 'Escape') close(); };
    bg.onclick = function(e){ if (e.target === bg) close(); };
    setTimeout(function(){ inp.focus(); }, 30);
  }
  window.PL = { gate: ask, isOpen: open, lock: lock };
  window.print = function(){ ask(nativePrint); };
  /* links marked data-plock (open a PDF / Drive file to print) open only after the director PIN */
  document.addEventListener('click', function(e){
    var a = e.target && e.target.closest ? e.target.closest('a[data-plock]') : null;
    if (!a || open()) return;
    e.preventDefault(); e.stopPropagation();
    var href = a.href, dl = a.getAttribute('download');
    ask(function(){
      if (dl !== null){ var b = document.createElement('a'); b.href = href; b.download = dl; document.body.appendChild(b); b.click(); b.remove(); return; }
      if (!window.open(href, a.target || '_blank')) location.href = href;
    });
  }, true);
  /* Ctrl+P while locked: the page prints blank; tell them why afterwards */
  window.addEventListener('afterprint', function(){
    if (open()) return;
    try { var t = document.createElement('div'); t.className = 'pl-bg'; t.innerHTML = '<div class="pl-box"><h2>🔒 Directors only</h2><p>Printing is for directors only. A director can press a Print button and type the director PIN.</p><button class="pl-no" type="button">OK</button></div>'; t.onclick = function(){ t.remove(); }; document.body.appendChild(t); } catch(e){}
  });
})();
