<?php
require __DIR__.'/bootstrap.php';
$s=currentSession();
if(!$s){http_response_code(401);echo json_encode(['error'=>'لا توجد جلسة.']);exit;}
$state=$s['state_json'];$answers=$state['answers']??[];$current=(string)(body()['current_question_id']??'');
$idx=-1;
foreach($answers as $i=>$a)if(($a['question_id']??'')===$current){$idx=$i;break;}
if($idx<0){http_response_code(404);echo json_encode(['error'=>'تعذر تحديد موضع السؤال الحالي.'],JSON_UNESCAPED_UNICODE);exit;}
$nextIndex=$idx+1;
if(!isset($answers[$nextIndex])){
 echo json_encode(['ok'=>true,'resume'=>true],JSON_UNESCAPED_UNICODE);exit;
}
$a=$answers[$nextIndex];$q=AssessmentEngine::findQuestion($a['question_id']);
if(!$q){http_response_code(404);echo json_encode(['error'=>'تعذر استعادة السؤال التالي.'],JSON_UNESCAPED_UNICODE);exit;}
$q['display_text_ar']=$q['display_text_ar']??$q['text_ar'];
$q['options']=array_map(fn($o)=>['id'=>$o['id'],'code'=>$o['code'],'text_ar'=>$o['text_ar']],$q['options']);
echo json_encode(['ok'=>true,'question'=>$q,'selected_option_id'=>$a['option_id'],'index'=>$nextIndex+1,'total_answered'=>count($answers)],JSON_UNESCAPED_UNICODE);
