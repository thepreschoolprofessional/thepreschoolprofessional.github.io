/* My saved signature (12/8/26, Mrs. Bear): directors save their signature once and tap "Use my saved signature" on any
   signature box in the director pages instead of drawing it every time. Both schools.
   - DeLand 2 director door + owner door = Mrs. Bear's signature. Sanford director door = the Sanford director's signature.
   - Stored on the server (files-api.php mysig_get / mysig_save, hive-vault/<school>/director-signature.json), never in GitHub.
   - Only runs when a director is signed in (sessionStorage hiveRole === 'director'). Parents, staff and visitors never see it. */
(function(){
  if (window.__mySig) return; window.__mySig = 1;
  var ss = window.sessionStorage;
  if (!ss || ss.getItem('hiveRole') !== 'director' || !ss.getItem('hivePin')) return;
  var CACHE = null, WHO = 'my';
  function api(action, extra){
    var body = Object.assign({pin: ss.getItem('hivePin'), school: ss.getItem('hiveSchool') || 'DeLand 2', action: action}, extra || {});
    return fetch('files-api.php', {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(body)})
      .then(function(r){ return r.json(); }).then(function(j){ if (j.error) throw new Error(j.error); return j; });
  }
  function getSig(){ if (CACHE) return Promise.resolve(CACHE); return api('mysig_get').then(function(j){ WHO = j.who || WHO; if (j.png) CACHE = j; relabel(); return CACHE; }); }
  function isPad(c){
    if (c.__mySig) return false;
    if (c.id === 'sgc') return false;
    if (c.width > 1300 || c.height > 600) return false;
    return !!(c.onpointerdown || (c.style && c.style.touchAction === 'none') || /(^|\s)(sg|sig|sgpad|tr-pad)(\s|$)/.test(c.className || '') || /^(sgp|dsg|sg|wkp)$/.test(c.id || ''));
  }
  function bg(c){ try { var d = c.getContext('2d').getImageData(1, 1, 1, 1).data; return [d[0], d[1], d[2], d[3]]; } catch(e){ return [0,0,0,0]; } }
  function inkBox(c){
    var x = c.getContext('2d'), w = c.width, h = c.height, d = x.getImageData(0, 0, w, h).data, b = bg(c), X0 = w, Y0 = h, X1 = -1, Y1 = -1;
    for (var y = 0; y < h; y++) for (var i = 0; i < w; i++){
      var k = (y * w + i) * 4, diff = Math.abs(d[k] - b[0]) + Math.abs(d[k+1] - b[1]) + Math.abs(d[k+2] - b[2]) + Math.abs(d[k+3] - b[3]);
      if (diff > 60){ if (i < X0) X0 = i; if (i > X1) X1 = i; if (y < Y0) Y0 = y; if (y > Y1) Y1 = y; }
    }
    return X1 < 0 ? null : {x: X0, y: Y0, w: X1 - X0 + 1, h: Y1 - Y0 + 1, bg: b, data: d};
  }
  function toPng(c){
    var bx = inkBox(c); if (!bx) return null;
    var pad = 6, o = document.createElement('canvas'); o.width = bx.w + pad * 2; o.height = bx.h + pad * 2;
    var ox = o.getContext('2d'), out = ox.createImageData(o.width, o.height), w = c.width, d = bx.data, b = bx.bg;
    for (var y = 0; y < bx.h; y++) for (var i = 0; i < bx.w; i++){
      var k = ((bx.y + y) * w + bx.x + i) * 4, diff = Math.abs(d[k] - b[0]) + Math.abs(d[k+1] - b[1]) + Math.abs(d[k+2] - b[2]) + Math.abs(d[k+3] - b[3]);
      if (diff > 60){ var q = ((y + pad) * o.width + i + pad) * 4; out.data[q] = d[k]; out.data[q+1] = d[k+1]; out.data[q+2] = d[k+2]; out.data[q+3] = d[k+3] || 255; }
    }
    ox.putImageData(out, 0, 0); return o.toDataURL('image/png');
  }
  function say(bar, t, bad){ var m = bar.querySelector('.ms-msg'); m.textContent = t; m.style.color = bad ? '#b3261e' : '#2e7d32'; }
  function useSig(c, bar){
    getSig().then(function(s){
      if (!s){ say(bar, 'No saved signature yet. Sign in the box once, then tap Save as my signature.', 1); return; }
      var img = new Image();
      img.onload = function(){
        var back = bg(c), r = c.getBoundingClientRect(), y = r.top + r.height / 2, x1 = r.left + r.width * 0.45, x2 = r.left + r.width * 0.55;
        /* Tell the page's own signature box it was signed (each page keeps its own "drawn" flag), then put the saved signature in it. */
        var had = Object.prototype.hasOwnProperty.call(c, 'setPointerCapture'); c.setPointerCapture = function(){}; c.releasePointerCapture = function(){};
        function ev(t, x){ return new PointerEvent(t, {bubbles: true, cancelable: true, clientX: x, clientY: y, pointerId: 1, pointerType: 'mouse', isPrimary: true, button: 0, buttons: t === 'pointerup' ? 0 : 1}); }
        try { c.dispatchEvent(ev('pointerdown', x1)); c.dispatchEvent(ev('pointermove', x2)); c.dispatchEvent(ev('pointerup', x2)); window.dispatchEvent(ev('pointerup', x2)); } catch(e){}
        if (!had){ delete c.setPointerCapture; delete c.releasePointerCapture; }
        var x = c.getContext('2d'); x.save(); x.setTransform(1, 0, 0, 1, 0, 0); x.clearRect(0, 0, c.width, c.height);
        if (back[3] > 200){ x.fillStyle = 'rgb(' + back[0] + ',' + back[1] + ',' + back[2] + ')'; x.fillRect(0, 0, c.width, c.height); }
        var sc = Math.min(c.width * 0.9 / img.width, c.height * 0.85 / img.height, 2), w = img.width * sc, h = img.height * sc;
        x.drawImage(img, (c.width - w) / 2, (c.height - h) / 2, w, h); x.restore();
        c._ink = 1; say(bar, 'Saved signature added. Check it, then tap the page\'s sign button.');
      };
      img.src = s.png;
    }).catch(function(e){ say(bar, e.message, 1); });
  }
  function saveSig(c, bar){
    var png = toPng(c); if (!png){ say(bar, 'Sign in the box first, then tap Save as my signature.', 1); return; }
    if (CACHE && !confirm('Replace your saved signature with this one?')) return;
    api('mysig_save', {png: png}).then(function(j){ CACHE = {png: png, who: j.who, name: j.name}; WHO = j.who || WHO; relabel(); say(bar, 'Saved. Next time just tap Use my saved signature.'); })
      .catch(function(e){ say(bar, e.message, 1); });
  }
  function label(){ return WHO === 'my' ? 'my' : WHO + '’s'; }
  function relabel(){ var b = document.querySelectorAll('.ms-use'); for (var i = 0; i < b.length; i++) b[i].textContent = '✍️ Use ' + label() + ' saved signature'; }
  function attach(c){
    c.__mySig = 1;
    var bar = document.createElement('div'); bar.className = 'ms-bar';
    bar.style.cssText = 'display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:6px 0';
    var bs = 'font:inherit;font-weight:700;border:0;border-radius:10px;padding:8px 12px;cursor:pointer;';
    bar.innerHTML = '<button type="button" class="ms-use" style="' + bs + 'background:#2f8a4f;color:#fff">✍️ Use ' + label() + ' saved signature</button>'
      + '<button type="button" class="ms-save" style="' + bs + 'background:#eee;color:#333">💾 Save as my signature</button><span class="ms-msg" style="font-size:.9em"></span>';
    bar.querySelector('.ms-use').onclick = function(e){ e.preventDefault(); useSig(c, bar); };
    bar.querySelector('.ms-save').onclick = function(e){ e.preventDefault(); saveSig(c, bar); };
    c.parentNode.insertBefore(bar, c.nextSibling);
  }
  function scan(){ var cs = document.getElementsByTagName('canvas'); for (var i = 0; i < cs.length; i++){ var c = cs[i]; if (c.parentNode && isPad(c)) attach(c); } }
  var t = 0; function soon(){ clearTimeout(t); t = setTimeout(scan, 250); }
  function start(){ getSig().catch(function(){}); scan(); new MutationObserver(soon).observe(document.body, {childList: true, subtree: true}); setInterval(scan, 2000); }
  if (document.body) start(); else document.addEventListener('DOMContentLoaded', start);
})();
