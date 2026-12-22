/* Lobby TV: teacher bios, 2026 staff awards and full pages (12/22/26, Mrs. Bear, both schools).
   Used by lobby-daily.html (daily screen) and by the lobby video builder, so a change here reaches both. Pictures: lobby-pics/team/. */
(function(){
var PIC='lobby-pics/team/';
var T={
deland:{
 bios:[
  ['teal','angelina','Angelina Torres','Teacher · 2 years','Loves teaching letters and numbers. Also loves dancing, singing and beach days with family.'],
  ['orange','damary','Damary Lorenzo','Teacher · English y español','“Working with children is truly my passion.” Loves joining the children in every activity.'],
  ['green','gul','Gul Ghutai Nadem','Teacher · 14 years','A teacher training college graduate who loves helping children learn and playing games together.'],
  ['blue','rilah','Rilah Ferrer','Teacher · 4 years','Loves being part of each child’s growth, and playing outside together.'],
  ['pink','april','April Ocheltree','Toddler Teacher · 23 years','Loves reading, crafts, exploring outside and talking together at mealtime.'],
  ['purple','lori','Miss Lori','Reading and Math Tutor · 20 years','Loves the little moments that make a big difference. Sings, dances, crafts and reads with the children.']],
 awards:[['angelina','Angelina Torres',['Teacher of the Year']],['damary','Damary Lorenzo',['Employee of the Year']],['gul','Gul Ghutai Nadem',['Heart of the Hive']]]},
sanford:{
 bios:[
  ['teal','sanchita','Mrs. Sheena','Director','Believes the early years are the foundation. Loves music, dancing, storytelling and creative play.'],
  ['pink','breyana','Bre’yana Dawson','Teacher','Loves being a positive influence and watching children learn and grow. Favorites: painting, dancing, playing outside.'],
  ['green','madiha','Madiha Yameen','Teacher','Loves helping children learn, grow, and feel happy and safe. Favorites: reading stories and fun activities.'],
  ['blue','','<div class="col"><div class="k" style="font-size:32px">Also on our Sanford team</div><h3 style="margin:14px 0 6px;font-size:50px">Juliana Landrau</h3><p style="margin:0">Teacher</p><h3 style="margin:20px 0 6px;font-size:50px">Elisa Holmes and Trinity Collier</h3><p style="margin:0">Substitute teachers</p></div>']],
 awards:[['sanchita','Mrs. Sheena',['Director of the Year','Employee of the Year'],'sanchita-award'],['madiha','Madiha Yameen',['Teacher of the Year']],['breyana','Bre’yana Dawson',['Heart of the Hive']]]}
};
var YEAR='2026', st=document.createElement('style');
st.textContent='.tp{flex:none;align-self:center;width:318px;height:318px;border-radius:26px;object-fit:cover;margin-right:34px}'
+'.k{font-size:27px;font-weight:600;margin-bottom:4px}.k.won{align-self:flex-start;background:#ffcf4a;color:#33240a;border-radius:99px;padding:5px 18px;margin-bottom:12px;white-space:nowrap}'
+'.tn{font-size:52px;font-weight:600;line-height:1}.ro{font-size:30px;font-weight:600;margin-top:8px}.tx{font-size:31px;line-height:1.2;margin-top:12px}'
+'#full{position:absolute;left:0;top:142px;width:1920px;height:880px;background:#1b2a4e;color:#3b2a1a;opacity:0;visibility:hidden;transition:opacity .9s,visibility 0s .9s}'
+'#full.on{opacity:1;visibility:visible;transition:opacity .9s}'
+'.fp{position:absolute;inset:20px;border-radius:26px;background:#fff8ea;border:14px solid #d9a520;outline:3px solid #b07d10;outline-offset:-26px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center}'
+'.fp h2{font-size:84px;line-height:1;color:#a8231b}.fp .es{font-size:36px;font-weight:500;margin-top:12px;opacity:1}'
+'.win{display:flex;justify-content:center;gap:56px;margin-top:34px}.win>div{width:510px;display:flex;flex-direction:column;align-items:center}'
+'.win img,.solo img{border-radius:30px;border:10px solid #d9a520;object-fit:cover;display:block}.win img{width:350px;height:350px}'
+'.win .n{font-size:49px;font-weight:600;line-height:1.05;margin:20px 0 0;color:#1b2a4e;white-space:nowrap}'
+'.win .a{background:#ffcf4a;color:#33240a;font-size:35px;font-weight:600;line-height:1.1;border-radius:99px;padding:9px 26px;margin-top:12px;white-space:nowrap}'
+'.solo{flex-direction:row;gap:80px;text-align:left;padding:0 100px}.solo img{width:540px;height:540px;flex:none}.solo h2{font-size:112px;line-height:1.02;text-wrap:balance}.solo p{font-size:48px;color:#1b2a4e;margin-top:26px}';
document.head.appendChild(st);
function wrap(c,h){return '<div class="s '+c+'">'+h+'</div>'}
function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
window.LOBBY_TEAM={
 /* one slide per teacher, with a gold tag for award winners */
 bios:function(sk){return T[sk].bios.map(function(b){
  if(!b[1])return wrap(b[0],b[2]);
  var w=T[sk].awards.filter(function(a){return a[0]===b[1]})[0];
  return wrap(b[0],'<img class="tp"'+(b[1]==='lori'?' style="border-radius:50%"':'')+' src="'+PIC+b[1]+'.jpg" alt=""><div class="col">'+(w?'<div class="k won">'+w[2][0]+' '+YEAR+'</div>':'<div class="k">Meet our team</div>')+'<div class="tn">'+b[2]+'</div><div class="ro">'+b[3]+'</div><div class="tx">'+b[4]+'</div></div>')})},
 /* full page: all the award winners */
 awards:function(sk){return '<div class="fp"><h2>Congratulations!</h2><div class="es">Our '+(sk==='sanford'?'Sanford':'DeLand')+' '+YEAR+' award winners &nbsp;•&nbsp; ¡Felicidades!</div><div class="win">'+T[sk].awards.map(function(a){
  return '<div><img src="'+PIC+(a[3]||a[0])+'.jpg" alt=""><div class="n">'+a[1]+'</div>'+a[2].map(function(x){return '<div class="a">'+x+'</div>'}).join('')+'</div>'}).join('')+'</div></div>'},
 /* full page: one person, such as a birthday. m = {pic, title, lines, es} */
 person:function(m){return '<div class="fp solo"><img src="'+PIC+esc(m.pic)+'.jpg" alt=""><div><h2>'+esc(m.title)+'</h2>'+(m.lines||[]).map(function(x){return '<p>'+esc(x)+'</p>'}).join('')+(m.es?'<div class="es">'+esc(m.es)+'</div>':'')+'</div></div>'}
};
})();
