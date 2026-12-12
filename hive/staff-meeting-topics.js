/* THE HIVE — Staff Meeting training topics (12/12/26, Mrs. Bear, both schools).
   DCF counts a staff meeting as 1 clock-hour of in-service training only when there is an agenda AND a training topic.
   Every topic below comes from the Florida DCF Child Care Facility Handbook (section numbers in "cite"),
   in the in-service areas listed in Handbook 4.2.7 A. One topic a month; the director can pick any of them.
   "m" = the month (1-12) the topic is used by default. Keep each topic to 4-5 short talking points so the agenda fits one page. */
window.SM_TOPICS = [
 {id:'class-mgmt', m:1, title:'Classroom Management and Positive Guidance', area:'Behavior management; guidance and discipline (4.2.7 A.7, A.16)',
  cite:'DCF Handbook 2.8 Child Discipline; 2.6 Planned Activities; 8.2 C Child Safety',
  points:[
   'Set up the room so every child can be seen at all times, with clear centers and a posted daily schedule (2.6, 3.11).',
   'Teach routines and expectations in kid-friendly words, then praise children who follow them. Redirect before you correct.',
   'Never use discipline that is severe, humiliating, frightening, or tied to food, rest or toileting. No spanking, shaking or rough handling (2.8 A, F).',
   'Never isolate a child where they cannot be seen, and never take away all active play; time-outs are short and age-appropriate (2.8 D, F.2).',
   'Speak to every child with respect. Aggressive, demeaning or intimidating interactions are strictly prohibited (8.2 C).'
  ]},
 {id:'ratios', m:2, title:'Ratios and Supervision', area:'Health and safety; program management (4.2.7 A.1, A.18)',
  cite:'DCF Handbook 2.3 Ratios; 2.4.1 General Supervision; 2.4.2 Nap Time Supervision',
  points:[
   'Know the ratio for your age group; in mixed groups the youngest child sets the ratio (under 1 = 1:4, ages 1-2 = 1:6) (2.3.1).',
   'You are assigned to a specific group and stay with that group at all times, inside, outside, in a vehicle and on field trips (2.4.1 B).',
   'Position yourself on the playground so you can see every child (2.4.1 A). Count children at every transition.',
   'Nap time: stay within sight and hearing of every child; children under 24 months need direct supervision at all times (2.4.2).',
   'Never step away until another staff member takes over your group. Call for coverage on the walkie-talkie.'
  ]},
 {id:'safe-sleep', m:3, title:'Safe Sleep and Nap Time', area:'Health and safety: safe sleep practices (4.2.7 A.1)',
  cite:'DCF Handbook 3.6.4 Safe Sleep; 2.4.2 Nap Time Supervision; 2.8 F.9',
  points:[
   'Infants sleep on their backs on a firm surface, in a crib with a tight-fitted sheet and nothing else (3.6.4 A, B).',
   'No blankets, bumper pads, pillows, stuffed animals or swaddling unless a doctor authorizes it in writing (3.6.4 A, B).',
   'Cribs and cots stay at least 18 inches from blinds and cords (3.6.4 C).',
   'Never use a crib for time-out (2.8 F.9). Watch sleeping children: sight and hearing for all, direct supervision under 24 months (2.4.2).'
  ]},
 {id:'handwash', m:4, title:'Handwashing, Diapering and Sanitation', area:'Health and safety: prevention of infectious diseases (4.2.7 A.1)',
  cite:'DCF Handbook 3.10.1 Handwashing; 3.10.2 Diapering; 3.11 B Cleaning and Sanitizing',
  points:[
   'Wash hands with soap and running water before and after eating, after outdoor play, after toileting and after using cleaners (3.10.1).',
   'Hand sanitizer does not replace handwashing at school; it is only for places with no running water (3.10.1 B).',
   'Never leave a child on the changing table. Sanitize the changing surface after every change and follow the posted diaper steps (3.10.2 E, F, L).',
   'Toys that touch saliva are cleaned and sanitized before another child uses them; follow the daily and weekly cleaning chart (3.11 B).'
  ]},
 {id:'outdoor', m:5, title:'Outdoor Play Safety', area:'Safety in outdoor play (4.2.7 A.14)',
  cite:'DCF Handbook 3.5 Outdoor Play Area; 2.4.1 A Supervision; 2.6 D',
  points:[
   'Do the outdoor inspection BEFORE children go outside: litter, glass, nails, broken equipment, gaps in the fence (3.5 A, F).',
   'Check slides and surfaces for burn risk on hot days, and make sure there is shade (3.5 C, D).',
   'Spread out so every child can be seen on every piece of equipment (3.5 B, 2.4.1 A).',
   'Children play outside at least twice a day, weather permitting, and active play is never taken away as a punishment (2.6 D, 2.8 D).'
  ]},
 {id:'emergency', m:6, title:'Fire Drills and Emergency Preparedness', area:'Health and safety: emergency preparedness (4.2.7 A.1)',
  cite:'DCF Handbook 3.8.4 Fire Drills; 3.8.5 Emergency Preparedness; 3.8.7 Emergency Procedures',
  points:[
   'Fire drills happen monthly at different times, including nap time and an alternate route (3.8.4 A, C).',
   'Always take the attendance roster and parent contacts out of the building, and count every child once you are safe and again when you return (3.8.4 C, 3.8.5 A).',
   'Know our lockdown, shelter-in-place and severe-weather plans and the evacuation map posted in your room (3.8.5 A, E).',
   'Know what to do for a lost or missing child, an injury needing emergency care, or suspected abuse (3.8.7 A).'
  ]},
 {id:'incident', m:7, title:'Accidents, Incidents and Illness', area:'Health and safety; working with families (4.2.7 A.1, A.8)',
  cite:'DCF Handbook 6.4 Accident/Incident Notification; 6.1 Communicable Disease Control',
  points:[
   'Every accident or incident is written up the SAME DAY and shared with the parent that day (6.4 A, B).',
   'The report has the child, date and time, what happened, what was done and by whom, and signatures (6.4 C). Serious injury is reported to licensing right away (6.4 E).',
   'Watch children every day for signs of illness: fever of 101 with other symptoms, diarrhea, pink eye, open sores, trouble breathing (6.1 A, D).',
   'A child who may be contagious is moved to the isolation area until picked up, and the parent is told (6.1 B, C).'
  ]},
 {id:'medication', m:8, title:'Giving Medication Safely', area:'Health and safety: administration of medicine (4.2.7 A.1)',
  cite:'DCF Handbook 6.5 Medication',
  points:[
   'We give medicine only with a signed, dated parent authorization that lists the child, medicine, dose, date and time (6.5 A).',
   'Medicine stays in its original labeled container, locked or out of reach, and never given to another child (6.5 A, C, G).',
   'Log every dose: child, medicine, date, time, amount, and your name and signature. Tell the parent the same day (6.5 E, F).',
   'Expired or finished medicine goes back to the parent or is thrown away (6.5 H).'
  ]},
 {id:'activities', m:9, title:'Planned Activities, Transitions and Lesson Plans', area:'Age-appropriate lesson planning; child development (4.2.7 A.19, A.5)',
  cite:'DCF Handbook 2.6 Planned Activities',
  points:[
   'Each room has a written lesson plan and daily schedule posted where parents can see it, with a bad-weather plan (2.6).',
   'Mix active and quiet play, structured and free choice. No screens under age 2; 1-2 hours at most for ages 2 and up, and only educational (2.6 C, D).',
   'Infants get tummy time and floor play; swings and bouncers no more than 15-30 minutes at a time, twice a day (2.6 F).',
   'Plan smooth transitions: give a warning, sing or move, and count children so no one waits without something to do (2.6 G).'
  ]},
 {id:'abuse', m:10, title:'Child Abuse and Neglect: Mandatory Reporting', area:'Child abuse (4.2.7 A.11)',
  cite:'DCF Handbook 8.2 Child Safety; 3.8.7 A Emergency Procedures; 2.8 F',
  points:[
   'Every one of us is a mandatory reporter. If you suspect abuse or neglect, you call the Florida Abuse Hotline yourself: 1-800-962-2873 (8.2 B).',
   'Failing to report is a violation of DCF standards (8.2 B). Tell the director too, but the call is yours to make.',
   'Know the signs: unexplained bruises or burns, fear of going home, sudden behavior changes, hunger or poor hygiene.',
   'Our own interactions must never be abusive: no harsh words, threats, or remarks about a child or their family (2.8 F.6, F.8).'
  ]},
 {id:'meals', m:11, title:'Mealtime Supervision, Allergies and Food Safety', area:'Nutrition; food safety; food allergic reactions (4.2.7 A.4, A.21, A.1)',
  cite:'DCF Handbook 2.4.4 Mealtime Supervision; 3.9.3 Food Safety; 6.5 B',
  points:[
   'Sit with the children at meals and watch food size and how they eat (2.4.4 A).',
   'Infants are held for bottles; never prop a bottle. Use the high chair strap and never leave a child in a high chair after eating (2.4.4 B, C).',
   'Know every allergy in your room; the allergy list is posted. Check every food before it is served.',
   'Cut food to prevent choking: 1/4 inch or smaller for infants, 1/2 inch or smaller for toddlers. No whole grapes, hot dog rounds, popcorn, nuts or cheese cubes under age 4 (3.9.3 C).',
   'Wash hands before serving food, and never use the handwashing sink for food (3.10.1, 3.10.2 C).'
  ]},
 {id:'pickup', m:12, title:'Safe Arrival, Pick-Up and Field Trips', area:'Child transportation and safety; working with families (4.2.7 A.6, A.8)',
  cite:'DCF Handbook 2.4.1 E Release of Children; 2.7 Field Trip Activities',
  points:[
   'We are responsible for a child until an authorized adult picks them up (2.4.1 E).',
   'Only release a child to someone listed in writing by the parent, and check a photo ID every time you do not know the person (2.4.1 E).',
   'Field trips: post the date, time and place 2 working days ahead, have signed permission slips, take emergency contacts and a phone, and bring one extra adult (2.7, 2.4.1 G).',
   'Count children when you leave, during the trip, and when you return.'
  ]}
];
window.SM_TOPIC_FOR = function(dateStr){ var m = parseInt(String(dateStr||'').slice(5,7), 10) || (new Date().getMonth()+1); var T = window.SM_TOPICS; for (var i = 0; i < T.length; i++) if (T[i].m === m) return T[i]; return T[0]; };
window.SM_TOPIC_BY_ID = function(id){ var T = window.SM_TOPICS; for (var i = 0; i < T.length; i++) if (T[i].id === id) return T[i]; return null; };
