/* Bear’s Den SOP: default content (from Mrs. Bear's SOP-26 DeLand 2 / SOP-27 Sanford) + shared helpers.
   Saved edits live in the private vault (files-api.php sop_get / sop_save) and replace these defaults piece by piece. */
(function(){
var DAYS=['','Mon','Tue','Wed','Thu','Fri'];
function T(s,e,t,f){return {s:s,e:e,t:t,f:f?1:0};}
var AGE={
 infant:{label:'Infant',ratio:4,blocks:[T('08:30','09:00','Arrival, Health Check & Feeding'),T('09:00','09:15','Tummy Time / Sensory / Sign'),T('09:15','09:30','Outside Play',1),T('09:30','09:45','Diaper Rotation & Wash Up'),T('09:45','10:15','Individual Nap / Floor Play'),T('10:15','10:45','Table Food / Bottle Window'),T('10:45','14:00','Individual Nap Rotation'),T('14:00','14:30','Afternoon Bottle / Snack'),T('14:30','15:15','Sensory Play & Music'),T('15:15','15:45','Outside Play',1),T('15:45','16:30','Individual Feeding / Story'),T('16:30','17:15','Free Floor Play'),T('17:15','17:30','Wind-Down & Goodbye')],lunch:['11:00','12:15']},
 ones:{label:'Ones (1 yr)',ratio:6,blocks:[T('08:30','08:40','Arrival'),T('08:40','08:45','Greeting'),T('08:45','08:50','Morning Meeting'),T('08:50','09:00','Music & Movement'),T('09:00','09:10','Circle Time'),T('09:10','09:15','Cleanup'),T('09:15','09:30','Outside Play',1),T('09:30','09:45','Wash Up'),T('09:45','10:15','Centers - Craft'),T('10:15','10:45','Lunch',1),T('10:45','14:00','Quiet Time / Nap'),T('14:00','14:30','Snack'),T('14:30','14:45','Afternoon Circle'),T('14:45','15:30','Centers #1'),T('15:30','16:00','Outside Play',1),T('16:00','16:45','Centers #2'),T('16:45','17:15','Centers #3'),T('17:15','17:30','Wind-Down & Goodbye')],lunch:['12:15','13:15']},
 twos:{label:'Twos (2 yr)',ratio:11,blocks:[T('08:30','08:45','Arrival'),T('08:45','08:50','Greeting'),T('08:50','09:00','Morning Meeting'),T('09:00','09:15','Music & Movement'),T('09:15','09:25','Circle Time'),T('09:25','09:30','Cleanup'),T('09:30','10:00','Outside Play',1),T('10:00','10:30','Wash Up / Transition'),T('10:30','11:00','Lunch',1),T('11:00','14:00','Quiet Time'),T('14:00','14:30','Snack'),T('14:30','14:45','Afternoon Circle'),T('14:45','15:30','Centers #1'),T('15:30','16:00','Outside Play',1),T('16:00','16:45','Centers #2'),T('16:45','17:15','Centers #3'),T('17:15','17:30','Wind-Down & Goodbye')],lunch:['13:15','14:15']},
 threes:{label:'Threes (3 yr)',ratio:15,blocks:[T('08:30','09:00','Centers & Morning Work'),T('09:00','09:10','School Parade'),T('09:10','09:15','Arrival & Affirmation'),T('09:15','09:20','Morning Meeting'),T('09:20','09:35','Circle / Math Circle'),T('09:35','09:50','Music & Movement'),T('09:50','10:00','Cleanup'),T('10:00','10:30','Outside Play',1),T('10:30','11:00','Lunch',1),T('11:00','14:00','Quiet Time'),T('14:00','14:30','Snack'),T('14:30','14:45','Afternoon Math Review'),T('14:45','15:30','Centers #1 - Craft'),T('15:30','16:00','Outside Play',1),T('16:00','16:45','Centers #2 - Reading'),T('16:45','17:15','Centers #3 - STREAM'),T('17:15','17:30','Class Meeting / Wind-Down')],lunch:['14:15','14:45']},
 fours:{label:'Fours / Fives',ratio:20,blocks:[T('08:30','09:00','Centers & Morning Work'),T('09:00','09:10','School Parade'),T('09:10','09:15','Arrival & Affirmation'),T('09:15','09:20','Morning Meeting'),T('09:20','09:35','Circle / Math Circle'),T('09:35','09:50','Music & Movement'),T('09:50','10:00','Cleanup'),T('10:00','10:30','Outside Play',1),T('10:30','11:00','Lunch',1),T('11:00','14:00','Quiet Time'),T('14:00','14:30','Snack'),T('14:30','14:45','Afternoon Math Review'),T('14:45','15:30','Centers #1 - Craft'),T('15:30','16:00','Outside Play',1),T('16:00','16:45','Centers #2 - Reading'),T('16:45','17:15','Centers #3 - STREAM'),T('17:15','17:30','Class Meeting / Wind-Down')],lunch:null}
};
var LETTER=['This schedule exists for one reason: so we can run this school in excellence, together.','When we are transparent about our schedules and our timing, we get to understand each other\'s days, and that understanding turns into empathy. We stop guessing and start supporting. If you see a teammate carrying more than their share, you can step in. If someone is new or needs a hand, you will be able to see it and help, because the whole day is laid out in front of you: not just your own classroom, but how the entire school moves together.','I do not want us to be a team where people do not communicate, do not share information, or do not understand what everyone else is carrying. I want the opposite: a team that shows each other grace, because we can see, in black and white, that everyone here is working. That is what accountability really looks like: not pressure, but clarity.','When we stay on schedule and help each other, the children get order and consistency. And when the children have that, our stress goes down: we stop reinventing the day every single day. Preschool runs on repetition, and repetition is a gift, not a grind. The more we practice something, the better we get, and the greater we become at the exact same tasks, done with more heart and more skill every time.','I believe in this team. I believe we can send children into kindergarten ready, because of the excellence we practiced with them here, every single day. Above everything else, we do this for the children. Their best interest comes first, always.'];
var RULES=[
 ['Arrival procedure (all staff)','Every staff member, when they arrive for their shift, signs in on the tablet, opens the Attendance Board (Rooms board; we no longer use a paper sign-in book), and takes a walkie-talkie from the front office. This keeps everyone able to reach each other all day. It is not optional.'],
 ['Customer service (opening procedure)','From the moment the opener unlocks the door at 6:30 AM, and at every drop-off and pickup all day: greet every parent ("good morning" or "hello"), greet the child too, and say "have a great day" when they leave. Non-negotiable.'],
 ['Headcounts and ratios','Take a headcount at every combine point (outside time, lunch, nap) and write down how many children of each age group are in a combined room. DCF will ask for this breakdown. Ratio math is by headcount, not by "feels full," and must check out on paper.'],
 ['Meal-room setup','For lunch and snack, pre-set the next meal room DURING quiet time so that when the children wake they get up, line up, and walk straight over. No bed-breaking or gear-packing for the children.'],
 ['Cleaning and safety','Never use bleach or mop while children are in the room. Change mop water during quiet time if it sits long enough to smell. Wipe down the staff bathroom during quiet time or at the end of the day. From about 4:30 PM, start closing your room down: tidy and leave 2-3 centers out.'],
 ['Cleaning charts','Cleaning can be done any time during the day. If it is not done yet, do it at quiet time. Cleaning charts are completed on the teacher portal. Do not just hit submit: walk the room. Check cubbies (inside them and the blankets), the tops of the walls, and that bathrooms are truly wiped down before you check it off.'],
 ['Teacher cart (daily reset)','Each room\'s cart lives outside its door, stocked with spoons, bowls, plates, paper towels, trash bags and gloves. Restock when you close each day so no one leaves the room mid-day hunting for supplies.']
];
var CLOSING=['End-of-day inspection completed on the teacher portal.','Teacher carts restocked and staged outside each classroom door.','Classrooms tidy, 2-3 centers left out, the rest put away.','Staff bathroom wiped down (if not already done at quiet time).','Mop bucket emptied, not left sitting.','Coffee maker turned off with the switch on the top left side.','All lights off except the front.','AC off; thermostat to 79 F overnight (72 F at opening if it is hot).'];
var RATIOS=[['Infant','1 : 4','5th infant in the room needs a 2nd teacher.'],['Ones','1 : 6','7th child needs a 2nd teacher.'],['Twos','1 : 11','12th child needs a 2nd teacher.'],['Threes','1 : 15','16th child needs a 2nd teacher.'],['Fours / Fives','1 : 20','21st child needs a 2nd teacher.']];
function W(i,o,b){var w={};for(var d=1;d<=5;d++)w[d]={in:i,out:o};return w;}
function WK(i,o,off){var w=W(i,o);delete w[off];return w;}
function COMB(){return [T('08:30','09:00','Centers & Morning Work'),T('09:00','09:10','School Parade'),T('09:10','09:15','Arrival & Affirmation'),T('09:15','09:20','Morning Meeting'),T('09:20','09:35','Circle / Math Circle'),T('09:35','09:50','Music & Movement'),T('09:50','10:00','Cleanup'),T('10:00','11:00','Playroom or Outside Play (combined)',1),T('11:00','11:15','Come inside, Wash Up / Transition'),T('11:15','12:00','Lunch (served 11:15-11:30)',1),T('12:00','14:30','Quiet Time in the 3/4 rest room (Three\'s and Four\'s together)',1),T('14:30','15:00','Diaper Changes & Potty'),T('15:00','15:30','Snack'),T('15:30','16:00','Centers #1 - Craft'),T('16:00','17:00','Outside or Playroom',1),T('17:00','17:15','Centers #2 - Reading & STREAM'),T('17:15','17:30','Class Meeting / Wind-Down')];}
/* 12/11/26 Mrs. Bear: Four's - Honey Combs (DeLand 2) has its own day now. */
function FOURS(){return [T('08:30','08:50','Morning Work'),T('08:50','09:00','Clean Up'),T('09:00','09:45','Learn and Play Room'),T('09:45','10:30','Circle Time, Morning Meeting, Music & Movement'),T('10:30','11:00','Outside Play',1),T('11:00','12:00','Lunch & Bathroom',1),T('12:00','14:30','Quiet Time in the 3/4 rest room (Three\'s and Four\'s together)',1),T('14:30','15:00','Wake Up / Bathroom / Pull-Ups'),T('15:00','15:30','Snack'),T('15:30','16:30','Outside or Playroom',1),T('16:30','17:00','Come Inside: Table Tops (Crafts / STREAM)'),T('17:00','17:30','Wind-Down & Goodbyes (Reading)')];}
function TODD(){return [T('08:30','08:40','Arrival'),T('08:40','08:45','Greeting'),T('08:45','08:50','Morning Meeting'),T('08:50','09:00','Music & Movement'),T('09:00','09:10','Circle Time'),T('09:10','09:15','Cleanup'),T('09:15','09:30','Outside Play',1),T('09:30','09:45','Wash Up'),T('09:45','11:00','Centers - Craft'),T('11:00','12:00','Lunch & Diaper Changes (lunch served at 11:00)',1),T('12:00','14:30','Quiet Time / Nap',1),T('14:30','15:00','Diaper Changes & Potty'),T('15:00','15:30','Snack'),T('15:30','16:00','Outside Play',1),T('16:00','16:45','Centers #1'),T('16:45','17:15','Centers #2'),T('17:15','17:30','Wind-Down & Goodbye')];}

/* Sanford rooms, built from SOP-27. Mrs. Sheena is the Sanford director / VPK lead / opener. Miss Ashyia left; Miss Juliana took her afterschool slot. */
function SAN_TODD(){return [T('07:45','08:30','Miss Bri runs the Before-School bus, then opens the Toddler room and takes toddlers from the opener'),T('09:00','09:30','Morning Meeting (circle in the Toddler room)'),T('09:30','10:00','Outside time',1),T('10:15','11:15','Lunch and diaper change (Bri; Sheena helps at 10:15 and takes over at 11:00)',1),T('11:00','12:30','Bri\'s break: Mrs. Sheena covers the Toddler room'),T('11:15','13:30','Quiet time / nap (lights low, music on)',1),T('12:30','13:30','Bri back in the room'),T('13:30','14:30','Wake up. Snack is brought TO the Toddler room, then table time'),T('14:30','15:30','Miss Juliana takes the Toddler room while Bri starts the bus (idles 15 min) and runs the 2:45 afterschool pickup'),T('15:00','15:15','Outside time (2nd), with Juliana'),T('15:30','17:15','Bri back in the Toddler room (centers, table time, tidy from 4:30)'),T('17:15','17:30','Bri\'s shift ends. Toddlers still here combine into VPK if ratio allows')];}
function SAN_TODD_WED(){return [T('07:45','08:30','Miss Bri runs the Before-School bus, then opens the Toddler room'),T('09:00','09:30','Morning Meeting (circle in the Toddler room)'),T('09:30','10:00','Outside time',1),T('10:15','11:15','Lunch and diaper change (Bri; Sheena helps at 10:15 and takes over at 11:00)',1),T('11:00','12:30','Bri\'s break: Mrs. Sheena covers the Toddler room'),T('11:15','13:30','Quiet time / nap (lights low, music on)',1),T('12:30','13:30','Bri back in the room'),T('13:30','14:30','WEDNESDAY: Miss Juliana takes the Toddler room at 1:30. Bri starts the bus at 1:30 and leaves for the 1:45 pickup. Toddlers wake, snack is brought to the room, then table time'),T('14:00','14:15','Outside time (2nd), with Juliana'),T('14:30','17:15','Bus returns at 2:30: Bri back in the Toddler room (centers, table time, tidy from 4:30)'),T('17:15','17:30','Bri\'s shift ends. Toddlers still here combine into VPK if ratio allows')];}
function SAN_VPK(){return [T('06:30','07:45','Mrs. Sheena (opener) has VPK early arrivals and Before-School children in the VPK room until the 7:45 bus'),T('08:30','09:00','Miss Madiha arrives and joins VPK'),T('09:00','09:30','Morning Meeting'),T('09:30','10:15','Centers and learning time'),T('10:15','11:00','Mrs. Sheena helps Bri serve toddler lunch, then preps the VPK lunch'),T('11:00','11:30','Outside (Madiha takes VPK out; weather bad = a back empty classroom)',1),T('11:30','12:30','Lunch',1),T('12:30','14:30','Quiet time / nap. Cleaning charts done on the teacher portal in this window (walk the room)',1),T('14:30','15:00','Wake up. Mats away, 4 afterschool tables set out. Snack on the cafeteria side of the VPK room',1),T('15:00','15:30','Cafeteria-side tabletop activities. Afterschool snack is set out on the classroom side'),T('15:30','16:15','VPK outside with Miss Juliana (weather bad = back empty classroom)'),T('16:15','17:15','Cafeteria-side tabletop (Madiha) while the classroom side is reset'),T('17:15','17:30','All classrooms combine on the carpet: book, video or phonics until pickup'),T('17:30','','Closing: lights off except the front, AC off, thermostat 79 F')];}
function SAN_VPK_WED(){return [T('06:30','07:45','Mrs. Sheena (opener) has VPK early arrivals and Before-School children in the VPK room until the 7:45 bus'),T('08:30','09:00','Miss Madiha arrives and joins VPK'),T('09:00','09:30','Morning Meeting'),T('09:30','10:15','Centers and learning time'),T('10:15','11:00','Mrs. Sheena helps Bri serve toddler lunch, then preps the VPK lunch'),T('11:00','11:30','Outside (Madiha takes VPK out)',1),T('11:30','12:30','Lunch',1),T('12:30','13:30','Quiet time / nap (Wednesday nap ends at 1:30)',1),T('13:30','14:00','WEDNESDAY: wake up at 1:30, mats away, 4 afterschool tables set out. Snack on the cafeteria side of the VPK room',1),T('14:00','14:30','Cafeteria-side tabletop. Afterschool snack set out on the classroom side'),T('14:30','15:15','VPK outside with Miss Juliana. Afterschoolers arrive 2:30 for snack and homework with Madiha'),T('15:15','16:15','Cafeteria-side tabletop (Madiha resets the classroom side)'),T('16:15','17:30','All classrooms combine on the carpet until pickup'),T('17:30','','Closing: lights off except the front, AC off, thermostat 79 F')];}
function SAN_AFT(){return [T('06:30','07:45','Before-School group sits in the VPK room with the opener until the 7:45 bus'),T('14:45','15:30','Miss Bri picks up the afterschoolers from their elementary schools'),T('15:30','16:15','Book bags down, then snack (already set out in the VPK classroom) and homework help with Madiha'),T('16:15','17:15','Outside with Miss Juliana (weather bad = back empty classroom; too hot = swap with Madiha or Bri)'),T('17:15','17:30','Carpet time with VPK until pickup')];}
function SAN_AFT_WED(){return [T('06:30','07:45','Before-School group sits in the VPK room with the opener until the 7:45 bus'),T('13:45','14:30','WEDNESDAY: Miss Bri picks up the afterschoolers at 1:45'),T('14:30','15:15','Book bags down, then snack and homework help with Madiha'),T('15:15','16:15','Outside with Miss Juliana'),T('16:15','17:30','Carpet time with VPK until pickup')];}
var DEF={
 'DeLand 2':{
  signedBy:'Mrs. Bear',ver:'20261217b',/* 12/17/26 new schedule: replaces any older saved staff/timeline/rooms copy */
  rooms:{'Infant/Toddler':{tpl:'infant'},'Honey Bees - Tod. Front':{tpl:'ones',blocks:TODD()},"Three's - Honey Combs":{tpl:'threes',blocks:COMB()},"Four's - Honey Combs":{tpl:'fours',blocks:FOURS()}},
  standing:[{rooms:["Three's - Honey Combs","Four's - Honey Combs"],s:'08:30',e:'17:30'}],
  staff:[
   {name:'Mrs. Bear',role:'Owner / opener (no set schedule)',room:'',week:W('06:30','12:30'),brk:null,note:'Opens at 6:30 AM'},
   {name:'Miss Demari',role:'Infant/Toddler',room:'Infant/Toddler',week:W('07:00','17:30'),brk:{s:'11:00',e:'13:30'},note:'Mon-Fri. Break 11:00-1:30 (Miss Gul covers Infant/Toddler). Closer'},
   {name:'Miss Gul',role:'Four\'s teacher (no break)',room:"Four's - Honey Combs",week:W('09:30','17:30'),brk:null,note:'Mon-Fri, no break. Covers Infant/Toddler for Miss Demari 11:00-1:30, then the 3/4 rest room 1:30-3:00. Closer'},
   {name:'Miss Rilah',role:'Floater (part-time)',room:'',week:W('11:00','17:30'),brk:{s:'14:00',e:'15:00'},brkDay:{3:{s:'13:00',e:'14:00'}},note:'Mon-Fri. Four\'s lunch at 11:00, then the 3/4 rest room from 12:00 (Wed: 3\'s + 4\'s lunch 11:30). Prepares snack 1:30-2:00 (Wed 2:00-2:30). Break 2:00-3:00 (Wed 1:00-2:00). Floater 3:00-5:30. Closer'},
   {name:'Miss Angelina',role:'Three\'s teacher',room:"Three's - Honey Combs",week:W('08:30','17:30'),brk:{s:'13:30',e:'14:00'},note:'Mon-Fri. Has the Three\'s and Four\'s together 8:30-9:30. Covers the Toddler room for Miss April 12:00-1:30 (Wed 11:30-1:00). Break 1:30-2:00 and child pickup 2:30-3:00 (Wed: pickup 1:30-2:00, break 2:30-3:00); Miss Gul has the Three\'s in the rest room. Closer'},
   {name:'Miss April',role:'Toddler Front teacher',room:'Honey Bees - Tod. Front',week:W('08:00','17:30'),brk:{s:'12:00',e:'13:30'},brkDay:{3:{s:'11:30',e:'13:00'}},note:'Mon-Fri. Break 12:00-1:30 (Wed 11:30-1:00); Miss Angelina covers the Toddler room. Closer'}
  ],
  timeline:[
   ['06:30','','Mrs. Bear (opener)','Unlock and open. Sign in on the tablet and open the Attendance Board (Rooms board). Take a walkie-talkie. Lights on, soft music. Greet every parent and child by name; children are signed in on the Attendance Board. If no children yet, start breakfast prep (menu on the fridge).'],
   ['07:00','','Miss Demari','Signs in on the tablet; opens the Infant/Toddler room (up to 4 infants, or up to 6 toddlers if no infants). Early arrivals may get a simple in-room bite (cereal and milk). Full breakfast service starts at 8:00.'],
   ['07:30','','Mrs. Bear / Miss Demari','Check the Attendance Board: every child who arrived is in the right room, and rooms are ready.'],
   ['08:00','','Miss April','Signs in; takes the Toddler Front classroom (Honey Bees - Tod. Front). Breakfast service starts.'],
   ['08:30','09:30','Miss Angelina','Signs in with her own PIN, takes a walkie. Has the Three\'s and Four\'s together until Miss Gul arrives at 9:30.'],
   ['08:30','10:00','All classrooms','Follow each classroom\'s Daily Routine (Classroom Schedules tab). Circle time starts at 9:00. Keep the Attendance Board current as children arrive.'],
   ['09:30','','Miss Gul','Signs in; takes the Four\'s classroom (Four\'s - Honey Combs).'],
   ['11:00','13:30','Miss Demari (break)','Break 11:00 to 1:30. Miss Gul covers the Infant/Toddler room.'],
   ['11:00','','Miss Rilah (floater)','Signs in; takes the Four\'s to lunch at 11:00 (Wednesday: Four\'s lunch 11:00, then the 3\'s and 4\'s together for lunch at 11:30).'],
   ['11:00','12:00','Toddler class (Honey Bees)','Lunch and diaper changes, 11:00 to 12:00. Infants eat on their own schedule.'],
   ['11:15','12:00','Three\'s','Lunch with Miss Angelina (Wednesday: Miss Rilah has the 3\'s and 4\'s for lunch at 11:30).'],
   ['12:00','13:30','Miss April (break)','Break 12:00 to 1:30 (Wednesday 11:30 to 1:00). Miss Angelina covers the Toddler room.'],
   ['12:00','14:30','3\'s + 4\'s rest room','The Three\'s and Four\'s rest together. Miss Rilah runs the rest room from 12:00 (Wednesday from 12:00 after combined lunch). If more than 20 Three\'s and Four\'s are here while she is alone (12:00-1:30, Wed 11:30-1:00), Mrs. Bear or the director steps in. Cleaning anything not done yet gets done now; cleaning charts go on the teacher portal.'],
   ['13:30','','Break hand-off','Miss Demari is back. Miss Gul walks from the Infant room into the rest room, Miss Angelina goes on break 1:30-2:00, and Miss Rilah prepares snack 1:30-2:00.'],
   ['14:00','15:00','Miss Rilah (break)','Miss Angelina is back in the rest room at 2:00; Miss Rilah breaks 2:00 to 3:00.'],
   ['14:30','15:00','Miss Angelina (child pickup)','Miss Gul holds the rest room while Miss Angelina picks up her child.'],
   ['13:00','15:00','WEDNESDAY breaks','1:00 Miss Angelina back in the rest room, Miss Rilah breaks 1:00-2:00. 1:30 Miss Gul joins the rest room, Miss Angelina picks up her child 1:30-2:00. 2:00 Miss Rilah prepares snack 2:00-2:30. 2:30 Miss Rilah and Miss Gul hold the rest room while Miss Angelina breaks 2:30-3:00.'],
   ['14:30','15:00','Whole school','Diaper changes and potty after quiet time. Break down rest-room beds and blankets. Four\'s: wake up, bathroom, pull-ups.'],
   ['15:00','','Everyone back','Rooms split for snack. Miss Rilah floats and helps where needed until 5:30. Three\'s: outside or playroom 4:00-5:00. Four\'s: outside or playroom 3:30-4:30.'],
   ['15:00','16:00','Mrs. Bear / appointed staff','Preps the VPK room for the next day (full reset), office work, assesses what else needs doing before close.'],
   ['16:00','16:30','Remaining staff','Combine classrooms as headcounts drop and begin end-of-day cleaning. Before the director leaves she confirms the closers are on the floor and ratio checks out.'],
   ['16:30','17:30','Closers: Demari, April, Angelina, Gul, Rilah','Start closing down your room: tidy, leave 2-3 centers available. Sign out children on the Attendance Board. End-of-Day Sweep opens 5:15 (2 staff sign).'],
   ['17:30','','Closing','Make sure every child is signed out on the Attendance Board. All lights off except the front. AC off, thermostat 79 F overnight (72 F at opening if hot).']
  ]
 },
 'Sanford':{
  signedBy:'your director',
  rooms:{'Honeybees - Tod./Inf.':{tpl:'ones',blocks:SAN_TODD(),wed:SAN_TODD_WED(),lunch:['11:00','12:30']},'VPK/Pre-School (Pollen-Jocks)':{tpl:'fours',blocks:SAN_VPK(),wed:SAN_VPK_WED(),lunch:['12:30','13:30']},'Schoolagers (Worker Bees)':{tpl:'fours',blocks:SAN_AFT(),wed:SAN_AFT_WED(),lunch:['','']}},
  staff:[
   {name:'Mrs. Sheena',role:'Director / VPK lead / opener',room:'VPK/Pre-School (Pollen-Jocks)',week:{1:{in:'06:30',out:'15:30'},2:{in:'06:30',out:'15:00'},3:{in:'06:30',out:'14:00'},4:{in:'06:30',out:'15:30'},5:{in:'06:30',out:'15:30'}},brk:{s:'08:30',e:'09:00'},note:'Morning break 8:30-9:00 daily; afternoon break 1:30-2:00 Mon/Thu/Fri'},
   {name:'Miss Madiha',role:'VPK teacher',room:'VPK/Pre-School (Pollen-Jocks)',week:W('08:30','17:30'),brk:{s:'12:30',e:'13:30'}},
   {name:'Miss Bri',role:'Toddler teacher / bus',room:'Honeybees - Tod./Inf.',week:W('07:45','17:15'),brk:{s:'11:00',e:'12:30'},note:'Before-school bus 7:45; starts afternoon bus 2:30 (1:30 Wed); pickup 2:45 (1:45 Wed)'},
   {name:'Miss Juliana',role:'Afterschool teacher',room:'Schoolagers (Worker Bees)',week:{1:{in:'14:30',out:'17:30'},2:{in:'14:30',out:'17:30'},3:{in:'13:30',out:'17:30'},4:{in:'14:30',out:'17:30'},5:{in:'14:30',out:'17:30'}},brk:null}
  ],
  timeline:[
   ['06:30','','Mrs. Sheena (opener)','Unlock and open. Sign in on the tablet, open the Attendance Board (Rooms board) and take a walkie-talkie from the front office. Lights on, soft music. Greet every parent and child by name. The opener has the VPK room alone for early arrivals and Before-School children until the 7:45 bus.'],
   ['07:45','','Miss Bri','Signs in, takes a walkie-talkie. Runs the Before-School bus to the elementary school, then opens the Toddler room and takes any toddlers from the opener.'],
   ['08:30','','Miss Madiha','Signs in, takes a walkie-talkie, joins VPK.'],
   ['08:30','09:00','Mrs. Sheena (morning break)','Every day. Madiha covers VPK alone while Sheena is on break.'],
   ['09:00','','Morning Meeting','VPK and Toddler circle up in their own rooms.'],
   ['09:30','10:00','Toddler (Bri)','Outside time.'],
   ['10:00','','Mrs. Sheena','Headcount of every age group in every room (Ones, Twos, Threes, Fours, Fives), checked against the ratio chart BEFORE any break starts.'],
   ['10:15','11:15','Toddler (Bri)','Lunch and diaper change. Mrs. Sheena helps Bri serve toddler lunch, then preps the VPK lunch.'],
   ['11:00','12:30','Miss Bri (break)','Break. Mrs. Sheena gives Bri her break and covers the Toddler room for lunch wrap-up, quiet-time settle and nap.'],
   ['11:00','11:30','VPK (Madiha)','Madiha takes VPK outside alone.'],
   ['11:15','','Toddler','Quiet time begins: lights low, music on.'],
   ['11:30','12:30','VPK','Lunch.'],
   ['12:30','','Miss Bri returns','Bri resumes the Toddler room. VPK quiet time begins. Mrs. Sheena comes over and relieves Madiha for her lunch break, and covers the VPK nap room.'],
   ['12:30','14:30','VPK','Quiet time / nap. Cleaning charts are done on the teacher portal in this window. Walk the room; do not just click submit. Good time for lesson plans and prepping tomorrow.'],
   ['12:30','13:30','Miss Madiha (break)','Lunch break. Mrs. Sheena covers VPK.'],
   ['13:30','','Toddler','Quiet time ends. Snack is brought to the Toddler room, then table time.'],
   ['13:30','14:00','Mrs. Sheena (afternoon break)','Mon/Thu/Fri only (not Wednesday). Madiha covers the VPK nap room.'],
   ['14:00','','Mrs. Sheena returns','Back in VPK.'],
   ['15:00','','Mrs. Sheena (Tuesday)','Tuesday her shift ends at 3:00; Madiha covers VPK alone from 3:00 to 3:30.'],
   ['15:30','','Mrs. Sheena (Mon/Thu/Fri)','Shift ends. From here Madiha runs VPK until close.'],
   ['14:30','','Miss Juliana','Signs in, takes a walkie-talkie, takes over the Toddler room from Bri.'],
   ['14:30','','Miss Bri','Starts the bus and lets it idle about 15 minutes so the AC cools it down.'],
   ['14:30','15:00','VPK','Wake up: mats and blankets away at once, four afterschool tables set out (8 chairs each, two on the classroom side and two on the cafeteria side). Snack on the cafeteria side of the VPK room. It is the same room, so ratio never changes.'],
   ['14:45','','Miss Bri','Leaves for the afternoon bus run to pick up afterschoolers. Juliana covers the Toddler room.'],
   ['15:00','15:15','Toddler (Juliana)','Outside time (2nd).'],
   ['15:00','15:30','VPK','Wipe down the cafeteria side and do tabletop there while afterschool snack is set out on the classroom side.'],
   ['15:30','','Bus returns','Bri goes back into the Toddler room. Juliana takes VPK outside 3:30-4:15. Afterschoolers put down book bags and go straight to snack (already set out); Madiha settles them and helps with homework.'],
   ['16:15','','Rotation','Juliana brings VPK in to the cafeteria side for tabletop while Madiha resets the classroom side. Juliana takes the afterschoolers (homework done) outside 4:15-5:15.'],
   ['16:30','','All classrooms','Start closing down: tidy, leave 2-3 centers out. Sign children out on the Attendance Board.'],
   ['17:15','','Miss Bri','Shift ends. Toddlers still here combine into VPK if ratio allows, otherwise split appropriately.'],
   ['17:15','17:30','All classrooms','Afterschool comes in; everyone sits together on the carpet for a book, video or phonics until pickup.'],
   ['17:30','','Closing','Madiha verifies the end-of-day inspection is done on the teacher portal. Carts restocked outside each door, rooms tidy, staff bathroom wiped, mop bucket emptied. Lights off except the front, AC off, thermostat 79 F (72 F at opening if hot).'],
   ['13:30','','WED ONLY: early release','Mrs. Sheena works 6:30 AM to 2:00 PM on Wednesday (morning break only). Everything from 1:30 PM runs about an hour earlier on Wednesday: VPK wakes 1:30 and has snack on the cafeteria side 1:30-2:00. Juliana starts at 1:30. Bri starts the bus at 1:30 and runs the pickup at 1:45. Afterschoolers are back at 2:30 (snack, homework with Madiha). VPK goes outside 2:30-3:15, rotation at 3:15, afterschool outside 3:15-4:15, and everyone is together on the carpet 4:15-5:30. See each room\'s schedule for the Wednesday times.']
  ]
 }
};

/* Opening and Closing Procedures (12/8/26). Each step: [time, who, what]. Directors can change them on the page; saved copies replace these. */
var PROC={
 'DeLand 2':{ver:'20261221a',/* 12/21/26 Mrs. Bear: staff order matches the 12/17 schedule; replaces older saved copies */
  opening:[
   ['06:30','Opener (Mrs. Bear)','Unlock the front door and turn on the lights. Soft music on. If it is hot, set the thermostat to 72 F.'],
   ['06:30','Opener','Clock in on the front tablet with your own Bear Line PIN. Open the Attendance Board (Rooms board). Take a walkie-talkie from the front office.'],
   ['06:30','Opener','Walk the building: doors and gates secured, no hazards in the rooms or halls, staff bathroom and common bathrooms stocked.'],
   ['06:30','Opener','Check the fridge, freezer and sink water temperatures and log them (button below).'],
   ['06:30','Opener','Greet every parent and child by name ("Good morning"). Sign each child in on the Attendance Board. If no children yet, start breakfast prep (menu on the fridge).'],
   ['07:00','Miss Demari','Clock in with your own PIN, take a walkie, open the Infant/Toddler room (up to 4 infants, or up to 6 toddlers if no infants). Early arrivals can have a simple in-room bite.'],
   ['07:30','Opener / Miss Demari','Check the Attendance Board: every child who arrived is in the right room and the ratio checks out.'],
   ['08:00','Miss April','Clock in with your own PIN, take a walkie, open the Toddler Front classroom (Honey Bees - Tod. Front). Breakfast service starts.'],
   ['08:30','Miss Angelina','Clock in with your own PIN, take a walkie. Take the Three\'s and Four\'s together until Miss Gul arrives at 9:30. Check your teacher cart is stocked outside your door.'],
   ['09:30','Miss Gul','Clock in with your own PIN, take a walkie, take the Four\'s classroom (Four\'s - Honey Combs).'],
   ['Before 1st outside','Director or opener','Playground Inspection (button below) before any child goes outside. Surface clear of glass, trash and animal waste; no broken or loose equipment.'],
   ['By 10:00','Director','Security & Sign-in check (button below): doors locked and secured, every child here is signed in.'],
   ['11:00','Miss Rilah (floater)','Clock in with your own PIN, take a walkie, take the Four\'s to lunch at 11:00 (Wednesday: Four\'s lunch 11:00, then the 3\'s and 4\'s together at 11:30). Runs the 3\'s + 4\'s rest room from 12:00.']
  ],
  closing:[
   ['16:30','Before the director leaves','Confirm the closers are on the floor (Miss Demari, Miss April, Miss Angelina, Miss Gul and Miss Rilah, all until 5:30) and the ratio checks out. Combine rooms as headcounts drop.'],
   ['16:30','Each closer in their room','Start closing down your room: tidy, leave 2-3 centers out, the rest put away.'],
   ['16:30','Each closer','Restock your teacher cart (spoons, bowls, plates, paper towels, trash bags, gloves) and stage it outside your door.'],
   ['16:30','Each closer','Cleaning chart finished on the teacher portal (cleaning can be done any time; if it was not done earlier it should have been done at quiet time). Walk the room first; do not just hit submit.'],
   ['17:00','Closers','Staff bathroom wiped down (if not done at quiet time). Mop bucket emptied, not left sitting. Trash out.'],
   ['17:15','2 closing staff','End of Day Sweep: walk the whole building and all playgrounds together, then both sign it (button below).'],
   ['17:30','Last closer','Every child signed out on the Attendance Board. Check rooms, bathrooms, nap areas and playground: no child left behind.'],
   ['17:30','Last closer','Security & Sign-in: all doors and gates locked, sign-out verified.'],
   ['17:30','Last closer','All lights off except the front. AC off, thermostat to 79 F overnight.'],
   ['17:30','Every staff member','Walkie-talkie back in the front office. Clock out on the front tablet with your own PIN.']
  ]
 },
 'Sanford':{ver:'20261221a',
  opening:[
   ['06:30','Opener (Mrs. Sheena)','Unlock the front door and turn on the lights. Soft music on. If it is hot, set the thermostat to 72 F.'],
   ['06:30','Opener','Clock in on the front tablet with your own Bear Line PIN. Open the Attendance Board (Rooms board). Take a walkie-talkie from the front office.'],
   ['06:30','Opener','Walk the building: doors and gates secured, no hazards in the rooms or halls, staff bathroom and common bathrooms stocked.'],
   ['06:30','Opener','Check the fridge, freezer and sink water temperatures and log them (button below).'],
   ['06:30','Opener','Greet every parent and child by name ("Good morning"). Sign each child in on the Attendance Board. Early VPK and Before-School children stay with you in the VPK room until the 7:45 bus.'],
   ['07:45','Miss Bri','Clock in with your own PIN, take a walkie. Run the Before-School bus, then open the Toddler room and take any toddlers from the opener.'],
   ['08:30','Miss Madiha','Clock in, take a walkie, join VPK. Covers VPK while Mrs. Sheena takes her 8:30 break.'],
   ['08:30','Opener','Check the Attendance Board: every child is in the right room and the ratio checks out. Teacher carts stocked outside each door.'],
   ['Before 1st outside','Mrs. Sheena','Playground Inspection (button below) before any child goes outside (Toddlers go out at 9:30). Surface clear of glass, trash and animal waste; no broken or loose equipment.'],
   ['10:00','Mrs. Sheena','Headcount of every age group in every room, checked against the ratio chart, before any break starts. Security & Sign-in check (button below).']
  ],
  closing:[
   ['14:30','Miss Juliana','Clock in with your own PIN (Wednesday 1:30), take a walkie, take the Schoolagers (Worker Bees) room.'],
   ['15:30','Before Mrs. Sheena leaves','Mrs. Sheena leaves at 3:30 (Tuesday 3:00, Wednesday 2:00). Confirm Miss Madiha, Miss Bri and Miss Juliana are on the floor and the ratio checks out.'],
   ['16:30','Every room','Start closing down: tidy, leave 2-3 centers out, the rest put away. Sign children out on the Attendance Board as they leave.'],
   ['16:30','Each teacher','Restock your teacher cart (spoons, bowls, plates, paper towels, trash bags, gloves) and stage it outside your door.'],
   ['17:00','Miss Bri','Toddler room tidy and cleaning chart done before your 5:15 clock-out. Toddlers still here combine into VPK if the ratio allows.'],
   ['17:15','All classrooms','Everyone together on the carpet (book, video or phonics) until pickup.'],
   ['17:15','Miss Madiha + Miss Juliana','End of Day Sweep: walk the whole building and all playgrounds together, then both sign it (button below).'],
   ['17:30','Miss Madiha','Verify the end-of-day inspection is done on the teacher portal. Staff bathroom wiped, mop bucket emptied, trash out.'],
   ['17:30','Last closer','Every child signed out on the Attendance Board. Check rooms, bathrooms, nap areas and playground: no child left behind.'],
   ['17:30','Last closer','Security & Sign-in: all doors and gates locked, sign-out verified.'],
   ['17:30','Last closer','All lights off except the front. AC off, thermostat to 79 F overnight.'],
   ['17:30','Every staff member','Walkie-talkie back in the front office. Clock out on the front tablet with your own PIN.'],
   ['Wednesday','Note','Wednesday runs about an hour earlier after 1:30, but closing is still 5:30 with the same steps.']
  ]
 }
};
window.SOP={DAYS:DAYS,AGE:AGE,LETTER:LETTER,RULES:RULES,CLOSING:CLOSING,RATIOS:RATIOS,DEF:DEF,PROC:PROC};
SOP.COLORS=[['#ffd9d0','#c0392b'],['#d6ecff','#1565c0'],['#dff3d8','#2e7d32'],['#fff0b8','#b8860b'],['#ead9ff','#6a1b9a'],['#ffe0f0','#ad1457'],['#d3f4f1','#00796b'],['#ffe5c2','#e65100']];
SOP.color=function(D,name){var i=0,L=D.staff||[];for(var k=0;k<L.length;k++){if(L[k].name===name){i=k;break;}if(k===L.length-1)i=L.length+(name||'').length;}return SOP.COLORS[i%SOP.COLORS.length];};
SOP.toMin=function(t){if(!t)return null;var p=String(t).split(':');return (+p[0])*60+(+p[1]||0);};
SOP.fmt=function(t){if(!t)return '';var p=String(t).split(':'),h=+p[0],m=p[1]||'00',ap=h>=12?'PM':'AM';h=h%12;if(h===0)h=12;return h+':'+m+ap.slice(0,0)+' '+ap;};
SOP.norm=function(s){return String(s||'').toLowerCase().replace(/\b(miss|mrs|ms|mr)\b\.?/g,'').replace(/[^a-z]+/g,' ').trim();};
/* Mrs. Bear 12/15/26: every Closing checklist (both schools, saved copies too) has the coffee maker step, just before the lights step.
   Its id is fixed so the other steps keep their ids and today's check-offs. */
SOP.COFFEE={id:'ccoffee',s:'17:30',who:'Last closer',what:'Turn off the coffee maker with the switch on the top left side.'};
SOP.addCoffee=function(L){if(!Array.isArray(L))return L;for(var i=0;i<L.length;i++){if(L[i]&&(L[i].id==='ccoffee'||/coffee/i.test(L[i].what||'')))return L;}
 var at=L.length;for(var j=0;j<L.length;j++){if(/lights? off/i.test((L[j]&&L[j].what)||'')){at=j;break;}}
 L.splice(at,0,JSON.parse(JSON.stringify(SOP.COFFEE)));return L;};
/* merge saved data over defaults for a school */
SOP.merge=function(school,saved){
 var d=JSON.parse(JSON.stringify(SOP.DEF[school]||{rooms:{},staff:[],timeline:[]}));saved=saved||{};
 var stale=d.ver&&(saved.ver||'')<d.ver;if(stale){saved=JSON.parse(JSON.stringify(saved));delete saved.staff;delete saved.timeline;delete saved.rooms;}
 var out={ver:d.ver||'',school:school,rooms:d.rooms,staff:d.staff,timeline:d.timeline.map(function(r,i){return {id:'t'+i,s:r[0],e:r[1],who:r[2],what:r[3]};}),days:{},signedBy:d.signedBy,standing:d.standing||[]};
 var pr=PROC[school]||{opening:[],closing:[]},pstale=pr.ver&&(saved.procVer||'')<pr.ver;out.procVer=pr.ver||'';['opening','closing'].forEach(function(k){out[k]=(!pstale&&Array.isArray(saved[k])&&saved[k].length)?saved[k]:(pr[k]||[]).map(function(r,i){return {id:k[0]+i,s:r[0],who:r[1],what:r[2]};});});
 SOP.addCoffee(out.closing);
 ['rooms','staff','timeline','days'].forEach(function(k){if(saved[k]!==undefined&&saved[k]!==null&&!(Array.isArray(saved[k])&&k==='rooms'))out[k]=saved[k];});
 if(Array.isArray(out.days))out.days={};
 Object.keys(out.rooms).forEach(function(r){var o=out.rooms[r];if(!o.blocks){o.blocks=JSON.parse(JSON.stringify((AGE[o.tpl]||{blocks:[]}).blocks));}var dr=d.rooms[r];if(!o.wed&&dr&&dr.wed)o.wed=JSON.parse(JSON.stringify(dr.wed));if(o.lunch===undefined&&dr&&dr.lunch)o.lunch=dr.lunch;});
 return out;
};
SOP.dow=function(ymd){var p=ymd.split('-'),d=new Date(+p[0],+p[1]-1,+p[2],12).getDay();return d;};
/* who is working on a date, with day overrides */

/* School closure calendar 2026-27 (same dates both schools; from the posted closure flyers). all = closed for everyone; partial = VPK and school-age closed, preschool open; early = closes early. */
var CL_ALL={'2026-11-11':'Veterans Day','2026-11-26':'Thanksgiving','2026-11-27':'Day after Thanksgiving','2026-12-23':'Christmas Break','2026-12-24':'Christmas Break','2026-12-25':'Christmas Day','2027-01-01':"New Year's Day",'2027-01-18':'Martin Luther King Jr. Day','2027-03-26':'Good Friday','2027-05-31':'Memorial Day','2027-06-18':'Juneteenth'};
var CL_PART={'2026-11-23':'Thanksgiving Break','2026-11-24':'Thanksgiving Break','2026-11-25':'Thanksgiving Break','2026-12-21':'Winter Break','2026-12-22':'Winter Break','2026-12-28':'Winter Break','2026-12-29':'Winter Break','2026-12-30':'Winter Break','2026-12-31':"New Year's Eve (close early 5 PM)",'2027-01-04':'District holiday','2027-01-05':'District holiday (Sanford)','2027-02-15':"Presidents' Day",'2027-03-15':'Spring Break','2027-03-16':'Spring Break','2027-03-17':'Spring Break','2027-03-18':'Spring Break','2027-03-19':'Spring Break','2027-03-22':'District holiday'};
var CL_EARLY={'2026-12-31':'17:00'};
SOP.closure=function(ymd,school){if(ymd==='2026-12-23'&&school==='Sanford')return null;/* Sanford open Dec 23 (12/4/26) */var n=CL_ALL[ymd];if(n)return {type:'all',name:n};n=CL_PART[ymd];if(n){if(ymd==='2027-01-05'&&school==='DeLand 2')n=null;if(n)return {type:'partial',name:n,early:CL_EARLY[ymd]||''};}return null;};
SOP.effective=function(D,ymd){
 var dw=SOP.dow(ymd),day=(D.days||{})[ymd]||{},out=[];
 (D.staff||[]).forEach(function(s){var w=(s.week||{})[dw];out.push({name:s.name,role:s.role,room:s.room,in:w?w.in:'',out:w?w.out:'',off:!w,brk:(s.brkDay&&s.brkDay[dw])||s.brk||null,sub:false,note:s.note||''});});
 (day.staff||[]).forEach(function(o){var f=out.filter(function(x){return x.name===o.name;})[0];
  if(f){if(o.off){f.off=true;f.offWhy=o.note||'';}else{f.off=false;if(o.in)f.in=o.in;if(o.out)f.out=o.out;if(o.room)f.room=o.room;if(o.brk!==undefined)f.brk=o.brk;f.changed=true;}}
  else if(!o.off)out.push({name:o.name,role:o.role||'Substitute',room:o.room||'',in:o.in||'',out:o.out||'',off:false,brk:o.brk||null,sub:true,note:o.note||''});});
 var cl=SOP.closure(ymd,D.school||'');
 if(cl&&cl.type==='all'){out.forEach(function(x){x.off=true;x.offWhy='School closed: '+cl.name;x.closed=true;});}
 else if(cl&&cl.early){out.forEach(function(x){if(!x.off&&x.out&&SOP.toMin(x.out)>SOP.toMin(cl.early)){x.out=cl.early;x.changed=true;}});}
 return out;
};
})();
