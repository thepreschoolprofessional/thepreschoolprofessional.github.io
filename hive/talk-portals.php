<?php
/* Talk to Bear Line: what is in the Director, Teacher, Parent and Welcome portals, and every link a director may need to give out.
   Built 12/12/26 after Talk could not give the DeLand 2 director the Welcome Portal link (Mrs. Bear: "there should be nothing
   the director needs from the director, teacher, parent or welcome portal that Talk can't give, answer or point to").
   The card list is read from each portal's own HIVE_CARDS list, so a new card shows up in Talk by itself.
   Loaded only by talk-api.php; opening this file directly shows nothing. */
if (!defined('MODEL')) exit;

define('HIVE_URL', 'https://thepreschoolprofessional.net/hive/');

/* Every card on one portal page, as [name, caption, [what it does], [[button, link]]]. */
function portal_cards($file){
$src = @file_get_contents(__DIR__.'/'.$file) ?: '';
if (!preg_match('/window\.HIVE_CARDS\s*=\s*\{.*?order\s*:\s*\[(.*?)\n\s*\]/s', $src, $m)) return [];
$q = '(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")';
$un = function($a, $b){ return stripslashes($a !== '' ? $a : $b); };
$out = [];
preg_match_all('/\{k:[^{}]*\}/s', $m[1], $objs);
foreach ($objs[0] as $o){
 if (!preg_match('/\{k:'.$q.'/', $o, $k)) continue;
 $name = $un($k[1], $k[2] ?? '');
 $cap = preg_match('/[,{]\s*s:'.$q.'/', $o, $s) ? $un($s[1], $s[2] ?? '') : '';
 $lines = [];
 if (preg_match('/[,{]\s*l:\[(.*?)\]\s*[,}]/s', $o, $l)){ preg_match_all('/'.$q.'/', $l[1], $ls, PREG_SET_ORDER); foreach ($ls as $x) $lines[] = $un($x[1], $x[2] ?? ''); }
 $btns = [];
 if (preg_match('/[,{]\s*t:\[(.*?)\]\]/s', $o, $t)){ preg_match_all('/\['.$q.'\s*,\s*'.$q.'/', $t[1].']', $ts, PREG_SET_ORDER); foreach ($ts as $x) $btns[] = [$un($x[1], $x[2] ?? ''), $un($x[3] ?? '', $x[4] ?? '')]; }
 $out[] = [$name, $cap, $lines, $btns];
}
/* Tabs on the page that the card list leaves out still show as cards (hive-cards.js), so add them by name. */
if (preg_match('/<nav>(.*?)<\/nav>/s', $src, $nv) && preg_match_all('/<div class="tab[^>]*>(.*?)<\/div>/s', $nv[1], $tb)){
 $have = []; foreach ($out as $c) $have[mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', preg_replace('/\s*\(.*\)$/', '', $c[0])))] = 1;
 foreach ($tb[1] as $x){ $n = trim(preg_replace('/^[^A-Za-z0-9]+\s/u', '', html_entity_decode(strip_tags($x), ENT_QUOTES)));
  $key = mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', preg_replace('/\s*\(.*\)$/', '', $n)));
  if ($n === '' || isset($have[$key])) continue; $have[$key] = 1; $out[] = [$n, '', [], []]; }
}
return $out;
}
function portal_list(){ return [
 'director' => ['Director Portal', 'director.html', 'what the director sees after signing in with the 6-digit director PIN'],
 'teacher' => ['Teacher Portal', 'teacher.html', 'what teachers and staff see after signing in with their own 4-digit Bear Line clock-in PIN'],
 'parent' => ['Parent Portal', 'parent.html', 'what families see after signing in with their own 4-digit Bear Line family PIN'],
 'welcome' => ['Welcome Portal', 'welcome.html', 'the free page for new and touring families, no PIN']]; }
function director_card_names(){ return array_map(function($c){ return $c[0]; }, portal_cards('director.html')); }

/* The guide Talk reads: one line per card, every portal. */
function portal_guide(){
static $g = null; if ($g !== null) return $g;
$g = '';
foreach (portal_list() as $key => $p){
 $g .= "\n".$p[0]." (".$p[2]."):\n";
 foreach (portal_cards($p[1]) as $c){
  $g .= '- '.$c[0].($c[1] !== '' ? ': '.$c[1] : '').($c[2] ? '. '.implode('; ', $c[2]) : '').($c[3] ? '. Buttons: '.implode(', ', array_map(function($b){ return $b[0]; }, $c[3])) : '')."\n";
 }
}
return $g;
}

/* Every link Talk can hand out, for this director's own school. id => [name, url, who it is for]. */
function portal_links($school){
$k = $school === 'Sanford' ? 'sanford' : 'deland';
$H = HIVE_URL; $W = $H.'welcome.html?school='.$k; $WK = $W.'&packet=kidcity';
$L = [
 'welcome_portal' => ['Welcome Portal (new families, no PIN)', $WK, 'Share with anyone touring, calling or enrolling. Families get the Kid City USA enrollment packet here.'],
 'welcome_portal_bpa' => ['Welcome Portal, Bear Phonics Academy packet version', $W, 'Same Welcome Portal, but Register Online is the Bear Phonics Academy packet signed on screen.'],
 'parent_portal' => ['Parent Portal sign-in', $H.'parent-'.$k.'.html', 'Families sign in with their own 4-digit Bear Line family PIN (the one they use on the front tablet).'],
 'teacher_portal' => ['Teacher Portal sign-in', $H.'index.html?s='.$k.'#teacher', 'Staff sign in with their own 4-digit Bear Line clock-in PIN.'],
 'director_portal' => ['Director Portal sign-in (Bear\'s Den doors)', $H.'index.html?s='.$k, 'Tap I\'m a Director and type the 6-digit director PIN. The same page has every door: Director, Teacher, Parent and Welcome.'],
 'new_staff_packet' => ['New-staff Employee Packet', $H.'my-packet.html?new=1&school='.$k, 'For a new hire: they fill in and sign the Kid City USA Employee Packet and get a 6-letter code to come back.'],
 'current_staff_packet' => ['Current staff: My Packet 2026-27', $H.'index.html?s='.$k.'#teacher', 'Staff already working here sign in to the Teacher Portal, then tap My Packet 2026-27.'],
 'kidcity_packet_online' => ['Kid City USA enrollment packet, fill in online', $H.'my-child.html?new=1&school='.$k, 'Opens the Kid City USA packet straight away for a new family to fill in and sign on their phone.'],
 'add_to_phone' => ['Add the portal to your phone', $H.'install-app.html', 'Steps to put the portal on a phone home screen like an app.'],
 'book_fair' => ['Year-Round Book Fair', 'https://bearphonicsacademy.com/bookfair/', 'Anyone can shop Mrs. Bear\'s books any time.'],
 'bpa_classroom' => ['Bear Phonics Academy Online (classroom)', 'https://bearphonicsacademy.com/online/demo.html?teach=bpa-classroom-26', 'Every lesson unlocked for the classroom screen. Staff only; families use the Welcome or Parent Portal card.'],
 'class_training' => ['Mrs. Bear\'s CLASS Training Center', 'https://www.thepreschoolprofessional.net/class-training.html', 'CLASS observation training videos for staff.'],
 'dcf_training' => ['Florida DCF training login', 'https://childcaretraining.myflfamilies.com/studentsite/admin/signin', 'Staff take and print DCF courses here.'],
 'teacher_hub_ones' => ['Teacher Hub: Ones', 'https://bearphonicsacademy.com/teachers/ones.html', 'Daily plans, songs, shows and books for the ones.'],
 'teacher_hub_twos' => ['Teacher Hub: Twos', 'https://bearphonicsacademy.com/teachers/twos.html', 'Daily plans, songs, shows and books for the twos.'],
 'teacher_hub_threes' => ['Teacher Hub: Threes', 'https://bearphonicsacademy.com/teachers/threes.html', 'Daily plans, songs, shows and books for the threes.'],
 'teacher_hub_fours' => ['Teacher Hub: Fours', 'https://bearphonicsacademy.com/teachers/fours.html', 'Daily plans, songs, shows and books for the fours.'],
];
/* One card of the Welcome Portal, opened straight away (welcome.html#<tab>). No PIN, so these are safe to text or email. */
foreach (['about' => 'About Us', 'teach' => 'Meet Our Teachers', 'fees' => 'Tuition & Fees', 'pick' => 'Drop-Off & Pick-Up', 'learn' => 'New Family Orientation', 'bring' => 'What to Bring',
 'reg' => 'Enrollment Packet / Register Online', 'todo' => 'Things to Do', 'holiday' => 'Holiday Shop', 'fair' => 'Year-Round Book Fair', 'fund' => 'Fundraiser', 'schol' => 'Scholastic Book Party',
 'closed' => 'Holidays We Are Closed', 'sick' => 'When Your Child Is Sick', 'tbt' => 'Teddy Bear Talk', 'bp' => 'Bear Phonics Academy (free reading lessons)', 'follow' => 'Follow Us', 'contact' => 'Contact Us'] as $t => $n)
 $L['welcome_'.$t] = ['Welcome Portal: '.$n, $WK.'#'.$t, 'Opens the '.$n.' card of the Welcome Portal. No PIN.'];
/* One card of the Parent Portal (parent.html#card=<tab>). The family must be signed in on that phone already, otherwise they sign in first. */
foreach (['mychild' => 'My Child (packet, balance, sign-in times, uploads)', 'menu' => 'Menu', 'news' => 'Newsletter', 'lessons' => 'Lesson Plans', 'mon' => 'Monday Overview', 'fri' => 'Friday Briefing',
 'todo' => 'Things to Do', 'events' => 'Events & Sign-Ups', 'board' => 'Message Board & Reminders', 'bring' => 'What to Bring', 'fees' => 'Tuition & Fees', 'pay' => 'Pay on ProCare',
 'sick' => 'When Your Child Is Sick', 'medauth' => 'Medication Authorization', 'pick' => 'Drop-Off & Pick-Up', 'sheet' => 'Sign-In/Out Sheet', 'eom' => 'End of Month Reconciliation',
 'learn' => 'Parent Orientation', 'forms' => 'Food Program Forms', 'res' => 'Documents & Registration', 'bp' => 'Bear Phonics Academy Online', 'fair' => 'Year-Round Book Fair',
 'schol' => 'Scholastic Book Party', 'teach' => 'Meet Our Teachers', 'tutor' => 'Reading & Math Tutor', 'docs' => 'Send Us a Document', 'msg' => 'Send Us a Message', 'fund' => 'Fundraiser', 'tbt' => 'Teddy Bear Talk'] as $t => $n)
 $L['parent_'.$t] = ['Parent Portal: '.$n, $H.'parent.html#card='.$t.'&school='.rawurlencode($school), 'Opens the '.$n.' card for a family already signed in to the Parent Portal on that device. If they are not signed in, send the Parent Portal sign-in link instead.'];
/* One card of the Teacher Portal (teacher.html#open=<card>), read from teacher.html so new cards come in by themselves. Opens for anyone signed in to the Bear's Den on that device (staff or director). */
foreach (portal_cards('teacher.html') as $c){ $id = 'teacher_'.trim(preg_replace('/[^a-z0-9]+/', '_', strtolower($c[0])), '_'); if ($id === 'teacher_' || isset($L[$id])) continue;
 $L[$id] = ['Teacher Portal: '.$c[0], $H.'teacher.html?s='.$k.'#open='.rawurlencode($c[0]), 'Opens the '.$c[0].' card in the Teacher Portal'.($c[1] !== '' ? ' ('.$c[1].')' : '').'. Staff who are not signed in get the sign-in page first.']; }
return $L;
}
function link_lines($school){ $o = []; foreach (portal_links($school) as $id => $l) $o[] = $id.' = '.$l[0].' ('.$l[2].')'; return implode("\n", $o); }
function link_ids(){ return array_keys(portal_links('Sanford')); }
