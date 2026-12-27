<?php
// Fills the local copy with a small demonstration: groups, lessons, orders. All names are invented.
define('CLI_SCRIPT', true); require(getenv('MOODLE') . '/config.php'); require_once($CFG->dirroot.'/user/lib.php'); require_once($CFG->dirroot.'/group/lib.php');
use local_nika\{cohort,orders,lesson,schedule,request,ledger,demo};
$al = $DB->get_record('user',['username'=>'lehrer']); $mx=$DB->get_record('user',['username'=>'leitung']);
\core\session\manager::set_user($mx);
$c = request::courseid(); $g = (int)array_key_first(cohort::all($c)); $ctx=context_course::instance($c);
$i=0; foreach([['Тарас','Демо'],['Марина','Демо'],['Игорь','Демо']] as [$f,$l]) { $i++;
 $u=user_create_user((object)['username'=>"test$i",'password'=>getenv('NIKA_PASSWORD'),'firstname'=>$f,'lastname'=>$l,'email'=>"test$i@example.invalid",'confirmed'=>1,'auth'=>'manual','mnethostid'=>$CFG->mnet_localhost_id,'lang'=>$i==1?'uk':'ru']);
 enrol_try_internal_enrol($c,$u,$DB->get_field('role','id',['shortname'=>'student'])); groups_add_member($g,$u); $us[]=$u; $o[]=orders::place($g,['userid'=>$u]); }
$first=$DB->get_record('local_nika_order',['userid'=>$DB->get_field('user','id',['username'=>'schueler'])]);
orders::pay($first,12900,'DEMO-1'); orders::pay($o[0],6450,'DEMO-2'); orders::pay($o[1],14000,'DEMO-3');
$ids=[]; foreach([1,2] as $n) { $ids[]=$DB->insert_record('local_nika_lesson',(object)['courseid'=>$c,'studentid'=>0,'groupid'=>$g,'number'=>$n,'timestart'=>time()-(3-$n)*2*DAYSECS]); }
\core\session\manager::set_user($al);
$s=(int)$first->userid; lesson::record($DB->get_record('local_nika_lesson',['id'=>$ids[0]]),'delivered',[$s=>'present',$us[0]=>'present',$us[1]=>'excused',$us[2]=>'absent'],'Приветствие и имя. Повторить: ich heiße.');
$t=new DateTimeImmutable('next tuesday 19:00',new DateTimeZone('Europe/Berlin')); schedule::add($c,$g,0,3,6,$t,[2,4]);
$demo=demo::add((new DateTimeImmutable('next friday 17:00',new DateTimeZone('Europe/Berlin')))->getTimestamp(), 4, true);
foreach([['Светлана','+49 000 000001','a1','Работа','friend','11100111011010000000'],['Павел','pavel@example.invalid','zero','','social','']] as [$n,$k,$l,$goal,$src,$ans]) $r[]=request::create((object)['name'=>$n,'contact'=>$k,'level'=>$l,'goal'=>$goal,'source'=>$src,'answers'=>$ans,'lang'=>'ru']);
echo "LESSON=$ids[1] ORDER={$o[1]->id}\n";
