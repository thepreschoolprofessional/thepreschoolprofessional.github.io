/* Needs-attention items -> the card they belong on (Mrs. Bear 12/12/26).
   She does not want one long "Needs attention" list. Each item shows as a red mark on its own card
   (fire drill on DCF Binder, staff packets on Staff Packets, child files on Student Files, ...).
   Used by director.html (card names = Director Portal cards) and owner.html (school-box tiles).
   cardsFor(item) gives card names in order of preference; the page uses the first one it has. */
(function(){
  var DOC={
    pp:['Parent Portal'],orient:['Parent Portal'],subflyer:['Parent Portal'],
    enroll:['New Enrollments','Student Files'],
    reenroll:['Re-Enrollment 2026-27','Paperwork Board','Student Files'],
    upload:['Parent Uploads','Student Files'],
    newhire:['Staff Packets 2026-27','New Hires','Staff Files'],
    staffpkt:['Staff Packets 2026-27','New Hires','Staff Files'],
    drill:['DCF Binder'],dates:['DCF Binder'],
    elcchk:['ELC Children Check'],
    vpkb:['VPK Winter Break Sign-Ups'],vpkatt:['VPK Forms','Student Files'],
    fte:['FTE Report'],
    blstaffreq:['Time Fix','Staff Files'],
    cert:['Staff Files'],addname:['Staff Files']
  };
  var PAGE={'dcf.html':'DCF Binder','reporting.html':'Reporting & Vault','staff-files.html':'Staff Files','student-files.html':'Student Files',
    'staffpkt.html':'Staff Packets 2026-27','reenroll.html':'Re-Enrollment 2026-27','enroll.html':'New Enrollments','newhires.html':'New Hires',
    'uploads.html':'Parent Uploads','parent-manage.html':'Parent Portal','elc-check.html':'ELC Children Check','fte.html':'FTE Report',
    'vpk-break.html':'VPK Winter Break Sign-Ups','paperwork.html':'Paperwork Board','incidents.html':'Accident / Incident Reports',
    'med-log.html':'Medication Log','clean.html':'Cleaning Charts Board','closures.html':'Closures','contacts.html':'Emergency Contacts'};
  function page(h){return String(h||'').split(/[?#]/)[0].split('/').pop();}
  function cardsFor(i){
    var out=[];
    if(i.doc==='blleft')out.push(i.href&&/kind=staff/.test(i.href)?'Staff Files':'Student Files');
    if(DOC[i.doc])out=out.concat(DOC[i.doc]);
    var p=PAGE[page(i.href)]; if(p)out.push(p);
    if(i.href&&/kind=staff/.test(i.href))out.push('Staff Files');
    if(i.kind==='student')out.push('Student Files');
    if(i.kind==='staff')out.push('Staff Files');
    out.push('Daily Briefing','Bear Line Daily Monitoring','Director Portal');
    return out;
  }
  function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}
  /* Small pop-up with just one card's items (tap the red mark). Lines open the exact file; alerts have a Done button. */
  function popup(title,items,onDone){
    var o=document.getElementById('attnPop');if(o)o.remove();
    var d=document.createElement('div');d.id='attnPop';
    d.style.cssText='position:fixed;inset:0;z-index:200;background:rgba(0,0,0,.35);display:flex;align-items:flex-start;justify-content:center;padding:40px 12px;overflow:auto';
    var rows=items.map(function(i){
      var href=i.href||('files.html?kind='+i.kind+'&open='+encodeURIComponent(i.id||'')+'&doc='+i.doc);
      var st={missing:'missing',expired:'expired',soon:'expires soon',needdate:'add date',sign:'needs signature'}[i.status]||'';
      return '<a href="'+esc(href)+'" style="display:block;padding:8px 0;border-top:1px solid #f3c1c1;color:'+(i.red?'#b71c1c':'#a66b00')+';font-weight:600;text-decoration:none">'
        +(i.kind==='student'||i.kind==='staff'?'<b style="color:#4a3a30">'+esc(i.name)+'</b> ':'')+(i.status==='sign'?'✍ ':(i.red?'● ':'○ '))+esc(i.label)+(st?' — '+st:'')
        +(i.alertId&&onDone?' <span data-a="'+esc(i.alertId)+'" style="margin-left:8px;padding:1px 8px;border:1px solid currentColor;border-radius:10px;font-size:.78rem">done</span>':'')+'</a>';
    }).join('');
    d.innerHTML='<div style="background:#fff;border:2px solid #d32f2f;border-radius:16px;max-width:560px;width:100%;padding:12px 16px;font-family:inherit">'
      +'<div style="display:flex;justify-content:space-between;align-items:center;gap:10px"><b style="color:#b71c1c;font-size:1.05rem">🔴 '+esc(title)+': '+items.length+' to do</b>'
      +'<button type="button" style="border:0;background:#4a3a30;color:#fff;border-radius:10px;padding:6px 12px;font-weight:800;cursor:pointer">Close</button></div>'
      +'<div style="max-height:65vh;overflow:auto;margin-top:6px">'+rows+'</div>'
      +'<div style="font-size:.8rem;color:#777;margin-top:6px">Tap a line to go straight to it. Items go away on their own when fixed.</div></div>';
    d.onclick=function(e){if(e.target===d)d.remove();};
    d.querySelector('button').onclick=function(){d.remove();};
    [].forEach.call(d.querySelectorAll('[data-a]'),function(s){s.onclick=function(e){e.preventDefault();e.stopPropagation();if(onDone)onDone(s.getAttribute('data-a'));d.remove();};});
    document.body.appendChild(d);
  }
  /* group(items, has) -> {cardName:[items]} using the first card name has(name) accepts */
  function group(items,has){
    var g={};(items||[]).forEach(function(i){var c=cardsFor(i).filter(has)[0];if(!c)return;(g[c]=g[c]||[]).push(i);});return g;
  }
  function label(list){var red=list.filter(function(i){return i.red;}).length,amb=list.length-red;
    return red?(red+' to fix'+(amb?' · '+amb+' to check':'')):(amb+' to check');}
  window.HiveAttn={cardsFor:cardsFor,group:group,popup:popup,label:label};
})();
