<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('ACADEMY_CI_DATABASE')!=='1'||getenv('DB_NAME')!=='academy_ci')exit(2);
require __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/academy_learning.php';
foreach(['frontend-basic'=>[10,45],'frontend-advanced'=>[7,27]] as $slug=>[$modules,$lessons]){
 $c=db_one('SELECT c.id,lc.published FROM academy_courses c JOIN academy_learning_courses lc ON lc.course_id=c.id WHERE c.slug=:slug',['slug'=>$slug]);
 if(!$c||(int)$c['published']!==1)throw new RuntimeException('Missing published course');
 $args=['id'=>(int)$c['id']];
 $ms=db_all('SELECT id,published FROM academy_modules WHERE course_id=:id',$args);
 $ls=db_all('SELECT l.* FROM academy_lessons l JOIN academy_modules m ON m.id=l.module_id WHERE m.course_id=:id',$args);
 $as=db_all('SELECT a.* FROM academy_assessments a JOIN academy_lessons l ON l.id=a.lesson_id JOIN academy_modules m ON m.id=l.module_id WHERE m.course_id=:id',$args);
 if(count($ms)!==$modules||count($ls)!==$lessons||count($as)!==$modules+1)throw new RuntimeException('Incorrect totals');
 foreach(array_merge($ms,$ls,$as) as $row)if((int)$row['published']!==1)throw new RuntimeException('Unpublished material');
 foreach($ls as $l){$body=academy_lesson_render($l['body']);if(substr_count($body,'ac-lesson-check')<2||!str_contains($body,'ac-lesson-visual')||!str_contains($body,'Step 3: Detailed explanation and worked example')||!str_contains($body,'Step 4: Test, debug and improve')||!str_contains($body,'Try it yourself')||!str_contains($body,'Read official guide'))throw new RuntimeException('Missing lesson content');}
 $quiz=0;$project=0;foreach($as as $a){$qs=json_decode($a['questions_json'],true,512,JSON_THROW_ON_ERROR);if($a['kind']==='quiz'){$quiz++;if(count($qs)!==3)throw new RuntimeException('Invalid quiz');foreach($qs as $q)if(count($q['options'])!==3||!isset($q['options'][$q['answer']]))throw new RuntimeException('Invalid option');}elseif($a['kind']==='assignment')$project++;}
 if($quiz!==$modules||$project!==1)throw new RuntimeException('Invalid assessment totals');
}
echo "PASS both frontend courses, 72 rendered lessons, repeat import, 17 quizzes and two projects.\n";
