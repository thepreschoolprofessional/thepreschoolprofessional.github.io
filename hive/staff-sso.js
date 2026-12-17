/* Staff pass-through (Mrs. Bear 12/17/26, both schools): a teacher, director or owner who is already signed in
   somewhere with their own PIN can open another area (Parent Portal, Teacher Portal) without being sent to sign in again.
   Uses what this device already has, in this order:
   1. this tab's own staff sign-in (sessionStorage hivePin + hiveRole teacher/director/owner)
   2. a saved staff pass: "keep me signed in" (hiveKeep_teacher) or today's Classroom Pack pass (roomStaff_<deland|sanford>)
   3. the Owner Portal sign-in (hiveOwnerPin / hiveKeep_owner), which gets today's teacher key for that school.
   Passes are checked by the server (staff-login.php / owner-api.php) every time; blocked staff are still refused there. */
(function(){
var KEY={'DeLand 2':'deland','Sanford':'sanford'};
function js(k,st){try{return JSON.parse((st||localStorage).getItem(k)||'null')}catch(e){return null}}
function staffRole(){try{var r=sessionStorage.getItem('hiveRole')||'';if(sessionStorage.getItem('hivePin')&&(r==='teacher'||r==='director'||r==='owner'))return r}catch(e){}return ''}
function setTeacher(d,school){try{sessionStorage.setItem('hivePin',d.key||d.pin);sessionStorage.setItem('hiveRole','teacher');sessionStorage.setItem('hiveSchool',d.school||school);if(d.name)sessionStorage.setItem('hiveStaffName',d.name);if(d.pass)sessionStorage.setItem('hiveStaffPass',d.pass);sessionStorage.removeItem('hiveDoor')}catch(e){}}
function post(url,body){return fetch(url,{method:'POST',headers:{'Content-Type':'application/json'},cache:'no-store',body:JSON.stringify(body)}).then(function(r){return r.json()}).catch(function(){return {}})}
function passes(school){var o=[],k=js('hiveKeep_teacher'),r=js('roomStaff_'+KEY[school]),s='';
 try{s=sessionStorage.getItem('hiveStaffPass')||''}catch(e){}
 if(s&&(sessionStorage.getItem('hiveSchool')===school))o.push(s);
 if(k&&k.pass&&k.school===school)o.push(k.pass);
 if(r&&r.p&&r.e>Date.now())o.push(r.p);
 return o}
function tryPasses(school,list){if(!list.length)return Promise.resolve(false);var p=list.shift();
 return post('staff-login.php',{school:school,pass:p}).then(function(d){if(d&&d.ok&&d.key){setTeacher(d,school);return true}return tryPasses(school,list)})}
function tryOwner(school){var pin='';try{pin=sessionStorage.getItem('hiveOwnerPin')||''}catch(e){}if(!pin){var k=js('hiveKeep_owner');if(k&&k.pin)pin=k.pin}
 if(!pin||!KEY[school])return Promise.resolve(false);
 return post('owner-api.php',{pin:pin,action:'door',door:'teacher-'+KEY[school]}).then(function(d){if(d&&d.pin&&!d.error){setTeacher({key:d.pin,school:school},school);try{sessionStorage.setItem('hiveOwner','1')}catch(e){}return true}return false})}
window.HiveSSO={
 staffRole:staffRole,
 /* Resolves true once this tab holds a staff sign-in for that school (or any school for directors/owners already signed in). */
 enter:function(school){if(staffRole())return Promise.resolve(true);if(!KEY[school])return Promise.resolve(false);
  return tryPasses(school,passes(school)).then(function(ok){return ok||tryOwner(school)})},
 /* A staff member typed their own clock-in PIN at a door that is not theirs (e.g. the Parent Portal door). */
 pin:function(school,pin){return post('staff-login.php',{school:school,pin:pin}).then(function(d){if(d&&d.ok&&d.key){setTeacher(d,school);return true}return false})}
};
})();
