/* Parent Portal: Medication Authorization card (12/9/26, Mrs. Bear, both schools).
   The family fills out the Kid City USA "Medication Administration Log" form online and signs it with a finger.
   The page writes their answers onto the real form (files/forms/medication-authorization-kid-city.pdf, pdf-lib)
   and sends the signed PDF to Parent Uploads as "Medication authorization" (files-api.php pp_doc_send, doc=medauth).
   The director checks it, files it in the child's Student File, and enters the order on the Medication Log (med-ui.js). */
(function(){
  var box=document.getElementById('medAuthBox'); if(!box) return;
  var FORM='files/forms/medication-authorization-kid-city.pdf';
  var pin=sessionStorage.getItem('hivePin')||'';
  var STAFF=['director','teacher','owner'].indexOf(sessionStorage.getItem('hiveRole')||'')>-1;
  function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}
  function $(i){return document.getElementById(i);}
  function v(i){var e=$(i);return e?String(e.value||'').trim():'';}
  function mdy(d){if(!d)return '';var p=d.split('-');return p.length===3?(+p[1])+'/'+(+p[2])+'/'+p[0]:d;}
  function today(){var d=new Date();return d.getFullYear()+'-'+('0'+(d.getMonth()+1)).slice(-2)+'-'+('0'+d.getDate()).slice(-2);}
  var CSS='.ma label{display:block;font-weight:800;margin:12px 0 4px;color:#4a3a30}.ma .inp{width:100%;font-size:1rem;padding:11px 12px;border:2px solid #d8c9b4;border-radius:12px;box-sizing:border-box;font-family:inherit;background:#fff}'
   +'.ma textarea.inp{min-height:64px}.ma .row{display:flex;gap:10px;flex-wrap:wrap}.ma .row>div{flex:1;min-width:150px}.ma .sec{margin:18px 0 4px;font-weight:900;color:#6a1b9a;font-size:1.05rem;border-bottom:2px solid #eadcf5;padding-bottom:4px}'
   +'.ma canvas{width:100%;height:150px;border:3px dashed #6a1b9a;border-radius:14px;background:#fff;touch-action:none;display:block}.ma .chk{display:flex;gap:10px;align-items:flex-start;margin:10px 0;font-size:.95rem}.ma .chk input{width:22px;height:22px;flex:0 0 auto;margin-top:1px}'
   +'.ma .err{color:#b71c1c;font-weight:800;margin-top:10px;min-height:1.2em}.ma .hint{font-size:.85rem;color:#7a6a58;margin-top:3px}';
  var st=document.createElement('style');st.textContent=CSS;document.head.appendChild(st);

  function intro(){
    box.innerHTML='<div class="result ma" style="border-top-color:#6a1b9a"><h2>💊 Medication Authorization</h2>'+
     '<div class="note">Does your child need medicine while at school? Fill out and sign the Kid City USA medication form here. One form for each medicine. It goes straight to the director.</div>'+
     '<div class="note"><b>Before the first dose:</b><br>• Bring the medicine to the front desk in its <b>original container</b>, labeled with your child\'s name.<br>• Medicine stays locked at the front desk. Please do not leave it in your child\'s bag.<br>• If the medicine can be given at home before or after school, please give it at home.<br>• The director checks your form and lets you know when staff can start giving it.</div>'+
     '<button class="go g1" id="maOpen" style="border:0;cursor:pointer;width:100%;background:#6a1b9a">✍️ Fill out the medication form</button>'+
     (STAFF?'<div class="note" style="margin-top:10px">Staff view: signed forms land in Parent Uploads as "Medication authorization". After the director checks one, enter the order on the Medication Log.</div>':'')+
     '<div class="note" style="margin-top:12px;font-size:.9rem">Only fill this out for your own child. The form is private and only the school director sees it.</div></div>';
    $('maOpen').onclick=form;
  }

  var pad=null;
  function Pad(c){
    var g,drawing=false,used=false;
    function size(){var r=c.getBoundingClientRect(),k=window.devicePixelRatio||1;c.width=Math.max(1,r.width*k);c.height=Math.max(1,r.height*k);g=c.getContext('2d');g.scale(k,k);g.lineWidth=2.6;g.lineCap='round';g.lineJoin='round';g.strokeStyle='#111';used=false;}
    function pt(e){var r=c.getBoundingClientRect();return [e.clientX-r.left,e.clientY-r.top];}
    c.addEventListener('pointerdown',function(e){drawing=true;used=true;c.setPointerCapture(e.pointerId);var p=pt(e);g.beginPath();g.moveTo(p[0],p[1]);g.lineTo(p[0]+.1,p[1]+.1);g.stroke();e.preventDefault();});
    c.addEventListener('pointermove',function(e){if(!drawing)return;var p=pt(e);g.lineTo(p[0],p[1]);g.stroke();e.preventDefault();});
    ['pointerup','pointercancel','pointerleave'].forEach(function(t){c.addEventListener(t,function(){drawing=false;});});
    size();
    return {clear:size,get:function(){return used?c.toDataURL('image/png'):'';}};
  }

  function form(){
    var w=null;try{w=(window.PPA&&PPA.who)?PPA.who():null;}catch(e){}
    var school=(window.PP_SCHOOL&&PP_SCHOOL())||'';
    box.innerHTML='<div class="result ma" style="border-top-color:#6a1b9a"><h2>💊 Medication Authorization</h2>'+
     '<div class="note">This is the Kid City USA medication form'+(school?' for '+esc(school):'')+'. Fill in each box, then sign with your finger.</div>'+
     '<div class="sec">Your child</div>'+
     '<label>Child\'s first and last name</label><input class="inp" id="maChild" autocomplete="off" value="'+esc(w&&w.child||'')+'">'+
     '<div class="row"><div><label>Child\'s date of birth</label><input class="inp" type="date" id="maDob"></div><div><label>Classroom (if you know it)</label><input class="inp" id="maRoom" autocomplete="off" placeholder="Example: Fours"></div></div>'+
     '<div class="sec">You</div>'+
     '<label>Parent/guardian first and last name</label><input class="inp" id="maParent" autocomplete="off" value="'+esc(w&&w.parent||'')+'">'+
     '<div class="row"><div><label>Work phone</label><input class="inp" type="tel" id="maWork" autocomplete="off"></div><div><label>Home or cell phone</label><input class="inp" type="tel" id="maHome" autocomplete="off"></div></div>'+
     '<div class="hint">At least one phone number, please.</div>'+
     '<div class="sec">The medicine</div>'+
     '<label>Name of medication</label><input class="inp" id="maMed" autocomplete="off" placeholder="As it is written on the label">'+
     '<div class="row"><div><label>Strength of medication</label><input class="inp" id="maStr" autocomplete="off" placeholder="Example: 250 mg / 5 ml"></div><div><label>Expiration date on the label</label><input class="inp" type="date" id="maExp"></div></div>'+
     '<label>Dose (age appropriate or what the doctor ordered)</label><input class="inp" id="maDose" autocomplete="off" placeholder="Example: 5 ml (1 teaspoon)">'+
     '<div class="row"><div><label>Start date</label><input class="inp" type="date" id="maStart" value="'+today()+'"></div><div><label>End date</label><input class="inp" type="date" id="maEnd"></div></div>'+
     '<label>Instructions for giving it, including the time</label><textarea class="inp" id="maIns" placeholder="Example: Give 5 ml by mouth at 12:00 PM with lunch"></textarea>'+
     '<label>Prescribing doctor and phone number (if it has one)</label><input class="inp" id="maDoc" autocomplete="off" placeholder="Example: Dr. Smith (386) 555-1234">'+
     '<label>Side effects to watch for (if any)</label><input class="inp" id="maSide" autocomplete="off">'+
     '<div class="sec">Sign</div>'+
     '<label class="chk"><input type="checkbox" id="maOk1"><span>I will bring the medicine to the front desk in its original container, labeled with my child\'s name.</span></label>'+
     '<label class="chk"><input type="checkbox" id="maOk2"><span>I give Kid City USA staff permission to give my child this medicine exactly as written above.</span></label>'+
     '<label>Parent/guardian signature (use your finger)</label><canvas id="maSig"></canvas><div style="margin-top:4px"><a href="#" id="maClr">Clear signature</a></div>'+
     '<div class="err" id="maErr"></div>'+
     '<button class="go g1" id="maSend" style="border:0;cursor:pointer;width:100%;background:#6a1b9a;margin-top:6px">Sign and send to the director</button>'+
     '<button id="maBack" style="border:0;background:#eee;border-radius:12px;padding:12px;width:100%;margin-top:8px;font-weight:800;cursor:pointer">Cancel</button></div>';
    pad=Pad($('maSig'));
    $('maClr').onclick=function(e){e.preventDefault();pad.clear();};
    $('maBack').onclick=intro;
    $('maSend').onclick=send;
  }

  /* Box positions on the Kid City form, in PDF points measured from the top-left (612 x 792 page). */
  var BOX={child:[36,252,159,180],dob:[252,396,159,180],room:[396,576,159,180],parent:[36,252,196,217],work:[252,396,196,217],home:[396,576,196,217],
    med:[171,306,244,268],exp:[441,576,244,268],str:[171,306,268,292],start:[441,576,268,292],dose:[171,306,293,317],end:[441,576,293,317],
    doc:[171,306,317,353],ins:[441,576,317,353],side:[171,306,354,390],ins2:[441,576,354,390],sig:[171,576,390,414]};
  function lines(font,text,size,maxW){
    var words=String(text).split(/\s+/),out=[],cur='';
    words.forEach(function(wd){var t=cur?cur+' '+wd:wd;if(font.widthOfTextAtSize(t,size)<=maxW||!cur){cur=t;}else{out.push(cur);cur=wd;}});
    if(cur)out.push(cur);return out;
  }
  function put(page,font,key,text){
    if(!text)return '';var b=BOX[key],pad=3,W=b[1]-b[0]-pad*2,H=b[3]-b[2]-2,size=10,ls;
    for(;size>=5.5;size-=0.5){ls=lines(font,text,size,W);var fitsW=ls.every(function(l){return font.widthOfTextAtSize(l,size)<=W;});if(fitsW&&ls.length*size*1.15<=H)break;}
    if(size<5.5){size=5.5;ls=lines(font,text,size,W);}
    var maxL=Math.max(1,Math.floor(H/(size*1.15))),over=ls.length>maxL?ls.slice(maxL).join(' '):'';ls=ls.slice(0,maxL);
    var total=ls.length*size*1.15,top=b[2]+(b[3]-b[2]-total)/2;
    ls.forEach(function(l,i){page.drawText(l,{x:b[0]+pad,y:792-(top+size*(i+1)*1.15)+size*0.2,size:size,font:font});});
    return over;
  }
  async function buildPdf(d,sig){
    var P=window.PDFLib;var bytes=await (await fetch(FORM+'?v=1')).arrayBuffer();
    var doc=await P.PDFDocument.load(bytes),font=await doc.embedFont(P.StandardFonts.Helvetica),bold=await doc.embedFont(P.StandardFonts.HelveticaBold);
    var page=doc.getPages()[0];
    put(page,font,'child',d.child);put(page,font,'dob',mdy(d.dob));put(page,font,'room',d.room);
    put(page,font,'parent',d.parent);put(page,font,'work',d.work);put(page,font,'home',d.home);
    put(page,font,'med',d.med);put(page,font,'exp',mdy(d.exp));put(page,font,'str',d.str);put(page,font,'start',mdy(d.start));
    put(page,font,'dose',d.dose);put(page,font,'end',mdy(d.end));put(page,font,'doc',d.doc);put(page,font,'side',d.side);
    var rest=put(page,font,'ins',d.ins);if(rest)put(page,font,'ins2',rest);
    var png=await doc.embedPng(sig),b=BOX.sig,h=b[3]-b[2]-4,wd=Math.min(png.width*h/png.height,(b[1]-b[0])*0.6);
    page.drawImage(png,{x:b[0]+4,y:792-b[3]+2,width:wd,height:h});
    var now=new Date(),stamp=now.toLocaleDateString('en-US',{timeZone:'America/New_York'})+' '+now.toLocaleTimeString('en-US',{timeZone:'America/New_York',hour:'numeric',minute:'2-digit'})+' ET';
    page.drawText('Signed online by '+d.parent+' on '+stamp,{x:b[0]+wd+12,y:792-b[3]+9,size:7,font:font,color:P.rgb(.25,.25,.25)});
    page.drawText('Filled out and signed on the Bear Line Parent Portal'+(d.school?' ('+d.school+')':'')+', '+stamp+'. Parent agreed: medicine comes in its original container labeled with the child\'s name, and staff may give it exactly as written.',{x:36,y:792-770,size:6.5,font:bold,color:P.rgb(.29,.1,.6),maxWidth:540,lineHeight:8});
    return await doc.saveAsBase64();
  }
  function loadLib(){
    if(window.PDFLib)return Promise.resolve();
    return new Promise(function(res,rej){var s=document.createElement('script');s.src='pdf-lib.min.js?v=117';s.onload=res;s.onerror=function(){rej(new Error('The form could not load. Check your connection and try again.'));};document.head.appendChild(s);});
  }
  async function send(){
    var err=$('maErr');err.textContent='';
    var d={child:v('maChild'),dob:v('maDob'),room:v('maRoom'),parent:v('maParent'),work:v('maWork'),home:v('maHome'),med:v('maMed'),str:v('maStr'),exp:v('maExp'),
      dose:v('maDose'),start:v('maStart'),end:v('maEnd'),ins:v('maIns').replace(/\s+/g,' '),doc:v('maDoc'),side:v('maSide'),school:(window.PP_SCHOOL&&PP_SCHOOL())||''};
    var miss=[];
    if(!d.child)miss.push("your child's name");if(!d.dob)miss.push("your child's date of birth");if(!d.parent)miss.push('your name');if(!d.work&&!d.home)miss.push('a phone number');
    if(!d.med)miss.push('the medicine name');if(!d.str)miss.push('the strength');if(!d.exp)miss.push('the expiration date');if(!d.dose)miss.push('the dose');
    if(!d.start)miss.push('the start date');if(!d.end)miss.push('the end date');if(!d.ins)miss.push('the instructions and time');
    if(miss.length){err.textContent='Please fill in '+miss.join(', ')+'.';return;}
    if(d.end<d.start){err.textContent='The end date is before the start date.';return;}
    if(d.exp<today()){err.textContent='That medicine is past its expiration date. Please bring medicine that is not expired.';return;}
    if(!$('maOk1').checked||!$('maOk2').checked){err.textContent='Please check both boxes above your signature.';return;}
    var sig=pad.get();if(!sig){err.textContent='Please sign in the box with your finger.';return;}
    var btn=$('maSend');btn.disabled=true;btn.textContent='Sending…';
    try{
      await loadLib();
      var b64=await buildPdf(d,sig);
      var name='Medication Authorization - '+d.child.replace(/[^A-Za-z0-9 .'-]/g,'')+' - '+d.med.replace(/[^A-Za-z0-9 .'-]/g,'').slice(0,40)+'.pdf';
      var r=await fetch('files-api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({pin:pin,action:'pp_doc_send',parent:d.parent,child:d.child,doc:'medauth',other:'',req:'',b64:b64,name:name})});
      var j=await r.json();if(j.error)throw new Error(j.error);
      box.innerHTML='<div class="result ma" style="border-top-color:#2e7d32;text-align:center"><div style="font-size:3rem">✅</div><h2 style="color:#2e7d32">We got your medication form. Thank you!</h2>'+
       '<div class="note" style="text-align:left">'+esc(d.med)+' for '+esc(d.child)+' went to the director. Please bring the medicine to the front desk in its original container, labeled with your child\'s name. The director will let you know when staff can start giving it.</div>'+
       '<button class="go g1" id="maAgain" style="border:0;cursor:pointer;width:100%;background:#6a1b9a">Fill out a form for another medicine</button></div>';
      $('maAgain').onclick=form;
    }catch(e){err.textContent=e.message||'Something went wrong. Please try again.';btn.disabled=false;btn.textContent='Sign and send to the director';}
  }
  intro();
})();
