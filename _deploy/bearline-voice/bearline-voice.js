/* Bear Line voice: plays Gayel's recordings (voice/*.wav) for sign-in/out greetings.
   Names without a recording use the name-less "Welcome to school" lines.
   If a needed phrase is not recorded yet, the tablet's computer voice says the whole line. */
(function(){
var V="voice/",IDX={},BD=[],SET={},cache={};
/* 10 morning greetings: opener + name(s) + closer. Chosen on the recorder page (or "mix"). */
var GREETS={
 g1:["p_gm","Good morning, welcome to school,","p_amazing","You are amazing!"],
 g2:["p_gmo","Good morning,","",""],
 g3:["p_gmo","Good morning,","p_c3","We're so happy you're here!"],
 g4:["p_hello","Hello,","p_c4","Welcome to school! Let's have a great day!"],
 g5:["p_gmo","Good morning,","p_c5","Today is going to be a great day!"],
 g6:["p_wb","Welcome back,","p_c6","We missed you!"],
 g7:["p_gmo","Good morning,","p_c7","You are a superstar! Let's learn and have fun!"],
 g8:["p_rise","Rise and shine,","p_c8","Welcome to school!"],
 g9:["p_gmo","Good morning,","p_c9","You are kind, you are smart, and you are loved!"],
 g10:["p_hi","Hi,","p_c10","Are you ready to learn and play today?"]};
function load(){
  fetch(V+"index.json?t="+Date.now(),{cache:"no-store"}).then(function(r){return r.ok?r.json():{}}).then(function(j){IDX=j||{}}).catch(function(){});
  fetch(V+"settings.json?t="+Date.now(),{cache:"no-store"}).then(function(r){return r.ok?r.json():{}}).then(function(j){SET=j||{}}).catch(function(){});
  fetch("bearline-voice.php?action=today&t="+Date.now(),{cache:"no-store"}).then(function(r){return r.json()}).then(function(j){BD=(j&&j.bday)||[]}).catch(function(){});
}
load(); setInterval(load,600000);
function norm(s){return String(s||"").trim().replace(/\s+/g," ").toLowerCase()}
/* SAY: how the voice says a first name when the recording mispronounces it (records keep the real name) */
var SAY={"tymire":"Ty Ty"};
function first(s){var f=String(s||"").trim().split(/\s+/)[0]||"";return SAY[f.toLowerCase()]||f}
async function nkey(s){var n=norm(s);if(cache[n])return cache[n];
  var b=await crypto.subtle.digest("SHA-256",new TextEncoder().encode("bl:"+n));
  var h=Array.from(new Uint8Array(b)).map(function(x){return x.toString(16).padStart(2,"0")}).join("").slice(0,16);
  return cache[n]="n_"+h}
function has(k){return Object.prototype.hasOwnProperty.call(IDX,k)}
function tts(t){try{var S=window.speechSynthesis;if(!S||!t)return;S.cancel();var u=new SpeechSynthesisUtterance(String(t));u.lang="en-US";u.rate=0.95;u.volume=1;
  var v=(S.getVoices()||[]).filter(function(x){return /^en[-_]US/i.test(x.lang)});if(v.length)u.voice=v.find(function(x){return /google us|samantha|female/i.test(x.name)})||v[0];S.speak(u)}catch(e){}}
var playing=null;
function playSeq(keys){try{if(window.speechSynthesis)speechSynthesis.cancel()}catch(e){}
  if(playing){try{playing.pause()}catch(e){}}
  var auds=keys.map(function(k){var a=new Audio(V+k+".wav?v="+IDX[k]);a.preload="auto";return a});
  var i=0,me={};playing=me;
  function next(){if(playing!==me||i>=auds.length)return;var a=auds[i++];playing.cur=a;a.onended=next;a.onerror=next;var p=a.play();if(p&&p.catch)p.catch(next)}
  next()}
/* list joiner: [a] / [a,and,b] / [a,b,and,c] */
function joinKeys(ks){if(ks.length<2)return ks.slice();return ks.slice(0,-1).concat(["p_and",ks[ks.length-1]])}
function joinTxt(a){return a.length>1?a.slice(0,-1).join(", ")+" and "+a[a.length-1]:(a[0]||"")}
/* g: {kind:"hello"} short "Good morning!" (family screen opens) | {kind:"kids",inFull,outFull,full} (sign-in says only birthdays unless full; pick-up "Have a great night, X!") | {kind:"staff",ev,name} */
window.blVoice=function(t,g){
  (async function(){
    var am=new Date().getHours()<12, keys=[], txt=[];
    if(g.kind==="hello"){keys.push(am?"p_gms":"p_gas");txt.push(am?"Good morning!":"Good afternoon!")}
    else if(g.kind==="kids"){
      var IN=(g.inFull||[]).filter(Boolean), OUT=(g.outFull||[]).filter(Boolean);
      if(IN.length){var fn=IN.map(first),nk=await Promise.all(fn.map(nkey)),all=nk.every(has),G;
      if(g.full){
        if(am){var gid=SET.greet||"g1";if(gid==="mix"){var ks=Object.keys(GREETS).filter(function(k){var g=GREETS[k];return has(g[0])&&(!g[2]||has(g[2]))});gid=ks.length?ks[Math.floor(Math.random()*ks.length)]:"g1"}G=GREETS[gid]||GREETS.g1}
        else G=["p_ga","Good afternoon, welcome to school,","p_amazing","You are amazing!"];
        if(all){keys.push(G[0]);keys=keys.concat(joinKeys(nk));if(G[2])keys.push(G[2])}else keys.push(am?"p_gm0":"p_ga0");
        txt.push(G[1]+" "+joinTxt(fn)+"!"+(G[3]?" "+G[3]:""));
      }
        var fk=await Promise.all(IN.map(nkey));
        for(var i=0;i<IN.length;i++){if(BD.indexOf(fk[i])<0)continue;
          if(has(nk[i]))keys.push("p_hbd",nk[i]);else keys.push("p_hbd0");
          txt.push("Happy birthday, "+fn[i]+"!")}}
      if(OUT.length){keys.push("p_hagd0");txt.push("Have a great night!");
        }
    }else if(g.kind==="staff"){
      var nm=g.name||"",k=await nkey(nm),hn=has(k);
      if(g.ev==="in"){keys=hn?[am?"p_gmo":"p_gao",k,"p_walkie"]:[am?"p_gms":"p_gas","p_walkie"];txt.push((am?"Good morning, ":"Good afternoon, ")+nm+"! Please pick up your walkie-talkie. Have a great day!")}
      else if(g.ev==="out"){keys=hn?["p_ty",k,"p_seeyou"]:["p_ty0","p_seeyou"];txt.push("Thank you, "+nm+"! See you next time.")}
      else if(g.ev==="lunchOut"){keys=hn?["p_lunch",k]:["p_lunch0"];txt.push("Enjoy your lunch, "+nm+"!")}
      else if(g.ev==="lunchIn"){keys=hn?["p_wb",k,"p_charts"]:["p_wb0","p_charts"];txt.push("Welcome back, "+nm+"! Keep up with your cleaning charts today.")}
      else {txt.push(t)}
    }
    if(!keys.length&&!txt.length)return;
    if(keys.length&&keys.every(has))playSeq(keys);else tts(txt.join(" ")||t);
  })().catch(function(){tts(t)});
  return true;
};
})();
