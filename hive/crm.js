/* ============================================================
   Automations / CRM — contact cards + Contact History (built 12/3/26 for Mrs. Bear)
   Loaded by email-automations.html. Talks only to crm-api.php.
   Directors see their own school; the owner sees both.
   Children are saved as first name + last initial only.
   ============================================================ */
(function(){
const PIN = (()=>{ try{ return sessionStorage.getItem('hivePin') || sessionStorage.getItem('hiveOwnerPin') || ''; }catch(e){ return ''; } })();
const $ = id => document.getElementById(id);
const esc = s => (s ?? '').toString().replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
let CONTACTS = [], READY = false, ROLE = '', VIEW = 'send', FOLDER = 'all', SEL = null, EDIT = null, LASTSENT = null;

const KEYS = {inquiry:'Inquiry', tour:'Tour', registration:'Registration', enrolled:'Enrolled', onboard:'Onboarding', 'teacher hub':'Teacher Hub', 'management hub':'Management Hub', sams:'Sam’s Club Order'};
const NEXT = {inquiry:'tour', tour:'registration', registration:'enrolled', onboard:'teacher hub'};
const OTHER_KINDS = ['Business inquiry','Salesperson / solicitation','Met at an event','Community partner','Follow-up reminder','Other'];
const FAM_STATUS = ['New inquiry','Tour booked','Registering','Enrolled','Waitlist','Not now','Email sent'];
const STAFF_STATUS = ['Invited','Onboarding','Started','Not hired','Email sent'];
const OTHER_STATUS = ['Open','Done','Not interested'];
const PROGRAMS = ['Infant','Toddler','Twos','Preschool (3s)','VPK (4s)','Before & after school','Summer camp'];
const PAYS = ['ELC School Readiness','VPK','Step Up','Private pay','Not sure yet'];
const HEARD = ['Google','Facebook / Instagram','Friend / family','ELC referral','Drove by','Other'];
const REACHED = ['Phone call','Walk-in','Email','Event','Social media'];

function today(){ const d=new Date(); return new Date(d.getTime()-d.getTimezoneOffset()*60000).toISOString().slice(0,10); }
function sch(){ return window.SCHOOL_NOW ? window.SCHOOL_NOW() : 'Sanford'; }
function myName(){ try{ return localStorage.getItem('crmName')||''; }catch(e){ return ''; } }
function setName(v){ try{ localStorage.setItem('crmName', v); }catch(e){} }
function toast(m){ if(window.toast) window.toast(m); }
async function api(action, x){
  const r = await fetch('crm-api.php', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(Object.assign({pin:PIN, action, school:sch()}, x||{}))});
  const j = await r.json().catch(()=>({error:'Server error'}));
  if(j.error) throw new Error(j.error);
  return j;
}
const F = r => r.fields || {};
const isOther = c => OTHER_KINDS.includes(F(c).Kind);
const fmtDay = s => { if(!s) return ''; const m=String(s).match(/^(\d{4})-(\d{2})-(\d{2})/); if(!m) return s; return new Date(+m[1],+m[2]-1,+m[3]).toLocaleDateString(undefined,{weekday:'short',month:'short',day:'numeric'}); };
const due = c => { const f=F(c); return f['Follow Up'] && !f.Done && f['Follow Up'] <= today(); };
function byEmail(em){ em=(em||'').toLowerCase().trim(); if(!em) return null; return CONTACTS.find(c => (F(c).Email||'').toLowerCase()===em || (F(c)['Second Email']||'').toLowerCase()===em) || null; }
function timeline(c){ return (F(c).Timeline||'').split('\n').filter(Boolean).map(l=>{ const p=l.split(' | '); return {when:p[0]||'', what:p[1]||'', who:p[2]||''}; }); }

/* ---------- styles ---------- */
const st = document.createElement('style');
st.textContent = `
.crmtabs{display:flex;gap:8px;flex-wrap:wrap;justify-content:center;margin:10px auto 4px;max-width:1100px;padding:0 16px}
.crmtabs button{border:2px solid #e7d6c5;background:#fff;color:#4a3a30;border-radius:14px;padding:10px 18px;font-weight:800;font-size:.98rem;cursor:pointer;font-family:inherit}
.crmtabs button.on{background:var(--navy);border-color:var(--navy);color:#fff}
.crmtabs .logbtn{background:#7b3fa0;border-color:#7b3fa0;color:#fff}
.crmtabs .cnt{background:#f4e8dc;color:#4a3a30;border-radius:999px;padding:1px 9px;font-size:.82rem;margin-left:6px}
.crmtabs .dueb{background:#e53935;color:#fff;border-radius:999px;padding:1px 9px;font-size:.8rem;margin-left:6px}
#crmPrompt{display:none;background:#fff8e1;border:2px solid #f2a91f;border-radius:16px;padding:16px;margin-top:14px}
#crmPrompt b.t{font-size:1.05rem;display:block;margin-bottom:4px}
#crmPrompt .btns{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}
#crmPrompt .btns button,.crmbtn{border:0;border-radius:12px;padding:12px 16px;font-weight:900;cursor:pointer;font-family:inherit;font-size:.95rem}
.b-pri{background:var(--navy);color:#fff}.b-sec{background:#fff;color:#4a3a30;border:2px solid #c9b8a8!important}.b-ghost{background:transparent;color:#7d6656}
#crmHint{font-size:.85rem;font-weight:700;margin-top:6px;min-height:1em}
#crmHist{display:none;max-width:1100px;margin:0 auto;padding:8px 16px}
.hwrap{display:flex;flex-wrap:wrap;gap:16px;align-items:flex-start}
.hnav{flex:0 1 230px;min-width:200px;background:#fff;border-radius:18px;padding:14px;box-shadow:0 6px 18px rgba(74,58,48,.08)}
.hnav h4{font-size:.75rem;letter-spacing:1px;text-transform:uppercase;color:#7d6656;margin:10px 4px 6px}
.hnav button{display:flex;justify-content:space-between;width:100%;border:0;background:transparent;border-radius:10px;padding:9px 10px;font-weight:800;color:#4a3a30;cursor:pointer;font-family:inherit;font-size:.93rem;text-align:left}
.hnav button.on{background:var(--navy);color:#fff}.hnav button.due{background:#fff3cd;color:#7a4b00}
.hlist{flex:1 1 380px;min-width:0}
.hbar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px}
.hbar input,.hbar select{border:2px solid #e7d6c5;border-radius:12px;padding:10px 12px;font-size:.95rem;font-family:inherit;background:#fff}
.hbar input{flex:1 1 200px}
.hrow{background:#fff;border-radius:14px;padding:12px 14px;margin-bottom:8px;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;cursor:pointer;box-shadow:0 3px 10px rgba(74,58,48,.06);border:3px solid transparent}
.hrow.on{border-color:var(--navy)}
.hrow small{display:block;color:#7d6656;font-size:.82rem;margin-top:2px}
.chip{border-radius:999px;padding:3px 11px;font-size:.8rem;font-weight:800;background:#f1ece7;color:#5c4a3d;white-space:nowrap}
.chip.red{background:#fdecea;color:#b3261e}.chip.grn{background:#e3f1e8;color:#1e6b3c}.chip.yel{background:#fff3cd;color:#7a4b00}.chip.blu{background:#e6eef9;color:#1d4e89}
.hdet{flex:1 1 340px;min-width:0;background:#fff;border-radius:18px;box-shadow:0 6px 18px rgba(74,58,48,.10);overflow:hidden}
.hdet .top{padding:16px 18px;color:#fff}
.hdet .body{padding:16px 18px}
.kv{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;font-size:.9rem;margin-bottom:12px}
.kv div b{display:block}
.tl{margin:10px 0}.tl div{display:flex;gap:8px;font-size:.88rem;margin:6px 0}.tl i{flex:0 0 9px;height:9px;border-radius:50%;background:var(--navy);margin-top:6px}
#crmModal{position:fixed;inset:0;background:rgba(60,45,35,.55);z-index:50;display:none;overflow:auto;padding:24px 12px}
#crmModal .m{max-width:820px;margin:0 auto;background:#fff;border-radius:22px;overflow:hidden;box-shadow:0 20px 50px rgba(40,25,15,.35)}
#crmModal .mh{padding:18px 22px;color:#fff}
#crmModal .mb{padding:18px 22px}
#crmModal h3{font-size:1.02rem;margin:16px 0 8px}
#crmModal .g2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
#crmModal .g3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
@media(max-width:620px){#crmModal .g2,#crmModal .g3,.kv{grid-template-columns:1fr}}
#crmModal label{font-size:.85rem;margin:0 0 4px}
#crmModal input[type=text],#crmModal input[type=date],#crmModal select,#crmModal textarea{width:100%;border:2px solid #e7d6c5;border-radius:11px;padding:10px 12px;font-size:.95rem;font-family:inherit;background:#fff;color:#4a3a30}
.chips{display:flex;gap:7px;flex-wrap:wrap}
.chips button{border:2px solid #e7d6c5;background:#fff;color:#4a3a30;border-radius:999px;padding:7px 13px;font-weight:800;cursor:pointer;font-family:inherit;font-size:.88rem}
.chips button.on{background:var(--navy);border-color:var(--navy);color:#fff}
.todo{background:#fff8e1;border:2px solid #f2a91f;border-radius:14px;padding:12px 14px;margin-top:14px}
.mf{display:flex;gap:10px;flex-wrap:wrap;border-top:2px solid #f4e8dc;margin-top:16px;padding-top:14px}
.mf button{flex:1 1 200px}
.crmnote{background:#f7f2ec;border-radius:12px;padding:10px 12px;font-size:.88rem;color:#6b5546}
`;
document.head.appendChild(st);

/* ---------- page pieces ---------- */
const header = document.querySelector('header');
const tabs = document.createElement('div'); tabs.className = 'crmtabs'; tabs.id = 'crmTabs';
header.after(tabs);
const hist = document.createElement('div'); hist.id = 'crmHist'; document.querySelector('main').after(hist);
const modal = document.createElement('div'); modal.id = 'crmModal'; modal.setAttribute('role','dialog'); modal.setAttribute('aria-modal','true'); document.body.appendChild(modal);
const prompt = document.createElement('div'); prompt.id = 'crmPrompt'; $('steps').after(prompt);
const hint = document.createElement('div'); hint.id = 'crmHint'; $('toBox').after(hint);

function renderTabs(){
  const n = CONTACTS.length, d = CONTACTS.filter(due).length;
  tabs.innerHTML = `<button class="${VIEW==='send'?'on':''}" onclick="CRM.go('send')">✉️ Send an email</button>`
   + `<button class="${VIEW==='hist'?'on':''}" onclick="CRM.go('hist')">📇 Contact History${PIN?`<span class="cnt">${n}</span>`:''}${d?`<span class="dueb">${d} due</span>`:''}</button>`
   + `<button class="logbtn" onclick="CRM.newOther()">+ Log a call or contact</button>`;
}
function go(v){
  VIEW = v; renderTabs();
  document.querySelector('main').style.display = v==='send' ? '' : 'none';
  hist.style.display = v==='hist' ? 'block' : 'none';
  if(v==='hist') renderHist();
  window.scrollTo(0,0);
}

/* tile counts on the email cards */
function tileCounts(){
  document.querySelectorAll('#gFam .card, #gStaff .card').forEach(b=>{
    const m = (b.getAttribute('onclick')||'').match(/openEmail\('([^']+)'\)/); if(!m) return;
    const k = m[1], sent = CONTACTS.reduce((a,c)=>a+timeline(c).filter(t=>t.what.indexOf('Sent '+KEYS[k]+' email')===0).length,0);
    const cards = CONTACTS.filter(c=>F(c)['Filed Under']===k).length;
    let s = b.querySelector('.crmc'); if(!s){ s=document.createElement('small'); s.className='crmc'; s.style.fontWeight='800'; b.appendChild(s); }
    s.textContent = PIN ? (sent+' sent · '+cards+' contact card'+(cards===1?'':'s')) : '';
  });
}

async function load(){
  if(!PIN){ READY=false; renderTabs(); return; }
  try{ const w = await api('whoami'); ROLE = w.role; const j = await api('list'); CONTACTS = j.records||[]; READY = true; }
  catch(e){ READY = false; console.warn(e); }
  renderTabs(); tileCounts(); if(VIEW==='hist') renderHist(); updateHint();
}

/* ---------- send flow ---------- */
function curEmails(){ return ($('toBox').value||'').split(/[\s,;]+/).filter(x=>x.includes('@')); }
function updateHint(){
  if(!PIN || !READY){ hint.textContent=''; return; }
  const em = curEmails()[0]; if(!em){ hint.textContent=''; return; }
  const c = byEmail(em);
  hint.innerHTML = c ? `<span style="color:#1d4e89">📇 Already in Contact History: <b>${esc(F(c).Name)}</b> (${esc(F(c).Status||'')}). This send will be added to their card.</span>`
                     : `<span style="color:#2e7d32">New contact. No card on file for this email yet.</span>`;
}
$('toBox').addEventListener('input', updateHint);

async function afterSend(){
  const cur = window.CUR_EMAIL ? window.CUR_EMAIL() : null;
  prompt.style.display = 'none';
  if(!cur || cur.past || !PIN || !READY) return;
  const ems = curEmails(); const who = myName() || (ROLE==='owner'?'Mrs. Bear':'Director');
  const what = 'Sent '+KEYS[cur.k]+' email';
  const known = [], fresh = [];
  ems.forEach(e => { const c = byEmail(e); if(c){ if(!known.includes(c)) known.push(c); } else fresh.push(e); });
  for(const c of known){ try{ const r = await api('log',{id:c.id, what, who}); c.fields = r.fields; }catch(e){} }
  if(known.length) toast('Added to '+known.map(c=>F(c).Name).join(', ')+'’s card 📇');
  LASTSENT = {k:cur.k, grp:cur.grp, emails:fresh};
  if(!fresh.length){ tileCounts(); return; }
  prompt.innerHTML = `<b class="t">📇 Save a contact card for ${esc(fresh.join(', '))}?</b>
   <div style="font-size:.9rem;color:#6b5546">It files under <b>${esc(KEYS[cur.k])}</b> in Contact History with today’s date and who sent it. Only the email is needed. Add more now or later.</div>
   <label for="crmWho" style="margin-top:10px">Your name</label><input type="text" id="crmWho" value="${esc(myName())}" placeholder="So we know who sent it">
   <div class="btns"><button class="b-pri" onclick="CRM.newFromSend()">Yes, create a contact card</button><button class="b-sec" onclick="CRM.justLog()">Just log the send</button><button class="b-ghost" onclick="CRM.hidePrompt()">No thanks</button></div>`;
  prompt.style.display = 'block';
  tileCounts();
}
function hidePrompt(){ prompt.style.display='none'; }
function whoFromPrompt(){ const i=$('crmWho'); if(i&&i.value.trim()) setName(i.value.trim()); return myName() || (ROLE==='owner'?'Mrs. Bear':'Director'); }
async function justLog(){
  const who = whoFromPrompt(); if(!LASTSENT) return;
  for(const e of LASTSENT.emails){
    try{ const r = await api('save',{fields:{Name:e, Email:e, School:sch(), Kind:LASTSENT.grp==='staff'?'Staff':'Family', 'Filed Under':LASTSENT.k, Status:'Email sent', 'Created By':who, Timeline: stamp('Sent '+KEYS[LASTSENT.k]+' email', who)}}); CONTACTS.push({id:r.id, fields:r.fields}); }
    catch(err){ toast(err.message); return; }
  }
  hidePrompt(); toast('Logged in Contact History 📇'); renderTabs(); tileCounts(); updateHint();
}
function stamp(what, who){ const d=new Date(); const p=n=>String(n).padStart(2,'0'); return today()+' '+p(d.getHours())+':'+p(d.getMinutes())+' | '+what+' | '+who; }
function newFromSend(){
  const who = whoFromPrompt(); if(!LASTSENT) return;
  const e = LASTSENT.emails[0];
  openForm(null, {Email:e, Name:'', Kind:LASTSENT.grp==='staff'?'Staff':'Family', 'Filed Under':LASTSENT.k, Status: LASTSENT.grp==='staff'?'Invited':({inquiry:'New inquiry',tour:'Tour booked',registration:'Registering',enrolled:'Enrolled'}[LASTSENT.k]||'New inquiry'), 'Created By':who, Timeline: stamp('Sent '+KEYS[LASTSENT.k]+' email', who), 'Second Email': LASTSENT.emails.slice(1).join(', ')});
}

/* ---------- the card form ---------- */
function chips(name, list, val){ return `<div class="chips" data-chip="${esc(name)}">${list.map(x=>`<button type="button" class="${x===val?'on':''}" onclick="CRM.chip(this)">${esc(x)}</button>`).join('')}</div>`; }
function chip(b){ const on=!b.classList.contains('on'); b.parentNode.querySelectorAll('button').forEach(x=>x.classList.remove('on')); if(on) b.classList.add('on'); if(b.parentNode.dataset.chip==='Kind') rerenderKind(); }
function chipVal(name){ const g=modal.querySelector(`[data-chip="${name}"] button.on`); return g?g.textContent:''; }
function inp(id, label, val, ph, type){ return `<div><label for="cf_${id}">${label}</label><input type="${type||'text'}" id="cf_${id}" value="${esc(val||'')}" placeholder="${esc(ph||'')}"></div>`; }
function childRow(c){ c=c||['','','']; return `<div class="g3 crow" style="margin-bottom:8px"><div><label>First name + last initial</label><input type="text" class="cn" value="${esc(c[0])}" placeholder="Mia R."></div><div><label>Age or birthday</label><input type="text" class="ca" value="${esc(c[1])}" placeholder="3 yrs"></div><div><label>Program</label><select class="cp"><option value=""></option>${PROGRAMS.map(p=>`<option ${p===c[2]?'selected':''}>${esc(p)}</option>`).join('')}</select></div></div>`; }
function addChild(){ $('cfKids').insertAdjacentHTML('beforeend', childRow()); }
function kindOf(f){ return OTHER_KINDS.includes(f.Kind) ? 'other' : (f.Kind==='Staff' ? 'staff' : 'family'); }

function openForm(rec, preset){
  EDIT = rec;
  const f = Object.assign({}, rec ? F(rec) : {}, preset||{});
  modal._f = f; modal.style.display='block'; drawForm();
}
function rerenderKind(){ const f = collect(); modal._f = Object.assign(modal._f, f); drawForm(); }
function drawForm(){
  const f = modal._f, k = kindOf(f), s = window.SCH_INFO ? window.SCH_INFO() : {color:'#1d4e89'};
  const kids = (f.Children||'').split('\n').filter(Boolean).map(l=>l.split(' | '));
  const filedLbl = KEYS[f['Filed Under']] || f.Kind || 'Contact';
  const color = k==='other' ? '#7b3fa0' : (k==='staff' ? '#00838f' : '#1d4e89');
  let h = `<div class="m"><div class="mh" style="background:${color}"><div style="font-size:.8rem;font-weight:800;letter-spacing:1px;text-transform:uppercase">${EDIT?'Edit contact card':'New contact card'} · filed under ${esc(filedLbl)} · ${esc(f.School||sch())}</div><div style="font-size:1.35rem;font-weight:900;margin-top:4px">${esc(f.Name||f.Email||'New contact')}</div></div><div class="mb">`;
  h += `<div class="crmnote">Everything is optional. Fill in what you know now and add more any time from Contact History.</div>`;
  if(k==='other'){
    h += `<h3>What kind of contact?</h3>${chips('Kind', OTHER_KINDS, f.Kind)}`;
    h += `<h3>Who</h3><div class="g2">${inp('Name','Name',f.Name)}${inp('Business','Business or organization',f.Business)}${inp('Phone','Phone',f.Phone)}${inp('Email','Email',f.Email)}</div>`;
    h += `<div class="g2" style="margin-top:10px"><div><label>How they reached us</label>${chips('Reached Via', REACHED, f['Reached Via'])}</div>${inp('Where Met','Event or where we met',f['Where Met'])}</div>`;
    h += `<div style="margin-top:10px"><label for="cf_About">What it’s about</label><textarea id="cf_About" rows="2">${esc(f.About||'')}</textarea></div>`;
    h += `<div class="todo"><b>What we need to do</b><div style="margin-top:8px">${inp('To Do','To do',f['To Do'],'Send her our school flyer')}</div><div class="g3" style="margin-top:8px">${inp('Follow Up','By when',f['Follow Up'],'','date')}${inp('Assigned To','Who’s doing it',f['Assigned To']||myName())}<div><label for="cf_Status">Status</label><select id="cf_Status">${OTHER_STATUS.map(x=>`<option ${x===(f.Status||'Open')?'selected':''}>${x}</option>`).join('')}</select></div></div>
      <label style="display:flex;gap:8px;align-items:center;margin-top:10px;font-weight:700"><input type="checkbox" id="cf_Remind" ${f.Remind!==false?'checked':''} style="width:20px;height:20px"> Show it in Follow-ups due on that date</label></div>`;
  } else {
    h += `<h3>${k==='staff'?'Staff member':'Parent / guardian'}</h3><div class="g2">${inp('Name','Name',f.Name)}${inp('Phone','Phone',f.Phone)}${inp('Email','Email',f.Email)}${inp('Second Email', k==='staff'?'Other email':'Second email (other parent)', f['Second Email'])}</div>`;
    h += `<div style="margin-top:10px"><label>Best way to reach</label>${chips('Best Way',['Text','Call','Email'],f['Best Way'])}</div>`;
    if(k==='staff'){
      h += `<h3>The job</h3><div class="g3">${inp('Role','Role',f.Role,'Teacher, floater, cook, volunteer')}${inp('Classroom','Classroom',f.Classroom)}${inp('Start Date','Start date',f['Start Date'],'','date')}</div>`;
      h += `<div style="margin-top:10px">${inp('Trainings','Trainings done',f.Trainings,'DEVSR, HNSR, CPR…')}</div>`;
      h += `<h3>Where they are</h3>${chips('Status', STAFF_STATUS, f.Status)}`;
    } else {
      h += `<h3>Children</h3><div id="cfKids">${(kids.length?kids:[null]).map(childRow).join('')}</div><button type="button" class="crmbtn b-sec" onclick="CRM.addChild()">+ Add another child</button>`;
      h += `<div class="g2"><div><h3>How they’ll pay</h3>${chips('Pays With', PAYS, f['Pays With'])}<label style="display:flex;gap:8px;align-items:center;margin-top:10px;font-weight:700"><input type="checkbox" id="cf_ELC" ${f['ELC Certificate']?'checked':''} style="width:20px;height:20px"> Has an ELC certificate already</label></div>`;
      h += `<div><h3>Dates</h3><div class="g2">${inp('Start Date','Wants to start',f['Start Date'],'','date')}${inp('Tour Date','Tour date',f['Tour Date'],'','date')}</div></div></div>`;
      h += `<div class="g2"><div><h3>How they heard about us</h3>${chips('Heard From', HEARD, f['Heard From'])}</div><div><h3>Where they are</h3>${chips('Status', FAM_STATUS, f.Status)}</div></div>`;
    }
    h += `<div class="g3" style="margin-top:14px">${inp('Follow Up','Follow up on',f['Follow Up'],'','date')}<div style="grid-column:span 2"><label for="cf_Notes">Notes</label><textarea id="cf_Notes" rows="2">${esc(f.Notes||'')}</textarea></div></div>`;
  }
  h += `<div class="mf"><button class="crmbtn b-pri" onclick="CRM.saveForm(false)">Save contact card</button>${k==='other'&&!EDIT?`<button class="crmbtn b-sec" onclick="CRM.saveForm(true)">Save + write an email now</button>`:''}<button class="crmbtn b-ghost" onclick="CRM.closeForm()">Cancel</button></div>`;
  h += `<div id="cfErr" style="color:#b3261e;font-weight:800;margin-top:8px"></div></div></div>`;
  modal.innerHTML = h;
}
function val(id){ const e=$('cf_'+id); return e?e.value.trim():undefined; }
function collect(){
  const f = {};
  ['Name','Business','Phone','Email','Second Email','Where Met','To Do','Follow Up','Assigned To','Role','Classroom','Start Date','Tour Date','Trainings'].forEach(k=>{ const v=val(k); if(v!==undefined) f[k]=v; });
  const ab=$('cf_About'); if(ab) f.About=ab.value.trim();
  const nt=$('cf_Notes'); if(nt) f.Notes=nt.value.trim();
  ['Kind','Reached Via','Best Way','Pays With','Heard From'].forEach(k=>{ if(modal.querySelector(`[data-chip="${k}"]`)) f[k]=chipVal(k); });
  if(modal.querySelector('[data-chip="Status"]')) f.Status = chipVal('Status');
  const ss=$('cf_Status'); if(ss) f.Status=ss.value;
  const el=$('cf_ELC'); if(el) f['ELC Certificate']=el.checked;
  const rm=$('cf_Remind'); if(rm) f.Remind=rm.checked;
  const kids=[...modal.querySelectorAll('.crow')].map(r=>[r.querySelector('.cn').value.trim(),r.querySelector('.ca').value.trim(),r.querySelector('.cp').value]).filter(x=>x[0]||x[1]);
  if($('cfKids')) f.Children = kids.map(x=>x.join(' | ')).join('\n');
  if(f.Kind==='' && modal._f && OTHER_KINDS.includes(modal._f.Kind)) delete f.Kind;
  return f;
}
async function saveForm(thenEmail){
  const f = Object.assign({}, modal._f, collect());
  if(kindOf(f)==='other' && !f.Kind) f.Kind='Other';
  if(kindOf(f)==='other') f['Filed Under'] = f.Kind;
  if(!f.Name && !f.Email && !f.Phone){ $('cfErr').textContent='Add at least a name, email or phone.'; return; }
  if(!f.Name) f.Name = f.Email || f.Phone;
  if(!EDIT){ f.School = f.School || sch(); f['Created By'] = f['Created By'] || myName() || (ROLE==='owner'?'Mrs. Bear':'Director'); if(!f.Timeline) f.Timeline = stamp(kindOf(f)==='other' ? 'Logged: '+f.Kind+(f['Reached Via']?' ('+f['Reached Via']+')':'') : 'Card created', f['Created By']); }
  delete f.School_;
  try{
    const send = Object.assign({}, f); if(EDIT) delete send.Timeline;
    const r = await api('save', {id: EDIT?EDIT.id:'', fields: send});
    if(EDIT){ EDIT.fields = r.fields; } else CONTACTS.push({id:r.id, fields:r.fields});
    closeForm(); hidePrompt(); toast('Contact card saved 📇'); renderTabs(); tileCounts(); updateHint();
    SEL = r.id; if(VIEW==='hist') renderHist();
    if(thenEmail && f.Email){
      const s = window.SCH_INFO ? window.SCH_INFO() : {email:''};
      const body = 'Hi '+(f.Name||'').split(' ')[0]+',\n\nIt was great to connect'+(f['Where Met']?' at '+f['Where Met']:'')+'. ';
      window.open('https://mail.google.com/mail/?authuser='+encodeURIComponent(s.email)+'&view=cm&fs=1&tf=1&to='+encodeURIComponent(f.Email)+'&su='+encodeURIComponent('Great to meet you!')+'&body='+encodeURIComponent(body),'_blank');
    }
  }catch(e){ $('cfErr').textContent = e.message; }
}
function closeForm(){ modal.style.display='none'; modal.innerHTML=''; EDIT=null; }
modal.addEventListener('click', e => { if(e.target===modal) closeForm(); });

/* ---------- Contact History ---------- */
function statusChip(c){ const f=F(c); if(due(c)) return `<span class="chip yel">Follow up ${f['Follow Up']<today()?'overdue':'today'}</span>`;
  const s=f.Status||''; const cls = /New|Open|Invited/.test(s)?'red':/Enrolled|Started|Done/.test(s)?'grn':/Tour|Registering|Onboarding/.test(s)?'blu':''; return s?`<span class="chip ${cls}">${esc(s)}</span>`:''; }
function sub(c){ const f=F(c);
  if(isOther(c)) return [f.Business, f['To Do']].filter(Boolean).join(' · ') || f.Kind;
  if(f.Kind==='Staff') return [f.Role, f.Classroom, f['Start Date']&&('start '+fmtDay(f['Start Date']))].filter(Boolean).join(' · ') || f.Email;
  const kids=(f.Children||'').split('\n').filter(Boolean).map(l=>{const p=l.split(' | ');return p[0]+(p[1]?' ('+p[1]+')':'');}).join(' · ');
  return [kids, f['Pays With'], f['Start Date']&&('start '+fmtDay(f['Start Date']))].filter(Boolean).join(' · ') || (f.Email||'Email only, no details yet'); }
function inFolder(c){ const f=F(c);
  if(FOLDER==='all') return true; if(FOLDER==='due') return due(c); if(FOLDER.startsWith('k:')) return f.Kind===FOLDER.slice(2); return f['Filed Under']===FOLDER; }
function renderHist(){
  if(!PIN){ hist.innerHTML = `<div class="box">Open this page from your Director Portal (Automations / CRM card) to see Contact History.</div>`; return; }
  if(!READY){ hist.innerHTML = `<div class="box">Loading Contact History…</div>`; return; }
  const cnt = k => CONTACTS.filter(c=>F(c)['Filed Under']===k).length;
  const kc = k => CONTACTS.filter(c=>F(c).Kind===k).length;
  const nb = (id, label, n, extra) => `<button class="${FOLDER===id?'on':''} ${extra||''}" onclick="CRM.folder('${id.replace(/'/g,"\\'")}')">${esc(label)}<span>${n}</span></button>`;
  let nav = `<nav class="hnav" aria-label="Filed by">${nb('all','All contacts',CONTACTS.length)}<h4>Filed by email</h4>`
    + Object.keys(KEYS).map(k=>nb(k,KEYS[k],cnt(k))).join('')
    + `<h4>Business &amp; other</h4>` + OTHER_KINDS.map(k=>nb('k:'+k,k,kc(k))).join('')
    + `<h4>Needs you</h4>` + nb('due','Follow-ups due',CONTACTS.filter(due).length,'due') + `</nav>`;
  const q = (($('crmQ')||{}).value||'').toLowerCase(), fs = ($('crmS')||{}).value||'';
  let L = CONTACTS.filter(inFolder).filter(c=>{ const f=F(c); const t=[f.Name,f.Email,f['Second Email'],f.Phone,f.Children,f.Business,f.Notes,f.About].join(' ').toLowerCase(); return (!q||t.includes(q)) && (!fs||f.Status===fs); });
  L.sort((a,b)=> (F(b)['Updated At']||'').localeCompare(F(a)['Updated At']||''));
  const statuses=[...new Set(CONTACTS.map(c=>F(c).Status).filter(Boolean))];
  const title = FOLDER==='all'?'All contacts':FOLDER==='due'?'Follow-ups due':FOLDER.startsWith('k:')?FOLDER.slice(2):KEYS[FOLDER];
  let list = `<div class="hlist"><div class="hbar"><label for="crmQ" style="position:absolute;left:-9999px">Search</label><input id="crmQ" placeholder="Search name, email, phone or child" value="${esc(q)}" oninput="CRM.redraw()"><select id="crmS" aria-label="Status" onchange="CRM.redraw()"><option value="">Any status</option>${statuses.map(s=>`<option ${s===fs?'selected':''}>${esc(s)}</option>`).join('')}</select><button class="crmbtn b-pri" onclick="CRM.newFamily()">+ Add contact</button></div>`
    + `<div style="font-weight:900;margin:4px 2px 8px">${esc(title)} · ${L.length}</div>`
    + (L.map(c=>`<div class="hrow ${SEL===c.id?'on':''}" onclick="CRM.pick('${c.id}')"><div><b>${esc(F(c).Name)}</b><small>${esc(sub(c))}</small></div><div style="display:flex;gap:8px;align-items:center">${statusChip(c)}<span style="font-size:.8rem;color:#7d6656">${esc(fmtDay((F(c)['Updated At']||'').slice(0,10)))}</span></div></div>`).join('') || `<div class="box">Nothing here yet. Cards appear when you send an email and tap “Yes, create a contact card”, or use + Log a call or contact.</div>`)
    + `</div>`;
  const c = CONTACTS.find(x=>x.id===SEL);
  hist.innerHTML = `<div class="hwrap">${nav}${list}${c?detail(c):''}</div>`;
  const qq=$('crmQ'); if(qq&&q){ qq.focus(); qq.setSelectionRange(q.length,q.length); }
}
function detail(c){
  const f=F(c), s = window.SCH_INFO ? window.SCH_INFO() : {color:'#1d4e89'};
  const color = isOther(c) ? '#7b3fa0' : (f.Kind==='Staff' ? '#00838f' : '#1d4e89');
  const kv = (l,v) => v ? `<div><b>${l}</b>${esc(v).replace(/\n/g,'<br>')}</div>` : '';
  let body = '<div class="kv">';
  if(isOther(c)) body += kv('Kind',f.Kind)+kv('Business',f.Business)+kv('Reached us by',f['Reached Via'])+kv('Where we met',f['Where Met']);
  else if(f.Kind==='Staff') body += kv('Role',f.Role)+kv('Classroom',f.Classroom)+kv('Start date',fmtDay(f['Start Date']))+kv('Trainings done',f.Trainings);
  else body += kv('Children',(f.Children||'').split('\n').map(l=>l.split(' | ').filter(Boolean).join(', ')).join('\n'))+kv('Pays with',(f['Pays With']||'')+(f['ELC Certificate']?' (has ELC certificate)':''))+kv('Wants to start',fmtDay(f['Start Date']))+kv('Tour date',fmtDay(f['Tour Date']))+kv('Heard about us',f['Heard From']);
  body += '</div>';
  if(f.About) body += `<div class="crmnote" style="margin-bottom:10px">${esc(f.About)}</div>`;
  if(f['To Do']||f['Follow Up']||f.Notes) body += `<div style="background:${due(c)?'#fff3cd':'#f7f2ec'};border-radius:12px;padding:10px 12px;font-size:.9rem;margin-bottom:10px">${f['To Do']?`<b>To do:</b> ${esc(f['To Do'])}<br>`:''}${f['Follow Up']?`<b>Follow up ${esc(fmtDay(f['Follow Up']))}</b>${f.Done?' ✅ done':''}${f['Assigned To']?' · '+esc(f['Assigned To']):''}<br>`:''}${esc(f.Notes||'')}</div>`;
  body += `<div style="font-weight:900">Timeline</div><div class="tl">${timeline(c).slice().reverse().map(t=>`<div><i></i><span><b>${esc(t.what)}</b><br><span style="color:#7d6656">${esc(fmtDay(t.when.slice(0,10)))} ${esc(t.when.slice(11))}${t.who?' · '+esc(t.who):''}</span></span></div>`).join('') || '<div style="color:#7d6656">Nothing yet.</div>'}</div>`;
  const nx = NEXT[f['Filed Under']];
  body += `<div style="display:flex;gap:8px;flex-wrap:wrap">`
    + `<button class="crmbtn b-pri" onclick="CRM.fuOpen('${c.id}')">✉️ Send a follow-up email</button>`
    + (nx && f.Email ? `<button class="crmbtn" style="background:#2e8b57;color:#fff" onclick="CRM.sendNext('${c.id}','${nx}')">Send the ${esc(KEYS[nx])} email</button>` : '')
    + `<button class="crmbtn b-sec" onclick="CRM.edit('${c.id}')">Edit card</button>`
    + (f['Follow Up'] && !f.Done ? `<button class="crmbtn b-sec" onclick="CRM.done('${c.id}')">✅ Follow-up done</button>` : '')
    + `<button class="crmbtn b-sec" onclick="CRM.note('${c.id}')">📝 Add a follow-up note</button></div>`;
  return `<aside class="hdet"><div class="top" style="background:${color}"><div style="font-size:1.3rem;font-weight:900">${esc(f.Name)}</div><div style="font-size:.88rem;margin-top:2px">${esc([f.Email,f.Phone,f['Best Way']&&('prefers '+f['Best Way'].toLowerCase())].filter(Boolean).join(' · '))}</div><div style="font-size:.8rem;margin-top:4px;opacity:.9">${esc(f.School||'')} · filed under ${esc(KEYS[f['Filed Under']]||f['Filed Under']||'')}</div></div><div class="body">${body}</div></aside>`;
}
async function done(id){ const c=CONTACTS.find(x=>x.id===id); if(!c) return;
  const what = window.prompt('What happened? (optional note, for example: “Talked to mom, touring Friday”)'); if(what===null) return;
  try{ let r = await api('save',{id, fields:{Done:true, Status: isOther(c)&&F(c).Status==='Open'?'Done':F(c).Status}}); c.fields=r.fields; r = await api('log',{id, what:'Follow-up done'+(F(c)['To Do']?': '+F(c)['To Do']:'')+(what.trim()?' · Note: '+what.trim():''), who:myName()||(ROLE==='owner'?'Mrs. Bear':'Director')}); c.fields=r.fields; toast('Marked done ✅'); renderTabs(); renderHist(); }catch(e){ toast(e.message); } }
async function note(id){ const c=CONTACTS.find(x=>x.id===id); const t=prompt_('Add a note to '+F(c).Name+'’s timeline (for example: “Called, left a voicemail”)'); if(!t) return;
  try{ const r = await api('log',{id, what:t, who:myName()||(ROLE==='owner'?'Mrs. Bear':'Director')}); c.fields=r.fields; renderHist(); }catch(e){ toast(e.message); } }
function prompt_(m){ return window.prompt(m); }
function sendNext(id, k){ const c=CONTACTS.find(x=>x.id===id); go('send'); if(window.openEmail) window.openEmail(k); $('toBox').value = F(c).Email||''; updateHint(); }


/* ---------- follow-up email bank (12/3/26) ---------- */
const nl2br = t => esc(t).replace(/\n/g,'<br>');
function first(c){ const n=(F(c).Name||'').trim(); return n.includes('@') ? '' : n.split(/\s+/)[0]; }
function hi(c){ const f=first(c); return f ? 'Hi '+esc(f)+',' : 'Hello,'; }
function noteBlock(t, s){ return t ? `<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:4px 0 18px;"><tr><td style="border-left:4px solid ${s.color};background:${s.light};border-radius:8px;padding:14px 16px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.55;color:#3b3029;">${nl2br(t)}</td></tr></table>` : ''; }
const FU = {
 family: [
  {k:'nohear', c:'#1d4e89', t:'We haven’t heard from you', d:'After a call or email with no answer (2 days later)', subj:'Just checking in from {school} 💛',
   build:(c,s,m)=> shell(s,'Just Checking In! 💛','We’d love to hear from you',
     P(hi(c))+P('We reached out recently and wanted to follow up. Are you still interested in a spot for your little one at '+esc(s.name)+'?')+noteBlock(m,s)
     +P('If you have any questions, just reply to this email or call us at '+esc(s.phone)+'. We’re happy to help!')
     +BTN('Book a Tour',s.tour,s.color)+BTN('Register Online',s.enroll,s.color))},
  {k:'aftertour', c:'#2e7d5b', t:'Thank you for touring', d:'The day after their tour', subj:'Thank you for visiting {school}! 🎉',
   build:(c,s,m)=> shell(s,'Thank You for Visiting! 🎉','It was wonderful to meet your family',
     P(hi(c))+P('Thank you for touring '+esc(s.name)+'. We loved meeting you and your little one!')+noteBlock(m,s)
     +P('When you’re ready, you can register online in about 20 minutes. Fill out and sign the packet right on your phone, and it goes straight to our director.')
     +BTN('Register Online',s.enroll,s.color)+P('Questions? Reply to this email or call '+esc(s.phone)+'.'))},
  {k:'finishreg', c:'#6a1b9a', t:'Finish your registration', d:'They started but haven’t finished the packet', subj:'A friendly reminder to finish your registration 🎒',
   build:(c,s,m)=> shell(s,'Almost There! 🎒','Just a few steps left',
     P(hi(c))+P('We noticed your registration isn’t finished yet. You can pick up right where you left off with the 6-letter code you were given.')+noteBlock(m,s)
     +BTN('Finish My Registration',s.enroll,s.color)+P('Need help? Call us at '+esc(s.phone)+' and we’ll walk you through it.'))},
  {k:'retour', c:'#2e7d5b', t:'Reschedule a tour', d:'They missed or cancelled their tour', subj:'Let’s find a new tour time 📅',
   build:(c,s,m)=> shell(s,'Let’s Find a New Time! 📅','We’d still love to show you around',
     P(hi(c))+P('We missed you for your tour, and that’s okay. Life with little ones is busy! Pick a new time that works for you:')+noteBlock(m,s)
     +BTN('Book a New Tour Time',s.tour,s.color)+P('Or call us at '+esc(s.phone)+'.'))},
  {k:'startdate', c:'#b8691e', t:'Checking on a start date', d:'Confirm when they want to start', subj:'Planning your child’s first day at {school}',
   build:(c,s,m)=> shell(s,'Planning the First Day 🗓️','Let’s get your start date set',
     P(hi(c))+P('We’re getting our classrooms ready and wanted to check on your child’s start date. Just reply with the day that works best for your family.')+noteBlock(m,s)
     +P('Questions? Call '+esc(s.phone)+'.'))},
  {k:'funding', c:'#00838f', t:'Help with ELC or VPK', d:'They asked about School Readiness or VPK', subj:'Help with your ELC / VPK paperwork',
   build:(c,s,m)=> shell(s,'We’re Here to Help 🤝','ELC School Readiness and VPK',
     P(hi(c))+P('If your family is using ELC School Readiness or VPK, please send us a copy of your certificate (or bring it in) and we’ll help you with the next steps.')+noteBlock(m,s)
     +P('Questions? Reply here or call '+esc(s.phone)+'.'))},
  {k:'general', c:'#1d4e89', t:'General follow-up (type your own)', d:'Your own message in our pretty email', general:1, subj:'A quick note from {school}',
   build:(c,s,m)=> shell(s,'A Quick Note 💛','',P(hi(c))+(m?noteBlock(m,s):P('<i style="color:#9b8576">[Type your message in the box]</i>'))+P('Questions? Reply here or call '+esc(s.phone)+'.'))}
 ],
 staff: [
  {k:'trainings', c:'#00838f', t:'Checking on your trainings', d:'Onboarding trainings not finished yet', subj:'Checking in on your trainings 📚',
   build:(c,s,m)=> shell(s,'How Are Your Trainings Going? 📚','',P(hi(c))+P('Just checking in on your required trainings. Please finish your School Readiness preservice courses within 7 days of your start date, and send us your certificates when you’re done.')+noteBlock(m,s)
     +BTN('Open the FL Training Registry',LINKS.reg,s.color)+P('Questions? Reply here or call '+esc(s.phone)+'.'))},
  {k:'stillint', c:'#5a4cc9', t:'Still interested in the position?', d:'No answer after an offer or interview', subj:'Are you still interested in joining our team?',
   build:(c,s,m)=> shell(s,'Still Interested? 🌟','We’d love to have you on the team',
     P(hi(c))+P('We reached out recently and haven’t heard back. Are you still interested in joining our team at '+esc(s.name)+'?')+noteBlock(m,s)+P('Just reply to this email or call '+esc(s.phone)+'.'))},
  {k:'general', c:'#1d4e89', t:'General follow-up (type your own)', d:'Your own message in our pretty email', general:1, subj:'A quick note from {school}',
   build:(c,s,m)=> shell(s,'A Quick Note 💛','',P(hi(c))+(m?noteBlock(m,s):P('<i style="color:#9b8576">[Type your message in the box]</i>'))+P('Thank you!'))}
 ],
 other: [
  {k:'metyou', c:'#6a1b9a', t:'Great to meet you', d:'Someone you met at an event', subj:'Great to meet you!',
   build:(c,s,m)=> shell(s,'Great to Meet You! 🤝','',P(hi(c))+P('It was so nice to connect'+(F(c)['Where Met']?' at '+esc(F(c)['Where Met']):'')+'. Here is a little more about our school.')+noteBlock(m,s)
     +BTN('See Our Welcome Portal',s.welcome,s.color)+P('Let’s stay in touch!'))},
  {k:'following', c:'#1d4e89', t:'Following up on our conversation', d:'Business inquiry or partner', subj:'Following up on our conversation',
   build:(c,s,m)=> shell(s,'Following Up 📌','',P(hi(c))+P('Thank you for taking the time to talk with us. I wanted to follow up on our conversation.')+noteBlock(m,s)+P('Please reply here or call '+esc(s.phone)+'.'))},
  {k:'nothanks', c:'#4a5d6e', t:'Thank you, not at this time', d:'Polite no for a salesperson / solicitation', subj:'Thank you for reaching out',
   build:(c,s,m)=> shell(s,'Thank You for Reaching Out','',P(hi(c))+P('Thank you for thinking of '+esc(s.name)+'. We are not interested at this time, but we appreciate you reaching out.')+noteBlock(m,s)+P('Have a wonderful day!'))},
  {k:'general', c:'#1d4e89', t:'General follow-up (type your own)', d:'Your own message in our pretty email', general:1, subj:'A quick note from {school}',
   build:(c,s,m)=> shell(s,'A Quick Note 💛','',P(hi(c))+(m?noteBlock(m,s):P('<i style="color:#9b8576">[Type your message in the box]</i>'))+P('Thank you!'))}
 ]
};
let FUC = null, FUT = null;
function fuGroup(c){ return isOther(c) ? 'other' : (F(c).Kind==='Staff' ? 'staff' : 'family'); }
function fuInfo(){ const s = Object.assign({}, window.SCH_INFO ? window.SCH_INFO() : {}); s.showWel = fuGroup(FUC)!=='other'; if(FUT&&FUT.c){ s.color=FUT.c; s.light=window.TINT?window.TINT(FUT.c):s.light; } return s; }
function fuHtml(){ const m = (($('fuMsg')||{}).value||'').trim(); return FUT.build(FUC, fuInfo(), m); }
function fuSubj(){ const s = fuInfo(); return FUT.subj.replace('{school}', s.name||''); }
function fuOpen(id){
  FUC = CONTACTS.find(x=>x.id===id); if(!FUC) return;
  const list = FU[fuGroup(FUC)]; FUT = list[0];
  const s = fuInfo(), f = F(FUC);
  modal.innerHTML = `<div class="m"><div class="mh" style="background:#1d4e89"><div style="font-size:.8rem;font-weight:800;letter-spacing:1px;text-transform:uppercase">Follow-up email bank</div><div style="font-size:1.3rem;font-weight:900;margin-top:4px">To ${esc(f.Name)}${f.Email?' · '+esc(f.Email):''}</div></div><div class="mb">
   <h3 style="margin-top:0">1 · Pick a follow-up</h3><div id="fuList" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:8px"></div>
   <h3>2 · Add your own words (they go in the middle of the email)</h3><textarea id="fuMsg" rows="3" style="width:100%;border:2px solid #e7d6c5;border-radius:11px;padding:10px 12px;font-family:inherit;font-size:.95rem" placeholder="Optional. For example: I tried calling you Tuesday and left a voicemail."></textarea>
   <h3>3 · Send it</h3>
   <div class="g2"><div><label for="fuNext">Remind me to follow up again</label><select id="fuNext" style="width:100%;border:2px solid #e7d6c5;border-radius:11px;padding:10px 12px;font-family:inherit"><option value="0">No reminder</option><option value="2" selected>In 2 days</option><option value="3">In 3 days</option><option value="7">In 1 week</option><option value="14">In 2 weeks</option></select></div>
   <div><label for="fuNote">Note for the card (only staff see it)</label><input type="text" id="fuNote" placeholder="Called Tue, no answer"></div></div>
   <div class="mf"><button class="crmbtn b-pri" onclick="CRM.fuSend()">Open in ${esc(s.short||'')} office Gmail</button><button class="crmbtn b-sec" onclick="CRM.fuCopy(true)">📋 Copy</button><button class="crmbtn b-ghost" onclick="CRM.closeForm()">Close</button></div>
   <div id="fuSteps" class="crmnote" style="display:none;margin-top:10px"><b>✅ Copied. Gmail is opening.</b> Click in the message box, press Ctrl + V (phone: tap and hold, then Paste), then Send. You can change any words in Gmail before you send.</div>
   <div style="font-weight:900;margin:16px 0 6px">Subject: <span id="fuSubj" style="font-weight:600"></span></div>
   <div style="position:relative;border:2px dashed #e7d6c5;border-radius:14px;overflow:hidden;background:#fff7ef"><button class="copytop" id="fuCopyTop" onclick="CRM.fuCopy(true)">📋 Copy</button><div id="fuPrev"></div></div>
  </div></div>`;
  modal.style.display='block';
  $('fuMsg').addEventListener('input', fuDraw);
  fuPick(0);
}
function fuPick(i){ const list = FU[fuGroup(FUC)]; FUT = list[i];
  $('fuList').innerHTML = list.map((t,j)=>`<button type="button" onclick="CRM.fuPick(${j})" style="text-align:left;border:${j===i?'3px solid var(--navy)':'2px solid #e7d6c5'};background:${j===i?'#e6eef9':'#fff'};border-radius:12px;padding:10px 12px;cursor:pointer;font-family:inherit;color:#4a3a30"><b style="display:block;font-size:.92rem">${esc(t.t)}</b><span style="font-size:.8rem;color:#7d6656">${esc(t.d)}</span></button>`).join('');
  $('fuMsg').placeholder = FUT.general ? 'Type your message here. It goes in the middle of the email.' : 'Optional. For example: I tried calling you Tuesday and left a voicemail.';
  fuDraw(); }
function fuDraw(){ $('fuPrev').innerHTML = fuHtml(); $('fuSubj').textContent = fuSubj(); }
function fuCopy(say){
  const z = document.getElementById('copyZone'); z.innerHTML = fuHtml(); let ok=false;
  try{ const r=document.createRange(); r.selectNodeContents(z); const sl=window.getSelection(); sl.removeAllRanges(); sl.addRange(r); ok=document.execCommand('copy'); sl.removeAllRanges(); }catch(e){}
  if(!ok && navigator.clipboard && window.ClipboardItem){ try{ navigator.clipboard.write([new ClipboardItem({'text/html':new Blob([z.innerHTML],{type:'text/html'}),'text/plain':new Blob([z.innerText],{type:'text/plain'})})]); ok=true; }catch(e){} }
  if(say){ toast(ok?'Copied! Paste it into Gmail 📋':'Could not copy. Select the preview and copy it.'); const b=$('fuCopyTop'); if(ok&&b){ b.textContent='✅ Copied'; b.classList.add('done'); setTimeout(()=>{ b.textContent='📋 Copy'; b.classList.remove('done'); },2500); } }
  return ok;
}
async function fuSend(){
  if(FUT.general && !(($('fuMsg')||{}).value||'').trim()){ toast('Type your message in the box first ✍️'); $('fuMsg').focus(); return; }
  const s = fuInfo(), f = F(FUC);
  fuCopy(false);
  window.open('https://mail.google.com/mail/?authuser='+encodeURIComponent(s.email||'')+'&view=cm&fs=1&tf=1'+(f.Email?'&to='+encodeURIComponent([f.Email,f['Second Email']].filter(Boolean).join(',')):'')+'&su='+encodeURIComponent(fuSubj()),'_blank');
  $('fuSteps').style.display='block';
  const who = myName() || (ROLE==='owner'?'Mrs. Bear':'Director');
  const note = ($('fuNote').value||'').trim(), days = +$('fuNext').value;
  try{
    let r = await api('log', {id:FUC.id, what:'Sent follow-up email: '+FUT.t+(note?' · Note: '+note:''), who}); FUC.fields = r.fields;
    if(days){ const d=new Date(); d.setDate(d.getDate()+days); const iso=new Date(d.getTime()-d.getTimezoneOffset()*60000).toISOString().slice(0,10);
      r = await api('save', {id:FUC.id, fields:{'Follow Up':iso, Done:false, 'To Do':'Follow up again ('+FUT.t+' sent)'}}); FUC.fields = r.fields; }
    toast('Logged on the card 📇'); renderTabs(); if(VIEW==='hist') renderHist();
  }catch(e){ toast(e.message); }
}

/* ---------- hooks into the email page ---------- */
const _open = window.openGmail, _mail = window.useMailApp, _home = window.goHome, _openE = window.openEmail;
window.openGmail = function(){ _open && _open.apply(this, arguments); afterSend(); };
window.useMailApp = function(){ afterSend(); _mail && _mail.apply(this, arguments); };
window.goHome = function(){ hidePrompt(); _home && _home.apply(this, arguments); };
window.openEmail = function(){ hidePrompt(); const r = _openE && _openE.apply(this, arguments); updateHint(); return r; };

window.CRM = { go, newOther:()=>openForm(null,{Kind:'Business inquiry',Status:'Open'}), newFamily:()=>openForm(null,{Kind:'Family','Filed Under':(KEYS[FOLDER]?FOLDER:'inquiry'),Status:'New inquiry'}),
  newFromSend, justLog, hidePrompt, chip, addChild, saveForm, closeForm, folder:f=>{FOLDER=f;SEL=null;renderHist();}, redraw:renderHist,
  pick:id=>{SEL=id;renderHist();}, edit:id=>openForm(CONTACTS.find(x=>x.id===id)), done, note, sendNext, reload:load, fuOpen, fuPick, fuCopy, fuSend };
renderTabs(); load().then(()=>{ const v=new URLSearchParams(location.search).get('crm'); if(v==='hist') go('hist'); if(v==='log') window.CRM.newOther(); });
})();
