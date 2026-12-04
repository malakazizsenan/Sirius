<?php require __DIR__.'/bootstrap.php'; require_once __DIR__.'/../src/SpecializationNarrator.php';$s=currentSession();if(!$s){http_response_code(401);echo json_encode(['error'=>'لا توجد جلسة.']);exit;}$state=$s['state_json'];if(($state['stage']??'')!=='done'){http_response_code(409);echo json_encode(['error'=>'التقييم لم يكتمل بعد.']);exit;}$labels=[];foreach(QuestionRepository::data()['indicators']??[] as $x)$labels[$x['indicator_code']]=$x['indicator_name_ar'];foreach(QuestionRepository::data()['interests_indicators']??[] as $x)$labels[$x['indicator_code']]=$x['indicator_name_ar']??$x['indicator_code'];foreach(QuestionRepository::data()['cognitive_indicators']??[] as $x)$labels[$x['indicator_code']]=$x['indicator_name_ar']??$x['indicator_code'];$summary=$state['presentation_summary']??null;
if(!is_array($summary)){
 $summary=SpecializationNarrator::enrich(RecommendationEngine::summary($state),$state);
 $state['presentation_summary']=$summary;
 SessionRepository::saveState($s['id'],$state,'completed');
}
echo json_encode(['ok'=>true,'name'=>$s['student_name'],'recommendations'=>$summary,'progress'=>AssessmentEngine::progress($state)],JSON_UNESCAPED_UNICODE);
