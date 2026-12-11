/* Bear Line alerts pop-ups (built 12/11/26 for Mrs. Bear).
   On the Director Portal (that school) and the Owner Portal (both schools): every new alert pops up in the corner with a chime and the spoken clip,
   plus Open (goes to where it came from), Hear again, and close. Checks every 20 seconds while the page is open.
   Browsers only allow sound after one click on the page, so a "Turn on sound alerts" button shows until sound is allowed. */
(function(){
  if (window.__blAlerts) return; window.__blAlerts = 1;
  var OWNER = /owner\.html$/.test(location.pathname);
  function pin(){ try{ return OWNER ? sessionStorage.getItem('hiveOwnerPin') : ((sessionStorage.getItem('hiveRole')||'director').indexOf('director') === 0 ? sessionStorage.getItem('hivePin') : null); }catch(e){ return null; } }
  function slug(s){ return s === 'Sanford' ? 'sanford' : 'deland2'; }
  var since = 0, soundOK = false, box, pill, timer = null, started = false, seenKey = 'blAlertsSeen_' + (OWNER ? 'owner' : 'dir');
  var css = '#blAlerts{position:fixed;right:16px;top:16px;width:360px;max-width:calc(100vw - 32px);z-index:99999;display:flex;flex-direction:column;gap:10px;font-family:Nunito,Arial,sans-serif}'
   + '#blAlerts .t{background:#fff;border:3px solid #F4A51C;border-radius:16px;padding:12px 14px;box-shadow:0 8px 24px rgba(30,36,51,.22);color:#1E2433}'
   + '#blAlerts .t.s{border-color:#2F6FDB}#blAlerts .h{display:flex;justify-content:space-between;font-size:12px;font-weight:800;color:#5A6072}'
   + '#blAlerts .ti{font-size:17px;font-weight:900;margin:2px 0}#blAlerts .d{font-size:14px;color:#2C3140;line-height:1.35}'
   + '#blAlerts .b{display:flex;gap:8px;margin-top:8px;align-items:center}#blAlerts button{font:inherit;font-weight:800;font-size:14px;border-radius:10px;min-height:40px;padding:6px 12px;cursor:pointer}'
   + '#blAlerts .o{background:#1E2433;color:#fff;border:0}#blAlerts .a{background:#fff;color:#1E2433;border:2px solid #1E2433}#blAlerts .x{margin-left:auto;background:none;border:0;font-size:22px;color:#5A6072;min-width:40px}'
   + '#blAlertsPill{position:fixed;right:16px;bottom:16px;z-index:99999;background:#1E2433;color:#fff;border:0;border-radius:999px;padding:12px 18px;font:800 15px Nunito,Arial,sans-serif;box-shadow:0 6px 18px rgba(0,0,0,.25);cursor:pointer}'
   + '#blAlertsPill.on{background:#2e7d32}#blAlertsPill.need{background:#c62828;animation:blp 1s infinite alternate}@keyframes blp{to{transform:scale(1.06)}}';
  function el(t, c, x){ var e = document.createElement(t); if (c) e.className = c; if (x != null) e.textContent = x; return e; }
  function setup(){
    var st = el('style'); st.textContent = css; document.head.appendChild(st);
    box = el('div'); box.id = 'blAlerts'; box.setAttribute('aria-live', 'polite'); document.body.appendChild(box);
    pill = el('button', '', 'Turn on sound alerts'); pill.id = 'blAlertsPill'; pill.type = 'button';
    /* once turned on, it stays on: no more asking after a refresh (Mrs. Bear 12/11) */
    if (remembered()){ pill.className = 'on'; pill.textContent = 'Sound alerts on · settings'; play('alerts-voice/chime.mp3', null, 0, true); }
    pill.onclick = function(){
      if (soundOK || (remembered() && !pending)){ if (!soundOK) play('alerts-voice/chime.mp3', null, 0, true); window.open('alerts.html', '_blank'); return; }
      var s0 = pending; pending = null; play(s0 || 'alerts-voice/chime.mp3');
      try{ if (window.Notification && Notification.permission === 'default') Notification.requestPermission(); }catch(e){}
    };
    document.body.appendChild(pill);
  }
  var cur = null;
  var pending = null;
  function remembered(){ try{ return localStorage.getItem('blAlertsSound') === 'on'; }catch(e){ return false; } }
  function sndOn(){ soundOK = true; try{ localStorage.setItem('blAlertsSound', 'on'); }catch(e){} if (pill){ pill.className = 'on'; pill.textContent = 'Sound alerts on · settings'; } }
  /* quiet = a silent unlock try: if the browser says no, keep waiting for the first click or key, without asking */
  function play(src, ok, vol, quiet){ try{ if (cur) cur.pause(); cur = new Audio(src); if (vol === 0) cur.volume = 0; var p = cur.play(); if (p && p.then) p.then(function(){ sndOn(); if (ok) ok(); }).catch(function(){ if (quiet) return; pending = src; soundOK = false; if (pill){ pill.className = 'need'; pill.textContent = 'Tap to hear the new alert'; } }); else if (ok) ok(); }catch(e){} }
  /* the browser blocks sound until the page is clicked: the first click anywhere turns sound on and plays the alert that was missed */
  function wake(e){ if (soundOK || (pill && e.target === pill)) return; var s = pending; pending = null; if (s) play(s); else play('alerts-voice/chime.mp3', null, 0, true); }
  document.addEventListener('pointerdown', wake, true); document.addEventListener('keydown', wake, true);
  function api(action, x){ return fetch('alerts-api.php', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(Object.assign({pin:pin(), action:action}, x||{}))}).then(function(r){ return r.json(); }); }
  function okTo(to){ return /^[a-z-]+\.html([?#][A-Za-z0-9=&_#.-]*)?$/.test(to || ''); }
  /* Open: directors go straight there; the owner goes through her owner door so she is let into that school's page */
  function openAlert(school, to, sameTab){
    if (!okTo(to)) to = 'director.html';
    if (!OWNER || to.indexOf('pack.html') === 0){ if (!sameTab) window.open(to, '_blank'); else location.href = to; return; }
    var w = sameTab ? null : window.open('about:blank', '_blank');
    fetch('owner-api.php', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({pin:pin(), action:'door', door: school === 'Sanford' ? 'director-sanford' : 'director-deland'})})
      .then(function(r){ return r.json(); }).then(function(d){
        if (!d || !d.pin) throw new Error((d && d.error) || 'Could not open that school.');
        var key = 'hiveHandoff_' + Date.now(); localStorage.setItem(key, JSON.stringify({pin:d.pin, role:d.role, school:school, kind:'director', hiveOwner:'1'}));
        var url = 'owner-go.html?k=' + encodeURIComponent(key) + '&to=' + encodeURIComponent(to);
        if (w) w.location.href = url; else location.href = url;
      }).catch(function(e){ if (w) w.close(); alert(e.message); });
  }
  function ago(t){ var m = Math.round((Date.now()/1000 - t) / 60); return m < 1 ? 'now' : (m < 60 ? m + ' min ago' : new Date(t*1000).toLocaleTimeString([], {hour:'numeric', minute:'2-digit'})); }
  function toast(a){
    var t = el('div', 't' + (a.school === 'Sanford' ? ' s' : '')), h = el('div', 'h');
    h.appendChild(el('span', '', 'BEAR LINE · ' + a.school.toUpperCase() + (a.important ? ' · IMPORTANT' : ''))); h.appendChild(el('span', '', ago(a.at)));
    t.appendChild(h); t.appendChild(el('div', 'ti', a.title)); if (a.detail) t.appendChild(el('div', 'd', a.detail));
    var b = el('div', 'b'), o = el('button', 'o', 'Open'), r = el('button', 'a', 'Hear again'), x = el('button', 'x', '×');
    o.type = r.type = x.type = 'button'; x.setAttribute('aria-label', 'Close');
    var src = 'alerts-voice/' + slug(a.school) + '-' + a.key + '.mp3';
    o.onclick = function(){ t.remove(); openAlert(a.school, a.url); };
    r.onclick = function(){ play(src); }; x.onclick = function(){ t.remove(); };
    b.appendChild(o); b.appendChild(r); b.appendChild(x); t.appendChild(b);
    box.insertBefore(t, box.firstChild); while (box.children.length > 4) box.removeChild(box.lastChild);
    play(src);
    try{ if (document.hidden && window.Notification && Notification.permission === 'granted'){ var n = new Notification(a.school + ' · ' + a.title, {body: a.detail || 'Open the Bear’s Den to see it.', tag: a.id}); n.onclick = function(){ window.focus(); openAlert(a.school, a.url); n.close(); }; } }catch(e){}
  }
  function poll(){
    if (!pin()) return;
    api('list', {since: since}).then(function(j){
      if (!j || !j.ok) return;
      (j.list || []).forEach(function(a){ if (a.at > since) toast(a); });
      var top = since; (j.list || []).forEach(function(a){ if (a.at > top) top = a.at; });
      since = Math.max(top, since); try{ localStorage.setItem(seenKey, String(since)); }catch(e){}
    }).catch(function(){});
  }
  function start(){
    if (started || !pin()) return; started = true; setup();
    var now = Math.floor(Date.now()/1000), seen = 0; try{ seen = parseInt(localStorage.getItem(seenKey) || '0', 10) || 0; }catch(e){}
    since = Math.max(seen, now - 900);
    poll(); timer = setInterval(poll, 20000);
    /* a phone alert link: owner.html?alert=..&s=deland|sanford&to=page — open that page as soon as she is signed in */
    try{ var q = new URLSearchParams(location.search); if (OWNER && q.get('to')){ var sc = q.get('s') === 'sanford' ? 'Sanford' : 'DeLand 2', to = q.get('to'); history.replaceState(null, '', 'owner.html'); if (okTo(to)) openAlert(sc, to, true); } }catch(e){}
  }
  function wait(){ if (pin()) start(); else setTimeout(wait, 3000); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', wait); else wait();
})();
